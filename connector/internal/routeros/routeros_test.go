package routeros

import (
	"bytes"
	"context"
	"crypto/sha256"
	"crypto/tls"
	"encoding/hex"
	"encoding/pem"
	"net"
	"net/http/httptest"
	"os"
	"path/filepath"
	"strings"
	"sync/atomic"
	"testing"
)

// Server ini hanya meniru protokol. Bukan bukti perangkat RouterOS nyata.
func routerFixture(t *testing.T, ros, failure string) Credentials {
	return routerFixtureWrites(t, ros, failure, nil)
}

func routerFixtureWrites(t *testing.T, ros, failure string, writes *atomic.Int32) Credentials {
	t.Helper()
	var disabled atomic.Bool
	var disconnected atomic.Bool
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
				logins := 0
				authenticated := false
				for {
					words, e := api.sentence()
					if e != nil {
						return
					}
					if len(words) == 0 {
						return
					}
					cmd := words[0]
					if cmd != "/login" && !authenticated {
						t.Error("Pembacaan dimulai sebelum autentikasi selesai")
						return
					}
					if !strings.HasPrefix(failure, "writer") && cmd != "/login" && (!strings.HasSuffix(cmd, "/print") || strings.Contains(cmd, "/set")) {
						t.Error("Perintah di luar daftar baca", cmd)
						return
					}
					if failure == "auth" {
						if logins != 0 {
							t.Error("Penolakan akun memicu percobaan login tambahan")
							return
						}
						logins++
						api.write([]string{"!trap", "=message=rahasia-router"})
						api.write([]string{"!done"})
						continue
					}
					switch cmd {
					case "/login":
						logins++
						if strings.HasPrefix(failure, "legacy") && logins == 1 {
							if len(words) != 3 || words[1] != "=name=integration" || !strings.HasPrefix(words[2], "=password=") {
								t.Error("Login modern tidak didahulukan")
								return
							}
							reply := []string{"!done", "=ret=00112233445566778899aabbccddeeff"}
							switch failure {
							case "legacy-empty":
								reply[1] = "=ret="
							case "legacy-short":
								reply[1] = "=ret=001122"
							case "legacy-long":
								reply[1] += "00"
							case "legacy-hex":
								reply[1] = "=ret=" + strings.Repeat("z", 32)
							case "legacy-duplicate":
								reply = append(reply, reply[1])
							case "legacy-extra":
								reply = append(reply, "=password=JANGAN-KIRIM")
							case "legacy-record":
								reply[0] = "!re"
							case "legacy-fatal":
								reply[0] = "!fatal"
							case "legacy-trap":
								api.write([]string{"!trap", "=message=rahasia-router"})
							}
							api.write(reply)
							continue
						}
						if logins > 2 || (strings.HasPrefix(failure, "legacy-") && failure != "legacy-repeat" && failure != "legacy-auth") {
							t.Error("Respons tak sah memicu percobaan login tambahan")
							return
						}
						want := []string{"/login", "=name=integration", "=password=rahasia-uji"}
						if strings.HasPrefix(failure, "legacy") {
							want[2] = "=response=00740dae05cc0bd02df0a4bc5233d6b0cc"
						}
						if strings.Join(words, "\n") != strings.Join(want, "\n") {
							api.write([]string{"!trap", "=message=rahasia-router"})
							api.write([]string{"!done"})
							continue
						}
						if failure == "legacy-repeat" {
							api.write([]string{"!done", "=ret=00112233445566778899aabbccddeeff"})
							continue
						}
						if failure == "legacy-auth" {
							api.write([]string{"!trap", "=message=rahasia-router"})
							api.write([]string{"!done"})
							continue
						}
						if logins != 1 && !strings.HasPrefix(failure, "legacy") {
							t.Error("Login modern berhasil diulang")
							return
						}
						authenticated = true
						api.write([]string{"!done"})
					case "/system/identity/print":
						api.write([]string{"!re", "=name=Lab sintetis"})
						api.write([]string{"!done"})
					case "/system/resource/print":
						model := "RB-Lab"
						if strings.HasPrefix(failure, "chr") {
							model = "CHR innotek GmbH VirtualBox"
						}
						api.write([]string{"!re", "=version=" + ros, "=board-name=" + model, "=architecture-name=x86_64", "=uptime=1d"})
						api.write([]string{"!done"})
					case "/system/license/print":
						id := "LAB/004+CHR6"
						if failure == "chr-missing" {
							id = ""
						}
						if failure == "chr-invalid" {
							id = "tidak sah!"
						}
						if failure == "chr-short" {
							id = "abc"
						}
						api.write([]string{"!re", "=system-id=" + id, "=license-key=JANGAN-KIRIM"})
						if failure == "chr-duplicate" {
							api.write([]string{"!re", "=system-id=" + id})
						}
						api.write([]string{"!done"})
					case "/system/routerboard/print":
						if strings.HasPrefix(failure, "chr") {
							t.Error("CHR tidak boleh menggunakan nomor seri RouterBOARD")
							api.write([]string{"!trap", "=message=tidak tersedia"})
							api.write([]string{"!done"})
							continue
						}
						api.write([]string{"!re", "=serial-number=LAB-SYNTHETIC-019"})
						api.write([]string{"!done"})
					case "/user/print":
						api.write([]string{"!re", "=name=integration", "=group=readonly"})
						api.write([]string{"!done"})
					case "/user/group/print":
						policy := "read,api"
						if strings.HasPrefix(failure, "writer") {
							policy = "read,write,api"
						}
						api.write([]string{"!re", "=name=readonly", "=policy=" + policy})
						api.write([]string{"!done"})
					case "/ppp/profile/print":
						api.write([]string{"!re", "=.id=*1", "=name=paket", "=password=JANGAN-KIRIM"})
						api.write([]string{"!done"})
					case "/ppp/secret/print":
						value := "no"
						if disabled.Load() {
							value = "yes"
						}
						api.write([]string{"!re", "=.id=*2", "=name=pelanggan", "=profile=paket", "=service=pppoe", "=disabled=" + value, "=password=JANGAN-KIRIM"})
						api.write([]string{"!done"})
					case "/ppp/secret/set":
						if !strings.HasPrefix(failure, "writer") || len(words) != 3 || words[1] != "=.id=*2" || (words[2] != "=disabled=yes" && words[2] != "=disabled=no") {
							t.Error("Mutasi akun tidak tepat")
							return
						}
						disabled.Store(words[2] == "=disabled=yes")
						if writes != nil {
							writes.Add(1)
						}
						if failure == "writer-timeout" {
							return
						}
						api.write([]string{"!done"})
					case "/ppp/active/remove":
						if !strings.HasPrefix(failure, "writer") || len(words) != 2 || words[1] != "=.id=*SESSION" || !disabled.Load() {
							t.Error("Mutasi sesi tidak tepat")
							return
						}
						disconnected.Store(true)
						if writes != nil {
							writes.Add(1)
						}
						api.write([]string{"!done"})
					case "/ppp/active/print":
						if strings.HasPrefix(failure, "writer") && !disconnected.Load() {
							api.write([]string{"!re", "=.id=*SESSION", "=name=pelanggan", "=service=pppoe", "=uptime=1m"})
						}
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
	return Credentials{Host: h, Port: port, Username: "integration", Password: "rahasia-uji", CA: caFile}
}

func TestCHRUsesStableSystemIDWithoutInventingSerialNumber(t *testing.T) {
	for _, version := range []string{"6.49.24 (long-term)", "7.25.3"} {
		for _, mode := range []string{"chr", "chr-missing", "chr-duplicate", "chr-invalid", "chr-short"} {
			t.Run(version+"/"+mode, func(t *testing.T) {
				code, o := Inspect(context.Background(), routerFixture(t, version, mode), true)
				if mode == "chr" {
					want := sha256.Sum256([]byte("routeros-chr:LAB/004+CHR6"))
					if code != "COMPLETED" || o == nil || o.Fingerprint != hex.EncodeToString(want[:]) {
						t.Fatalf("Identitas CHR tidak sesuai: %s", code)
					}
					if bytes.Contains(routerJSON(o), []byte("LAB/004+CHR6")) || bytes.Contains(routerJSON(o), []byte("JANGAN-KIRIM")) {
						t.Fatal("Identitas mentah atau rahasia masuk hasil")
					}
				} else if code != "IDENTITY_UNAVAILABLE" || o == nil || o.Fingerprint != "" || len(o.Secrets) != 0 {
					t.Fatalf("Identitas CHR tidak sah diterima: %s", code)
				}
			})
		}
	}
}

func TestRouterAPIReadOnlyStrictMaskingAndVersions(t *testing.T) {
	for _, ros := range []string{"6.43 (stable)", "6.49.18 (long-term)", "7.18.2 (stable)"} {
		t.Run(ros, func(t *testing.T) {
			secret := routerFixture(t, ros, "")
			code, obs := Inspect(context.Background(), secret, true)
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

func TestRouterAPILegacyLoginReadsVersionAndFiltersSecrets(t *testing.T) {
	s := routerFixture(t, "6.42.3 (stable)", "legacy")
	code, obs := Inspect(context.Background(), s, true)
	if code != "COMPLETED" || obs == nil || obs.Version != "6.42.3 (stable)" || len(obs.Secrets) != 1 {
		t.Fatalf("Login lama belum menghasilkan pembacaan aman: %s", code)
	}
	for _, secret := range []string{s.Password, "JANGAN-KIRIM", "00112233445566778899aabbccddeeff", "00740dae05cc0bd02df0a4bc5233d6b0cc"} {
		if bytes.Contains(routerJSON(obs), []byte(secret)) {
			t.Fatal("Rahasia autentikasi masuk pengamatan")
		}
	}
}

func TestRouterAPILegacyRejectsInvalidOrRepeatedChallengesAndDeniedCredentials(t *testing.T) {
	for _, tc := range []struct{ mode, want string }{
		{"legacy-empty", "UNSUPPORTED_AUTH"}, {"legacy-short", "UNSUPPORTED_AUTH"},
		{"legacy-long", "UNSUPPORTED_AUTH"}, {"legacy-hex", "UNSUPPORTED_AUTH"},
		{"legacy-duplicate", "UNSUPPORTED_AUTH"}, {"legacy-extra", "UNSUPPORTED_AUTH"},
		{"legacy-record", "AUTH_FAILED"}, {"legacy-fatal", "AUTH_FAILED"},
		{"legacy-trap", "AUTH_FAILED"}, {"legacy-repeat", "UNSUPPORTED_AUTH"},
		{"legacy-auth", "AUTH_FAILED"},
	} {
		t.Run(tc.mode, func(t *testing.T) {
			s := routerFixture(t, "6.42.3", tc.mode)
			code, obs := Inspect(context.Background(), s, true)
			if code != tc.want || obs != nil {
				t.Fatalf("Autentikasi harus berhenti tanpa pengamatan: %s", code)
			}
		})
	}
	s := routerFixture(t, "6.42.3", "legacy")
	s.Password = "kata-sandi-salah"
	if code, obs := Inspect(context.Background(), s, true); code != "AUTH_FAILED" || obs != nil {
		t.Fatal("Kata sandi salah pada login lama diterima")
	}
}

func TestRouterAPILegacyRequiresTrustedTLSAndRejectsRouterOS5(t *testing.T) {
	for _, mode := range []string{"ca", "name"} {
		t.Run(mode, func(t *testing.T) {
			s := routerFixture(t, "6.42.3", "legacy")
			if mode == "ca" {
				s.CA = ""
			} else {
				s.ServerName = "nama-sertifikat-salah.invalid"
			}
			if code, obs := Inspect(context.Background(), s, true); code != "TLS_FAILED" || obs != nil {
				t.Fatal("Login lama melewati verifikasi TLS")
			}
		})
	}
	s := routerFixture(t, "5.26", "legacy")
	if code, obs := Inspect(context.Background(), s, false); code != "UNSUPPORTED_VERSION" || obs == nil {
		t.Fatal("Login lama memperluas cakupan ke RouterOS 5")
	}
}
func TestRouterAPITLSAuthenticationAndUnsupportedNeverBecomeOffline(t *testing.T) {
	s := routerFixture(t, "7.18.2", "")
	s.CA = ""
	code, obs := Inspect(context.Background(), s, false)
	if code != "TLS_FAILED" || obs != nil {
		t.Fatal("TLS tidak terpercaya diterima")
	}
	s = routerFixture(t, "7.18.2", "auth")
	code, obs = Inspect(context.Background(), s, false)
	if code != "AUTH_FAILED" || obs != nil {
		t.Fatal("Autentikasi salah diterima")
	}
	s = routerFixture(t, "5.26", "")
	code, obs = Inspect(context.Background(), s, false)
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

func TestInlineCAUsesSameVerifiedReadAdapter(t *testing.T) {
	s := routerFixture(t, "7.25.3", "")
	var err error
	s.CAPEM, err = os.ReadFile(s.CA)
	if err != nil {
		t.Fatal(err)
	}
	s.CA = ""
	if code, observation := Inspect(context.Background(), s, true); code != "COMPLETED" || observation == nil {
		t.Fatal("CA dari memori belum dapat dipakai untuk pembacaan terverifikasi")
	}
	s.ServerName = "target-lain.example.invalid"
	if code, observation := Inspect(context.Background(), s, false); code != "TLS_FAILED" || observation != nil {
		t.Fatal("CA dari memori melewati pemeriksaan nama server")
	}
	s.CAPEM = []byte("bukan sertifikat")
	if code, observation := Inspect(context.Background(), s, false); code != "TLS_FAILED" || observation != nil {
		t.Fatal("CA tidak sah diterima")
	}
}
