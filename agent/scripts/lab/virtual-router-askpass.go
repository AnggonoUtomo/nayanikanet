// Helper SSH bootstrap lab; keluaran hanya dibaca pipe internal OpenSSH.
package main

import (
	"encoding/json"
	"fmt"
	"os"
	"path/filepath"
)

func main() {
	n := os.Getenv("NN_LAB_ROUTER")
	if n != "6" && n != "7" {
		os.Exit(1)
	}
	exe, err := os.Executable()
	if err != nil {
		os.Exit(1)
	}
	raw, err := os.ReadFile(filepath.Join(filepath.Dir(exe), "router"+n+"-credentials.json"))
	if err != nil {
		os.Exit(1)
	}
	var secret struct {
		Admin string `json:"admin"`
	}
	if json.Unmarshal(raw, &secret) != nil || len(secret.Admin) < 20 {
		os.Exit(1)
	}
	fmt.Println(secret.Admin)
}
