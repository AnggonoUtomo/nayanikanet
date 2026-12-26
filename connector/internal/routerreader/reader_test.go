package routerreader

import (
	"bytes"
	"context"
	"encoding/json"
	"io"
	"os"
	"path/filepath"
	"strings"
	"testing"
	"time"

	"nayanikanet/local-connector/internal/routeros"
)

// Semua alamat/nama berikut adalah fixture; tes ini tidak menghubungi router.
const fixturePolicy = `{"version":1,"peers":[{"operator_id":"01ARZ3NDEKTSV4RRFFQ69G5FAV","connection_id":"01ARZ3NDEKTSV4RRFFQ69G5FAW","peer_id":"peer-lab","address":"10.231.0.2","port":8729,"server_name":"router-lab.example.invalid","ca_pem":"","fingerprint":""}]}`
const fixtureRequest = `{"version":1,"operator_id":"01ARZ3NDEKTSV4RRFFQ69G5FAV","connection_id":"01ARZ3NDEKTSV4RRFFQ69G5FAW","router_id":"01ARZ3NDEKTSV4RRFFQ69G5FAX","job_id":"01ARZ3NDEKTSV4RRFFQ69G5FAY","peer_id":"peer-lab","router_revision":1,"profile_revision":2,"operation":"PPP_DISCOVER","username":"pembaca-uji","password":"RAHASIA-SINTETIS-021"}`

func TestLaravelLowercaseULIDKeepsExactBinding(t *testing.T) {
	lowerIDs := func(value string) string {
		for _, id := range []string{"01ARZ3NDEKTSV4RRFFQ69G5FAV", "01ARZ3NDEKTSV4RRFFQ69G5FAW", "01ARZ3NDEKTSV4RRFFQ69G5FAX", "01ARZ3NDEKTSV4RRFFQ69G5FAY"} {
			value = strings.ReplaceAll(value, id, strings.ToLower(id))
		}
		return value
	}
	var out bytes.Buffer
	status := run(context.Background(), []string{"--policy", policyFile(t, lowerIDs(fixturePolicy))}, strings.NewReader(lowerIDs(fixtureRequest)), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
		return "COMPLETED", &routeros.Observation{Fingerprint: strings.Repeat("a", 64)}
	})
	var result Result
	if status != 0 || json.Unmarshal(out.Bytes(), &result) != nil || result.OperatorID != strings.ToLower("01ARZ3NDEKTSV4RRFFQ69G5FAV") {
		t.Fatal("ULID Laravel ditolak atau binding identitas diubah")
	}
}

func policyFile(t *testing.T, data string) string {
	t.Helper()
	p := filepath.Join(t.TempDir(), "peer-policy.json")
	if err := os.WriteFile(p, []byte(data), 0600); err != nil {
		t.Fatal(err)
	}
	return p
}

func TestRejectsUntrustedProcessInputBeforeNetwork(t *testing.T) {
	for _, change := range []struct{ name, from, to string }{
		{"operasi-tulis", "PPP_DISCOVER", "PPP_DISABLE"},
		{"operator-lain", "01ARZ3NDEKTSV4RRFFQ69G5FAV", "01ARZ3NDEKTSV4RRFFQ69G5FAZ"},
		{"peer-lain", "peer-lab", "peer-lain"},
		{"profil-lain", "01ARZ3NDEKTSV4RRFFQ69G5FAW", "01ARZ3NDEKTSV4RRFFQ69G5FAZ"},
		{"kolom-host", `"version":1`, `"host":"169.254.169.254","version":1`},
		{"kolom-duplikat", `"version":1`, `"version":1,"version":1`},
		{"kolom-beda-huruf", `"operation":"PPP_DISCOVER"`, `"operation":"ROUTER_INSPECT","Operation":"PPP_DISCOVER"`},
		{"revisi-nol", `"router_revision":1`, `"router_revision":0`},
	} {
		t.Run(change.name, func(t *testing.T) {
			var out bytes.Buffer
			code := run(context.Background(), []string{"--policy", policyFile(t, fixturePolicy)}, strings.NewReader(strings.Replace(fixtureRequest, change.from, change.to, 1)), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
				t.Fatal("Masukan tidak sah mencapai jaringan")
				return "EXECUTION_UNKNOWN", nil
			})
			var result map[string]any
			if code == 0 || json.Unmarshal(out.Bytes(), &result) != nil || result["observation"] != nil || bytes.Contains(out.Bytes(), []byte("RAHASIA-SINTETIS")) {
				t.Fatal("Masukan tidak sah diterima atau keluar tanpa hasil aman")
			}
		})
	}
}

