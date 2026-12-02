# Silo SCM Web — Go API + Native PHP (Vertical Slice / Per Job)

Dashboard monitoring dan kendali **Silo Raw Material & Conveyor PID** dalam **1 folder repo terpadu**:
- **Backend utama:** Go (`Fiber v3` + `SQLite` + `Paho MQTT` + `JWT`)
- **Frontend:** **PHP polos (Native PHP)** — tanpa Laravel, tanpa Composer, tanpa `vendor/`.
- **Arsitektur Vertical Slice sejati:** tiap folder job (`ringkasan/`, `riwayat/`, `kendali/`, `kamera/`) memiliki **model, query SQLite (`repository.go`), handler Go, view PHP, dan JS/CSS sendiri** — tidak menumpuk di satu file `store.go` atau `model.go` raksasa.

## Struktur Folder

```text
silo-web-go/
├── go.mod / go.sum                 # Modul Go utama di root
├── .env.example                    # Konfigurasi bersama Go & PHP
├── cmd/api/main.go                 # Entry point: buka DB & rakit semua modul job
│
├── core/                           # Infrastruktur lintas-job saja (tanpa query fitur!)
│   ├── auth/                       # model.go, repository.go, handler.go (JWT, login, health)
│   ├── config/                     # Loader .env & threshold
│   ├── db/                         # Koneksi SQLite, skema tabel & retensi data
│   ├── httpx/                      # Helper respons JSON seragam
│   ├── ingest/                     # model.go, repository.go, service.go (tulis data masuk)
│   ├── mqtt/                       # Klien broker MQTT (subscribe & publish)
│   ├── risk/                       # Klasifikasi risiko & histeresis ventilasi (+ test)
│   └── sim/                        # Mode simulator lokal tanpa perangkat keras
│
├── ringkasan/                      # JOB: Monitoring Sensor, Grafik & Log
│   ├── go/                         # model.go, repository.go, stats.go (+ test), handler.go
│   ├── php/index.php               # Tampilan dashboard sensor
│   └── assets/ringkasan.js         # Polling sensor & Chart.js
│
├── riwayat/                        # JOB: Riwayat Tracking & Detail Batch QR
│   ├── go/                         # model.go, repository.go, handler.go
│   ├── php/index.php & detail.php  # Tabel riwayat & halaman detail batch
│   └── assets/riwayat.js           # Fetch tabel, detail, peta & snapshot
│
├── kendali/                        # JOB: Kontrol Aktuator & Mode Operasi
│   ├── go/handler.go               # POST /api/kontrol (fan, vent, mode, conveyor, reject)
│   ├── php/index.php               # Mode AUTO/MANUAL, Kipas, Ventilasi, Konveyor, Servo Rejector
│   └── assets/kendali.js           # Pengirim perintah kontrol & status aktuator
│
├── kamera/                         # JOB: Live Kamera Konveyor & Galeri Snapshot
│   ├── go/                         # model.go, repository.go, handler.go (100% mandiri!)
│   ├── php/index.php               # Live stream MJPEG + status ESP32 + galeri foto
│   └── assets/kamera.css & kamera.js
│
├── shared/                         # Komponen tipis bersama frontend PHP
│   ├── php/config.php, token.php, layout.php
│   └── assets/dashboard.css, silo.js
│
└── web/index.php                   # Front-controller PHP polos (routing + static assets)
```

## Cara Menjalankan Lokal

1. Salin `.env.example` menjadi `.env`:
   ```bash
   cp .env.example .env
   ```
   *(Untuk uji coba tanpa ESP32/MQTT, ubah `SIMULATOR=true` di `.env`.)*

2. Jalankan **Backend Go** (Terminal 1):
   ```bash
   go run ./cmd/api
   ```

3. Jalankan **Frontend PHP Native** (Terminal 2):
   ```bash
   php -S 0.0.0.0:8000 web/index.php
   ```
   Buka di browser: `http://localhost:8000`

## Pengujian & Build ARM64 (Raspberry Pi)

```bash
go test ./...
GOOS=linux GOARCH=arm64 go build -o silo-api-arm64 ./cmd/api
```
