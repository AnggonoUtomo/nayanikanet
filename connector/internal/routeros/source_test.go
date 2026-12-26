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

func TestLiveRouterOSServiceACLCanOmitCertificateProperty(t *testing.T) {
	// Respons aktual akun read,api pada CHR6; TLS sudah diverifikasi Inspect.
	row := map[string]string{"address": "10.203.24.1/32", "disabled": "false", "name": "api-ssl", "port": "8729"}
	if !sourceRestricted([]map[string]string{row}, []string{"10.203.24.1/32"}, 8729) {
		t.Fatal("Daftar sumber tepat dari RouterOS nyata ditolak saat nama sertifikat tidak dikembalikan API")
	}
	row["certificate"] = "none"
	if sourceRestricted([]map[string]string{row}, []string{"10.203.24.1/32"}, 8729) {
		t.Fatal("Nilai eksplisit certificate=none tetap harus ditolak")
	}
	row["certificate"] = ""
	if sourceRestricted([]map[string]string{row}, []string{"10.203.24.1/32"}, 8729) {
		t.Fatal("Nilai sertifikat kosong yang dikirim eksplisit harus ditolak")
	}
}

func TestRouterOS7DynamicSessionsAreNotServiceDefinitions(t *testing.T) {
	service := map[string]string{"available-from": "10.203.24.1/32", "certificate": "lab004-router", "disabled": "false", "dynamic": "false", "name": "api-ssl", "port": "8729"}
	session := map[string]string{"disabled": "false", "dynamic": "true", "name": "api-ssl", "port": "8729"}
	want := []string{"10.203.24.1/32"}
	if !sourceRestricted([]map[string]string{service, session}, want, 8729) {
		t.Fatal("Sesi API dinamis RouterOS 7 dianggap definisi layanan ganda")
	}
	if sourceRestricted([]map[string]string{service, service}, want, 8729) || sourceRestricted([]map[string]string{session}, want, 8729) {
		t.Fatal("Definisi layanan ganda atau tanpa definisi statis diterima")
	}
	session["dynamic"] = "UNKNOWN"
	if sourceRestricted([]map[string]string{service, session}, want, 8729) {
		t.Fatal("Penanda dinamis yang tidak dikenal diterima")
	}
}
