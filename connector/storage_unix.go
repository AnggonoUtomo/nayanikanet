//go:build !windows

package main

import (
	"errors"
	"os"
)

func secureDir(dir string) error {
	if st, e := os.Lstat(dir); e == nil && !st.IsDir() {
		return errors.New("direktori identitas tidak sah")
	}
	if os.MkdirAll(dir, 0700) != nil || os.Chmod(dir, 0700) != nil {
		return errors.New("direktori privat tidak tersedia")
	}
	return nil
}
func checkPrivate(dir, path string) error {
	for _, p := range []string{dir, path} {
		st, e := os.Lstat(p)
		if e != nil || st.Mode()&os.ModeSymlink != 0 || st.Mode().Perm()&0077 != 0 {
			return errors.New("izin identitas wajib privat: direktori 0700 dan berkas 0600")
		}
	}
	return nil
}
func protect(b []byte) ([]byte, error)   { return b, nil }
func unprotect(b []byte) ([]byte, error) { return b, nil }
