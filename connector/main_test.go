package main

import (
	"bytes"
	"crypto/ed25519"
	"crypto/x509"
	"encoding/base64"
	"encoding/json"
	"encoding/pem"
	"io"
	"net/http"
	"net/http/httptest"
	"os"
	"path/filepath"
	"runtime"
	"strings"
	"testing"
)

func TestEnrollmentIdentityAndPrivateStorage(t *testing.T) {
	token := "nnp_" + strings.Repeat("a", 64)
	credential := "nnc_" + strings.Repeat("b", 64)
	var called int
	ts := httptest.NewTLSServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		var req request
		if json.NewDecoder(r.Body).Decode(&req) != nil {
			t.Error("JSON tidak sah")
			w.WriteHeader(400)
			return
		}
		op := "pair"
		secret := token
		pub, _ := base64.StdEncoding.DecodeString(req.PublicKey)
		if strings.HasSuffix(r.URL.Path, "identity") || strings.HasSuffix(r.URL.Path, "heartbeat") {
			op = "identity"
			if strings.HasSuffix(r.URL.Path, "heartbeat") {
				op = "heartbeat"
				if req.Health != "READY" {
					t.Error("Kondisi minimum hilang")
				}
			}
			secret = credential
			s, e := load(testDir016)
			if e != nil {
				t.Error(e)
				return
			}
			pub = ed25519.PrivateKey(s.PrivateKey).Public().(ed25519.PublicKey)
			if r.Header.Get("Authorization") != "Bearer "+credential {
				t.Error("kredensial hilang")
			}
		}
		sig, _ := base64.StdEncoding.DecodeString(req.Signature)
		if !ed25519.Verify(pub, []byte(message(op, req, secret)), sig) {
			t.Error("tanda tangan tidak cocok")
		}
		called++
		w.Header().Set("Content-Type", "application/json")
		if op == "pair" {
			w.WriteHeader(201)
		}
		res := response{Connector: "01ma2j3qgj66afgwdwshpzcy2p", Operator: req.Operator, Profile: req.Profile, Installation: req.Installation, Credential: credential, Fingerprint: digest(pub), Protocol: 1, Version: version, State: "PAIRED_NO_HEARTBEAT"}
		if op == "heartbeat" {
			res.State = "ONLINE"
			res.Compatible = true
			res.MinimumVersion = "0.2.0"
			res.SupportedProtocol = 1
			res.RouterState = "UNKNOWN"
			res.Interval = 30
		}
		json.NewEncoder(w).Encode(res)
	}))
	defer ts.Close()
	dir := filepath.Join(t.TempDir(), "identity")
	testDir016 = dir
	ca := filepath.Join(t.TempDir(), "ca.pem")
	if os.WriteFile(ca, pem.EncodeToMemory(&pem.Block{Type: "CERTIFICATE", Bytes: ts.Certificate().Raw}), 0600) != nil {
		t.Fatal("CA tidak tersimpan")
	}
	var out bytes.Buffer
	common := []string{"--state-dir", dir}
	if e := run(append([]string{"init", "--cloud", ts.URL, "--ca", ca, "--operator", "01ma2j3qgj66afgwdwshpzcy2p", "--profile", "01ma2hrqyv0gx2kbqtnp05xhyp"}, common...), strings.NewReader(""), &out); e != nil {
		t.Fatal(e)
	}
	if e := run(append([]string{"pair"}, common...), strings.NewReader(token+"\n"), &out); e != nil {
		t.Fatal(e)
	}
	if e := run(append([]string{"identity"}, common...), strings.NewReader(""), &out); e != nil {
		t.Fatal(e)
	}
	if e := run(append([]string{"heartbeat"}, common...), strings.NewReader(""), &out); e != nil {
		t.Fatal(e)
	}
	if called != 3 {
		t.Fatal("jumlah permintaan tidak cocok")
	}
	if strings.Contains(out.String(), token) || strings.Contains(out.String(), credential) {
		t.Fatal("keluaran mengandung rahasia")
	}
	if e := run(append([]string{"pair"}, common...), strings.NewReader(token), &out); e == nil {
		t.Fatal("pemasangan ganda diterima")
	}
	if e := save(dir, state{}, true); e == nil {
		t.Fatal("identitas ditimpa")
	}
	raw, _ := os.ReadFile(statePath(dir))
	if runtime.GOOS == "windows" && bytes.Contains(raw, []byte(credential)) {
		t.Fatal("DPAPI tidak melindungi kredensial")
	}
}

var testDir016 string

func TestTLSAndErrorBoundaries(t *testing.T) {
	for _, raw := range []string{"http://localhost", "https://user:password@cloud.example", "https://cloud.example/path", "https://cloud.example?token=secret"} {
		if cloudURL(raw) == nil {
			t.Fatal("URL tidak aman diterima")
		}
	}
	ts := httptest.NewTLSServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.WriteHeader(401)
		io.WriteString(w, "respons berisi rahasia yang tidak boleh dicetak")
	}))
	defer ts.Close()
	s := state{Cloud: ts.URL}
	c, e := client("")
	if e != nil {
		t.Fatal(e)
	}
	if _, e = send(c, s, "pair", request{}); e == nil {
		t.Fatal("sertifikat tidak tepercaya diterima")
	}
	if _, e = send(ts.Client(), s, "pair", request{}); e == nil || strings.Contains(e.Error(), "respons berisi") {
		t.Fatal("respons mentah bocor")
	}
	roots := x509.NewCertPool()
	roots.AddCert(ts.Certificate())
	_ = roots
	redirect := httptest.NewTLSServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) { http.Redirect(w, r, ts.URL, 307) }))
	defer redirect.Close()
	rc, _ := client("")
	rc.Transport.(*http.Transport).TLSClientConfig.RootCAs.AddCert(redirect.Certificate())
	if _, e = send(rc, state{Cloud: redirect.URL}, "pair", request{}); e == nil {
		t.Fatal("pengalihan diterima")
	}
}
