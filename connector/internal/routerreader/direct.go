package routerreader

import (
	"context"
	"errors"
	"net/netip"
	"strings"
)

// Kebijakan sengaja lebih sempit daripada sekadar IsGlobalUnicast.
// Rentang khusus IANA, dokumentasi, transisi dan yang belum dialokasikan ditolak.
func publicAddress(ip netip.Addr) bool {
	if !ip.IsValid() || ip.Is4In6() || ip.Zone() != "" || !ip.IsGlobalUnicast() {
		return false
	}
	denied := []string{"0.0.0.0/8", "10.0.0.0/8", "100.64.0.0/10", "127.0.0.0/8", "168.63.129.16/32", "169.254.0.0/16", "172.16.0.0/12", "192.0.0.0/24", "192.0.2.0/24", "192.88.99.0/24", "192.168.0.0/16", "198.18.0.0/15", "198.51.100.0/24", "203.0.113.0/24", "224.0.0.0/4", "240.0.0.0/4", "2001::/23", "2001:db8::/32", "2002::/16", "3ffe::/16", "3fff::/20"}
	for _, prefix := range denied {
		if netip.MustParsePrefix(prefix).Contains(ip) {
			return false
		}
	}
	if ip.Is4() {
		return true
	}
	// Alokasi unicast global IANA yang didukung; penambahan perlu tinjauan kebijakan.
	for _, prefix := range []string{"2001::/16", "2003::/18", "2400::/12", "2600::/12", "2800::/12", "2a00::/12", "2c00::/12"} {
		if netip.MustParsePrefix(prefix).Contains(ip) {
			return true
		}
	}
	return false
}

type addressLookup func(context.Context, string) ([]netip.Addr, error)

func directAddress(ctx context.Context, host, pinned string, lookup addressLookup) (string, error) {
	ip, err := netip.ParseAddr(pinned)
	invalid := errors.New("Tujuan langsung tidak sesuai kebijakan publik")
	if err != nil || !publicAddress(ip) || ip.String() != pinned {
		return "", invalid
	}
	if literal, err := netip.ParseAddr(host); err == nil {
		if literal != ip {
			return "", invalid
		}
		return pinned, nil
	}
	if !validName(host) || !strings.Contains(host, ".") {
		return "", invalid
	}
	answers, err := lookup(ctx, host)
	if err != nil || len(answers) == 0 || len(answers) > 64 {
		return "", invalid
	}
	for _, answer := range answers {
		if !publicAddress(answer) || answer != ip {
			return "", invalid
		}
	}
	// Pemanggil meneruskan IP literal ini ke DialContext, sehingga tidak ada DNS kedua.
	return pinned, nil
}

func validSources(sources []string) bool {
	if len(sources) == 0 || len(sources) > 16 {
		return false
	}
	seen := map[string]bool{}
	for _, source := range sources {
		p, err := netip.ParsePrefix(source)
		if err != nil || !publicAddress(p.Addr()) || p != p.Masked() || seen[source] || p.String() != source {
			return false
		}
		minimum := 64
		if p.Addr().Is4() {
			minimum = 24
		}
		if p.Bits() < minimum {
			return false
		}
		seen[source] = true
	}
	return true
}
