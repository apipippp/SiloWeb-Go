// Package sim 100% mandiri (tanpa import internal core/*):
// membangkitkan data simulasi realistis dan mengirimkannya melalui callback JSON.
package sim

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"math"
	"math/rand"
	"strings"
	"sync"
	"time"
)

type Deps struct {
	HasReadings   func() (bool, error)
	SendTelemetry func(rawJSON []byte, at time.Time) error
	SendScan      func(rawJSON []byte, at time.Time) (bool, error)
	EvalRisk      func(prev string, temp, hum, gas float64) string
	EvalVent      func(prevOpen bool, temp, hum, gas float64) bool
}

type Sim struct {
	deps Deps

	mu         sync.Mutex
	rng        *rand.Rand
	temp, hum  float64
	gas        float64
	fan        bool
	vent       bool
	mode       string
	conveyorOn bool
	phase      int
	lvl        string
}

func New(deps Deps) *Sim {
	return &Sim{
		deps: deps,
		rng:  rand.New(rand.NewSource(time.Now().UnixNano())),
		temp: 30, hum: 58, gas: 1200,
		mode: "AUTO", conveyorOn: true, lvl: "NORMAL",
	}
}

func profile(t time.Time) (temp, hum, gas float64) {
	sec := float64(t.Unix())
	w1 := math.Sin(2 * math.Pi * sec / (4 * 3600))
	w2 := math.Sin(2*math.Pi*sec/(45*60) + 1.1)
	temp = 31.5 + 3.5*w1 + 1.2*w2
	hum = 58.0 + 7.0*w1 - 2.0*w2
	gas = 1400 + 600*w1 + 350*w2
	return
}

func fanEffect(on bool) (dt, dh, dg float64) {
	if on {
		return -2.5, -5.0, -450
	}
	return 0, 0, 0
}

func ventEffect(open bool) (dt, dh, dg float64) {
	if open {
		return -1.2, -3.5, -250
	}
	return 0, 0, 0
}

func (s *Sim) emitTelemetry(at time.Time, temp, hum, gas float64, lvl string, fan, vent bool, mode, conv string, dist float64) error {
	raw, err := json.Marshal(map[string]any{
		"device_id":       "silo-01",
		"temperature":     temp,
		"humidity":        hum,
		"gas_level":       gas,
		"scm_risk_level":  lvl,
		"exhaust_fan":     fan,
		"buzzer_alarm":    lvl == "CRITICAL",
		"control_mode":    mode,
		"conveyor_status": conv,
		"distance_cm":     dist,
		"vent_open":       vent,
	})
	if err != nil {
		return err
	}
	return s.deps.SendTelemetry(raw, at)
}

func (s *Sim) Backfill(hours int) error {
	if hours <= 0 {
		return nil
	}
	if has, err := s.deps.HasReadings(); err != nil || has {
		return err
	}
	now := time.Now()
	step := 30 * time.Second
	n := int(time.Duration(hours) * time.Hour / step)
	lvl, fan, vent := "NORMAL", false, false

	for i := n; i >= 1; i-- {
		at := now.Add(-time.Duration(i) * step)
		t, h, g := profile(at)
		dt, dh, dg := fanEffect(fan)
		vt, vh, vg := ventEffect(vent)
		t += dt + vt + s.rng.NormFloat64()*0.15
		h += dh + vh + s.rng.NormFloat64()*0.4
		g += dg + vg + s.rng.NormFloat64()*20
		h = math.Max(20, math.Min(99, h))
		g = math.Max(0, g)

		lvl = s.deps.EvalRisk(lvl, t, h, g)
		fan = lvl != "NORMAL"
		vent = s.deps.EvalVent(vent, t, h, g)

		conv := "RUNNING"
		if i%10 == 0 {
			conv = "SCANNING"
		}
		if err := s.emitTelemetry(at, t, h, g, lvl, fan, vent, "AUTO", conv, 20); err != nil {
			return err
		}
		if i%10 == 0 {
			if _, err := s.ingestBarcode(at); err != nil {
				return err
			}
		}
	}
	return nil
}

