package routerreader

import (
	"bytes"
	"context"
	"encoding/json"
	"net/netip"
	"strings"
	"testing"

	"nayanikanet/local-connector/internal/routeros"
)

func TestDirectPublicAddressBoundary(t *testing.T) {
	for _, value := range []string{"127.0.0.1", "10.0.0.1", "100.64.0.1", "169.254.169.254", "168.63.129.16", "192.0.0.8", "192.0.2.1", "192.168.1.1", "198.18.0.1", "198.51.100.1", "203.0.113.1", "224.0.0.1", "240.0.0.1", "::1", "::ffff:1.1.1.1", "fc00::1", "fe80::1", "2001:db8::1", "2001::1", "2002::1", "3fff::1", "3ffe::1", "2e00::1"} {
		if publicAddress(netip.MustParseAddr(value)) {
			t.Errorf("Alamat khusus diterima: %s", value)
		}
	}
	for _, value := range []string{"1.1.1.1", "8.8.8.8", "2606:4700:4700::1111", "2001:4860:4860::8888"} {
		if !publicAddress(netip.MustParseAddr(value)) {
			t.Errorf("Alamat publik ditolak: %s", value)
		}
	}
}

func TestDirectReaderUsesPinnedIPAndRequiresSourceProof(t *testing.T) {
	var p policy
	if json.Unmarshal([]byte(fixturePolicy), &p) != nil {
		t.Fatal("Fixture rusak")
	}
	p.Peers[0].Transport = "direct_api_ssl"
	p.Peers[0].Host = "1.1.1.1"
	p.Peers[0].Address = "1.1.1.1"
	p.Peers[0].Fingerprint = strings.Repeat("a", 64)
	p.Peers[0].SourceCIDRs = []string{"8.8.8.8/32"}
	p.Peers[0].ServicePort = 8729
	data, _ := json.Marshal(p)
	input := strings.Replace(fixtureRequest, `"version":1`, `"version":1,"transport":"direct_api_ssl"`, 1)
	for _, proof := range []bool{false, true} {
		var out bytes.Buffer
		status := run(context.Background(), []string{"--policy", policyFile(t, string(data))}, strings.NewReader(input), &out, func(_ context.Context, c routeros.Credentials, _ bool) (string, *routeros.Observation) {
			if c.Host != "1.1.1.1" || c.ServerName != "router-lab.example.invalid" || c.ServicePort != 8729 || len(c.SourceCIDRs) != 1 {
				t.Fatal("Target/ACL tidak terikat")
			}
			return "COMPLETED", &routeros.Observation{Fingerprint: strings.Repeat("a", 64), SourceRestricted: proof}
		})
		var result Result
		if json.Unmarshal(out.Bytes(), &result) != nil || (status == 0) != proof || result.SourceRestricted != proof {
			t.Fatal("Bukti sumber tidak diwajibkan")
		}
		if !proof && result.Observation != nil {
			t.Fatal("Data diterima tanpa pembatasan sumber")
		}
	}
	// Permintaan tunnel tidak dapat meminjam target publik.
	var out bytes.Buffer
	if run(context.Background(), []string{"--policy", policyFile(t, string(data))}, strings.NewReader(fixtureRequest), &out, func(context.Context, routeros.Credentials, bool) (string, *routeros.Observation) {
		t.Fatal("Transport salah mencapai jaringan")
		return "", nil
	}) != 2 {
		t.Fatal("Transport tidak diikat")
	}
}

// Lookup disuntikkan; tes tidak melakukan DNS atau menyambung ke alamat publik.
func TestDirectDNSMustMatchPinnedPublicAddress(t *testing.T) {
	for _, tc := range []struct {
		name    string
		answers []string
		want    bool
	}{
		{"tepat", []string{"1.1.1.1"}, true}, {"ganda-sama", []string{"1.1.1.1", "1.1.1.1"}, true},
		{"kosong", nil, false}, {"berubah", []string{"8.8.8.8"}, false},
		{"campuran-privat", []string{"1.1.1.1", "10.0.0.1"}, false},
		{"campuran-publik", []string{"1.1.1.1", "8.8.8.8"}, false},
	} {
		t.Run(tc.name, func(t *testing.T) {
			lookup := func(context.Context, string) ([]netip.Addr, error) {
				var result []netip.Addr
				for _, a := range tc.answers {
					result = append(result, netip.MustParseAddr(a))
				}
				return result, nil
			}
			address, err := directAddress(context.Background(), "router.example.com", "1.1.1.1", lookup)
			if (err == nil) != tc.want || (tc.want && address != "1.1.1.1") {
				t.Fatal("DNS tidak mengikuti batas tujuan yang disetujui")
			}
		})
	}
}

func TestDirectPolicyAllowsDistinctNATPortsButNeverDuplicateEndpoint(t *testing.T) {
	var p policy
	if json.Unmarshal([]byte(fixturePolicy), &p) != nil {
		t.Fatal("Fixture rusak")
	}
	p.Peers[0].Transport = "direct_api_ssl"
	p.Peers[0].Host, p.Peers[0].Address = "1.1.1.1", "1.1.1.1"
	p.Peers[0].Fingerprint = strings.Repeat("a", 64)
	p.Peers[0].SourceCIDRs, p.Peers[0].ServicePort = []string{"8.8.8.8/32"}, 8729
	other := p.Peers[0]
	other.ConnectionID = "01ARZ3NDEKTSV4RRFFQ69G5FAX"
	other.PeerID = "nat-second"
	other.Port = 18729
	other.Fingerprint = strings.Repeat("b", 64)
	p.Peers = append(p.Peers, other)
	data, _ := json.Marshal(p)
	if _, err := loadPolicy(policyFile(t, string(data))); err != nil {
		t.Fatal("Dua port publik berbeda ditolak")
	}
	p.Peers[1].Port = 8729
	data, _ = json.Marshal(p)
	if _, err := loadPolicy(policyFile(t, string(data))); err == nil {
		t.Fatal("Endpoint sama dipinjam target lain")
	}
	for _, sources := range [][]string{nil, {"0.0.0.0/0"}, {"10.0.0.1/32"}, {"8.8.8.0/23"}, {"8.8.8.1/24"}, {"8.8.8.8/32", "8.8.8.8/32"}} {
		if validSources(sources) {
			t.Fatal("Daftar sumber lebar, privat atau ambigu diterima")
		}
	}
}
