package main

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"nayanikanet/local-connector/internal/routeros"
	"os"
	"path/filepath"
	"time"
)

type networkTarget struct {
	Username    string `json:"ppp_username"`
	Profile     string `json:"ppp_profile"`
	Fingerprint string `json:"fingerprint"`
}
type networkEntry struct {
	Job     connectorJob        `json:"job"`
	Started bool                `json:"started"`
	Result  *routeros.PPPResult `json:"result"`
}

func applyLocalPPP(ctx context.Context, dir string, j connectorJob) routeros.PPPResult {
	if !localReference.MatchString(j.Reference) {
		return routeros.PPPResult{Code: "INVALID_REQUEST"}
	}
	b, e := readPrivate(filepath.Join(dir, "router-writers"), j.Reference+".dat", 8192)
	if e != nil {
		return routeros.PPPResult{Code: "LOCAL_SECRET_UNAVAILABLE"}
	}
	plain, e := openLocal(dir, "writer:"+j.Reference, b)
	if e != nil {
		return routeros.PPPResult{Code: "LOCAL_SECRET_UNAVAILABLE"}
	}
	var s routerSecret
	if json.Unmarshal(plain, &s) != nil || s.Reference != j.Reference {
		return routeros.PPPResult{Code: "LOCAL_SECRET_UNAVAILABLE"}
	}
	return routeros.ApplyPPP(ctx, routeros.Credentials{Host: s.Host, Port: s.Port, Username: s.Username, Password: s.Password, CA: s.CA, ServerName: s.ServerName}, routeros.PPPRequest{Phase: j.Phase, Username: j.Target.Username, Profile: j.Target.Profile, Fingerprint: j.Target.Fingerprint})
}
func validNetworkJob(s state, j connectorJob) bool {
	common := j
	common.Type = "CONNECTOR_DIAGNOSTIC"
	return validateJob(s, common) == nil && j.Type == "NETWORK_OPERATION" && jobIDPattern.MatchString(j.Router) && jobIDPattern.MatchString(j.Account) && j.DecisionRevision > 0 && j.RouterRevision > 0 && localReference.MatchString(j.Reference) && j.Target != nil && len(j.Target.Username) > 0 && len(j.Target.Username) <= 160 && len(j.Target.Profile) > 0 && len(j.Target.Profile) <= 256 && len(j.Target.Fingerprint) == 64 && (j.Phase == "PREPARE" || j.Phase == "DISABLE" || j.Phase == "DISCONNECT" || j.Phase == "ENABLE" || j.Phase == "VERIFY")
}

// Jurnal tiap lease ditulis sebelum konfirmasi. Lease yang pernah mulai tidak
// pernah dieksekusi ulang, termasuk bila respons cloud hilang atau proses mati.
func networkCycle(ctx context.Context, s state, dir string, send jobSender, out io.Writer, apply func(context.Context, string, connectorJob) routeros.PPPResult) error {
	path := filepath.Join(dir, "network-tasks")
	journal := map[string]networkEntry{}
	if b, e := readPrivate(path, "journal.dat", 1048576); e == nil {
		plain, e := openLocal(dir, "network-journal", b)
		if e != nil || json.Unmarshal(plain, &journal) != nil || journal == nil {
			return &localStateError{}
		}
	} else {
		// Bedakan jurnal baru dari jurnal yang ada tetapi tidak dapat dibaca.
		if existsPrivateJournal(path) {
			return &localStateError{}
		}
	}
	save := func() error {
		b, e := json.Marshal(journal)
		if e != nil {
			return e
		}
		b, e = sealLocal(dir, "network-journal", b)
		if e != nil {
			return e
		}
		return writePrivate(path, "journal.dat", b)
	}
	flush := func(id string) error {
		entry := journal[id]
		if entry.Result == nil {
			entry.Result = &routeros.PPPResult{Code: "EXECUTION_UNKNOWN", WriteAttempted: true}
			journal[id] = entry
			if e := save(); e != nil {
				return e
			}
		}
		b, _ := json.Marshal(map[string]any{"job_id": entry.Job.ID, "lease_id": entry.Job.Lease, "result": entry.Result})
		r, e := send(ctx, "result", b)
		if e != nil {
			return e
		}
		if !r.Accepted {
			return errors.New("hasil jaringan belum diterima")
		}
		delete(journal, id)
		return save()
	}
	for id, entry := range journal {
		check := entry.Job
		check.Until = time.Now().Add(time.Minute).UTC().Format(time.RFC3339)
		check.Expires = time.Now().Add(10 * time.Minute).UTC().Format(time.RFC3339)
		if !leasePattern.MatchString(id) || entry.Job.Lease != id || !validNetworkJob(s, check) {
			return &localStateError{}
		}
		if e := flush(id); e != nil {
			return e
		}
	}
	offer, e := send(ctx, "lease", []byte(`{}`))
	if e != nil {
		return e
	}
	if offer.Job == nil {
		return nil
	}
	j := *offer.Job
	if !validNetworkJob(s, j) || j.Acknowledged {
		return errors.New("target tugas jaringan tidak sah")
	}
	journal[j.Lease] = networkEntry{Job: j}
	if e = save(); e != nil {
		return e
	}
	b, _ := json.Marshal(jobAck{Job: j.ID, Lease: j.Lease})
	ack, e := send(ctx, "ack", b)
	if e != nil {
		return e
	}
	if !ack.Accepted || ack.State != "RUNNING" {
		delete(journal, j.Lease)
		return save()
	}
	until, e := time.Parse(time.RFC3339, ack.PermitUntil)
	if e != nil || !until.After(time.Now()) || until.After(time.Now().Add(30*time.Second)) {
		return errors.New("izin jaringan kedaluwarsa")
	}
	entry := journal[j.Lease]
	entry.Started = true
	journal[j.Lease] = entry
	if e = save(); e != nil {
		return e
	}
	bounded, cancel := context.WithDeadline(ctx, until)
	defer cancel()
	result := apply(bounded, dir, j)
	entry.Result = &result
	journal[j.Lease] = entry
	if e = save(); e != nil {
		return e
	}
	if e = flush(j.Lease); e != nil {
		return e
	}
	fmt.Fprintln(out, "Tahap tugas jaringan selesai; hasil dicatat cloud.")
	return nil
}

func existsPrivateJournal(dir string) bool {
	_, e := os.Lstat(filepath.Join(dir, "journal.dat"))
	return !os.IsNotExist(e)
}
