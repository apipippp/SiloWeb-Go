package ingest

import "database/sql"

// Repository khusus penulisan data masuk (telemetri, scan QR, dan kejadian) ke SQLite.
type Repository struct {
	DB *sql.DB
}

func b2i(b bool) int {
	if b {
		return 1
	}
	return 0
}

func (r *Repository) InsertReading(rd ReadingRow) error {
	_, err := r.DB.Exec(
		`INSERT INTO readings(ts, device_id, temperature, humidity, gas_level, risk, fan, buzzer, mode, conveyor, distance_cm, vent)
		 VALUES(?,?,?,?,?,?,?,?,?,?,?,?)`,
		rd.TS, rd.DeviceID, rd.Suhu, rd.Kelembaban, rd.Gas, rd.Risiko,
		b2i(rd.Kipas), b2i(rd.Buzzer), rd.Mode, rd.Konveyor, rd.JarakCM, b2i(rd.Ventilasi),
	)
	return err
}

func (r *Repository) InsertScan(sc ScanRow) (bool, error) {
	res, err := r.DB.Exec(
		`INSERT INTO scans(ts, device_id, batch_id, material, payload, snapshot) VALUES(?,?,?,?,?,?)
		 ON CONFLICT(batch_id) DO UPDATE SET
			ts=excluded.ts,
			device_id=excluded.device_id,
			material=excluded.material,
			payload=CASE WHEN excluded.payload<>'' THEN excluded.payload ELSE scans.payload END,
			snapshot=CASE WHEN excluded.snapshot<>'' THEN excluded.snapshot ELSE scans.snapshot END`,
		sc.TS, sc.DeviceID, sc.BatchID, sc.Material, sc.Payload, sc.Snapshot,
	)
	if err != nil {
		return false, err
	}
	n, _ := res.RowsAffected()
	return n > 0, nil
}

func (r *Repository) InsertEvent(e EventRow) error {
	_, err := r.DB.Exec(
		`INSERT INTO events(ts, device_id, jenis, level, pesan) VALUES(?,?,?,?,?)`,
		e.TS, e.DeviceID, e.Jenis, e.Level, e.Pesan,
	)
	return err
}

func (r *Repository) HasReadings() (bool, error) {
	var n int
	err := r.DB.QueryRow(`SELECT COUNT(*) FROM readings LIMIT 1`).Scan(&n)
	return n > 0, err
}
