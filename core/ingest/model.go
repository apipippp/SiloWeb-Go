// Package ingest menangani penerimaan data telemetri & scan masuk dari MQTT atau simulator
// lalu menyimpannya ke SQLite dan folder snapshot.
package ingest

import "strings"

// OnOff menerima true/false, 1/0, atau "ON"/"OFF" dari payload perangkat.
type OnOff bool

func (o *OnOff) UnmarshalJSON(b []byte) error {
	s := strings.ToUpper(strings.Trim(strings.TrimSpace(string(b)), `"`))
	switch s {
	case "TRUE", "1", "ON", "YES", "HIGH":
		*o = true
	default:
		*o = false
	}
	return nil
}

type Telemetry struct {
	DeviceID       string   `json:"device_id"`
	Temperature    *float64 `json:"temperature"`
	Humidity       *float64 `json:"humidity"`
	GasLevel       *float64 `json:"gas_level"`
	RiskLevel      string   `json:"scm_risk_level"`
	ExhaustFan     OnOff    `json:"exhaust_fan"`
	VentOpen       OnOff    `json:"vent_open"`
	BuzzerAlarm    OnOff    `json:"buzzer_alarm"`
	ControlMode    string   `json:"control_mode"`
	ConveyorStatus string   `json:"conveyor_status"`
	DistanceCM     float64  `json:"distance_cm"`
}

type ScanPayload struct {
	DeviceID    string  `json:"device_id"`
	BatchID     string  `json:"batch_id"`
	Material    string  `json:"material"`
	OK          *bool   `json:"ok"`
	ID          string  `json:"id"`
	Lot         string  `json:"lot"`
	Frm         string  `json:"frm"`
	Geo         string  `json:"geo"`
	Var         string  `json:"var"`
	Prc         string  `json:"prc"`
	Dt          string  `json:"dt"`
	MC          float64 `json:"mc"`
	Grd         string  `json:"grd"`
	WT          float64 `json:"wt"`
	Silo        string  `json:"silo"`
	SnapshotB64 string  `json:"snapshot_b64,omitempty"`
	Raw         string  `json:"-"`
}

type ReadingRow struct {
	TS         int64
	DeviceID   string
	Suhu       float64
	Kelembaban float64
	Gas        float64
	Risiko     string
	Kipas      bool
	Ventilasi  bool
	Buzzer     bool
	Mode       string
	Konveyor   string
	JarakCM    float64
}

type ScanRow struct {
	TS       int64
	DeviceID string
	BatchID  string
	Material string
	Payload  string
	Snapshot string
}

type EventRow struct {
	TS       int64
	DeviceID string
	Jenis    string
	Level    string
	Pesan    string
}
