package main

import (
	"bufio"
	"bytes"
	"context"
	"crypto/ed25519"
	"crypto/rand"
	"crypto/sha256"
	"crypto/tls"
	"crypto/x509"
	"encoding/base64"
	"encoding/hex"
	"encoding/json"
	"errors"
	"flag"
	"fmt"
	"io"
	"net/http"
	"net/url"
	"os"
	"path/filepath"
	"regexp"
	"runtime"
	"strings"
	"time"
)

const version = "0.5.0"
const protocol = 1

type state struct {
	Cloud        string `json:"cloud"`
	CA           string `json:"ca,omitempty"`
	Operator     string `json:"operator_id"`
	Profile      string `json:"network_connection_id"`
	Installation string `json:"installation_id"`
	PrivateKey   []byte `json:"private_key"`
	Connector    string `json:"connector_id,omitempty"`
	Credential   string `json:"credential,omitempty"`
}
type request struct {
	Operator     string `json:"operator_id"`
	Profile      string `json:"network_connection_id"`
	Installation string `json:"installation_id"`
	Platform     string `json:"platform"`
	Version      string `json:"version"`
	Protocol     int    `json:"protocol_version"`
	RequestID    string `json:"request_id"`
	Timestamp    string `json:"timestamp"`
	PublicKey    string `json:"public_key,omitempty"`
	Connector    string `json:"connector_id,omitempty"`
	Token        string `json:"token,omitempty"`
	Signature    string `json:"signature"`
	Health       string `json:"health,omitempty"`
}
type response struct {
	Connector         string `json:"connector_id"`
	Operator          string `json:"operator_id"`
	Profile           string `json:"network_connection_id"`
	Installation      string `json:"installation_id"`
	Credential        string `json:"credential,omitempty"`
	Fingerprint       string `json:"public_key_fingerprint"`
	Protocol          int    `json:"protocol_version"`
	Version           string `json:"version"`
	State             string `json:"state"`
	Compatible        bool   `json:"compatible"`
	MinimumVersion    string `json:"minimum_version"`
	SupportedProtocol int    `json:"supported_protocol"`
	RouterState       string `json:"router_state"`
	WritesAvailable   bool   `json:"writes_available"`
	Interval          int    `json:"interval_seconds"`
}

