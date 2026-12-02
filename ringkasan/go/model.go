package ringkasan

import "strings"

type RiskLevel string

const (
	RiskNormal   RiskLevel = "NORMAL"
	RiskWarning  RiskLevel = "WARNING"
	RiskCritical RiskLevel = "CRITICAL"
)

func ParseRisk(s string) RiskLevel {
	switch RiskLevel(strings.ToUpper(strings.TrimSpace(s))) {
	case RiskWarning:
		return RiskWarning
	case RiskCritical:
		return RiskCritical
	default:
		return RiskNormal
	}
}

func (l RiskLevel) Rank() int {
	switch l {
	case RiskWarning:
		return 1
	case RiskCritical:
		return 2
	default:
		return 0
	}
}

type Thresholds struct {
	WarnTemp    float64 `json:"warn_temp"`
	WarnHum     float64 `json:"warn_hum"`
	WarnGas     float64 `json:"warn_gas"`
	CritTemp    float64 `json:"crit_temp"`
	CritHum     float64 `json:"crit_hum"`
	CritGas     float64 `json:"crit_gas"`
	WarnTempOff float64 `json:"warn_temp_off"`
	WarnHumOff  float64 `json:"warn_hum_off"`
	WarnGasOff  float64 `json:"warn_gas_off"`
	CritTempOff float64 `json:"crit_temp_off"`
	CritHumOff  float64 `json:"crit_hum_off"`
	CritGasOff  float64 `json:"crit_gas_off"`
}

type VentThresholds struct {
	Temp     float64 `json:"temp"`
	Hum      float64 `json:"hum"`
	Gas      float64 `json:"gas"`
	TempHyst float64 `json:"temp_hyst"`
	HumHyst  float64 `json:"hum_hyst"`
	GasHyst  float64 `json:"gas_hyst"`
}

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
