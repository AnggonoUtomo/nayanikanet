package main

import (
	"context"
	"errors"
	"io"
	"testing"
	"time"
)

func TestHeartbeatLoopRecoversAndStopsOnRevocation(t *testing.T) {
	calls := 0
	waits := []time.Duration{}
	terminal := &cloudError{status: 401}
	e := heartbeatLoop(context.Background(), func(context.Context) error {
		calls++
		switch calls {
		case 1, 2:
			return errors.New("jaringan terputus")
		case 3:
			return nil
		default:
			return terminal
		}
	}, func(_ context.Context, d time.Duration) bool { waits = append(waits, d); return true }, func(time.Duration) time.Duration { return 0 }, io.Discard)
	if !errors.Is(e, terminal) || calls != 4 || len(waits) != 3 || waits[0] != 5*time.Second || waits[1] != 10*time.Second || waits[2] != 30*time.Second {
		t.Fatal("Pemulihan/jeda/berhenti tidak sesuai")
	}
	ctx, cancel := context.WithCancel(context.Background())
	cancel()
	if e := heartbeatLoop(ctx, func(context.Context) error { t.Fatal("Proses yang dihentikan mengirim sinyal"); return nil }, waitContext, func(time.Duration) time.Duration { return 0 }, io.Discard); e != nil {
		t.Fatal(e)
	}
}
