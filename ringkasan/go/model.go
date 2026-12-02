package ringkasan

// Reading adalah satu pembacaan sensor lingkungan di tabel readings.
type Reading struct {
	ID         int64   `json:"id"`
	TS         int64   `json:"ts"`
	DeviceID   string  `json:"device_id"`
	Suhu       float64 `json:"suhu"`
	Kelembaban float64 `json:"kelembaban"`
	Gas        float64 `json:"gas"`
	Risiko     string  `json:"risiko"`
	Kipas      bool    `json:"kipas"`
	Ventilasi  bool    `json:"ventilasi"`
	Buzzer     bool    `json:"buzzer"`
	Mode       string  `json:"mode"`
	Konveyor   string  `json:"konveyor"`
	JarakCM    float64 `json:"jarak_cm"`
}

// ScanSummary adalah ringkasan barang terakhir yang ditampilkan di kartu Ringkasan.
type ScanSummary struct {
	ID       int64  `json:"id"`
	TS       int64  `json:"ts"`
	DeviceID string `json:"device_id"`
	BatchID  string `json:"batch_id"`
	Material string `json:"material"`
	Snapshot string `json:"snapshot"`
}

// Event adalah catatan kejadian terbaru di dashboard Ringkasan.
type Event struct {
	ID       int64  `json:"id"`
	TS       int64  `json:"ts"`
	DeviceID string `json:"device_id"`
	Jenis    string `json:"jenis"`
	Level    string `json:"level"`
	Pesan    string `json:"pesan"`
}
