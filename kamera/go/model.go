package kamera

// SnapshotItem adalah representasi satu foto tangkapan kamera barang VALID.
type SnapshotItem struct {
	BatchID  string `json:"batch_id"`
	Material string `json:"material"`
	TS       int64  `json:"ts"`
	Snapshot string `json:"snapshot"`
}
