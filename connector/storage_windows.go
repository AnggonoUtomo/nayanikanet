package main

import (
	"errors"
	"os"
	"syscall"
	"unsafe"
)

type dataBlob struct {
	Size uint32
	Data *byte
}

var crypt32 = syscall.NewLazyDLL("crypt32.dll")
var protectData = crypt32.NewProc("CryptProtectData")
var unprotectData = crypt32.NewProc("CryptUnprotectData")
var freeLocal = syscall.NewLazyDLL("kernel32.dll").NewProc("LocalFree")

func secureDir(dir string) error {
	if st, e := os.Lstat(dir); e == nil && !st.IsDir() {
		return errors.New("direktori identitas tidak sah")
	}
	if os.MkdirAll(dir, 0700) != nil {
		return errors.New("direktori identitas tidak tersedia")
	}
	return nil
}
func checkPrivate(dir, path string) error {
	for _, p := range []string{dir, path} {
		st, e := os.Lstat(p)
		if e != nil || st.Mode()&os.ModeSymlink != 0 {
			return errors.New("jalur identitas tidak sah")
		}
	}
	return nil
}
func dpapi(b []byte, encrypt bool) ([]byte, error) {
	if len(b) == 0 {
		return nil, errors.New("identitas kosong")
	}
	input := dataBlob{uint32(len(b)), &b[0]}
	var output dataBlob
	proc := protectData
	if !encrypt {
		proc = unprotectData
	}
	ok, _, _ := proc.Call(uintptr(unsafe.Pointer(&input)), 0, 0, 0, 0, 1, uintptr(unsafe.Pointer(&output)))
	if ok == 0 {
		return nil, errors.New("DPAPI gagal; gunakan akun Windows pemilik instalasi")
	}
	defer freeLocal.Call(uintptr(unsafe.Pointer(output.Data)))
	return append([]byte(nil), unsafe.Slice(output.Data, int(output.Size))...), nil
}
func protect(b []byte) ([]byte, error)   { return dpapi(b, true) }
func unprotect(b []byte) ([]byte, error) { return dpapi(b, false) }
