package main

import (
	"context"
	"os"
	"os/signal"
	"time"

	"nayanikanet/local-connector/internal/routerreader"
)

func main() {
	parent, stop := signal.NotifyContext(context.Background(), os.Interrupt)
	defer stop()
	ctx, cancel := context.WithTimeout(parent, 30*time.Second)
	defer cancel()
	code := routerreader.Run(ctx, os.Args[1:], os.Stdin, os.Stdout)
	cancel()
	stop()
	os.Exit(code)
}
