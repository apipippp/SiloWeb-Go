# Silo SCM Web — Go API + Native PHP (Feature / Job-Based)

Dashboard monitoring dan kendali **Silo Raw Material & Conveyor PID** dalam **1 folder repo terpadu**:
- **Backend utama:** Go (`Fiber v3` + `SQLite` + `Paho MQTT` + `JWT`)
- **Frontend:** **PHP polos (Native PHP)** — tanpa Laravel, tanpa Composer, tanpa `vendor/`.
- **Struktur eksplisit berbasis job/fungsi:** tiap fungsi backend (`auth`, `mqtt`, `store`, `risk`, `stats`, dll.) dan tiap menu (`ringkasan`, `riwayat`, `kendali`, `kamera`) dipisah di foldernya sendiri tanpa duplikasi.

## Struktur Folder

```text
silo-web-go/
├── go.mod / go.sum                 # Modul Go utama di root
├── .env.example                    # Konfigurasi bersama Go & PHP
├── cmd/api/main.go                 # Entry point server Go Fiber
│
├── core/                           # Modul fungsi inti Go (dipisah per tanggung jawab)
│   ├── auth/                       # JWT middleware, login, profil, health
│   ├── config/                     # Loader .env & threshold sensor
│   ├── httpx/                      # Helper respons JSON seragam
│   ├── model/                      # Struct Reading, Scan, Event, User
│   ├── mqtt/                       # Klien broker MQTT (Pub/Sub)
│   ├── risk/                       # Klasifikasi risiko & histeresis ventilasi
│   ├── service/                    # Pemrosesan telemetri & scan masuk
│   ├── sim/                        # Mode simulator data lokal
│   ├── stats/                      # Agregasi grafik & statistik
│   └── store/                      # Repository SQLite
│
├── ringkasan/                      # JOB: Monitoring Sensor, Grafik & Log
│   ├── go/handler.go               # GET /api/telemetri/terbaru, /riwayat, /statistik, /kejadian
│   ├── php/index.php               # Tampilan dashboard sensor
│   └── assets/ringkasan.js         # Polling sensor & Chart.js (murni monitoring)
│
├── riwayat/                        # JOB: Riwayat Tracking & Detail Batch QR
│   ├── go/handler.go               # GET /api/barang, /api/tracking, /api/tracking/:kode
│   ├── php/index.php & detail.php  # Tabel riwayat & halaman detail batch
│   └── assets/riwayat.js           # Fetch tabel, detail, peta & snapshot
│
├── kendali/                        # JOB: Kontrol Aktuator & Mode Operasi (eksplisit tanpa sensor)
│   ├── go/handler.go               # POST /api/kontrol (fan, vent, mode, conveyor, reject)
│   ├── php/index.php               # Mode AUTO/MANUAL, Kipas, Ventilasi, Konveyor, Servo Rejector
│   └── assets/kendali.js           # Pengirim perintah kontrol & status aktuator
│
├── kamera/                         # JOB: Live Kamera Konveyor & Galeri Snapshot
│   ├── go/handler.go               # GET /api/snapshots/:file & /api/kamera/snapshots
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
