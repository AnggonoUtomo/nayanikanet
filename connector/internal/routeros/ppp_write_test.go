package routeros

import (
	"context"
	"crypto/sha256"
	"encoding/hex"
	"strings"
	"sync/atomic"
	"testing"
)

func TestPPPWriteReadbackAndTimeoutNeverBlindlyRepeat(t *testing.T) {
	for _, mode := range []string{"writer", "writer-timeout"} {
		t.Run(mode, func(t *testing.T) {
			var writes atomic.Int32
			credentials := routerFixtureWrites(t, "7.25.3", mode, &writes)
			fingerprint := sha256.Sum256([]byte("routeros:LAB-SYNTHETIC-019"))
			r := PPPRequest{Phase: "DISABLE", Username: "pelanggan", Profile: "paket", Fingerprint: hex.EncodeToString(fingerprint[:])}
			result := ApplyPPP(context.Background(), credentials, r)
			if writes.Load() != 1 || !result.WriteAttempted {
				t.Fatal("Penulisan bukan tepat satu percobaan")
			}
			if mode == "writer-timeout" {
				if result.Code != "EXECUTION_UNKNOWN" || result.After != nil {
					t.Fatal("Hasil tak diketahui dianggap berhasil")
				}
				r.Phase = "VERIFY"
				verified := ApplyPPP(context.Background(), credentials, r)
				if verified.Code != "COMPLETED" || verified.After == nil || !verified.After.Disabled || verified.WriteAttempted || writes.Load() != 1 {
					t.Fatal("Pemeriksaan setelah putus mengulang penulisan")
				}
				return
			}
			if result.Code != "COMPLETED" || result.After == nil || !result.After.Disabled {
				t.Fatal("Penonaktifan tidak dibaca ulang")
			}
			r.Phase = "DISCONNECT"
			result = ApplyPPP(context.Background(), credentials, r)
			if result.Code != "COMPLETED" || result.After.Sessions != 0 || writes.Load() != 2 {
				t.Fatal("Sesi tidak dibaca ulang")
			}
			r.Phase = "ENABLE"
			result = ApplyPPP(context.Background(), credentials, r)
			if result.Code != "COMPLETED" || result.After.Disabled || writes.Load() != 3 {
				t.Fatal("Pemulihan tidak dibaca ulang")
			}
		})
	}
}

func managedFixture() (*Observation, PPPRequest) {
	o := &Observation{Fingerprint: strings.Repeat("a", 64), Permissions: "read,write,api", Version: "7.25.3", Model: "CHR", Secrets: []map[string]string{{".id": "*LATEST", "name": "customer", "profile": "package", "service": "pppoe", "disabled": "false"}, {".id": "*OTHER", "name": "other", "profile": "package", "service": "pppoe", "disabled": "false"}}, Active: []map[string]string{{".id": "*SESSION", "name": "customer", "service": "pppoe"}, {".id": "*OTHERSESSION", "name": "other", "service": "pppoe"}}}
	return o, PPPRequest{Phase: "DISABLE", Username: "customer", Profile: "package", Fingerprint: o.Fingerprint}
}

func TestPPPMutationPlanNeverTouchesAnotherAccountOrStaleID(t *testing.T) {
	o, request := managedFixture()
	commands, state, code := planPPP(request, o)
	if code != "COMPLETED" || state.Disabled || state.Sessions != 1 || len(commands) != 1 || strings.Join(commands[0], "|") != "/ppp/secret/set|=.id=*LATEST|=disabled=yes" {
		t.Fatalf("Rencana penonaktifan tidak tepat: %s", code)
	}
	request.Phase = "DISCONNECT"
	if commands, _, _ = planPPP(request, o); len(commands) != 0 {
		t.Fatal("Sesi diputus sebelum akun nonaktif")
	}
	o.Secrets[0]["disabled"] = "true"
	commands, _, code = planPPP(request, o)
	if code != "COMPLETED" || len(commands) != 1 || strings.Join(commands[0], "|") != "/ppp/active/remove|=.id=*SESSION" {
		t.Fatal("Pengakhiran sesi menyimpang dari target")
	}
	request.Phase = "ENABLE"
	commands, _, _ = planPPP(request, o)
	if len(commands) != 1 || commands[0][2] != "=disabled=no" {
		t.Fatal("Pemulihan tidak terbatas pada disabled")
	}
	request.Phase = "VERIFY"
	commands, _, code = planPPP(request, o)
	if code != "COMPLETED" || len(commands) != 0 {
		t.Fatal("Rekonsiliasi menulis router")
	}
}

func TestPPPMutationRejectsAmbiguityIdentityProfilePermissionsAndFreeCommands(t *testing.T) {
	for _, scenario := range []string{"identity", "profile", "duplicate", "missing", "service", "readonly", "admin", "free-command", "unknown-state"} {
		t.Run(scenario, func(t *testing.T) {
			o, r := managedFixture()
			switch scenario {
			case "identity":
				r.Fingerprint = strings.Repeat("b", 64)
			case "profile":
				r.Profile = "different"
			case "duplicate":
				o.Secrets = append(o.Secrets, o.Secrets[0])
			case "missing":
				r.Username = "missing"
			case "service":
				o.Secrets[0]["service"] = "any"
			case "readonly":
				o.Permissions = "read,api"
			case "admin":
				o.Permissions = "read,write,api,policy,sensitive"
			case "free-command":
				r.Phase = "/system/reset-configuration"
			case "unknown-state":
				o.Secrets[0]["disabled"] = "unknown"
			}
			commands, _, code := planPPP(r, o)
			if code == "COMPLETED" || len(commands) != 0 {
				t.Fatal("Target atau perintah tak sah menghasilkan mutasi")
			}
		})
	}
}
