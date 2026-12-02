package riwayat

import "encoding/json"

// Scan adalah satu baris barang masuk (batch QR) di tabel scans.
type Scan struct {
	ID       int64  `json:"id"`
	TS       int64  `json:"ts"`
	DeviceID string `json:"device_id"`
	BatchID  string `json:"batch_id"`
	Material string `json:"material"`
	Payload  string `json:"-"`
	Snapshot string `json:"snapshot"`
}

// TrackingItem menggabungkan metadata scan dengan objek JSON asli dari barcode.
type TrackingItem struct {
	Scan
	Data json.RawMessage `json:"data"`
}
