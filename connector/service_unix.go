//go:build !windows

package main

import (
	"errors"
	"io"
	"os"
	"syscall"
)

func terminationSignal() os.Signal { return syscall.SIGTERM }
func runService(_ string, _ io.Writer) error {
	return errors.New("gunakan run melalui unit systemd pada Linux")
}
