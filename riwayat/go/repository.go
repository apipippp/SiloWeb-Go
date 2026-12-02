package riwayat

import "database/sql"

// Repository menangani query database khusus modul Riwayat & Tracking batch.
type Repository struct {
	DB *sql.DB
}

func (r *Repository) RecentScans(limit int) ([]Scan, error) {
	rows, err := r.DB.Query(
		`SELECT id, ts, device_id, batch_id, material, snapshot
		 FROM scans ORDER BY ts DESC, id DESC LIMIT ?`,
		limit,
	)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	out := []Scan{}
	for rows.Next() {
		var x Scan
		if err := rows.Scan(&x.ID, &x.TS, &x.DeviceID, &x.BatchID, &x.Material, &x.Snapshot); err != nil {
			return nil, err
		}
		out = append(out, x)
	}
	return out, rows.Err()
}

func (r *Repository) RecentTracking(limit int) ([]Scan, error) {
	return r.queryTracking(
		`SELECT id, ts, device_id, batch_id, material, payload, snapshot
		 FROM scans WHERE payload <> '' ORDER BY ts DESC, id DESC LIMIT ?`,
		limit,
	)
}

func (r *Repository) TrackingByBatch(batch string) (*Scan, error) {
	list, err := r.queryTracking(
		`SELECT id, ts, device_id, batch_id, material, payload, snapshot
		 FROM scans WHERE batch_id = ? AND payload <> ''`,
		batch,
	)
	if err != nil || len(list) == 0 {
		return nil, err
	}
	return &list[0], nil
}

func (r *Repository) queryTracking(q string, arg any) ([]Scan, error) {
	rows, err := r.DB.Query(q, arg)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	out := []Scan{}
	for rows.Next() {
		var x Scan
		if err := rows.Scan(&x.ID, &x.TS, &x.DeviceID, &x.BatchID, &x.Material, &x.Payload, &x.Snapshot); err != nil {
			return nil, err
		}
		out = append(out, x)
	}
	return out, rows.Err()
}
