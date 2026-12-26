package routerreader

import (
	"context"
	"encoding/json"
	"io"
	"net"
	"net/netip"
	"time"

	"nayanikanet/local-connector/internal/routeros"
)

type networkRequest struct {
	Version          int                 `json:"version"`
	Transport        string              `json:"transport,omitempty"`
	OperatorID       string              `json:"operator_id"`
	ConnectionID     string              `json:"connection_id"`
	RouterID         string              `json:"router_id"`
	JobID            string              `json:"job_id"`
	AccountID        string              `json:"account_id"`
	PeerID           string              `json:"peer_id"`
	LeaseID          string              `json:"lease_id"`
	RouterRevision   uint64              `json:"router_revision"`
	ProfileRevision  uint64              `json:"profile_revision"`
	DecisionRevision uint64              `json:"decision_revision"`
	PermitUntil      string              `json:"permit_until"`
	Username         string              `json:"username"`
	Password         string              `json:"password"`
	Target           routeros.PPPRequest `json:"target"`
}

func RunNetworkJob(ctx context.Context, args []string, in io.Reader, out io.Writer) int {
	return runNetworkJob(ctx, args, in, out, routeros.ApplyPPP)
}

func runNetworkJob(ctx context.Context, args []string, in io.Reader, out io.Writer, apply func(context.Context, routeros.Credentials, routeros.PPPRequest) routeros.PPPResult) int {
	result := map[string]any{"protocol": "network-job/1", "code": "INVALID_REQUEST", "before": nil, "after": nil, "write_attempted": false, "source_restricted": false}
	status := 2
	execute := func() {
		if len(args) != 2 || args[0] != "--policy" {
			return
		}
		policy, err := loadPolicy(args[1])
		if err != nil {
			result["code"] = "POLICY_UNAVAILABLE"
			return
		}
		data, err := readRequest(ctx, in)
		var r networkRequest
		if err != nil || decodeStrict(data, &r) != nil || r.Version != 1 || !ulidPattern.MatchString(r.OperatorID) || !ulidPattern.MatchString(r.ConnectionID) || !ulidPattern.MatchString(r.RouterID) || !ulidPattern.MatchString(r.JobID) || !ulidPattern.MatchString(r.AccountID) || !peerPattern.MatchString(r.PeerID) || len(r.LeaseID) != 36 || r.RouterRevision == 0 || r.ProfileRevision == 0 || r.DecisionRevision == 0 || !validCredential(r.Username, 128) || !validCredential(r.Password, 512) || !validCredential(r.Target.Username, 160) || !validCredential(r.Target.Profile, 256) || !fingerprintPattern.MatchString(r.Target.Fingerprint) {
			return
		}
		if r.Target.Phase != "PREPARE" && r.Target.Phase != "DISABLE" && r.Target.Phase != "DISCONNECT" && r.Target.Phase != "ENABLE" && r.Target.Phase != "VERIFY" {
			return
		}
		until, err := time.Parse(time.RFC3339Nano, r.PermitUntil)
		if err != nil || !until.After(time.Now()) || until.After(time.Now().Add(30*time.Second)) {
			result["code"] = "PERMIT_EXPIRED"
			return
		}
		transport := r.Transport
		if transport == "secure_tunnel" {
			transport = ""
		}
		var target *peer
		for i := range policy.Peers {
			p := &policy.Peers[i]
			if p.OperatorID == r.OperatorID && p.ConnectionID == r.ConnectionID && p.PeerID == r.PeerID && p.Transport == transport {
				target = p
				break
			}
		}
		if target == nil || (target.Fingerprint != "" && target.Fingerprint != r.Target.Fingerprint) {
			result["code"] = "TARGET_NOT_ALLOWED"
			return
		}
		bounded, cancel := context.WithDeadline(ctx, until)
		defer cancel()
		address := target.Address
		if transport == "direct_api_ssl" {
			address, err = directAddress(bounded, target.Host, target.Address, func(ctx context.Context, host string) ([]netip.Addr, error) {
				return net.DefaultResolver.LookupNetIP(ctx, "ip", host)
			})
			if err != nil {
				result["code"] = "TARGET_CHANGED"
				return
			}
		}
		result["transport"] = r.Transport
		result["operator_id"] = r.OperatorID
		result["connection_id"] = r.ConnectionID
		result["router_id"] = r.RouterID
		result["job_id"] = r.JobID
		result["account_id"] = r.AccountID
		result["peer_id"] = r.PeerID
		result["lease_id"] = r.LeaseID
		result["router_revision"] = r.RouterRevision
		result["profile_revision"] = r.ProfileRevision
		result["decision_revision"] = r.DecisionRevision
		result["phase"] = r.Target.Phase
		outcome := apply(bounded, routeros.Credentials{Host: address, Port: target.Port, ServerName: target.ServerName, CAPEM: []byte(target.CAPEM), Username: r.Username, Password: r.Password, SourceCIDRs: target.SourceCIDRs, ServicePort: target.ServicePort}, r.Target)
		result["code"] = outcome.Code
		result["before"] = outcome.Before
		result["after"] = outcome.After
		result["write_attempted"] = outcome.WriteAttempted
		result["source_restricted"] = transport == "direct_api_ssl" && outcome.Code == "COMPLETED"
		status = 1
		if outcome.Code == "COMPLETED" {
			status = 0
		}
	}
	execute()
	result["observed_at"] = time.Now().UTC().Format(time.RFC3339Nano)
	if json.NewEncoder(out).Encode(result) != nil {
		return 3
	}
	return status
}
