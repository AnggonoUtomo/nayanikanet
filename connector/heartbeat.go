package main

import (
	"context"
	"crypto/rand"
	"errors"
	"fmt"
	"io"
	"math/big"
	"os"
	"os/signal"
	"time"
)

type cloudError struct{ status int }

func (e *cloudError) Error() string {
	return fmt.Sprintf("cloud menolak permintaan (HTTP %d); periksa akses, waktu dan versi pada cloud", e.status)
}
func (e *cloudError) permanent() bool {
	switch e.status {
	case 400, 401, 403, 404, 413, 415, 422, 426:
		return true
	}
	return false
}
func interruptContext() (context.Context, context.CancelFunc) {
	return signal.NotifyContext(context.Background(), os.Interrupt, terminationSignal())
}
func waitContext(ctx context.Context, d time.Duration) bool {
	timer := time.NewTimer(d)
	defer timer.Stop()
	select {
	case <-ctx.Done():
		return false
	case <-timer.C:
		return true
	}
}
func jitter(max time.Duration) time.Duration {
	n, e := rand.Int(rand.Reader, big.NewInt(int64(max)))
	if e != nil {
		return 0
	}
	return time.Duration(n.Int64())
}

func heartbeatLoop(ctx context.Context, send func(context.Context) error, wait func(context.Context, time.Duration) bool, random func(time.Duration) time.Duration, out io.Writer) error {
	backoff := 5 * time.Second
	failed := false
	for {
		if ctx.Err() != nil {
			return nil
		}
		e := send(ctx)
		if ctx.Err() != nil {
			return nil
		}
		delay := 30 * time.Second
		if e != nil {
			var local *localStateError
			if errors.As(e, &local) {
				return e
			}
			var ce *cloudError
			if errors.As(e, &ce) && ce.permanent() {
				fmt.Fprintln(out, "Proses dihentikan; periksa akses, waktu atau versi. Tidak ada operasi router.")
				return e
			}
			if !failed {
				fmt.Fprintln(out, "Sinyal belum diterima cloud; mencoba kembali dengan jeda. Periksa DNS/TLS dan sambungan.")
			}
			failed = true
			delay = backoff
			backoff *= 2
			if backoff > 60*time.Second {
				backoff = 60 * time.Second
			}
		} else {
			if failed {
				fmt.Fprintln(out, "Pengiriman sinyal pulih; kondisi router tetap Belum diketahui.")
			}
			failed = false
			backoff = 5 * time.Second
		}
		if !wait(ctx, delay+random(3*time.Second)) {
			return nil
		}
	}
}
func runHeartbeat(ctx context.Context, dir string, out io.Writer) error {
	lock, e := acquireLock(dir)
	if e != nil {
		return e
	}
	defer lock.Close()
	s, e := load(dir)
	if e != nil {
		return e
	}
	if s.Connector == "" || s.Credential == "" {
		return errors.New("instalasi belum dipasangkan")
	}
	c, e := client(s.CA)
	if e != nil {
		return e
	}
	defer c.CloseIdleConnections()
	fmt.Fprintln(out, "Sinyal berkala dimulai. Tugas router hanya membaca melalui API-SSL.")
	return heartbeatLoop(ctx, func(ctx context.Context) error {
		r, e := prepare("heartbeat", s, s.Credential)
		if e != nil {
			return e
		}
		_, e = sendContext(ctx, c, s, "heartbeat", r)
		if e != nil {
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
	}, waitContext, jitter, out)
}
