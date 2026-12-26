package routerreader

import (
	"bytes"
	"context"
	"encoding/json"
	"strings"
	"testing"
	"time"

	"nayanikanet/local-connector/internal/routeros"
)

func TestNetworkJobRejectsExpiredPermitAndWrongTargetBeforeNetwork(t *testing.T) {
	base := networkRequest{Version: 1, OperatorID: "01ARZ3NDEKTSV4RRFFQ69G5FAV", ConnectionID: "01ARZ3NDEKTSV4RRFFQ69G5FAW", RouterID: "01ARZ3NDEKTSV4RRFFQ69G5FAX", JobID: "01ARZ3NDEKTSV4RRFFQ69G5FAY", AccountID: "01ARZ3NDEKTSV4RRFFQ69G5FAZ", PeerID: "peer-lab", LeaseID: "11111111-1111-4111-8111-111111111111", RouterRevision: 1, ProfileRevision: 2, DecisionRevision: 1, PermitUntil: time.Now().Add(10 * time.Second).UTC().Format(time.RFC3339Nano), Username: "writer", Password: "synthetic", Target: routeros.PPPRequest{Phase: "DISABLE", Username: "customer", Profile: "package", Fingerprint: strings.Repeat("a", 64)}}
	for _, scenario := range []string{"valid", "expired", "wrong-peer", "wrong-transport", "free-operation"} {
		t.Run(scenario, func(t *testing.T) {
			r := base
			switch scenario {
			case "expired":
				r.PermitUntil = time.Now().Add(-time.Second).UTC().Format(time.RFC3339Nano)
			case "wrong-peer":
				r.PeerID = "other"
			case "wrong-transport":
				r.Transport = "direct_api_ssl"
			case "free-operation":
				r.Target.Phase = "RESET"
			}
			data, _ := json.Marshal(r)
			var out bytes.Buffer
			calls := 0
			status := runNetworkJob(context.Background(), []string{"--policy", policyFile(t, fixturePolicy)}, bytes.NewReader(data), &out, func(_ context.Context, _ routeros.Credentials, target routeros.PPPRequest) routeros.PPPResult {
				calls++
				return routeros.PPPResult{Code: "COMPLETED", After: &routeros.PPPState{Disabled: true}}
			})
			if scenario == "valid" {
				if status != 0 || calls != 1 {
					t.Fatal("Tugas sah ditolak")
				}
			} else if status == 0 || calls != 0 {
				t.Fatal("Tugas tidak sah mencapai router")
			}
			if bytes.Contains(out.Bytes(), []byte("synthetic")) || bytes.Contains(out.Bytes(), []byte("password")) {
				t.Fatal("Kredensial masuk hasil")
			}
		})
	}
}
