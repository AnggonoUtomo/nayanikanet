package main

import (
	"context"
	"encoding/json"
	"errors"
	"io"
	"nayanikanet/local-connector/internal/routeros"
	"path/filepath"
	"strings"
	"testing"
	"time"
)

func networkFixture() (state, connectorJob) {
	s, j := jobFixture()
	j.Type = "NETWORK_OPERATION"
	j.Router = j.ID
	j.Account = j.ID
	j.RouterRevision = 1
	j.DecisionRevision = 1
	j.Reference = "router-a"
	j.Phase = "DISABLE"
	j.Target = &networkTarget{Username: "pelanggan", Profile: "paket", Fingerprint: strings.Repeat("a", 64)}
	return s, j
}

func TestNetworkJournalLostResultAndCrashNeverRepeatMutation(t *testing.T) {
	for _, crash := range []bool{false, true} {
		t.Run(map[bool]string{false: "lost-result", true: "crash-after-ack"}[crash], func(t *testing.T) {
			s, j := networkFixture()
			dir := filepath.Join(t.TempDir(), "private")
			calls, results := 0, 0
			offered := false
			send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
				switch op {
				case "lease":
					if !offered {
						offered = true
						return jobResponse{Job: &j}, nil
					}
					return jobResponse{}, nil
				case "ack":
					return jobResponse{Accepted: true, State: "RUNNING", PermitUntil: time.Now().Add(15 * time.Second).UTC().Format(time.RFC3339)}, nil
				default:
					results++
					var r struct {
						Result routeros.PPPResult `json:"result"`
					}
					if json.Unmarshal(p, &r) != nil {
						t.Fatal("result")
					}
					if crash && r.Result.Code != "EXECUTION_UNKNOWN" {
						t.Fatal("crash hidden")
					}
					if !crash && results == 1 {
						return jobResponse{}, errors.New("offline")
					}
					return jobResponse{Accepted: true}, nil
				}
			}
			apply := func(context.Context, string, connectorJob) routeros.PPPResult {
				calls++
				if crash {
					panic("simulated crash")
				}
				return routeros.PPPResult{Code: "COMPLETED", After: &routeros.PPPState{Disabled: true, Version: "7.25.3", Model: "CHR"}, WriteAttempted: true}
			}
			func() {
				defer func() { recover() }()
				_ = networkCycle(context.Background(), s, dir, send, io.Discard, apply)
			}()
			if e := networkCycle(context.Background(), s, dir, send, io.Discard, apply); e != nil {
				t.Fatal(e)
			}
			if calls != 1 {
				t.Fatal("mutation repeated")
			}
		})
	}
}
func TestNetworkRejectsExpiredPermissionAndForeignTarget(t *testing.T) {
	for _, kind := range []string{"expired", "foreign", "command"} {
		t.Run(kind, func(t *testing.T) {
			s, j := networkFixture()
			if kind == "foreign" {
				j.Operator = j.ID
			}
			if kind == "command" {
				j.Phase = "/system/reboot"
			}
			calls := 0
			send := func(_ context.Context, op string, p []byte) (jobResponse, error) {
				if op == "lease" {
					return jobResponse{Job: &j}, nil
				}
				return jobResponse{Accepted: true, State: "RUNNING", PermitUntil: time.Now().Add(-time.Minute).UTC().Format(time.RFC3339)}, nil
			}
			_ = networkCycle(context.Background(), s, filepath.Join(t.TempDir(), "private"), send, io.Discard, func(context.Context, string, connectorJob) routeros.PPPResult { calls++; return routeros.PPPResult{} })
			if calls != 0 {
				t.Fatal("unsafe execution")
			}
		})
	}
}
