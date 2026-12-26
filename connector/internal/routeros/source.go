package routeros

import (
	"net/netip"
	"strconv"
	"strings"
)

func sourceRestricted(rows []map[string]string, expected []string, port int) bool {
	services := make([]map[string]string, 0, len(rows))
	for _, row := range rows {
		switch row["dynamic"] {
		case "true", "yes": // RouterOS 7 juga melaporkan sambungan API aktif.
			continue
		case "", "false", "no":
			services = append(services, row)
		default:
			return false
		}
	}
	if len(services) != 1 || len(expected) == 0 {
		return false
	}
	r := services[0]
	certificate, certificateReported := r["certificate"]
	// Nama sertifikat tidak selalu dikembalikan API akun baca. Inspect sudah
	// memverifikasi sertifikat/CA/nama/waktu melalui TLS sebelum membaca layanan.
	// Nilai eksplisit none tetap ditolak; kolom yang tidak tersedia bukan bukti TLS.
	if r["name"] != "api-ssl" || (r["disabled"] != "false" && r["disabled"] != "no") || r["port"] != strconv.Itoa(port) || (certificateReported && (certificate == "" || certificate == "none")) {
		return false
	}
	value := r["address"]
	if value == "" {
		value = r["available-from"]
	}
	// Bila dua nama kolom tersedia, jangan menerima nilai yang saling bertentangan.
	if r["address"] != "" && r["available-from"] != "" && r["address"] != r["available-from"] {
		return false
	}
	actual := strings.Split(value, ",")
	if len(actual) != len(expected) {
		return false
	}
	set := map[netip.Prefix]bool{}
	for _, v := range expected {
		p, err := netip.ParsePrefix(v)
		if err != nil || p != p.Masked() || set[p] {
			return false
		}
		min := 64
		if p.Addr().Is4() {
			min = 24
		}
		if p.Bits() < min {
			return false
		}
		set[p] = true
	}
	for _, v := range actual {
		p, err := netip.ParsePrefix(strings.TrimSpace(v))
		if err != nil || p != p.Masked() || !set[p] {
			return false
		}
		delete(set, p)
	}
	return len(set) == 0
}
