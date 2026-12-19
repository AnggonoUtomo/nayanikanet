package main

import (
	"bytes"
	"context"
	"crypto/tls"
	"encoding/pem"
	"net"
	"net/http/httptest"
	"os"
	"path/filepath"
	"strings"
	"testing"
)

// Server ini hanya meniru protokol. Bukan bukti perangkat RouterOS nyata.
func routerFixture(t *testing.T, ros, failure string) routerSecret {
	t.Helper()
	certServer := httptest.NewTLSServer(nil)
	cfg := certServer.TLS.Clone()
	ca := pem.EncodeToMemory(&pem.Block{Type: "CERTIFICATE", Bytes: certServer.Certificate().Raw})
	certServer.Close()
	listener, e := tls.Listen("tcp", "127.0.0.1:0", cfg)
	if e != nil {
		t.Fatal(e)
	}
	t.Cleanup(func() { listener.Close() })
	caFile := filepath.Join(t.TempDir(), "ca.pem")
	os.WriteFile(caFile, ca, 0600)
	go func() {
		for {
			c, e := listener.Accept()
			if e != nil {
				return
			}
			go func(c net.Conn) {
				defer c.Close()
				api := rosAPI{conn: c}
				for {
					words, e := api.sentence()
					if e != nil {
						return
					}
					if len(words) == 0 {
						return
					}
					cmd := words[0]
					if cmd != "/login" && (!strings.HasSuffix(cmd, "/print") || strings.Contains(cmd, "/set")) {
						t.Error("Perintah di luar daftar baca", cmd)
						return
					}
					if failure == "auth" {
						api.write([]string{"!trap", "=message=rahasia-router"})
						api.write([]string{"!done"})
						continue
					}
					switch cmd {
					case "/login":
						api.write([]string{"!done"})
					case "/system/identity/print":
						api.write([]string{"!re", "=name=Lab sintetis"})
						api.write([]string{"!done"})
					case "/system/resource/print":
						api.write([]string{"!re", "=version=" + ros, "=board-name=CHR", "=architecture-name=x86_64", "=uptime=1d"})
						api.write([]string{"!done"})
					case "/system/routerboard/print":
						api.write([]string{"!re", "=serial-number=LAB-SYNTHETIC-019"})
						api.write([]string{"!done"})
					case "/user/print":
						api.write([]string{"!re", "=name=integration", "=group=readonly"})
						api.write([]string{"!done"})
					case "/user/group/print":
						api.write([]string{"!re", "=name=readonly", "=policy=read,api"})
						api.write([]string{"!done"})
					case "/ppp/profile/print":
						api.write([]string{"!re", "=.id=*1", "=name=paket", "=password=JANGAN-KIRIM"})
						api.write([]string{"!done"})
					case "/ppp/secret/print":
						api.write([]string{"!re", "=.id=*2", "=name=pelanggan", "=profile=paket", "=service=pppoe", "=disabled=no", "=password=JANGAN-KIRIM"})
						api.write([]string{"!done"})
					case "/ppp/active/print":
						api.write([]string{"!empty"})
						api.write([]string{"!done"})
					default:
						api.write([]string{"!trap", "=message=ditolak"})
						api.write([]string{"!done"})
					}
				}
			}(c)
		}
	}()
	h, p, _ := net.SplitHostPort(listener.Addr().String())
	var port int
	for _, v := range p {
		port = port*10 + int(v-'0')
	}
	return routerSecret{Host: h, Port: port, Username: "integration", Password: "rahasia-uji", CA: caFile}
}

func TestRouterAPIReadOnlyStrictMaskingAndVersions(t *testing.T) {
	for _, ros := range []string{"6.49.18 (long-term)", "7.18.2 (stable)"} {
		t.Run(ros, func(t *testing.T) {
			secret := routerFixture(t, ros, "")
			code, obs := inspectRouter(context.Background(), secret, true)
			if code != "COMPLETED" || obs == nil || obs.Version != ros || len(obs.Secrets) != 1 || obs.Secrets[0]["disabled"] != "false" {
				t.Fatalf("Pengamatan salah: %s", code)
			}
			b := routerJSON(obs)
			if bytes.Contains(b, []byte("JANGAN-KIRIM")) || bytes.Contains(b, []byte("rahasia-uji")) || bytes.Contains(b, []byte("password")) {
				t.Fatal("Rahasia bocor")
			}
		})
	}
}
func TestRouterAPITLSAuthenticationAndUnsupportedNeverBecomeOffline(t *testing.T) {
	s := routerFixture(t, "7.18.2", "")
	s.CA = ""
	code, obs := inspectRouter(context.Background(), s, false)
	if code != "TLS_FAILED" || obs != nil {
		t.Fatal("TLS tidak terpercaya diterima")
	}
	s = routerFixture(t, "7.18.2", "auth")
	code, obs = inspectRouter(context.Background(), s, false)
	if code != "AUTH_FAILED" || obs != nil {
		t.Fatal("Autentikasi salah diterima")
	}
	s = routerFixture(t, "5.26", "")
	code, obs = inspectRouter(context.Background(), s, false)
	if code != "UNSUPPORTED_VERSION" || obs == nil {
		t.Fatal("Versi asing diterima")
	}
}
func TestRouterWordBoundsAndMalformedReply(t *testing.T) {
	for _, data := range [][]byte{{0xf8}, {0xf0, 0, 16, 0, 0}, {0x81}} {
		api := rosAPI{reader: bytes.NewReader(data)}
		if _, e := api.word(); e == nil {
			t.Fatal("Panjang rusak diterima")
		}
	}
}
