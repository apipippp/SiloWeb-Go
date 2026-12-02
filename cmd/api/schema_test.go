package main

import (
	"testing"
	"time"

	"silo-web-go/core/auth"
	"silo-web-go/core/db"
	"silo-web-go/core/ingest"
	kamera "silo-web-go/kamera/go"
	ringkasan "silo-web-go/ringkasan/go"
	riwayat "silo-web-go/riwayat/go"
)

// TestSchemaRepositoriesCompatible memastikan seluruh repository lintas folder
// (auth, ingest, ringkasan, riwayat, kamera) selalu sinkron terhadap skema SQLite.
func TestSchemaRepositoriesCompatible(t *testing.T) {
	conn, err := db.Open(":memory:")
	if err != nil {
		t.Fatalf("db.Open(:memory:) gagal: %v", err)
	}
	defer conn.Close()

	now := time.Now().Unix()

	// 1. Auth repository
	authRepo := &auth.Repository{DB: conn}
	if err := authRepo.UpsertUser("admin@silo.local", "Admin", "hash"); err != nil {
		t.Fatalf("UpsertUser gagal: %v", err)
	}
	u, err := authRepo.UserByEmail("admin@silo.local")
	if err != nil || u == nil || u.Email != "admin@silo.local" {
		t.Fatalf("UserByEmail gagal: u=%+v err=%v", u, err)
	}

	// 2. Ingest repository (tulis readings, scans, events)
	ingRepo := &ingest.Repository{DB: conn}
	if err := ingRepo.InsertReading(ingest.ReadingRow{
		TS: now, DeviceID: "silo-01", Suhu: 31.5, Kelembaban: 60, Gas: 1100,
		Risiko: "NORMAL", Kipas: true, Ventilasi: false, Buzzer: false,
		Mode: "AUTO", Konveyor: "RUNNING", JarakCM: 20.4,
	}); err != nil {
		t.Fatalf("InsertReading gagal: %v", err)
	}
	ok, err := ingRepo.InsertScan(ingest.ScanRow{
		TS: now, DeviceID: "silo-01", BatchID: "BOX-2612-001", Material: "Arabika",
		Payload: `{"id":"BOX-2612-001","var":"Arabika"}`, Snapshot: "/api/snapshots/BOX-2612-001.jpg",
	})
	if err != nil || !ok {
		t.Fatalf("InsertScan gagal: ok=%v err=%v", ok, err)
	}
	if err := ingRepo.InsertEvent(ingest.EventRow{
		TS: now, DeviceID: "silo-01", Jenis: "barang", Level: "INFO", Pesan: "Tes batch",
	}); err != nil {
		t.Fatalf("InsertEvent gagal: %v", err)
	}

	// 3. Ringkasan repository
	ringRepo := &ringkasan.Repository{DB: conn}
	rd, err := ringRepo.LatestReading()
	if err != nil || rd == nil || rd.Suhu != 31.5 || !rd.Kipas {
		t.Fatalf("LatestReading mismatch: rd=%+v err=%v", rd, err)
	}
	if rs, err := ringRepo.ReadingsSince(now - 60); err != nil || len(rs) != 1 {
		t.Fatalf("ReadingsSince mismatch: len=%d err=%v", len(rs), err)
	}
	if evs, err := ringRepo.RecentEvents(5); err != nil || len(evs) != 1 {
		t.Fatalf("RecentEvents mismatch: len=%d err=%v", len(evs), err)
	}
	if n, err := ringRepo.CountScans(); err != nil || n != 1 {
		t.Fatalf("CountScans mismatch: n=%d err=%v", n, err)
	}

	// 4. Riwayat repository
	riwRepo := &riwayat.Repository{DB: conn}
	if list, err := riwRepo.RecentTracking(10); err != nil || len(list) != 1 {
		t.Fatalf("RecentTracking mismatch: len=%d err=%v", len(list), err)
	}
	if det, err := riwRepo.TrackingByBatch("BOX-2612-001"); err != nil || det == nil {
		t.Fatalf("TrackingByBatch mismatch: det=%+v err=%v", det, err)
	}

	// 5. Kamera repository
	camRepo := &kamera.Repository{DB: conn}
	if snaps, err := camRepo.DaftarSnapshot(10); err != nil || len(snaps) != 1 || snaps[0].BatchID != "BOX-2612-001" {
		t.Fatalf("DaftarSnapshot mismatch: snaps=%+v err=%v", snaps, err)
	}
}
