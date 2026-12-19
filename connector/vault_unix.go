//go:build !windows

package main

import (
	"crypto/aes"
	"crypto/cipher"
	"crypto/rand"
	"errors"
	"io"
	"os"
	"path/filepath"
	"syscall"
)

func localKey(dir string) ([]byte, error) {
	if e := ensurePrivateDir(dir); e != nil {
		return nil, e
	}
	path := filepath.Join(dir, "router-vault.key")
	if _, e := os.Lstat(path); os.IsNotExist(e) {
		// Kunci hilang bersama data lama harus diperiksa, tidak diganti diam-diam.
		if _, err := os.Lstat(filepath.Join(dir, "job-journal.dat")); err == nil {
			return nil, errors.New("kunci lokal hilang; pemrosesan dihentikan")
		}
		if entries, err := os.ReadDir(filepath.Join(dir, "router-secrets")); err == nil && len(entries) > 0 {
			return nil, errors.New("kunci lokal hilang; pemrosesan dihentikan")
		}
		key := make([]byte, 32)
		if _, e = rand.Read(key); e != nil {
			return nil, errors.New("kunci lokal tidak tersedia")
		}
		f, e := os.OpenFile(path, os.O_WRONLY|os.O_CREATE|os.O_EXCL, 0600)
		if e != nil {
			return nil, errors.New("kunci lokal tidak dapat dibuat")
		}
		_, e = f.Write(key)
		if e == nil {
			e = f.Sync()
		}
		ce := f.Close()
		if e != nil || ce != nil {
			return nil, errors.New("kunci lokal gagal disimpan")
		}
		if e = syncPrivateDirectory(dir); e != nil {
			return nil, e
		}
	}
	key, e := readPrivate(dir, "router-vault.key", 32)
	if e != nil || len(key) != 32 {
		return nil, errors.New("kunci lokal tidak sah atau izinnya tidak privat")
	}
	return key, nil
}
func localCipher(dir string) (cipher.AEAD, error) {
	key, e := localKey(dir)
	if e != nil {
		return nil, e
	}
	block, e := aes.NewCipher(key)
	if e != nil {
		return nil, errors.New("penyimpanan lokal tidak tersedia")
	}
	return cipher.NewGCMWithRandomNonce(block)
}
func sealLocal(dir, context string, data []byte) ([]byte, error) {
	a, e := localCipher(dir)
	if e != nil {
		return nil, e
	}
	return a.Seal(nil, nil, data, []byte(context)), nil
}
func openLocal(dir, context string, data []byte) ([]byte, error) {
	a, e := localCipher(dir)
	if e != nil {
		return nil, e
	}
	plain, e := a.Open(nil, nil, data, []byte(context))
	if e != nil {
		return nil, errors.New("berkas lokal rusak atau kunci tidak cocok")
	}
	return plain, nil
}
func syncPrivateDirectory(dir string) error {
	f, e := os.Open(dir)
	if e != nil {
		return errors.New("direktori privat tidak dapat dibaca")
	}
	defer f.Close()
	if f.Sync() != nil {
		return errors.New("direktori privat gagal disimpan")
	}
	return nil
}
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
	f, e := os.OpenFile(path, os.O_CREATE|os.O_RDWR, 0600)
	if e != nil {
		return nil, errors.New("kunci proses tidak tersedia")
	}
	if syscall.Flock(int(f.Fd()), syscall.LOCK_EX|syscall.LOCK_NB) != nil {
		f.Close()
		return nil, errors.New("proses lain sedang memakai identitas")
	}
	return f, nil
}
