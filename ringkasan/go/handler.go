// Package ringkasan menangani endpoint monitoring telemetri, grafik, statistik, dan log kejadian.
package ringkasan

import (
	"time"

	"github.com/gofiber/fiber/v3"

	"silo-web-go/core/config"
	"silo-web-go/core/httpx"
	"silo-web-go/core/model"
	"silo-web-go/core/risk"
	"silo-web-go/core/stats"
	"silo-web-go/core/store"
)

type Handler struct {
	Store *store.Store
	Cfg   config.Config
	Loc   *time.Location
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Get("/telemetri/terbaru", auth, h.Terbaru)
	api.Get("/telemetri/riwayat", auth, h.Riwayat)
	api.Get("/statistik", auth, h.Statistik)
	api.Get("/kejadian", auth, h.Kejadian)
}

func toPoints(rs []model.Reading) []stats.Point {
	pts := make([]stats.Point, len(rs))
	for i, r := range rs {
		l, _ := risk.Parse(r.Risiko)
		pts[i] = stats.Point{
			TS: r.TS, Temp: r.Suhu, Hum: r.Kelembaban, Gas: r.Gas,
			Risk: l, Fan: r.Kipas, Buzzer: r.Buzzer, Conveyor: r.Konveyor,
		}
	}
	return pts
}

func startOfDay(now time.Time, loc *time.Location) time.Time {
	n := now.In(loc)
	return time.Date(n.Year(), n.Month(), n.Day(), 0, 0, 0, 0, loc)
}

func (h *Handler) Terbaru(c fiber.Ctx) error {
	now := time.Now()
	rd, err := h.Store.LatestReading()
	if err != nil {
		return err
	}
	total, err := h.Store.CountScans()
	if err != nil {
		return err
	}
	today, err := h.Store.CountScansSince(startOfDay(now, h.Loc).Unix())
	if err != nil {
		return err
	}
	recent, err := h.Store.RecentScans(1)
	if err != nil {
		return err
	}
	var lastScan *model.Scan
	if len(recent) > 0 {
		lastScan = &recent[0]
	}

	online, age := false, int64(-1)
	if rd != nil {
		age = now.Unix() - rd.TS
		online = age <= int64(h.Cfg.DeviceTimeoutSec)
	}
	return httpx.OK(c, fiber.Map{
		"pembacaan":  rd,
		"online":     online,
		"umur_detik": age,
		"batas":      h.Cfg.Thresholds,
		"ventilasi":  h.Cfg.Vent,
		"barang":     fiber.Map{"total": total, "hari_ini": today, "terakhir": lastScan},
	})
}

func (h *Handler) Riwayat(c fiber.Ctx) error {
	hours := httpx.IntQuery(c, "jam", 6, 1, 72)
	since := time.Now().Add(-time.Duration(hours) * time.Hour)
	rs, err := h.Store.ReadingsSince(since.Unix())
	if err != nil {
		return err
	}
	bucket := max(int64(5), int64(hours*3600/120))
	return httpx.OK(c, fiber.Map{
		"jam":          hours,
		"bucket_detik": bucket,
		"titik":        stats.Bucketize(toPoints(rs), bucket),
		"batas":        h.Cfg.Thresholds,
	})
}

func (h *Handler) Statistik(c fiber.Ctx) error {
	hours := httpx.IntQuery(c, "jam", 24, 1, 72)
	now := time.Now()
	since := now.Add(-time.Duration(hours) * time.Hour)

	rs, err := h.Store.ReadingsSince(since.Unix())
	if err != nil {
		return err
	}
	summary := stats.Compute(toPoints(rs), h.Cfg.Thresholds)

	scans, err := h.Store.ScansSince(since.Unix())
	if err != nil {
		return err
	}
	times := make([]stats.ScanTime, len(scans))
	for i, s := range scans {
		times[i] = stats.ScanTime{TS: s.TS}
	}
	total, err := h.Store.CountScans()
	if err != nil {
		return err
	}
	today, err := h.Store.CountScansSince(startOfDay(now, h.Loc).Unix())
	if err != nil {
		return err
	}

	chartHours := max(6, min(48, hours))
	return httpx.OK(c, fiber.Map{
		"jam":       hours,
		"ringkasan": summary,
		"barang": fiber.Map{
			"total":         total,
			"hari_ini":      today,
			"dalam_jendela": len(scans),
			"laju_per_jam":  float64(int(float64(len(scans))/float64(hours)*100+0.5)) / 100,
			"per_jam":       stats.HourlyCounts(times, chartHours, now.Unix()),
		},
		"batas": h.Cfg.Thresholds,
	})
}

func (h *Handler) Kejadian(c fiber.Ctx) error {
	list, err := h.Store.RecentEvents(httpx.IntQuery(c, "limit", 20, 1, 200))
	if err != nil {
		return err
	}
	return httpx.OK(c, list)
}
