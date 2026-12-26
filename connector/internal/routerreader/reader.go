// Package routerreader menyediakan batas proses pembaca server, bukan endpoint publik.
package routerreader

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"io"
	"net"
	"net/netip"
	"os"
	"path/filepath"
	"regexp"
	"runtime"
	"strconv"
	"strings"
	"time"
	"unicode"
	"unicode/utf8"

	"nayanikanet/local-connector/internal/routeros"
)

const maxRequestBytes = 4096
const maxPolicyBytes = 131072

// Laravel menyimpan ULID dalam huruf kecil. Bentuk ULID tidak peka huruf,
// tetapi pencocokan operator/profil/pekerjaan tetap persis sesuai kebijakan.
var ulidPattern = regexp.MustCompile(`(?i)^[0-7][0-9A-HJKMNP-TV-Z]{25}$`)
var peerPattern = regexp.MustCompile(`^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$`)
var fingerprintPattern = regexp.MustCompile(`^[a-f0-9]{64}$`)
var dnsLabelPattern = regexp.MustCompile(`^[A-Za-z0-9]([A-Za-z0-9-]{0,61}[A-Za-z0-9])?$`)

type request struct {
	Transport       string `json:"transport,omitempty"`
	Version         int    `json:"version"`
	OperatorID      string `json:"operator_id"`
	ConnectionID    string `json:"connection_id"`
	RouterID        string `json:"router_id,omitempty"`
	JobID           string `json:"job_id,omitempty"`
	PeerID          string `json:"peer_id"`
	RouterRevision  uint64 `json:"router_revision,omitempty"`
	ProfileRevision uint64 `json:"profile_revision"`
	Operation       string `json:"operation"`
	Username        string `json:"username"`
	Password        string `json:"password"`
}

type peer struct {
	Transport    string   `json:"transport,omitempty"`
	Host         string   `json:"host,omitempty"`
	SourceCIDRs  []string `json:"source_cidrs,omitempty"`
	ServicePort  int      `json:"service_port,omitempty"`
	OperatorID   string   `json:"operator_id"`
	ConnectionID string   `json:"connection_id"`
	PeerID       string   `json:"peer_id"`
	Address      string   `json:"address"`
	Port         int      `json:"port"`
	ServerName   string   `json:"server_name"`
	CAPEM        string   `json:"ca_pem"`
	Fingerprint  string   `json:"fingerprint"`
}

type policy struct {
	Version int    `json:"version"`
	Peers   []peer `json:"peers"`
}

// Result tidak menyematkan request agar kredensial tidak ikut terserialisasi.
type Result struct {
	Transport        string                `json:"transport,omitempty"`
	SourceRestricted bool                  `json:"source_restricted,omitempty"`
	Protocol         string                `json:"protocol"`
	Code             string                `json:"code"`
	OperatorID       string                `json:"operator_id,omitempty"`
	ConnectionID     string                `json:"connection_id,omitempty"`
	RouterID         string                `json:"router_id,omitempty"`
	JobID            string                `json:"job_id,omitempty"`
	PeerID           string                `json:"peer_id,omitempty"`
	RouterRevision   uint64                `json:"router_revision,omitempty"`
	ProfileRevision  uint64                `json:"profile_revision,omitempty"`
	Operation        string                `json:"operation,omitempty"`
	ObservedAt       string                `json:"observed_at"`
	Observation      *routeros.Observation `json:"observation"`
}

type inspector func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation)

func decodeStrict(data []byte, target any) error {
	if !utf8.Valid(data) {
		return errors.New("JSON tidak sah")
	}
	// encoding/json biasa menerima kunci berulang. Tolak ambiguitas sebelum pemetaan struct.
	d := json.NewDecoder(bytes.NewReader(data))
	var walk func(int) error
	walk = func(depth int) error {
		if depth > 12 {
			return errors.New("JSON terlalu dalam")
		}
		token, err := d.Token()
		if err != nil {
			return err
		}
		delim, composite := token.(json.Delim)
		if !composite {
			return nil
		}
		switch delim {
		case '{':
			seen := map[string]bool{}
			for d.More() {
				key, err := d.Token()
				if err != nil {
					return err
				}
				name, ok := key.(string)
				if !ok || seen[strings.ToLower(name)] {
					return errors.New("Kunci JSON berulang")
				}
				seen[strings.ToLower(name)] = true
				if err := walk(depth + 1); err != nil {
					return err
				}
			}
		case '[':
			for d.More() {
				if err := walk(depth + 1); err != nil {
					return err
				}
			}
		default:
			return errors.New("JSON tidak sah")
		}
		_, err = d.Token()
		return err
	}
	if err := walk(0); err != nil {
		return err
	}
	if _, err := d.Token(); err != io.EOF {
		return errors.New("JSON tambahan ditolak")
	}
	d = json.NewDecoder(bytes.NewReader(data))
	d.DisallowUnknownFields()
	return d.Decode(target)
}