func TestReaderBindsPolicyAndReturnsOnlySafeObservation(t *testing.T) {
	for _, operation := range []string{"ROUTER_INSPECT", "PPP_DISCOVER"} {
		t.Run(operation, func(t *testing.T) {
			var out bytes.Buffer
			calls := 0
			code := run(context.Background(), []string{"--policy", policyFile(t, fixturePolicy)}, strings.NewReader(strings.ReplaceAll(fixtureRequest, "PPP_DISCOVER", operation)), &out, func(_ context.Context, s routeros.Credentials, discovery bool) (string, *routeros.Observation) {
				calls++
				if s.Host != "10.231.0.2" || s.Port != 8729 || s.ServerName != "router-lab.example.invalid" || s.Username != "pembaca-uji" || s.Password != "RAHASIA-SINTETIS-021" || s.CA != "" || discovery != (operation == "PPP_DISCOVER") {
					t.Fatal("Target atau operasi tidak mengikuti kebijakan")
				}
				return "COMPLETED", &routeros.Observation{Identity: "Router sintetis 021", Fingerprint: strings.Repeat("a", 64), Client: routeros.ClientVersion}
			})
			var result Result
			if code != 0 || calls != 1 || json.Unmarshal(out.Bytes(), &result) != nil || result.Code != "COMPLETED" || result.Protocol != "server-read/1" || result.OperatorID != "01ARZ3NDEKTSV4RRFFQ69G5FAV" || result.ConnectionID != "01ARZ3NDEKTSV4RRFFQ69G5FAW" || result.RouterID != "01ARZ3NDEKTSV4RRFFQ69G5FAX" || result.JobID != "01ARZ3NDEKTSV4RRFFQ69G5FAY" || result.ProfileRevision != 2 || result.RouterRevision != 1 || result.Observation == nil {
				t.Fatal("Hasil tidak terikat pada identitas permintaan")
			}
			if _, err := time.Parse(time.RFC3339Nano, result.ObservedAt); err != nil {
				t.Fatal("Waktu hasil tidak sah")
			}
			for _, private := range []string{"RAHASIA-SINTETIS-021", "pembaca-uji", "10.231.0.2", "router-lab.example.invalid", "password", "username", "ca_pem"} {
				if bytes.Contains(out.Bytes(), []byte(private)) {
					t.Fatal("Rahasia atau konfigurasi internal masuk hasil")
				}
			}
		})
	}
}

func TestRejectsUnsafeOrAmbiguousPolicyBeforeNetwork(t *testing.T) {
	for _, tc := range []struct{ name, from, to string }{
		{"metadata", "10.231.0.2", "169.254.169.254"},
		{"publik", "10.231.0.2", "1.1.1.1"},
		{"loopback", "10.231.0.2", "127.0.0.1"},
		{"ipv6", "10.231.0.2", "fd00::2"},
		{"nama-host", "10.231.0.2", "router-lain.example.invalid"},
		{"port-lain", `"port":8729`, `"port":80`},
		{"nama-sertifikat", "router-lab.example.invalid", "https://router.example.invalid"},
		{"sidik-rusak", `"fingerprint":""`, `"fingerprint":"salah"`},
		{"kolom-asing", `"version":1`, `"version":1,"password":"jangan-simpan"`},
	} {
		t.Run(tc.name, func(t *testing.T) {
			var out bytes.Buffer
			status := run(context.Background(), []string{"--policy", policyFile(t, strings.Replace(fixturePolicy, tc.from, tc.to, 1))}, strings.NewReader(fixtureRequest), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
				t.Fatal("Kebijakan tidak sah mencapai jaringan")
				return "EXECUTION_UNKNOWN", nil
			})
			var result Result
			if status != 2 || json.Unmarshal(out.Bytes(), &result) != nil || result.Code != "POLICY_UNAVAILABLE" || result.Observation != nil {
				t.Fatal("Kebijakan tidak aman diterima")
			}
		})
	}
	var p policy
	if err := json.Unmarshal([]byte(fixturePolicy), &p); err != nil {
		t.Fatal(err)
	}
	second := p.Peers[0]
	second.OperatorID = "01ARZ3NDEKTSV4RRFFQ69G5FAZ"
	second.PeerID = "peer-lain"
	p.Peers = append(p.Peers, second)
	encoded, _ := json.Marshal(p)
	if _, err := loadPolicy(policyFile(t, string(encoded))); err == nil {
		t.Fatal("Alamat yang sama dipinjam dua peer/operator")
	}
	p.Peers[1].Address = "10.231.0.3"
	p.Peers[1].PeerID = "peer-lab"
	encoded, _ = json.Marshal(p)
	if _, err := loadPolicy(policyFile(t, string(encoded))); err == nil {
		t.Fatal("Identitas peer yang sama dipinjam dua operator")
	}
}

func TestFingerprintConflictDiscardsObservation(t *testing.T) {
	var out bytes.Buffer
	status := run(context.Background(), []string{"--policy", policyFile(t, strings.Replace(fixturePolicy, `"fingerprint":""`, `"fingerprint":"`+strings.Repeat("b", 64)+`"`, 1))}, strings.NewReader(fixtureRequest), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
		return "COMPLETED", &routeros.Observation{Fingerprint: strings.Repeat("a", 64), Identity: "jangan-terima-data-target-lain"}
	})
	var result Result
	if status != 1 || json.Unmarshal(out.Bytes(), &result) != nil || result.Code != "IDENTITY_CONFLICT" || result.Observation != nil || bytes.Contains(out.Bytes(), []byte("jangan-terima")) {
		t.Fatal("Data router dengan identitas berbeda diterima")
	}
}

