package main

import (
	"bytes"
	"context"
	"crypto/ed25519"
	"encoding/base64"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"os"
	"path/filepath"
	"regexp"
	"runtime"
	"strings"
	"time"
)

type connectorJob struct {
	ID                string         `json:"id"`
	Type              string         `json:"type"`
	Operator          string         `json:"operator_id"`
	Profile           string         `json:"network_connection_id"`
	Connector         string         `json:"connector_id"`
	ProfileRevision   uint64         `json:"profile_revision"`
	ConnectorRevision uint64         `json:"connector_revision"`
	Lease             string         `json:"lease_id"`
	Until             string         `json:"leased_until"`
	Expires           string         `json:"expires_at"`
	Acknowledged      bool           `json:"acknowledged"`
	Router            string         `json:"router_id,omitempty"`
	RouterRevision    uint64         `json:"router_revision,omitempty"`
	Reference         string         `json:"reference,omitempty"`
	DecisionRevision  uint64         `json:"decision_revision,omitempty"`
	Account           string         `json:"account_id,omitempty"`
	Phase             string         `json:"phase,omitempty"`
	Target            *networkTarget `json:"target,omitempty"`
}
type diagnosticObservation struct {
	Version      string `json:"version"`
	Platform     string `json:"platform"`
	Protocol     int    `json:"protocol_version"`
	PrivateStore string `json:"private_store"`
}
type jobResult struct {
	Job         string `json:"job_id"`
	Lease       string `json:"lease_id"`
	Code        string `json:"code"`
	Observation any    `json:"observation"`
}
type jobAck struct {
	Job   string `json:"job_id"`
	Lease string `json:"lease_id"`
}
type jobResponse struct {
	Connector    string        `json:"connector_id"`
	Operator     string        `json:"operator_id"`
	Profile      string        `json:"network_connection_id"`
	Installation string        `json:"installation_id"`
	RequestID    string        `json:"request_id"`
	Minimum      string        `json:"minimum_job_version"`
	Protocol     int           `json:"protocol_version"`
	ServerTime   string        `json:"server_time"`
	Job          *connectorJob `json:"job"`
	JobID        string        `json:"job_id"`
	Accepted     bool          `json:"accepted"`
	State        string        `json:"state"`
	Code         string        `json:"code"`
	PermitUntil  string        `json:"permit_until"`
}
type jobWire struct {
	request
	Payload json.RawMessage `json:"payload"`
}
type jobSender func(context.Context, string, []byte) (jobResponse, error)

var jobIDPattern = regexp.MustCompile(`^[0-9a-hjkmnp-tv-zA-HJKMNP-TV-Z]{26}$`)
var leasePattern = regexp.MustCompile(`^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$`)

