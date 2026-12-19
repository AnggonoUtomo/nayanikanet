package main

import (
	"context"
	"encoding/json"
	"errors"
	"io"
	"path/filepath"
	"strings"
	"testing"
)

func TestRouterJournalPendingResultAndUnknownOperationNeverReexecute(t *testing.T) {
	s, j := jobFixture()
	j.Type = "PPP_DISCOVER"
	j.Router = j.ID
	j.RouterRevision = 1
	j.Reference = "router-a"
	dir := filepath.Join(t.TempDir(), "router-tasks")
	executions, results := 0, 0
	send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
		switch op {
		case "lease":
			if executions == 0 {
				return jobResponse{Job: &j}, nil
			}
			return jobResponse{}, nil
		case "ack":
			return jobResponse{Accepted: true, State: "RUNNING", JobID: j.ID}, nil
		default:
			results++
			if results == 1 {
				return jobResponse{}, errors.New("respons hilang")
			}
			var r jobResult
			json.Unmarshal(p, &r)
			if r.Code != "COMPLETED" {
				t.Error("Hasil berubah")
			}
			return jobResponse{Accepted: true, State: "SUCCEEDED", JobID: j.ID}, nil
		}
	}
	execute := func(_ string, _ connectorJob) (string, any) {
		executions++
		return "COMPLETED", &routerObservation{Version: "7.18.2"}
	}
	if typedJobCycle(context.Background(), s, dir, send, execute, io.Discard, true) == nil {
		t.Fatal("Gangguan hilang")
	}
	if e := typedJobCycle(context.Background(), s, dir, send, execute, io.Discard, true); e != nil {
		t.Fatal(e)
	}
	if executions != 1 || results != 2 {
		t.Fatal("Pelaksanaan diulang")
	}
	j.Type = "/system/reboot"
	if validateTypedJob(s, j, true) == nil {
		t.Fatal("Perintah asing diterima")
	}
}
func TestDiagnosticJournalKeepsWireOrderAfterRestart(t *testing.T) {
	_, j := jobFixture()
	dir := filepath.Join(t.TempDir(), "diagnostic")
	obs := &diagnosticObservation{Version: version, Platform: "windows/amd64", Protocol: 1, PrivateStore: "READY"}
	journal := jobJournal{j.ID: {Job: j, Phase: "DONE", Result: &jobResult{Job: j.ID, Lease: j.Lease, Code: "COMPLETED", Observation: obs}}}
	if e := journal.save(dir); e != nil {
		t.Fatal(e)
	}
	loaded, e := loadJournal(dir)
	if e != nil {
		t.Fatal(e)
	}
	b, _ := json.Marshal(loaded[j.ID].Result)
	if !strings.Contains(string(b), `"observation":{"version":`) {
		t.Fatal("Urutan wire diagnostik berubah setelah pemulihan")
	}
}
