package main

import (
	"bytes"
	"context"
	"encoding/json"
	"errors"
	"io"
	"os"
	"os/exec"
	"path/filepath"
	"strings"
	"testing"
	"time"
)

func TestLocalVaultNeverStoresPlaintextAndCannotRunTwice(t *testing.T) {
	dir := filepath.Join(t.TempDir(), "private")
	var out bytes.Buffer
	secret := `{"host":"192.0.2.1","port":8729,"username":"contoh-lokal","password":"rahasia-sintetis-vs018"}`
	if e := vaultCommand("secret-put", dir, "router-contoh", strings.NewReader(secret), &out); e != nil {
		t.Fatal(e)
	}
	raw, e := os.ReadFile(filepath.Join(dir, "router-secrets", "router-contoh.dat"))
	if e != nil {
		t.Fatal(e)
	}
	if bytes.Contains(raw, []byte("rahasia-sintetis-vs018")) || strings.Contains(out.String(), "192.0.2.1") || strings.Contains(out.String(), "contoh-lokal") {
		t.Fatal("Rahasia lokal bocor")
	}
	got, e := readRouterSecret(dir, "router-contoh")
	if e != nil || got.Password != "rahasia-sintetis-vs018" {
		t.Fatal("Penyimpanan tidak dapat dibaca kembali")
	}
	lock, e := acquireLock(dir)
	if e != nil {
		t.Fatal(e)
	}
	defer lock.Close()
	second, e := acquireLock(dir)
	if e == nil {
		second.Close()
		t.Fatal("Dua proses boleh memakai identitas yang sama")
	}
}

