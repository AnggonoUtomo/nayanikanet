package main

import (
	"errors"
	"io"
	"os"
	"path/filepath"
	"syscall"
)

func sealLocal(_ string, _ string, data []byte) ([]byte, error) { return protect(data) }
func openLocal(_ string, _ string, data []byte) ([]byte, error) { return unprotect(data) }
func syncPrivateDirectory(_ string) error                       { return nil }
func acquireLock(dir string) (io.Closer, error) {
	if e := ensurePrivateDir(dir); e != nil {
		return nil, e
	}
	path := filepath.Join(dir, "connector.lock")
	if _, e := os.Lstat(path); e == nil {
		if e = checkPrivate(dir, path); e != nil {
			return nil, e
		}
	}
	p, e := syscall.UTF16PtrFromString(path)
	if e != nil {
		return nil, errors.New("jalur proses tidak sah")
	}
	h, e := syscall.CreateFile(p, syscall.GENERIC_READ|syscall.GENERIC_WRITE, 0, nil, syscall.OPEN_ALWAYS, syscall.FILE_ATTRIBUTE_NORMAL, 0)
	if e != nil {
		return nil, errors.New("proses lain sedang memakai identitas atau kunci proses tidak tersedia")
	}
	return os.NewFile(uintptr(h), path), nil
}
