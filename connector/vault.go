package main

import (
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net"
	"os"
	"path/filepath"
	"regexp"
)

type routerSecret struct {
	Reference  string `json:"reference,omitempty"`
	Host       string `json:"host"`
	Port       int    `json:"port"`
	Username   string `json:"username"`
	Password   string `json:"password"`
	CA         string `json:"ca,omitempty"`
	ServerName string `json:"server_name,omitempty"`
}

var localReference = regexp.MustCompile(`^[a-z0-9][a-z0-9_-]{0,63}$`)

func ensurePrivateDir(dir string) error {
	if st, e := os.Lstat(dir); e == nil {
		if !st.IsDir() {
			return errors.New("direktori privat tidak sah")
		}
		if e = checkPrivate(dir, dir); e != nil {
			return e
		}
	} else if !os.IsNotExist(e) {
		return errors.New("direktori privat tidak tersedia")
	}
	return secureDir(dir)
}

func writePrivate(dir, name string, data []byte) error {
	if e := ensurePrivateDir(dir); e != nil {
		return e
	}
	path := filepath.Join(dir, name)
	if _, e := os.Lstat(path); e == nil {
		if e = checkPrivate(dir, path); e != nil {
			return e
		}
	} else if !os.IsNotExist(e) {
		return errors.New("penyimpanan lokal tidak tersedia")
	}
	f, e := os.CreateTemp(dir, ".nusanet-")
	if e != nil {
		return errors.New("penyimpanan privat tidak tersedia")
	}
	tmp := f.Name()
	defer os.Remove(tmp)
	if e = f.Chmod(0600); e == nil {
		_, e = f.Write(data)
	}
	if e == nil {
		e = f.Sync()
	}
	closeErr := f.Close()
	if e != nil || closeErr != nil {
		return errors.New("penyimpanan privat gagal")
	}
	if os.Rename(tmp, path) != nil {
		return errors.New("pemindahan berkas privat gagal")
	}
	return syncPrivateDirectory(dir)
}
func readPrivate(dir, name string, max int64) ([]byte, error) {
	path := filepath.Join(dir, name)
	if e := checkPrivate(dir, path); e != nil {
		return nil, e
	}
	f, e := os.Open(path)
	if e != nil {
		return nil, errors.New("berkas privat tidak dapat dibaca")
	}
	defer f.Close()
	b, e := io.ReadAll(io.LimitReader(f, max+1))
	if e != nil || int64(len(b)) > max {
		return nil, errors.New("berkas privat tidak sah")
	}
	return b, nil
}
func vaultCommand(command, dir, reference string, in io.Reader, out io.Writer) error {
	if !localReference.MatchString(reference) {
		return errors.New("referensi lokal wajib huruf kecil, angka, garis bawah atau tanda hubung; maksimal 64 karakter")
	}
	lock, e := acquireLock(dir)
	if e != nil {
		return e
	}
	defer lock.Close()
	if command != "secret-put" && command != "writer-put" {
		return errors.New("perintah penyimpanan tidak tersedia")
	}
	var s routerSecret
	dec := json.NewDecoder(io.LimitReader(in, 8193))
	dec.DisallowUnknownFields()
	if dec.Decode(&s) != nil {
		return errors.New("isian lokal tidak sah; gunakan JSON melalui stdin")
	}
	var trailing any
	if dec.Decode(&trailing) != io.EOF {
		return errors.New("isian lokal terlalu panjang atau tidak sah")
	}
	hostOK := net.ParseIP(s.Host) != nil || regexp.MustCompile(`^[A-Za-z0-9][A-Za-z0-9.-]{0,252}$`).MatchString(s.Host)
	if !hostOK || s.Port < 1 || s.Port > 65535 || len(s.Username) < 1 || len(s.Username) > 128 || len(s.Password) < 1 || len(s.Password) > 512 {
		return errors.New("alamat, port atau kredensial lokal tidak sah")
	}
	s.Reference = reference
	plain, e := json.Marshal(s)
	if e != nil {
		return errors.New("isian lokal tidak sah")
	}
	purpose, folder := "router:", "router-secrets"
	if command == "writer-put" {
		purpose, folder = "writer:", "router-writers"
	}
	sealed, e := sealLocal(dir, purpose+reference, plain)
	if e != nil {
		return e
	}
	target := filepath.Join(dir, folder)
	if e = writePrivate(target, reference+".dat", sealed); e != nil {
		return e
	}
	fmt.Fprintln(out, "Kredensial disimpan terenkripsi secara lokal. Tidak ada pengiriman atau koneksi router.")
	return nil
}
func readRouterSecret(dir, reference string) (routerSecret, error) {
	if !localReference.MatchString(reference) {
		return routerSecret{}, errors.New("referensi lokal tidak sah")
	}
	b, e := readPrivate(filepath.Join(dir, "router-secrets"), reference+".dat", 8192)
	if e != nil {
		return routerSecret{}, e
	}
	plain, e := openLocal(dir, "router:"+reference, b)
	if e != nil {
		return routerSecret{}, e
	}
	var s routerSecret
	if json.Unmarshal(plain, &s) != nil || s.Reference != reference {
		return routerSecret{}, errors.New("data lokal tidak cocok")
	}
	return s, nil
}
