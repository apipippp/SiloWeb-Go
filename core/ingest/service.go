// Package ingest 100% mandiri (tanpa import internal core/*):
// memvalidasi, mengevaluasi risiko via callback, lalu menyimpan telemetri, scan QR, dan snapshot.
package ingest

import (
	"encoding/base64"
	"encoding/json"
	"errors"
	"fmt"
	"math"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"time"
	"unicode"
)

type deviceState struct {
	risk     string
	fan      bool
	vent     bool
	conveyor string
}

type Service struct {
	Repo        *Repository
	SnapshotDir string
	EvalRisk    func(prev string, temp, hum, gas float64) string

	mu    sync.Mutex
	state map[string]*deviceState
}

func New(repo *Repository, snapshotDir string, evalRisk func(prev string, temp, hum, gas float64) string) *Service {
	return &Service{
		Repo:        repo,
		SnapshotDir: snapshotDir,
		EvalRisk:    evalRisk,
		state:       map[string]*deviceState{},
	}
}

func clean(s string, maxLen int, def string) string {
	s = strings.Map(func(r rune) rune {
		if unicode.IsControl(r) {
			return -1
		}
		return r
	}, strings.TrimSpace(s))
	if r := []rune(s); len(r) > maxLen {
		s = string(r[:maxLen])
	}
	if s == "" {
		return def
	}
	return s
}

func validNumber(v, lo, hi float64) bool {
	return !math.IsNaN(v) && !math.IsInf(v, 0) && v >= lo && v <= hi
}

func parseRisk(s string) (string, bool) {
	switch strings.ToUpper(strings.TrimSpace(s)) {
	case "NORMAL":
		return "NORMAL", true
	case "WARNING":
		return "WARNING", true
	case "CRITICAL":
		return "CRITICAL", true
	default:
		return "NORMAL", false
	}
}

func (s *Service) IngestTelemetryJSON(raw []byte, at time.Time) error {
	var t Telemetry
	if err := json.Unmarshal(raw, &t); err != nil {
		return err
	}
	return s.IngestTelemetry(t, at)
}

func (s *Service) IngestScanJSON(raw []byte, at time.Time) (bool, error) {
	var p ScanPayload
	if err := json.Unmarshal(raw, &p); err != nil {
		return false, err
	}
	p.Raw = string(raw)
	return s.IngestScan(p, at)
}

func (s *Service) IngestTelemetry(t Telemetry, at time.Time) error {
	if t.Temperature == nil || t.Humidity == nil || t.GasLevel == nil {
		return errors.New("temperature, humidity, dan gas_level wajib ada")
	}
	temp, hum, gas := *t.Temperature, *t.Humidity, *t.GasLevel
	if !validNumber(temp, -40, 125) || !validNumber(hum, 0, 100) || !validNumber(gas, 0, 100000) {
		return fmt.Errorf("nilai sensor di luar rentang: suhu=%v kelembaban=%v gas=%v", temp, hum, gas)
	}
	dist := t.DistanceCM
	if !validNumber(dist, 0, 1000) {
		dist = 0
	}

	dev := clean(t.DeviceID, 32, "silo-01")
	mode := strings.ToUpper(clean(t.ControlMode, 10, "AUTO"))
	conv := strings.ToUpper(clean(t.ConveyorStatus, 12, "UNKNOWN"))

	s.mu.Lock()
	defer s.mu.Unlock()

	st, known := s.state[dev]
	if !known {
		st = &deviceState{risk: "NORMAL", conveyor: conv, fan: bool(t.ExhaustFan), vent: bool(t.VentOpen)}
		s.state[dev] = st
	}

	level, ok := parseRisk(t.RiskLevel)
	if !ok {
		if s.EvalRisk != nil {
			level = s.EvalRisk(st.risk, temp, hum, gas)
		} else {
			level = "NORMAL"
		}
	}

	rd := ReadingRow{
		TS: at.Unix(), DeviceID: dev, Suhu: temp, Kelembaban: hum, Gas: gas,
		Risiko: level, Kipas: bool(t.ExhaustFan), Buzzer: bool(t.BuzzerAlarm),
		Mode: mode, Konveyor: conv, JarakCM: dist, Ventilasi: bool(t.VentOpen),
	}
	if err := s.Repo.InsertReading(rd); err != nil {
		return err
	}

	if known {
		if level != st.risk {
			msg := fmt.Sprintf("Kondisi berubah %s → %s (suhu %.1f°C, kelembaban %.0f%%, gas %.0f)", st.risk, level, temp, hum, gas)
			_ = s.Repo.InsertEvent(EventRow{TS: rd.TS, DeviceID: dev, Jenis: "risiko", Level: level, Pesan: msg})
		}
		if rd.Kipas != st.fan {
			state := "OFF"
			if rd.Kipas {
				state = "ON"
			}
			_ = s.Repo.InsertEvent(EventRow{TS: rd.TS, DeviceID: dev, Jenis: "kipas", Level: "INFO", Pesan: "Kipas ventilasi " + state + " (mode " + mode + ")"})
		}
		if conv != st.conveyor {
			_ = s.Repo.InsertEvent(EventRow{TS: rd.TS, DeviceID: dev, Jenis: "konveyor", Level: "INFO", Pesan: "Konveyor " + st.conveyor + " → " + conv})
		}
		if rd.Ventilasi != st.vent {
			state := "TUTUP"
			if rd.Ventilasi {
				state = "BUKA"
			}
			_ = s.Repo.InsertEvent(EventRow{TS: rd.TS, DeviceID: dev, Jenis: "ventilasi", Level: "INFO", Pesan: "Ventilasi " + state + " (mode " + mode + ")"})
		}
	}
	st.risk, st.fan, st.vent, st.conveyor = level, rd.Kipas, rd.Ventilasi, conv
	return nil
}