func digest(b []byte) string { s := sha256.Sum256(b); return hex.EncodeToString(s[:]) }
func uuid() (string, error) {
	b := make([]byte, 16)
	if _, e := rand.Read(b); e != nil {
		return "", errors.New("identitas acak tidak tersedia")
	}
	b[6] = (b[6] & 15) | 64
	b[8] = (b[8] & 63) | 128
	h := hex.EncodeToString(b)
	return h[:8] + "-" + h[8:12] + "-" + h[12:16] + "-" + h[16:20] + "-" + h[20:], nil
}
func message(operation string, r request, secret string) string {
	last := r.PublicKey
	if operation != "pair" {
		last = r.Connector
	}
	value := strings.Join([]string{operation, r.Operator, r.Profile, r.Installation, r.Platform, r.Version, fmt.Sprint(r.Protocol), r.RequestID, r.Timestamp, last, digest([]byte(secret))}, "\n")
	if operation == "heartbeat" {
		value += "\n" + r.Health
	}
	return value
}
func prepare(operation string, s state, secret string) (request, error) {
	if len(s.PrivateKey) != ed25519.PrivateKeySize {
		return request{}, errors.New("identitas lokal tidak sah")
	}
	id, e := uuid()
	if e != nil {
		return request{}, e
	}
	r := request{Operator: s.Operator, Profile: s.Profile, Installation: s.Installation, Platform: runtime.GOOS + "/" + runtime.GOARCH, Version: version, Protocol: protocol, RequestID: id, Timestamp: time.Now().UTC().Format("2006-01-02T15:04:05-07:00")}
	if operation == "pair" {
		r.Token = secret
		r.PublicKey = base64.StdEncoding.EncodeToString(ed25519.PrivateKey(s.PrivateKey).Public().(ed25519.PublicKey))
	} else {
		r.Connector = s.Connector
	}
	if operation == "heartbeat" {
		r.Health = "READY"
	}
	r.Signature = base64.StdEncoding.EncodeToString(ed25519.Sign(ed25519.PrivateKey(s.PrivateKey), []byte(message(operation, r, secret))))
	return r, nil
}
func cloudURL(raw string) error {
	u, e := url.Parse(raw)
	if e != nil || u.Scheme != "https" || u.Host == "" || u.User != nil || u.RawQuery != "" || u.Fragment != "" || (u.Path != "" && u.Path != "/") {
		return errors.New("alamat cloud harus HTTPS tanpa akun, jalur atau parameter")
	}
	return nil
}
func client(ca string) (*http.Client, error) {
	roots, e := x509.SystemCertPool()
	if e != nil {
		roots = x509.NewCertPool()
	}
	if ca != "" {
		pem, e := os.ReadFile(ca)
		if e != nil || !roots.AppendCertsFromPEM(pem) {
			return nil, errors.New("sertifikat CA tidak dapat dibaca")
		}
	}
	return &http.Client{Timeout: 15 * time.Second, Transport: &http.Transport{Proxy: http.ProxyFromEnvironment, TLSClientConfig: &tls.Config{MinVersion: tls.VersionTLS12, RootCAs: roots}}, CheckRedirect: func(*http.Request, []*http.Request) error { return errors.New("pengalihan cloud ditolak") }}, nil
}
func send(c *http.Client, s state, operation string, r request) (response, error) {
	return sendContext(context.Background(), c, s, operation, r)
}
func sendContext(ctx context.Context, c *http.Client, s state, operation string, r request) (response, error) {
	if e := cloudURL(s.Cloud); e != nil {
		return response{}, e
	}
	b, _ := json.Marshal(r)
	req, e := http.NewRequestWithContext(ctx, http.MethodPost, strings.TrimRight(s.Cloud, "/")+"/api/connector/v1/"+operation, bytes.NewReader(b))
	if e != nil {
		return response{}, errors.New("permintaan tidak sah")
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	if operation != "pair" {
		req.Header.Set("Authorization", "Bearer "+s.Credential)
	}
	res, e := c.Do(req)
	if e != nil {
		return response{}, errors.New("cloud tidak dapat diverifikasi atau dijangkau; periksa TLS dan koneksi")
	}
	defer res.Body.Close()
	if (operation == "pair" && res.StatusCode != 201) || (operation != "pair" && res.StatusCode != 200) {
		return response{}, &cloudError{status: res.StatusCode}
	}
	data, e := io.ReadAll(io.LimitReader(res.Body, 16385))
	if e != nil || len(data) > 16384 {
		return response{}, errors.New("respons cloud tidak lengkap; periksa status pemasangan di cloud")
	}
	var out response
	if json.Unmarshal(data, &out) != nil {
		return response{}, errors.New("respons cloud tidak sah; periksa status pemasangan di cloud")
	}
	fp := digest(ed25519.PrivateKey(s.PrivateKey).Public().(ed25519.PublicKey))
	if out.Operator != s.Operator || out.Profile != s.Profile || out.Installation != s.Installation || out.Fingerprint != fp || out.Connector == "" || out.Version != version {
		return response{}, errors.New("identitas respons cloud tidak cocok")
	}
	if operation == "heartbeat" {
		if !out.Compatible || out.State == "INCOMPATIBLE_VERSION" {
			return response{}, &cloudError{status: 426}
		}
		if out.Protocol != protocol || out.SupportedProtocol != protocol || out.State != "ONLINE" || out.RouterState != "UNKNOWN" || out.WritesAvailable || out.Interval != 30 || out.MinimumVersion != "0.2.0" {
			return response{}, errors.New("kondisi respons cloud tidak cocok")
		}
	} else if out.Protocol != protocol || out.State != "PAIRED_NO_HEARTBEAT" {
		return response{}, errors.New("identitas respons cloud tidak cocok")
	}
	if operation == "pair" && !regexp.MustCompile(`^nnc_[a-f0-9]{64}$`).MatchString(out.Credential) {
		return response{}, errors.New("kredensial respons tidak sah; cabut dan pasangkan ulang")
	}
	if operation != "pair" && out.Connector != s.Connector {
		return response{}, errors.New("instalasi respons tidak cocok")
	}
	return out, nil
}
func statePath(dir string) string { return filepath.Join(dir, "installation.dat") }
func save(dir string, s state, initial bool) error {
	if e := secureDir(dir); e != nil {
		return e
	}
	path := statePath(dir)
	if initial {
		if _, e := os.Lstat(path); !os.IsNotExist(e) {
			return errors.New("identitas sudah ada; jangan menimpa instalasi")
		}
	}
	data, e := json.Marshal(s)
	if e != nil {
		return errors.New("identitas gagal disiapkan")
	}
	sealed, e := protect(data)
	if e != nil {
		return e
	}
	if initial {
		f, e := os.OpenFile(path, os.O_WRONLY|os.O_CREATE|os.O_EXCL, 0600)
		if e != nil {
			return errors.New("identitas sudah ada atau tidak dapat dibuat")
		}
		_, writeErr := f.Write(sealed)
		syncErr := f.Sync()
		closeErr := f.Close()
		if writeErr != nil || syncErr != nil || closeErr != nil {
			return errors.New("identitas gagal disimpan; gunakan direktori baru")
		}
		return nil
	}
	f, e := os.CreateTemp(dir, ".installation-")
	if e != nil {
		return errors.New("penyimpanan identitas tidak tersedia")
	}
	tmp := f.Name()
	defer os.Remove(tmp)
	if e = f.Chmod(0600); e == nil {
		_, e = f.Write(sealed)
	}
	if e == nil {
		e = f.Sync()
	}
	closeErr := f.Close()
	if e != nil || closeErr != nil {
		return errors.New("identitas gagal disimpan")
	}
	if e = os.Rename(tmp, path); e != nil {
		return errors.New("identitas gagal dipindahkan")
	}
	return nil
}
func load(dir string) (state, error) {
	if e := checkPrivate(dir, statePath(dir)); e != nil {
		return state{}, e
	}
	b, e := os.ReadFile(statePath(dir))
	if e != nil {
		return state{}, errors.New("identitas belum dibuat atau tidak dapat dibaca")
	}
	raw, e := unprotect(b)
	if e != nil {
		return state{}, e
	}
	var s state
	if json.Unmarshal(raw, &s) != nil || len(s.PrivateKey) != ed25519.PrivateKeySize {
		return state{}, errors.New("identitas lokal tidak sah")
	}
	return s, nil
}
func run(args []string, in io.Reader, out io.Writer) error {
	if len(args) == 0 {
		return errors.New("gunakan init, pair, identity, heartbeat, jobs, secret-put, run, service atau version")
	}
	if args[0] == "version" {
		fmt.Fprintln(out, version)
		return nil
	}
	base, e := os.UserConfigDir()
	if e != nil {
		return errors.New("direktori akun tidak tersedia")
	}
	flags := flag.NewFlagSet("connector", flag.ContinueOnError)
	flags.SetOutput(io.Discard)
	dir := flags.String("state-dir", filepath.Join(base, "NusaNetConnector"), "")
	cloud := flags.String("cloud", "", "")
	op := flags.String("operator", "", "")
	profile := flags.String("profile", "", "")
	ca := flags.String("ca", "", "")
	reference := flags.String("ref", "", "")
	if flags.Parse(args[1:]) != nil || flags.NArg() != 0 {
		return errors.New("parameter tidak sah; token hanya dibaca dari stdin")
	}
	switch args[0] {
	case "secret-put", "writer-put":
		return vaultCommand(args[0], *dir, *reference, in, out)
	case "jobs":
		ctx, cancel := interruptContext()
		defer cancel()
		return runJobs(ctx, *dir, out)
	case "init":
		if *ca != "" {
			var err error
			*ca, err = filepath.Abs(*ca)
			if err != nil {
				return errors.New("jalur CA tidak sah")
			}
		}
		if e := cloudURL(*cloud); e != nil {
			return e
		}
		idPattern := regexp.MustCompile(`^[0-9a-hjkmnp-tv-zA-HJKMNP-TV-Z]{26}$`)
		if !idPattern.MatchString(*op) || !idPattern.MatchString(*profile) {
			return errors.New("ID operator dan profil harus ULID dari cloud")
		}
		_, key, e := ed25519.GenerateKey(rand.Reader)
		if e != nil {
			return errors.New("kunci instalasi gagal dibuat")
		}
		id, e := uuid()
		if e != nil {
			return e
		}
		s := state{Cloud: *cloud, CA: *ca, Operator: *op, Profile: *profile, Installation: id, PrivateKey: key}
		if e = save(*dir, s, true); e != nil {
			return e
		}
		fmt.Fprintln(out, "Identitas lokal dibuat. Sidik publik:", digest(key.Public().(ed25519.PublicKey)))
		return nil
	case "run", "service":
		if args[0] == "service" {
			return runService(*dir, out)
		}
		ctx, cancel := interruptContext()
		defer cancel()
		return runHeartbeat(ctx, *dir, out)
	case "pair", "identity", "heartbeat":
		s, e := load(*dir)
		if e != nil {
			return e
		}
		secret := s.Credential
		if args[0] == "pair" {
			if secret != "" {
				return errors.New("instalasi sudah dipasangkan; cabut akses sebelum mengganti")
			}
			line, e := bufio.NewReader(io.LimitReader(in, 256)).ReadString('\n')
			if e != nil && e != io.EOF {
				return errors.New("token tidak terbaca")
			}
			secret = strings.TrimSpace(line)
			if !regexp.MustCompile(`^nnp_[a-f0-9]{64}$`).MatchString(secret) {
				return errors.New("token pemasangan tidak sah")
			}
		} else if secret == "" {
			return errors.New("instalasi belum dipasangkan")
		}
		r, e := prepare(args[0], s, secret)
		if e != nil {
			return e
		}
		c, e := client(s.CA)
		if e != nil {
			return e
		}
		res, e := send(c, s, args[0], r)
		if e != nil {
			return e
		}
		if args[0] == "pair" {
			s.Connector = res.Connector
			s.Credential = res.Credential
			if e = save(*dir, s, false); e != nil {
				return errors.New("cloud mungkin sudah memasangkan; penyimpanan gagal: cabut instalasi dan pasangkan ulang")
			}
		}
		fmt.Fprintln(out, "Identitas instalasi sah:", res.Connector)
		if args[0] == "heartbeat" {
			fmt.Fprintln(out, "Sinyal diterima. Kondisi router: Belum diketahui.")
		} else {
			fmt.Fprintln(out, "Identitas sah; perintah ini tidak memperbarui sinyal atau memeriksa router.")
		}
		return nil
	default:
		return errors.New("perintah tidak tersedia")
	}
}
func main() {
	if e := run(os.Args[1:], os.Stdin, os.Stdout); e != nil {
		fmt.Fprintln(os.Stderr, "Gagal:", e)
		var local *localStateError
		if errors.As(e, &local) {
			os.Exit(2)
		}
		var ce *cloudError
		if errors.As(e, &ce) && ce.permanent() {
			os.Exit(2)
		}
		os.Exit(1)
	}
}
