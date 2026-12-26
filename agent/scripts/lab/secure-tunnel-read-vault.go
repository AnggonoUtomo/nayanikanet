// Helper khusus lab: rahasia DPAPI hanya diteruskan ke stdin PHP, bukan stdout.
package main

import (
 "bytes"
 "encoding/json"
 "fmt"
 "os"
 "os/exec"
 "path/filepath"
)

func main() {
 root, e := os.Getwd()
 fail := func(){fmt.Println(`{"status":"FAIL","stage":"LOCAL_LAB_INPUT"}`);os.Exit(1)}
 if e != nil {fail()}
 private:=filepath.Join(root,`storage\app\private\secure-tunnel\TASK-NN-021`)
 secret,e:=readRouterSecret(filepath.Join(root,`storage\app\private\router-lab\TASK-NN-LAB-001\connector-state`),"router-lab-utama")
 if e!=nil || secret.Host!="192.168.88.1" || secret.Port!=8729 || secret.Username!="nusanet-lab-read" {fail()}
 ca,e:=os.ReadFile(secret.CA);if e!=nil {fail()}
 baseline,e:=os.ReadFile(filepath.Join(private,`router-preflight\before.json`));if e!=nil {fail()}
 var before struct {Observation struct{Fingerprint string `json:"fingerprint"`} `json:"observation"`}
 if json.Unmarshal(baseline,&before)!=nil || len(before.Observation.Fingerprint)!=64 {fail()}
 input,_:=json.Marshal(map[string]string{"username":secret.Username,"password":secret.Password,"ca_pem":string(ca),"fingerprint":before.Observation.Fingerprint})
 cmd:=exec.Command(`C:\laragon\bin\php\php-8.4.16-Win32-vs17-x64\php.exe`,filepath.Join(root,`agent\scripts\lab\secure-tunnel-acceptance.php`))
 cmd.Stdin=bytes.NewReader(input)
 var out,err bytes.Buffer;cmd.Stdout=&out;cmd.Stderr=&err
 runErr:=cmd.Run()
 if err.Len()!=0 {fail()}
 // Penerima hanya boleh mengembalikan bukti aman berbentuk JSON.
 var proof map[string]any
 if json.Unmarshal(out.Bytes(),&proof)!=nil {fail()}
 fmt.Println(string(out.Bytes()))
 if runErr!=nil {os.Exit(1)}
}