func (s *Service) saveSnapshotJPEG(batchID string, at time.Time, b64 string) string {
	b64 = strings.TrimSpace(b64)
	if b64 == "" {
		return ""
	}
	if idx := strings.Index(b64, ","); idx >= 0 && strings.HasPrefix(b64, "data:") {
		b64 = b64[idx+1:]
	}
	raw, err := base64.StdEncoding.DecodeString(b64)
	if err != nil || len(raw) < 100 || len(raw) > 2*1024*1024 {
		return ""
	}
	if err := os.MkdirAll(s.SnapshotDir, 0o755); err != nil {
		return ""
	}
	safeBatch := strings.Map(func(r rune) rune {
		if (r >= 'a' && r <= 'z') || (r >= 'A' && r <= 'Z') || (r >= '0' && r <= '9') || r == '-' || r == '_' {
			return r
		}
		return '_'
	}, batchID)
	fname := fmt.Sprintf("%s_%d.jpg", safeBatch, at.Unix())
	full := filepath.Join(s.SnapshotDir, fname)
	if err := os.WriteFile(full, raw, 0o644); err != nil {
		return ""
	}
	return "/api/snapshots/" + fname
}

func stripSnapshotField(rawJSON string) string {
	if rawJSON == "" {
		return ""
	}
	var m map[string]any
	if err := json.Unmarshal([]byte(rawJSON), &m); err != nil {
		return rawJSON
	}
	delete(m, "snapshot_b64")
	out, err := json.Marshal(m)
	if err != nil {
		return rawJSON
	}
	return string(out)
}

func (s *Service) IngestScan(p ScanPayload, at time.Time) (bool, error) {
	if p.OK != nil && !*p.OK {
		return false, nil
	}
	batch := clean(p.BatchID, 64, "")
	if batch == "" {
		batch = clean(p.ID, 64, "")
	}
	if batch == "" {
		return false, errors.New("batch_id atau id wajib ada")
	}
	dev := clean(p.DeviceID, 32, "silo-01")
	material := clean(p.Material, 64, "")
	if material == "" {
		material = clean(p.Var, 64, "-")
	}
	snapURL := s.saveSnapshotJPEG(batch, at, p.SnapshotB64)
	cleanPayload := stripSnapshotField(p.Raw)

	inserted, err := s.Repo.InsertScan(ScanRow{
		TS: at.Unix(), DeviceID: dev, BatchID: batch, Material: material, Payload: cleanPayload, Snapshot: snapURL,
	})
	if err != nil {
		return false, err
	}
	if inserted {
		pesan := fmt.Sprintf("Barang masuk: %s (%s)", batch, material)
		if p.Silo != "" {
			pesan += " → " + clean(p.Silo, 32, "")
		}
		_ = s.Repo.InsertEvent(EventRow{TS: at.Unix(), DeviceID: dev, Jenis: "barang", Level: "INFO", Pesan: pesan})
	}
	return inserted, nil
}