func jobFixture() (state, connectorJob) {
	s := state{Operator: "01ma2j3qgj66afgwdwshpzcy2p", Profile: "01ma2hrqyv0gx2kbqtnp05xhyp", Connector: "01ma712y5chhn2chvvsmawmbj8"}
	j := connectorJob{ID: "01ma71w36yp11tty2ft12mwvjy", Type: "CONNECTOR_DIAGNOSTIC", Operator: s.Operator, Profile: s.Profile, Connector: s.Connector, ProfileRevision: 4, ConnectorRevision: 1, Lease: "11111111-1111-4111-8111-111111111111", Until: time.Now().Add(time.Minute).UTC().Format(time.RFC3339), Expires: time.Now().Add(10 * time.Minute).UTC().Format(time.RFC3339)}
	return s, j
}
func TestResultOutboxRetriesWithoutReexecution(t *testing.T) {
	s, j := jobFixture()
	dir := filepath.Join(t.TempDir(), "private")
	executions, results := 0, 0
	send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
		switch op {
		case "lease":
			if executions == 0 {
				return jobResponse{Job: &j}, nil
			}
			return jobResponse{}, nil
		case "ack":
			return jobResponse{JobID: j.ID, Accepted: true, State: "RUNNING"}, nil
		default:
			results++
			if results == 1 {
				return jobResponse{}, errors.New("respons hilang")
			}
			return jobResponse{JobID: j.ID, Accepted: true, State: "SUCCEEDED", Code: "COMPLETED"}, nil
		}
	}
	execute := func(string) (string, *diagnosticObservation) {
		executions++
		return "COMPLETED", &diagnosticObservation{Version: version, Platform: "windows/amd64", Protocol: 1, PrivateStore: "READY"}
	}
	if jobCycle(context.Background(), s, dir, send, execute, io.Discard) == nil {
		t.Fatal("Gangguan tidak diteruskan")
	}
	if e := jobCycle(context.Background(), s, dir, send, execute, io.Discard); e != nil {
		t.Fatal(e)
	}
	if executions != 1 || results != 2 {
		t.Fatal("Hasil tertunda membuat pelaksanaan ganda")
	}
}
func TestAcknowledgedOfferWithoutJournalAndInvalidJobsCannotExecute(t *testing.T) {
	for _, kind := range []string{"acknowledged", "expired", "unknown"} {
		t.Run(kind, func(t *testing.T) {
			s, j := jobFixture()
			dir := filepath.Join(t.TempDir(), "private")
			j.Acknowledged = kind == "acknowledged"
			if kind == "expired" {
				j.Until = time.Now().Add(-time.Second).Format(time.RFC3339)
			}
			if kind == "unknown" {
				j.Type = "PPP_DISABLE"
			}
			results := 0
			send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
				if op == "lease" {
					return jobResponse{Job: &j}, nil
				}
				if op == "ack" {
					t.Fatal("Penawaran yang tidak aman dikonfirmasi")
				}
				var r jobResult
				_ = json.Unmarshal(p, &r)
				if r.Code != "EXECUTION_UNKNOWN" {
					t.Fatal("Hasil tidak diketahui hilang")
				}
				results++
				return jobResponse{JobID: j.ID, Accepted: true, State: "VERIFYING", Code: r.Code}, nil
			}
			e := jobCycle(context.Background(), s, dir, send, func(string) (string, *diagnosticObservation) {
				t.Fatal("Operasi lama/asing dijalankan")
				return "", nil
			}, io.Discard)
			if kind == "acknowledged" {
				if e != nil || results != 1 {
					t.Fatal("Pemulihan tanpa jurnal tidak aman")
				}
			} else if e == nil {
				t.Fatal("Tugas kedaluwarsa/asing diterima")
			}
		})
	}
}
func TestJournalCrashChild(t *testing.T) {
	if os.Getenv("NUSANET_TEST_CRASH_CHILD") != "1" {
		return
	}
	dir := os.Getenv("NUSANET_TEST_JOURNAL_DIR")
	s, j := jobFixture()
	send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
		if op == "lease" {
			return jobResponse{Job: &j}, nil
		}
		return jobResponse{JobID: j.ID, Accepted: true, State: "RUNNING"}, nil
	}
	_ = jobCycle(context.Background(), s, dir, send, func(string) (string, *diagnosticObservation) {
		f, e := os.OpenFile(filepath.Join(dir, "execution-count.txt"), os.O_CREATE|os.O_APPEND|os.O_WRONLY, 0600)
		if e != nil {
			os.Exit(4)
		}
		_, _ = f.WriteString("1\n")
		_ = f.Sync()
		_ = f.Close()
		os.Exit(0)
		return "", nil
	}, io.Discard)
	os.Exit(5)
}
func TestActualProcessCrashAfterExecutionNeverRepeats(t *testing.T) {
	dir := filepath.Join(t.TempDir(), "private")
	command := exec.Command(os.Args[0], "-test.run=^TestJournalCrashChild$")
	command.Env = append(os.Environ(), "NUSANET_TEST_CRASH_CHILD=1", "NUSANET_TEST_JOURNAL_DIR="+dir)
	if e := command.Run(); e != nil {
		t.Fatal("Proses anak gagal menyiapkan jurnal")
	}
	journal, e := loadJournal(dir)
	if e != nil {
		t.Fatal(e)
	}
	s, j := jobFixture()
	if journal[j.ID].Phase != "STARTED" {
		t.Fatal("Jurnal belum disimpan sebelum pelaksanaan")
	}
	unknown := false
	send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
		if op == "lease" {
			return jobResponse{}, nil
		}
		var r jobResult
		_ = json.Unmarshal(p, &r)
		unknown = r.Code == "EXECUTION_UNKNOWN"
		return jobResponse{JobID: j.ID, Accepted: true, State: "VERIFYING", Code: r.Code}, nil
	}
	if e = jobCycle(context.Background(), s, dir, send, func(string) (string, *diagnosticObservation) {
		t.Fatal("Proses baru mengulang operasi lama")
		return "", nil
	}, io.Discard); e != nil {
		t.Fatal(e)
	}
	count, _ := os.ReadFile(filepath.Join(dir, "execution-count.txt"))
	if string(count) != "1\n" || !unknown {
		t.Fatal("Pemulihan tidak mempertahankan satu pelaksanaan")
	}
}

func TestCorruptJournalStopsBeforeAnyRequestOrExecution(t *testing.T) {
	dir := filepath.Join(t.TempDir(), "private")
	if e := ensurePrivateDir(dir); e != nil {
		t.Fatal(e)
	}
	if e := os.WriteFile(filepath.Join(dir, "job-journal.dat"), []byte("berkas-rusak-sintetis"), 0600); e != nil {
		t.Fatal(e)
	}
	s, _ := jobFixture()
	e := jobCycle(context.Background(), s, dir, func(context.Context, string, []byte) (jobResponse, error) {
		t.Fatal("Jurnal rusak tetap meminjam tugas")
		return jobResponse{}, nil
	}, func(string) (string, *diagnosticObservation) {
		t.Fatal("Jurnal rusak tetap mengeksekusi")
		return "", nil
	}, io.Discard)
	var local *localStateError
	if !errors.As(e, &local) {
		t.Fatal("Kesalahan lokal tidak menghentikan pemrosesan")
	}
}