func validName(name string) bool {
	if ip, err := netip.ParseAddr(name); err == nil {
		return !ip.IsUnspecified() && !ip.Is4In6() && ip.Zone() == ""
	}
	if len(name) < 1 || len(name) > 253 {
		return false
	}
	for _, label := range strings.Split(name, ".") {
		if !dnsLabelPattern.MatchString(label) {
			return false
		}
	}
	return true
}

func loadPolicy(filename string) (policy, error) {
	var p policy
	if !filepath.IsAbs(filename) || strings.HasPrefix(filename, `\\`) {
		return p, errors.New("Lokasi kebijakan tidak sah")
	}
	info, err := os.Lstat(filename)
	if err != nil || !info.Mode().IsRegular() || info.Size() > maxPolicyBytes || (runtime.GOOS != "windows" && info.Mode().Perm()&0022 != 0) {
		return p, errors.New("Kebijakan tidak tersedia")
	}
	f, err := os.Open(filename)
	if err != nil {
		return p, errors.New("Kebijakan tidak tersedia")
	}
	defer f.Close()
	opened, err := f.Stat()
	if err != nil || !os.SameFile(info, opened) {
		return p, errors.New("Kebijakan berubah")
	}
	data, err := io.ReadAll(io.LimitReader(f, maxPolicyBytes+1))
	if err != nil || len(data) > maxPolicyBytes || decodeStrict(data, &p) != nil || p.Version != 1 || len(p.Peers) > 128 {
		return p, errors.New("Kebijakan tidak sah")
	}
	addresses, identities := map[string]bool{}, map[string]bool{}
	for _, peer := range p.Peers {
		ip, err := netip.ParseAddr(peer.Address)
		direct := peer.Transport == "direct_api_ssl"
		addressKey := peer.Address
		if direct {
			addressKey = net.JoinHostPort(peer.Address, strconv.Itoa(peer.Port))
		}
		validTarget := peer.Transport == "" && ip.Is4() && ip.IsPrivate() && peer.Port >= 1024 && peer.Host == "" && len(peer.SourceCIDRs) == 0 && peer.ServicePort == 0
		if direct {
			validTarget = publicAddress(ip) && peer.Host != "" && validName(peer.Host) && validSources(peer.SourceCIDRs) && peer.ServicePort > 0 && peer.ServicePort <= 65535 && fingerprintPattern.MatchString(peer.Fingerprint)
		}
		if err != nil || !validTarget || ip.String() != peer.Address || peer.Port < 1 || peer.Port > 65535 || !ulidPattern.MatchString(peer.OperatorID) || !ulidPattern.MatchString(peer.ConnectionID) || !peerPattern.MatchString(peer.PeerID) || !validName(peer.ServerName) || len(peer.CAPEM) > 65536 || (peer.Fingerprint != "" && !fingerprintPattern.MatchString(peer.Fingerprint)) || addresses[addressKey] || identities[peer.PeerID] {
			return p, errors.New("Pemetaan peer tidak sah")
		}
		addresses[addressKey], identities[peer.PeerID] = true, true
	}
	return p, nil
}

func validCredential(value string, max int) bool {
	return len(value) > 0 && len(value) <= max && strings.IndexFunc(value, unicode.IsControl) < 0
}

func readRequest(ctx context.Context, in io.Reader) ([]byte, error) {
	type readResult struct {
		data []byte
		err  error
	}
	ch := make(chan readResult, 1)
	go func() {
		data, err := io.ReadAll(io.LimitReader(in, maxRequestBytes+1))
		ch <- readResult{data, err}
	}()
	select {
	case <-ctx.Done():
		return nil, ctx.Err()
	case result := <-ch:
		if result.err != nil || len(result.data) > maxRequestBytes {
			return nil, errors.New("Masukan tidak sah")
		}
		return result.data, nil
	}
}

