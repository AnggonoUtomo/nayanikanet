package main

import (
	"context"
	"errors"
	"io"
	"os"
	"sync"
	"syscall"
	"unsafe"
)

// Windows SCM dipanggil melalui API sistem; identitas tetap DPAPI akun layanan.
type serviceEntry struct {
	name *uint16
	main uintptr
}
type serviceStatus struct{ kind, state, accepted, exit, specific, checkpoint, hint uint32 }

func terminationSignal() os.Signal { return os.Interrupt }
func runService(dir string, out io.Writer) error {
	dll := syscall.NewLazyDLL("advapi32.dll")
	register := dll.NewProc("RegisterServiceCtrlHandlerExW")
	set := dll.NewProc("SetServiceStatus")
	start := dll.NewProc("StartServiceCtrlDispatcherW")
	name, _ := syscall.UTF16PtrFromString("NusaNetConnector")
	var mu sync.Mutex
	var handle uintptr
	current := serviceStatus{kind: 0x10, state: 2, hint: 20000}
	ctx, cancel := context.WithCancel(context.Background())
	defer cancel()
	report := func(state, accepted, exit uint32) {
		mu.Lock()
		defer mu.Unlock()
		current.state = state
		current.accepted = accepted
		current.exit = exit
		current.hint = 0
		if state == 3 {
			current.hint = 20000
		}
		set.Call(handle, uintptr(unsafe.Pointer(&current)))
	}
	handler := syscall.NewCallback(func(control, event uint32, data, context uintptr) uintptr {
		switch control {
		case 1, 5:
			report(3, 0, 0)
			cancel()
		case 4:
			mu.Lock()
			set.Call(handle, uintptr(unsafe.Pointer(&current)))
			mu.Unlock()
		}
		return 0
	})
	var result error
	main := syscall.NewCallback(func(argc uint32, argv uintptr) uintptr {
		handle, _, _ = register.Call(uintptr(unsafe.Pointer(name)), handler, 0)
		if handle == 0 {
			result = errors.New("pendaftaran layanan Windows gagal")
			return 0
		}
		report(2, 0, 0)
		report(4, 1|4, 0)
		result = runHeartbeat(ctx, dir, out)
		code := uint32(0)
		var ce *cloudError
		var local *localStateError
		if result != nil && !(errors.As(result, &ce) && ce.permanent()) && !errors.As(result, &local) {
			code = 1
		}
		report(1, 0, code)
		return 0
	})
	entries := []serviceEntry{{name, main}, {nil, 0}}
	ok, _, _ := start.Call(uintptr(unsafe.Pointer(&entries[0])))
	if ok == 0 {
		return errors.New("perintah service hanya dijalankan Windows SCM; gunakan run untuk pemeriksaan interaktif")
	}
	return result
}
