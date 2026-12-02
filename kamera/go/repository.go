package kamera

import "database/sql"

// Repository menangani query database khusus modul Kamera (snapshot barang VALID).
type Repository struct {
	DB *sql.DB
}

func (r *Repository) DaftarSnapshot(limit int) ([]SnapshotItem, error) {
	rows, err := r.DB.Query(
		`SELECT batch_id, material, ts, snapshot
		 FROM scans
		 WHERE snapshot <> ''
		 ORDER BY ts DESC, id DESC
		 LIMIT ?`,
		limit,
	)
	if err != nil {
		return nil, err
	}
	defer rows.Close()

	out := []SnapshotItem{}
	for rows.Next() {
		var it SnapshotItem
		if err := rows.Scan(&it.BatchID, &it.Material, &it.TS, &it.Snapshot); err != nil {
			return nil, err
		}
		out = append(out, it)
	}
	return out, rows.Err()
}