func TestMalformedOversizedAndInterruptedInputNeverCallsAdapter(t *testing.T) {
	for _, input := range []string{fixtureRequest + `{}`, strings.Repeat(" ", maxRequestBytes+1), "null", "[]", string([]byte{0xff}), strings.Repeat("[", 15) + "0" + strings.Repeat("]", 15)} {
		var out bytes.Buffer
		status := run(context.Background(), []string{"--policy", policyFile(t, fixturePolicy)}, strings.NewReader(input), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
			t.Fatal("Masukan rusak mencapai adapter")
			return "EXECUTION_UNKNOWN", nil
		})
		if status != 2 || !strings.Contains(out.String(), `"code":"INVALID_REQUEST"`) {
			t.Fatal("Masukan rusak tidak ditolak dengan hasil terstruktur")
		}
	}
	ctx, cancel := context.WithCancel(context.Background())
	cancel()
	var out bytes.Buffer
	if Run(ctx, []string{"--policy", policyFile(t, fixturePolicy)}, strings.NewReader(fixtureRequest), &out) != 2 {
		t.Fatal("Konteks yang dibatalkan tetap dijalankan")
	}
}

func TestUnreachableRemainsUnknownAndProcessDoesNotRetry(t *testing.T) {
	var out bytes.Buffer
	calls := 0
	status := run(context.Background(), []string{"--policy", policyFile(t, fixturePolicy)}, strings.NewReader(fixtureRequest), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
		calls++
		return "UNREACHABLE", nil
	})
	var result Result
	if status != 1 || calls != 1 || json.Unmarshal(out.Bytes(), &result) != nil || result.Code != "UNREACHABLE" || result.Observation != nil {
		t.Fatal("Kegagalan jaringan diulang atau berubah menjadi kondisi pelanggan")
	}
}

func TestProfileInspectionCannotDiscoverCustomerListsWithoutRouterJob(t *testing.T) {
	var data map[string]any
	if err := json.Unmarshal([]byte(fixtureRequest), &data); err != nil {
		t.Fatal(err)
	}
	delete(data, "router_id")
	delete(data, "job_id")
	delete(data, "router_revision")
	for _, operation := range []string{"PPP_DISCOVER", "ROUTER_INSPECT"} {
		data["operation"] = operation
		input, _ := json.Marshal(data)
		var out bytes.Buffer
		calls := 0
		status := run(context.Background(), []string{"--policy", policyFile(t, fixturePolicy)}, bytes.NewReader(input), &out, func(_ context.Context, _ routeros.Credentials, discovery bool) (string, *routeros.Observation) {
			calls++
			if discovery {
				t.Fatal("Verifikasi profil meminta daftar pelanggan")
			}
			return "COMPLETED", &routeros.Observation{Client: routeros.ClientVersion}
		})
		if operation == "PPP_DISCOVER" && (status != 2 || calls != 0) {
			t.Fatal("Penemuan data tanpa tugas router diterima")
		}
		if operation == "ROUTER_INSPECT" && (status != 0 || calls != 1) {
			t.Fatal("Pemeriksaan profil yang sah ditolak")
		}
	}
}

func TestCancelledInputAndMissingPolicyProduceSafeErrors(t *testing.T) {
	ctx, cancel := context.WithTimeout(context.Background(), 30*time.Millisecond)
	defer cancel()
	input, writer := io.Pipe()
	defer input.Close()
	defer writer.Close()
	var out bytes.Buffer
	if Run(ctx, []string{"--policy", policyFile(t, fixturePolicy)}, input, &out) != 2 || !strings.Contains(out.String(), `"observation":null`) {
		t.Fatal("Stdin yang tidak selesai mengabaikan pembatalan")
	}
	for _, args := range [][]string{nil, {"--policy", "relative.json"}, {"--password", "JANGAN-KIRIM"}, {"--policy", filepath.Join(t.TempDir(), "tidak-ada.json")}} {
		out.Reset()
		if Run(context.Background(), args, strings.NewReader(fixtureRequest), &out) != 2 || strings.Contains(out.String(), "JANGAN-KIRIM") {
			t.Fatal("Argumen atau berkas tidak sah tidak ditolak dengan aman")
		}
	}
	out.Reset()
	if Run(context.Background(), []string{"--policy", policyFile(t, `{"version":1,"peers":[]}`)}, strings.NewReader(fixtureRequest), &out) != 2 || !strings.Contains(out.String(), `"code":"TARGET_NOT_ALLOWED"`) {
		t.Fatal("Kebijakan tanpa peer tidak menolak semua tujuan")
	}
}
