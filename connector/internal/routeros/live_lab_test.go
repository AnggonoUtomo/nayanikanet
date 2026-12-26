package routeros

import (
	"context"
	"crypto/tls"
	"crypto/x509"
	"encoding/json"
	"net"
	"os"
	"reflect"
	"strings"
	"testing"
	"time"
)

func logLiveServiceShape(t *testing.T, credentials Credentials) {
	roots := x509.NewCertPool()
	roots.AppendCertsFromPEM(credentials.CAPEM)
	connection, err := tls.DialWithDialer(&net.Dialer{Timeout: 5 * time.Second}, "tcp", net.JoinHostPort(credentials.Host, "8729"), &tls.Config{MinVersion: tls.VersionTLS12, RootCAs: roots, ServerName: credentials.ServerName})
	if err != nil {
		return
	}
	defer connection.Close()
	connection.SetDeadline(time.Now().Add(25 * time.Second))
	api := rosAPI{conn: connection}
	if api.login(credentials) == nil {
		rows, _ := api.print("/ip/service", []string{"name", "disabled", "port", "address", "available-from", "certificate", "dynamic"}, "?name=api-ssl")
		encoded, _ := json.Marshal(rows)
		t.Log("LAB_SOURCE " + string(encoded))
	}
}

// Uji ini hanya diaktifkan secara eksplisit pada dua CHR salinan LAB-004.
// Tidak ada perintah tulis, target bebas, atau pengeluaran kredensial.
func TestLiveLabCompatibility(t *testing.T) {
	path := os.Getenv("NUSANET_LAB_COMPATIBILITY_FILE")
	if path == "" {
		t.Skip("Memerlukan dua CHR LAB-004 hidup dan konfigurasi privat.")
	}
	data, err := os.ReadFile(path)
	if err != nil || len(data) > 32768 {
		t.Fatal("Konfigurasi privat lab tidak tersedia atau melampaui batas.")
	}
	var config struct {
		CA      string `json:"ca"`
		Targets []struct {
			Host        string `json:"host"`
			ServerName  string `json:"server_name"`
			Password    string `json:"password"`
			Fingerprint string `json:"fingerprint"`
		} `json:"targets"`
	}
	decoder := json.NewDecoder(strings.NewReader(string(data)))
	decoder.DisallowUnknownFields()
	if decoder.Decode(&config) != nil || len(config.Targets) != 2 || config.CA == "" {
		t.Fatal("Bentuk konfigurasi lab tidak sah.")
	}
	for i, target := range config.Targets {
		number := string(rune('6' + i))
		if target.Host != "10.203.24."+number || target.ServerName != "lab004-router"+number+".test" || len(target.Fingerprint) != 64 || target.Password == "" {
			t.Fatal("Target harus tepat dua CHR LAB-004 yang disetujui.")
		}
		t.Run("ROS"+number, func(t *testing.T) {
			credentials := Credentials{Host: target.Host, Port: 8729, ServerName: target.ServerName, CAPEM: []byte(config.CA), Username: "lab004-read", Password: target.Password}
			code, before := Inspect(context.Background(), credentials, true)
			if before != nil {
				t.Logf("LAB_BASE version=%s model=%s fingerprint_match=%t secrets=%d sessions=%d", before.Version, before.Model, before.Fingerprint == target.Fingerprint, len(before.Secrets), len(before.Active))
			}
			if code != "COMPLETED" || before == nil || before.Fingerprint != target.Fingerprint || (before.Model != "CHR" && !strings.HasPrefix(before.Model, "CHR ")) || !strings.HasPrefix(before.Version, number+".") || len(before.Secrets) != 1 || len(before.Active) != 1 {
				t.Fatalf("Pembacaan dasar CHR tidak sesuai: %s", code)
			}
			credentials.SourceCIDRs = []string{"10.203.24.1/32"}
			credentials.ServicePort = 8729
			code, after := Inspect(context.Background(), credentials, true)
			if code == "SOURCE_RESTRICTION_FAILED" {
				logLiveServiceShape(t, credentials)
			}
			if code != "COMPLETED" || after == nil || !after.SourceRestricted || after.Fingerprint != before.Fingerprint || after.Version != before.Version || !reflect.DeepEqual(before.Secrets, after.Secrets) || !reflect.DeepEqual(before.Profiles, after.Profiles) || len(after.Active) != len(before.Active) {
				t.Fatalf("Cabang pemeriksaan sumber tidak setara: %s", code)
			}
			for _, permission := range strings.Split(after.Permissions, ",") {
				if permission == "write" || permission == "policy" || permission == "sensitive" {
					t.Fatal("Akun lab memiliki hak di luar akun baca.")
				}
			}
			wrongSource := credentials
			wrongSource.SourceCIDRs = []string{"10.203.24.2/32"}
			code, observation := Inspect(context.Background(), wrongSource, true)
			if code != "SOURCE_RESTRICTION_FAILED" || observation != nil {
				t.Fatalf("Sumber tidak cocok harus ditolak: %s", code)
			}
			wrongName := credentials
			wrongName.ServerName = "different.lab004.test"
			code, observation = Inspect(context.Background(), wrongName, true)
			if code != "TLS_FAILED" || observation != nil {
				t.Fatalf("Nama TLS salah harus ditolak: %s", code)
			}
			wrongCA := credentials
			wrongCA.CAPEM = []byte("BUKAN-SERTIFIKAT")
			code, observation = Inspect(context.Background(), wrongCA, true)
			if code != "TLS_FAILED" || observation != nil {
				t.Fatalf("CA tidak sah harus ditolak: %s", code)
			}
			summary, _ := json.Marshal(map[string]any{"router": number, "version": after.Version, "model": after.Model, "client": after.Client, "secrets": len(after.Secrets), "active": len(after.Active), "same_data": true, "source_restricted": true, "wrong_source_rejected": true, "wrong_tls_name_rejected": true, "invalid_ca_rejected": true, "read_only": true, "public_endpoint_verified": false})
			t.Log("LAB_COMPAT_RESULT " + string(summary))
		})
	}
}
