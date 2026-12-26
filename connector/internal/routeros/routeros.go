package routeros

import (
	"bufio"
	"context"
	"crypto/md5"
	"crypto/sha256"
	"crypto/tls"
	"crypto/x509"
	"encoding/binary"
	"encoding/hex"
	"encoding/json"
	"errors"
	"io"
	"net"
	"os"
	"strconv"
	"strings"
	"time"
	"unicode/utf8"
)

const ClientVersion = "native-read/1"

// Credentials hanya dipakai di memori adapter; penyimpanan rahasia dimiliki caller.
type Credentials struct {
	Host        string
	Port        int
	Username    string
	Password    string
	CA          string
	ServerName  string
	CAPEM       []byte
	SourceCIDRs []string
	ServicePort int
}

type Observation struct {
	Identity         string              `json:"identity"`
	Version          string              `json:"version"`
	Model            string              `json:"model"`
	Architecture     string              `json:"architecture"`
	Uptime           string              `json:"uptime"`
	Fingerprint      string              `json:"fingerprint"`
	Client           string              `json:"client"`
	Permissions      string              `json:"permissions"`
	Capabilities     map[string]bool     `json:"capabilities"`
	Profiles         []map[string]string `json:"profiles"`
	Secrets          []map[string]string `json:"secrets"`
	Active           []map[string]string `json:"active"`
	SourceRestricted bool                `json:"-"`
}

func routerJSON(v any) []byte { b, _ := json.Marshal(v); return b }

type rosAPI struct {
	conn   net.Conn
	reader io.Reader
	bytes  int
}
type rosError string

func (e rosError) Error() string { return string(e) }
func (a *rosAPI) word() (string, error) {
	r := a.reader
	if r == nil {
		r = a.conn
	}
	var p [1]byte
	if _, e := io.ReadFull(r, p[:]); e != nil {
		return "", e
	}
	n := uint32(p[0])
	extra := 0
	switch {
	case n < 0x80:
	case n < 0xc0:
		n &= 0x3f
		extra = 1
	case n < 0xe0:
		n &= 0x1f
		extra = 2
	case n < 0xf0:
		n &= 0xf
		extra = 3
	case n == 0xf0:
		n = 0
		extra = 4
	default:
		return "", rosError("PARSE_FAILED")
	}
	for i := 0; i < extra; i++ {
		if _, e := io.ReadFull(r, p[:]); e != nil {
			return "", rosError("PARSE_FAILED")
		}
		n = (n << 8) | uint32(p[0])
	}
	if n > 4096 || a.bytes+int(n) > 1048576 {
		return "", rosError("RESULT_LIMIT")
	}
	a.bytes += int(n)
	b := make([]byte, int(n))
	if _, e := io.ReadFull(r, b); e != nil {
		return "", rosError("PARSE_FAILED")
	}
	if !utf8.Valid(b) {
		return "", rosError("PARSE_FAILED")
	}
	return string(b), nil
}
func (a *rosAPI) sentence() ([]string, error) {
	var words []string
	for i := 0; i < 64; i++ {
		w, e := a.word()
		if e != nil {
			return nil, e
		}
		if w == "" {
			return words, nil
		}
		words = append(words, w)
	}
	return nil, rosError("RESULT_LIMIT")
}
func (a *rosAPI) write(words []string) error {
	var b strings.Builder
	for _, w := range append(words, "") {
		n := len(w)
		switch {
		case n < 0x80:
			b.WriteByte(byte(n))
		case n < 0x4000:
			b.WriteByte(byte(n>>8) | 0x80)
			b.WriteByte(byte(n))
		default:
			var raw [4]byte
			binary.BigEndian.PutUint32(raw[:], uint32(n)|0xc00000)
			b.Write(raw[1:])
		}
		b.WriteString(w)
	}
	_, e := io.WriteString(a.conn, b.String())
	return e
}
func (a *rosAPI) command(words []string, fields []string) ([]map[string]string, error) {
	if e := a.write(words); e != nil {
		return nil, rosError("UNREACHABLE")
	}
	rows := []map[string]string{}
	trapped := false
	for sentences := 0; sentences < 1004; sentences++ {
		parts, e := a.sentence()
		if e != nil {
			return nil, e
		}
		if len(parts) == 0 {
			return nil, rosError("PARSE_FAILED")
		}
		switch parts[0] {
		case "!trap":
			trapped = true
		case "!fatal":
			return nil, rosError("PERMISSION_DENIED")
		case "!done":
			if trapped {
				return nil, rosError("PERMISSION_DENIED")
			}
			for _, v := range parts[1:] {
				if strings.HasPrefix(v, "=ret=") {
					return nil, rosError("UNSUPPORTED_AUTH")
				}
			}
			return rows, nil
		case "!empty":
			if len(parts) != 1 {
				return nil, rosError("PARSE_FAILED")
			}
		case "!re":
			row := map[string]string{}
			seen := map[string]bool{}
			for _, v := range parts[1:] {
				if !strings.HasPrefix(v, "=") {
					return nil, rosError("PARSE_FAILED")
				}
				p := strings.SplitN(v[1:], "=", 2)
				if len(p) != 2 || seen[p[0]] {
					return nil, rosError("PARSE_FAILED")
				}
				seen[p[0]] = true
				for _, k := range fields {
					if p[0] == k {
						if len(p[1]) > 256 || strings.ContainsAny(p[1], "\x00\r\n") {
							return nil, rosError("PARSE_FAILED")
						}
						row[k] = strings.TrimSpace(p[1])
					}
				}
			}
			rows = append(rows, row)
			if len(rows) > 250 {
				return nil, rosError("RESULT_LIMIT")
			}
		default:
			return nil, rosError("PARSE_FAILED")
		}
	}
	return nil, rosError("RESULT_LIMIT")
}
func (a *rosAPI) print(path string, fields []string, query ...string) ([]map[string]string, error) {
	return a.command(append([]string{path + "/print", "=.proplist=" + strings.Join(fields, ",")}, query...), fields)
}