func sendJob(ctx context.Context, c *http.Client, s state, operation string, payload []byte) (jobResponse, error) {
	routerJob := strings.HasPrefix(operation, "router-")
	networkJob := strings.HasPrefix(operation, "network-")
	if routerJob || networkJob {
		var canonical any
		if json.Unmarshal(payload, &canonical) != nil {
			return jobResponse{}, errors.New("isi tugas tidak sah")
		}
		payload, _ = json.Marshal(canonical)
	}
	if e := cloudURL(s.Cloud); e != nil {
		return jobResponse{}, e
	}
	r, e := prepare("jobs/"+operation, s, s.Credential)
	if e != nil {
		return jobResponse{}, e
	}
	signed := message("jobs/"+operation, r, s.Credential) + "\n" + digest(payload)
	r.Signature = base64.StdEncoding.EncodeToString(ed25519.Sign(ed25519.PrivateKey(s.PrivateKey), []byte(signed)))
	kind := strings.TrimPrefix(operation, "router-")
	kind = strings.TrimPrefix(kind, "network-")
	target := "lease"
	if kind != "lease" {
		var p jobAck
		if json.Unmarshal(payload, &p) != nil || !jobIDPattern.MatchString(p.Job) || (kind != "ack" && kind != "result") {
			return jobResponse{}, errors.New("jenis atau target tugas tidak sah")
		}
		target = p.Job + "/" + kind
	}
	b, _ := json.Marshal(jobWire{request: r, Payload: payload})
	path := "jobs/"
	if routerJob {
		path = "router-jobs/"
	}
	if networkJob {
		path = "network-jobs/"
	}
	req, e := http.NewRequestWithContext(ctx, http.MethodPost, strings.TrimRight(s.Cloud, "/")+"/api/connector/v1/"+path+target, bytes.NewReader(b))
	if e != nil {
		return jobResponse{}, errors.New("permintaan tugas tidak sah")
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("Authorization", "Bearer "+s.Credential)
	res, e := c.Do(req)
	if e != nil {
		return jobResponse{}, errors.New("pengiriman tugas tertunda; periksa DNS/TLS dan sambungan")
	}
	defer res.Body.Close()
	if res.StatusCode != 200 {
		return jobResponse{}, &cloudError{status: res.StatusCode}
	}
	data, e := io.ReadAll(io.LimitReader(res.Body, 16385))
	if e != nil || len(data) > 16384 {
		return jobResponse{}, errors.New("respons tugas tidak lengkap")
	}
	var out jobResponse
	if json.Unmarshal(data, &out) != nil || out.Connector != s.Connector || out.Operator != s.Operator || out.Profile != s.Profile || out.Installation != s.Installation || out.RequestID != r.RequestID || out.Minimum != "0.3.0" || out.Protocol != 1 {
		return jobResponse{}, errors.New("ikatan respons tugas tidak cocok")
	}
	if _, e = time.Parse(time.RFC3339, out.ServerTime); e != nil {
		return jobResponse{}, errors.New("waktu respons tugas tidak sah")
	}
	if kind != "lease" {
		var p jobAck
		_ = json.Unmarshal(payload, &p)
		if out.JobID != p.Job {
			return jobResponse{}, errors.New("hasil respons berbeda target")
		}
	}
	return out, nil
}

type journalEntry struct {
	Job    connectorJob `json:"job"`
	Phase  string       `json:"phase"`
	Result *jobResult   `json:"result,omitempty"`
}
type jobJournal map[string]journalEntry

type localStateError struct{}

func (*localStateError) Error() string {
	return "LOCAL_STATE_UNAVAILABLE: jurnal atau penyimpanan privat tidak dapat diverifikasi; pemrosesan dihentikan"
}

func loadJournal(dir string) (jobJournal, error) {
	path := filepath.Join(dir, "job-journal.dat")
	if _, e := os.Lstat(path); os.IsNotExist(e) {
		return jobJournal{}, nil
	}
	b, e := readPrivate(dir, "job-journal.dat", 1048576)
	if e != nil {
		return nil, e
	}
	plain, e := openLocal(dir, "job-journal", b)
	if e != nil {
		return nil, e
	}
	var j jobJournal
	if json.Unmarshal(plain, &j) != nil || j == nil {
		return nil, errors.New("jurnal lokal rusak; pemrosesan dihentikan")
	}
	for id, entry := range j {
		if id != entry.Job.ID || !jobIDPattern.MatchString(id) || (entry.Phase != "LEASED" && entry.Phase != "STARTED" && entry.Phase != "DONE" && entry.Phase != "CLOSED") {
			return nil, errors.New("jurnal lokal tidak sah; pemrosesan dihentikan")
		}
	}
	for id, entry := range j {
		if entry.Job.Type == "CONNECTOR_DIAGNOSTIC" && entry.Result != nil && entry.Result.Observation != nil {
			b, _ := json.Marshal(entry.Result.Observation)
			var observation diagnosticObservation
			if json.Unmarshal(b, &observation) != nil {
				return nil, errors.New("pengamatan jurnal tidak sah")
			}
			entry.Result.Observation = &observation
			j[id] = entry
		}
	}
	return j, nil
}
func (j jobJournal) save(dir string) error {
	if e := j.persist(dir); e != nil {
		return &localStateError{}
	}
	return nil
}
func (j jobJournal) persist(dir string) error {
	for id, e := range j {
		if e.Phase == "CLOSED" {
			if expiry, err := time.Parse(time.RFC3339, e.Job.Expires); err == nil && expiry.Before(time.Now().Add(-24*time.Hour)) {
				delete(j, id)
			}
		}
	}
	if len(j) > 500 {
		return errors.New("jurnal lokal penuh; periksa perangkat sebelum melanjutkan")
	}
	plain, e := json.Marshal(j)
	if e != nil {
		return errors.New("jurnal tidak dapat disiapkan")
	}
	b, e := sealLocal(dir, "job-journal", plain)
	if e != nil {
		return e
	}
	return writePrivate(dir, "job-journal.dat", b)
}
func validateJob(s state, j connectorJob) error {
	if !jobIDPattern.MatchString(j.ID) || !leasePattern.MatchString(j.Lease) || j.Type != "CONNECTOR_DIAGNOSTIC" || j.Operator != s.Operator || j.Profile != s.Profile || j.Connector != s.Connector || j.ProfileRevision < 1 || j.ConnectorRevision < 1 {
		return errors.New("jenis atau ikatan tugas ditolak")
	}
	expiry, e1 := time.Parse(time.RFC3339, j.Expires)
	until, e2 := time.Parse(time.RFC3339, j.Until)
	if e1 != nil || e2 != nil || !expiry.After(time.Now()) || !until.After(time.Now()) || until.After(expiry) || until.After(time.Now().Add(90*time.Second)) {
		return errors.New("masa peminjaman tugas tidak sah atau habis")
	}
	return nil
}
func diagnoseLocal(dir string) (string, *diagnosticObservation) {
	obs := &diagnosticObservation{Version: version, Platform: runtime.GOOS + "/" + runtime.GOARCH, Protocol: protocol, PrivateStore: "READY"}
	if checkPrivate(dir, statePath(dir)) != nil {
		obs.PrivateStore = "UNAVAILABLE"
		return "LOCAL_STORAGE_UNAVAILABLE", obs
	}
	return "COMPLETED", obs
}
func flushResult(ctx context.Context, dir string, journal jobJournal, id string, send jobSender) error {
	e := journal[id]
	if e.Result == nil {
		return errors.New("hasil jurnal lokal tidak tersedia")
	}
	payload, _ := json.Marshal(e.Result)
	out, err := send(ctx, "result", payload)
	if err != nil {
		var ce *cloudError
		if !errors.As(err, &ce) || ce.status != 409 {
			return err
		}
	} else if out.JobID != id {
		return errors.New("hasil tugas tidak cocok")
	}
	if err == nil && out.State != "SUCCEEDED" && out.State != "FAILED" && out.State != "VERIFYING" && out.State != "CANCELLED" && out.State != "SUPERSEDED" {
		return errors.New("status hasil tugas tidak dikenal")
	}
	e.Phase = "CLOSED"
	journal[id] = e
	return journal.save(dir)
}
func jobCycle(ctx context.Context, s state, dir string, send jobSender, execute func(string) (string, *diagnosticObservation), out io.Writer) error {
	return typedJobCycle(ctx, s, dir, send, func(dir string, _ connectorJob) (string, any) { code, obs := execute(dir); return code, obs }, out, false)
}
func typedJobCycle(ctx context.Context, s state, dir string, send jobSender, execute func(string, connectorJob) (string, any), out io.Writer, routerJob bool) error {
	journal, e := loadJournal(dir)
	if e != nil {
		return &localStateError{}
	}
	for id, entry := range journal {
		if entry.Phase == "STARTED" {
			entry.Phase = "DONE"
			entry.Result = &jobResult{Job: id, Lease: entry.Job.Lease, Code: "EXECUTION_UNKNOWN"}
			journal[id] = entry
			if e = journal.save(dir); e != nil {
				return e
			}
		}
		if journal[id].Phase == "DONE" {
			if e = flushResult(ctx, dir, journal, id, send); e != nil {
				return e
			}
		}
	}
	offer, e := send(ctx, "lease", []byte(`{}`))
	if e != nil {
		return e
	}
	if offer.Job == nil {
		return nil
	}
	job := *offer.Job
	if e = validateTypedJob(s, job, routerJob); e != nil {
		return e
	}
	entry, exists := journal[job.ID]
	if exists && entry.Phase == "CLOSED" {
		return errors.New("tugas lama sudah ditutup pada perangkat; tidak diulang")
	}
	if job.Acknowledged {
		// Catatan lokal hilang pun tidak memberi izin mengeksekusi ulang tugas terkonfirmasi.
		journal[job.ID] = journalEntry{Job: job, Phase: "DONE", Result: &jobResult{Job: job.ID, Lease: job.Lease, Code: "EXECUTION_UNKNOWN"}}
		if e = journal.save(dir); e != nil {
			return e
		}
		return flushResult(ctx, dir, journal, job.ID, send)
	}
	journal[job.ID] = journalEntry{Job: job, Phase: "LEASED"}
	if e = journal.save(dir); e != nil {
		return e
	}
	ack, _ := json.Marshal(jobAck{Job: job.ID, Lease: job.Lease})
	accepted, e := send(ctx, "ack", ack)
	if e != nil {
		return e
	}
	if !accepted.Accepted {
		entry = journal[job.ID]
		entry.Phase = "CLOSED"
		journal[job.ID] = entry
		return journal.save(dir)
	}
	if accepted.State != "RUNNING" {
		return errors.New("konfirmasi tugas tidak sesuai")
	}
	// Batas waktu diperiksa lagi sesudah konfirmasi, sebelum pelaksanaan lokal.
	if e = validateTypedJob(s, job, routerJob); e != nil {
		return e
	}
	entry = journal[job.ID]
	entry.Phase = "STARTED"
	journal[job.ID] = entry
	if e = journal.save(dir); e != nil {
		return e
	}
	code, observation := execute(dir, job)
	entry.Phase = "DONE"
	entry.Result = &jobResult{Job: job.ID, Lease: job.Lease, Code: code, Observation: observation}
	journal[job.ID] = entry
	if e = journal.save(dir); e != nil {
		return e
	}
	if e = flushResult(ctx, dir, journal, job.ID, send); e != nil {
		return e
	}
	if routerJob {
		fmt.Fprintln(out, "Tugas baca router diproses; tidak ada perubahan perangkat.")
	} else {
		fmt.Fprintln(out, "Diagnostik connector diproses; kondisi router tetap Belum diketahui.")
	}
	return nil
}
func runJobs(ctx context.Context, dir string, out io.Writer) error {
	lock, e := acquireLock(dir)
	if e != nil {
		return e
	}
	defer lock.Close()
	s, e := load(dir)
	if e != nil {
		return e
	}
	if s.Credential == "" {
		return errors.New("instalasi belum dipasangkan")
	}
	c, e := client(s.CA)
	if e != nil {
		return e
	}
	defer c.CloseIdleConnections()
	r, e := prepare("heartbeat", s, s.Credential)
	if e != nil {
		return e
	}
	if _, e = sendContext(ctx, c, s, "heartbeat", r); e != nil {
		return e
	}
	if e = jobCycle(ctx, s, dir, func(ctx context.Context, op string, p []byte) (jobResponse, error) { return sendJob(ctx, c, s, op, p) }, diagnoseLocal, out); e != nil {
		return e
	}
	if e = routerCycle(ctx, s, dir, c, out); e != nil {
		return e
	}
	return networkCycle(ctx, s, dir, func(ctx context.Context, op string, p []byte) (jobResponse, error) {
		return sendJob(ctx, c, s, "network-"+op, p)
	}, out, applyLocalPPP)
}
