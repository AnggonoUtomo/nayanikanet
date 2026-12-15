# Graf Dependensi

```mermaid
alurchart LR
  V1[VS-001 Sinkronisasi] --> V2[VS-002 Proyek Turunan]
  V2 --> V3[VS-003 Rancangan Tampilan]
  V3 --> V4[VS-004 Konteks Operator]
  V4 --> V5[VS-005 Isolasi]
  V5 --> V6[VS-006 Pendaftaran Awal]
  V6 --> V7[VS-007 Keanggotaan]
  V7 --> V8[VS-008 Dukungan]
  V5 --> V9[VS-009 Pelanggan]
  V9 --> V10[VS-010 Paket/Lokasi]
  V10 --> V11[VS-011 Langganan]
  V11 --> V12[VS-012 Tagihan]
  V12 --> V13[VS-013 Pembayaran]
  V13 --> V14[VS-014 Laporan Tagihan]
  V7 --> V15[VS-015 Profil Koneksi]
  V14 --> V15
  V15 --> V16[VS-016 Pemasangan]
  V16 --> V17[VS-017 Sinyal Berkala]
  V17 --> V18[VS-018 Peminjaman Tugas]
  V18 --> V19[VS-019 Penemuan Data]
  V19 --> V20[VS-020 Pemetaan]
  V20 --> V21[VS-021 Tunnel]
  V21 --> V22[VS-022 Koneksi Langsung/Migrasi]
  V20 --> V23[VS-023 Penghentian/Pemulihan]
  V22 --> V23
  V23 --> V24[VS-024 Uji Coba]
```