func (a *rosAPI) loginReply() ([]byte, error) {
	trapped := false
	for replies := 0; replies < 4; replies++ {
		parts, e := a.sentence()
		if e != nil {
			return nil, e
		}
		if len(parts) == 0 {
			return nil, rosError("AUTH_FAILED")
		}
		switch parts[0] {
		case "!trap":
			trapped = true
		case "!done":
			if trapped {
				return nil, rosError("AUTH_FAILED")
			}
			if len(parts) == 1 {
				return nil, nil
			}
			if len(parts) != 2 || !strings.HasPrefix(parts[1], "=ret=") || len(parts[1]) != 37 {
				return nil, rosError("UNSUPPORTED_AUTH")
			}
			challenge, e := hex.DecodeString(parts[1][5:])
			if e != nil {
				return nil, rosError("UNSUPPORTED_AUTH")
			}
			return challenge, nil
		default:
			return nil, rosError("AUTH_FAILED")
		}
	}
	return nil, rosError("AUTH_FAILED")
}

// Hanya dipanggil setelah API-SSL memverifikasi sertifikat server.
func (a *rosAPI) login(s Credentials) error {
	if e := a.write([]string{"/login", "=name=" + s.Username, "=password=" + s.Password}); e != nil {
		return e
	}
	challenge, e := a.loginReply()
	if e != nil || len(challenge) == 0 {
		return e
	}
	// MD5 ini hanya untuk interoperabilitas protokol login RouterOS lama.
	digest := md5.New()
	digest.Write([]byte{0})
	digest.Write([]byte(s.Password))
	digest.Write(challenge)
	if e := a.write([]string{"/login", "=name=" + s.Username, "=response=00" + hex.EncodeToString(digest.Sum(nil))}); e != nil {
		return e
	}
	challenge, e = a.loginReply()
	if e == nil && len(challenge) != 0 {
		return rosError("UNSUPPORTED_AUTH")
	}
	return e
}

