package main

import (
	"context"
	"nayanikanet/local-connector/internal/routerreader"
	"os"
)

func main() {
	os.Exit(routerreader.RunNetworkJob(context.Background(), os.Args[1:], os.Stdin, os.Stdout))
}