// Run memakai kebijakan host tepercaya dari argumen tetap, satu request dari stdin, satu JSON aman.
// Exit 0: pembacaan berhasil; 1: kegagalan pembacaan; 2: masukan/kebijakan ditolak; 3: keluaran gagal.
func Run(ctx context.Context, args []string, in io.Reader, out io.Writer) int {
	return run(ctx, args, in, out, routeros.Inspect)
}

func run(ctx context.Context, args []string, in io.Reader, out io.Writer, inspect inspector) int {
	result, status := execute(ctx, args, in, inspect)
	result.Protocol = "server-read/1"
	result.ObservedAt = time.Now().UTC().Format(time.RFC3339Nano)
	if json.NewEncoder(out).Encode(result) != nil {
		return 3
	}
	return status
}

func execute(ctx context.Context, args []string, in io.Reader, inspect inspector) (Result, int) {
	invalid := func(code string) (Result, int) { return Result{Code: code}, 2 }
	if len(args) != 2 || args[0] != "--policy" {
		return invalid("INVALID_REQUEST")
	}
	if ctx.Err() != nil {
		return invalid("EXECUTION_UNKNOWN")
	}
	p, err := loadPolicy(args[1])
	if err != nil {
		return invalid("POLICY_UNAVAILABLE")
	}
	data, err := readRequest(ctx, in)
	var req request
	if err != nil || decodeStrict(data, &req) != nil || req.Version != 1 || !ulidPattern.MatchString(req.OperatorID) || !ulidPattern.MatchString(req.ConnectionID) || !peerPattern.MatchString(req.PeerID) || req.ProfileRevision == 0 || !validCredential(req.Username, 128) || !validCredential(req.Password, 512) || (req.Operation != "ROUTER_INSPECT" && req.Operation != "PPP_DISCOVER") {
		return invalid("INVALID_REQUEST")
	}
	// Verifikasi profil belum mempunyai router/job. Pekerjaan router harus membawa tiga ikatan ini.
	if req.RouterID != "" || req.JobID != "" || req.RouterRevision != 0 {
		if !ulidPattern.MatchString(req.RouterID) || !ulidPattern.MatchString(req.JobID) || req.RouterRevision == 0 {
			return invalid("INVALID_REQUEST")
		}
	} else if req.Operation != "ROUTER_INSPECT" {
		return invalid("INVALID_REQUEST")
	}
	var target *peer
	for i := range p.Peers {
		if p.Peers[i].OperatorID == req.OperatorID && p.Peers[i].ConnectionID == req.ConnectionID && p.Peers[i].PeerID == req.PeerID && p.Peers[i].Transport == req.Transport {
			target = &p.Peers[i]
			break
		}
	}
	if target == nil {
		return invalid("TARGET_NOT_ALLOWED")
	}
	result := Result{OperatorID: req.OperatorID, ConnectionID: req.ConnectionID, RouterID: req.RouterID, JobID: req.JobID, PeerID: req.PeerID, RouterRevision: req.RouterRevision, ProfileRevision: req.ProfileRevision, Operation: req.Operation}
	address := target.Address
	if target.Transport == "direct_api_ssl" {
		bounded, cancel := context.WithTimeout(ctx, 5*time.Second)
		defer cancel()
		address, err = directAddress(bounded, target.Host, target.Address, func(ctx context.Context, host string) ([]netip.Addr, error) {
			return net.DefaultResolver.LookupNetIP(ctx, "ip", host)
		})
		if err != nil {
			result.Code = "TARGET_CHANGED"
			return result, 1
		}
		result.Transport = target.Transport
	}
	result.Code, result.Observation = inspect(ctx, routeros.Credentials{Host: address, Port: target.Port, ServerName: target.ServerName, CAPEM: []byte(target.CAPEM), Username: req.Username, Password: req.Password, SourceCIDRs: target.SourceCIDRs, ServicePort: target.ServicePort}, req.Operation == "PPP_DISCOVER")
	if target.Transport == "direct_api_ssl" && result.Observation != nil {
		result.SourceRestricted = result.Observation.SourceRestricted
		if !result.SourceRestricted {
			result.Code, result.Observation = "SOURCE_RESTRICTION_FAILED", nil
		}
	}
	if result.Observation != nil && target.Fingerprint != "" && result.Observation.Fingerprint != target.Fingerprint {
		result.Code, result.Observation = "IDENTITY_CONFLICT", nil
	}
	if result.Code == "COMPLETED" && result.Observation != nil {
		return result, 0
	}
	return result, 1
}