// Inspect menjalankan daftar operasi baca tetap melalui API-SSL yang terverifikasi.
func withAPI(ctx context.Context, s Credentials, read func(*rosAPI) (string, *Observation)) (string, *Observation) {
	roots, e := x509.SystemCertPool()
	if e != nil || len(s.CAPEM) > 0 || s.CA != "" {
		roots = x509.NewCertPool()
	}
	if len(s.CAPEM) > 0 {
		if len(s.CAPEM) > 65536 || !roots.AppendCertsFromPEM(s.CAPEM) {
			return "TLS_FAILED", nil
		}
	}
	if s.CA != "" {
		b, e := os.ReadFile(s.CA)
		if e != nil || len(b) > 65536 || !roots.AppendCertsFromPEM(b) {
			return "TLS_FAILED", nil
		}
	}
	server := s.ServerName
	if server == "" {
		server = s.Host
	}
	cfg := &tls.Config{MinVersion: tls.VersionTLS12, RootCAs: roots, ServerName: server}
	d := tls.Dialer{NetDialer: &net.Dialer{Timeout: 5 * time.Second}, Config: cfg}
	bounded, cancel := context.WithTimeout(ctx, 25*time.Second)
	defer cancel()
	c, e := d.DialContext(bounded, "tcp", net.JoinHostPort(s.Host, strconv.Itoa(s.Port)))
	if e != nil {
		var cv *tls.CertificateVerificationError
		if errors.As(e, &cv) {
			return "TLS_FAILED", nil
		}
		return "UNREACHABLE", nil
	}
	defer c.Close()
	deadline, _ := bounded.Deadline()
	c.SetDeadline(deadline)
	stop := context.AfterFunc(bounded, func() { c.Close() })
	defer stop()
	a := rosAPI{conn: c, reader: bufio.NewReader(c)}
	if e = a.login(s); e != nil {
		if e == rosError("UNSUPPORTED_AUTH") {
			return "UNSUPPORTED_AUTH", nil
		}
		return "AUTH_FAILED", nil
	}
	return read(&a)
}

func Inspect(ctx context.Context, s Credentials, discovery bool) (string, *Observation) {
	return withAPI(ctx, s, func(a *rosAPI) (string, *Observation) { return inspectAPI(a, s, discovery) })
}

