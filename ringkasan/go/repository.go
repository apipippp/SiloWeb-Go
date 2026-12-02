package ringkasan

import (
	"database/sql"
	"errors"
)

// Repository menangani semua query database khusus modul Ringkasan (monitoring & grafik).
type Repository struct {
	DB *sql.DB
}

const readingCols = `id, ts, device_id, temperature, humidity, gas_level, risk, fan, buzzer, mode, conveyor, distance_cm, vent`

type scanner interface{ Scan(dest ...any) error }

func scanReading(sc scanner) (Reading, error) {
	var r Reading
	var fan, buz, vent int
	err := sc.Scan(&r.ID, &r.TS, &r.DeviceID, &r.Suhu, &r.Kelembaban, &r.Gas, &r.Risiko, &fan, &buz, &r.Mode, &r.Konveyor, &r.JarakCM, &vent)
	r.Kipas, r.Buzzer, r.Ventilasi = fan == 1, buz == 1, vent == 1
	return r, err
}

func (r *Repository) LatestReading() (*Reading, error) {
	row := r.DB.QueryRow(`SELECT ` + readingCols + ` FROM readings ORDER BY ts DESC, id DESC LIMIT 1`)
	rd, err := scanReading(row)
	if errors.Is(err, sql.ErrNoRows) {
		return nil, nil
	}
	if err != nil {
		return nil, err
	}
	return &rd, nil
}

func (r *Repository) ReadingsSince(ts int64) ([]Reading, error) {
	rows, err := r.DB.Query(`SELECT `+readingCols+` FROM readings WHERE ts >= ? ORDER BY ts ASC, id ASC`, ts)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	var out []Reading
	for rows.Next() {
		rd, err := scanReading(rows)
		if err != nil {
			return nil, err
		}
		out = append(out, rd)
	}
	return out, rows.Err()
}

func (r *Repository) CountScans() (int, error) {
	var n int
	err := r.DB.QueryRow(`SELECT COUNT(*) FROM scans`).Scan(&n)
	return n, err
}

func (r *Repository) CountScansSince(ts int64) (int, error) {
	var n int
	err := r.DB.QueryRow(`SELECT COUNT(*) FROM scans WHERE ts >= ?`, ts).Scan(&n)
	return n, err
}

func (r *Repository) LastScan() (*ScanSummary, error) {
	var s ScanSummary
	err := r.DB.QueryRow(`SELECT id, ts, device_id, batch_id, material, snapshot FROM scans ORDER BY ts DESC, id DESC LIMIT 1`).
		Scan(&s.ID, &s.TS, &s.DeviceID, &s.BatchID, &s.Material, &s.Snapshot)
	if errors.Is(err, sql.ErrNoRows) {
		return nil, nil
	}
	if err != nil {
		return nil, err
	}
	return &s, nil
}

func (r *Repository) ScanTimesSince(ts int64) ([]ScanTime, error) {
	rows, err := r.DB.Query(`SELECT ts FROM scans WHERE ts >= ? ORDER BY ts ASC`, ts)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	var out []ScanTime
	for rows.Next() {
		var st ScanTime
		if err := rows.Scan(&st.TS); err != nil {
			return nil, err
		}
		out = append(out, st)
	}
	return out, rows.Err()
}

func (r *Repository) RecentEvents(limit int) ([]Event, error) {
	rows, err := r.DB.Query(`SELECT id, ts, device_id, jenis, level, pesan FROM events ORDER BY ts DESC, id DESC LIMIT ?`, limit)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	out := []Event{}
	for rows.Next() {
		var e Event
		if err := rows.Scan(&e.ID, &e.TS, &e.DeviceID, &e.Jenis, &e.Level, &e.Pesan); err != nil {
			return nil, err
		}
		out = append(out, e)
	}
	return out, rows.Err()
}
