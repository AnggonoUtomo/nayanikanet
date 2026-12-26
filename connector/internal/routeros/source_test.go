package routeros

import "testing"

func TestDirectSourceRestrictionRequiresExactNarrowServiceACL(t *testing.T) {
	want := []string{"1.1.1.1/32", "8.8.8.8/32"}
	base := map[string]string{"name": "api-ssl", "disabled": "false", "port": "8729", "certificate": "lab-api", "address": "8.8.8.8/32,1.1.1.1/32"}
	if !sourceRestricted([]map[string]string{base}, want, 8729) {
		t.Fatal("Daftar sumber tepat ditolak")
	}
	for _, tc := range []struct{ key, value string }{{"address", ""}, {"address", "0.0.0.0/0"}, {"address", "1.1.1.1/32"}, {"address", "1.1.1.0/24,8.8.8.8/32"}, {"certificate", "none"}, {"disabled", "true"}, {"port", "8728"}} {
		row := map[string]string{}
		for k, v := range base {
			row[k] = v
		}
		row[tc.key] = tc.value
		if sourceRestricted([]map[string]string{row}, want, 8729) {
			t.Errorf("Pembatasan tidak sah diterima: %s", tc.key)
		}
	}
	v7 := map[string]string{"name": "api-ssl", "disabled": "no", "port": "8729", "certificate": "lab-api", "available-from": "1.1.1.1/32,8.8.8.8/32"}
	if !sourceRestricted([]map[string]string{v7}, want, 8729) {
		t.Fatal("Kolom RouterOS 7 ditolak")
	}
	if sourceRestricted([]map[string]string{base, v7}, want, 8729) || sourceRestricted(nil, want, 8729) {
		t.Fatal("Layanan ambigu diterima")
	}
}