func (s *Sim) Run(ctx context.Context) {
	tk := time.NewTicker(2 * time.Second)
	defer tk.Stop()
	for {
		select {
		case <-ctx.Done():
			return
		case now := <-tk.C:
			s.tick(now)
		}
	}
}

func (s *Sim) tick(now time.Time) {
	s.mu.Lock()
	t, h, g := profile(now)
	dt, dh, dg := fanEffect(s.fan)
	vt, vh, vg := ventEffect(s.vent)
	s.temp += 0.3*((t+dt+vt)-s.temp) + s.rng.NormFloat64()*0.08
	s.hum += 0.3*((h+dh+vh)-s.hum) + s.rng.NormFloat64()*0.2
	s.gas += 0.3*((g+dg+vg)-s.gas) + s.rng.NormFloat64()*10
	s.hum = math.Max(20, math.Min(99, s.hum))
	s.gas = math.Max(0, s.gas)

	s.lvl = s.deps.EvalRisk(s.lvl, s.temp, s.hum, s.gas)
	if s.mode == "AUTO" {
		s.fan = s.lvl != "NORMAL"
		s.vent = s.deps.EvalVent(s.vent, s.temp, s.hum, s.gas)
	}

	conv, dist, scan := "STOPPED", 40.0, false
	if s.conveyorOn {
		s.phase = (s.phase + 1) % 10
		if s.phase < 8 {
			conv, dist = "RUNNING", 40-float64(s.phase)*5
		} else {
			conv, dist = "SCANNING", 5
			scan = s.phase == 9
		}
	}
	curT, curH, curG, curLvl, curFan, curVent, curMode := s.temp, s.hum, s.gas, s.lvl, s.fan, s.vent, s.mode
	s.mu.Unlock()

	if err := s.emitTelemetry(now, curT, curH, curG, curLvl, curFan, curVent, curMode, conv, dist); err != nil {
		fmt.Println("simulator: gagal simpan telemetri:", err)
	}
	if scan {
		if _, err := s.ingestBarcode(now); err != nil {
			fmt.Println("simulator: gagal simpan scan:", err)
		}
	}
}

func (s *Sim) Publish(payload []byte) error {
	var cmd map[string]string
	if err := json.Unmarshal(payload, &cmd); err != nil {
		return errors.New("format perintah tidak valid")
	}
	s.mu.Lock()
	defer s.mu.Unlock()

	if m, ok := cmd["mode"]; ok {
		s.mode = strings.ToUpper(m)
	}
	if f, ok := cmd["fan"]; ok {
		if _, hasMode := cmd["mode"]; !hasMode {
			s.mode = "MANUAL"
		}
		s.fan = strings.EqualFold(f, "ON")
	}
	if v, ok := cmd["vent"]; ok {
		if _, hasMode := cmd["mode"]; !hasMode {
			s.mode = "MANUAL"
		}
		s.vent = strings.EqualFold(v, "OPEN")
	}
	if c, ok := cmd["conveyor"]; ok {
		s.conveyorOn = strings.EqualFold(c, "START")
	}
	return nil
}

var (
	simVar = []string{"Arabika-S795", "Robusta-R12", "Arabika-Gayo1"}
	simPrc = []string{"RedHoney", "Washed", "NaturalSun"}
)

func (s *Sim) ingestBarcode(at time.Time) (bool, error) {
	k := at.Unix()
	raw, err := json.Marshal(map[string]any{
		"id":   fmt.Sprintf("BOX-%s-%03d", at.Format("0601"), k%1000),
		"lot":  fmt.Sprintf("LOT-TRJ-B%02d", (k/300)%20),
		"frm":  fmt.Sprintf("FRM-%03d", (k/60)%200),
		"geo":  fmt.Sprintf("-2.%04d,119.%04d|%dm", k%10000, (k/7)%10000, 1500+k%300),
		"var":  simVar[(k/300)%int64(len(simVar))],
		"prc":  simPrc[(k/600)%int64(len(simPrc))],
		"dt":   at.Format("2006-01-02"),
		"mc":   11.0 + float64(k%15)/10,
		"grd":  "G1-Specialty",
		"wt":   40.0 + float64(k%20),
		"silo": "SILO-A2",
	})
	if err != nil {
		return false, err
	}
	return s.deps.SendScan(raw, at)
}