func inspectAPI(a *rosAPI, s Credentials, discovery bool) (string, *Observation) {
	fail := func(e error) (string, *Observation) {
		var r rosError
		if errors.As(e, &r) {
			return string(r), nil
		}
		return "UNREACHABLE", nil
	}
	identities, e := a.print("/system/identity", []string{"name"})
	if e != nil {
		return fail(e)
	}
	resources, e := a.print("/system/resource", []string{"version", "board-name", "architecture-name", "uptime"})
	if e != nil {
		return fail(e)
	}
	if len(identities) != 1 || len(resources) != 1 {
		return "PARSE_FAILED", nil
	}
	r := resources[0]
	o := &Observation{Identity: identities[0]["name"], Version: r["version"], Model: r["board-name"], Architecture: r["architecture-name"], Uptime: r["uptime"], Client: ClientVersion, Capabilities: map[string]bool{}, Profiles: []map[string]string{}, Secrets: []map[string]string{}, Active: []map[string]string{}}
	if o.Identity == "" || o.Version == "" || o.Model == "" || o.Architecture == "" || o.Uptime == "" {
		return "PARSE_FAILED", nil
	}
	v := strings.Split(strings.Fields(o.Version)[0], ".")
	major, _ := strconv.Atoi(v[0])
	if major != 6 && major != 7 {
		return "UNSUPPORTED_VERSION", o
	}
	if o.Model == "CHR" || strings.HasPrefix(o.Model, "CHR ") {
		licenses, err := a.print("/system/license", []string{"system-id"})
		if err != nil {
			return fail(err)
		}
		if len(licenses) == 1 {
			id := licenses[0]["system-id"]
			valid := len(id) >= 6 && len(id) <= 64
			for _, ch := range id {
				if !(ch >= 'A' && ch <= 'Z' || ch >= 'a' && ch <= 'z' || ch >= '0' && ch <= '9' || strings.ContainsRune("+/=_-", ch)) {
					valid = false
				}
			}
			if valid {
				h := sha256.Sum256([]byte("routeros-chr:" + id))
				o.Fingerprint = hex.EncodeToString(h[:])
			}
		}
	} else {
		boards, err := a.print("/system/routerboard", []string{"serial-number"})
		if err != nil {
			return fail(err)
		}
		if len(boards) == 1 && boards[0]["serial-number"] != "" {
			h := sha256.Sum256([]byte("routeros:" + boards[0]["serial-number"]))
			o.Fingerprint = hex.EncodeToString(h[:])
		}
	}
	// Nomor seri/System ID wajib berasal dari perangkat; nama/alamat bukan identitas.
	if o.Fingerprint == "" {
		return "IDENTITY_UNAVAILABLE", o
	}
	users, e := a.print("/user", []string{"name", "group"}, "?name="+s.Username)
	if e != nil {
		return fail(e)
	}
	if len(users) != 1 || users[0]["name"] != s.Username {
		return "PERMISSION_DENIED", nil
	}
	groups, e := a.print("/user/group", []string{"name", "policy"}, "?name="+users[0]["group"])
	if e != nil {
		return fail(e)
	}
	if len(groups) != 1 || groups[0]["name"] != users[0]["group"] {
		return "PERMISSION_DENIED", nil
	}
	o.Permissions = groups[0]["policy"]
	if len(s.SourceCIDRs) > 0 {
		services, err := a.print("/ip/service", []string{"name", "disabled", "port", "address", "available-from", "certificate", "dynamic"}, "?name=api-ssl")
		if err != nil || !sourceRestricted(services, s.SourceCIDRs, s.ServicePort) {
			return "SOURCE_RESTRICTION_FAILED", nil
		}
		o.SourceRestricted = true
	}
	for _, p := range []struct {
		name   string
		fields []string
		dst    *[]map[string]string
	}{{"profile", []string{".id", "name"}, &o.Profiles}, {"secret", []string{".id", "name", "profile", "service", "disabled"}, &o.Secrets}, {"active", []string{".id", "name", "service", "uptime"}, &o.Active}} {
		query := []string{}
		if p.name == "secret" {
			query = []string{"?service=pppoe", "?service=any", "?#|"}
		}
		if p.name == "active" {
			query = []string{"?service=pppoe"}
		}
		rows, e := a.print("/ppp/"+p.name, p.fields, query...)
		if e != nil {
			return fail(e)
		}
		filtered := []map[string]string{}
		seenNames := map[string]bool{}
		for _, row := range rows {
			if p.name == "secret" && row["service"] != "pppoe" && row["service"] != "any" {
				continue
			}
			if p.name == "active" && row["service"] != "pppoe" {
				continue
			}
			if row["name"] == "" || row[".id"] == "" {
				return "PARSE_FAILED", nil
			}
			if p.name != "active" && seenNames[row["name"]] {
				return "PARSE_FAILED", nil
			}
			seenNames[row["name"]] = true
			if p.name == "secret" {
				switch row["disabled"] {
				case "yes", "true":
					row["disabled"] = "true"
				case "no", "false":
					row["disabled"] = "false"
				default:
					return "PARSE_FAILED", nil
				}
			}
			filtered = append(filtered, row)
		}
		o.Capabilities[p.name] = true
		if discovery {
			*p.dst = filtered
		}
	}
	if len(routerJSON(o)) > 12000 {
		return "RESULT_LIMIT", nil
	}
	return "COMPLETED", o
}
