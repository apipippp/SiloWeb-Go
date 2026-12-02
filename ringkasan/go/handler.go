// Package ringkasan menangani endpoint telemetri terbaru, grafik riwayat, statistik, dan log kejadian.
// Menggunakan kontrak Thresholds & Level tunggal dari core/risk agar bebas duplikasi field.
package ringkasan

import (
	"strconv"
	"time"

	"github.com/gofiber/fiber/v3"

	"silo-web-go/core/risk"
)

type Handler struct {
	Repo             *Repository
	Thresholds       risk.Thresholds
	Vent             risk.VentThresholds
	DeviceTimeoutSec int
	Loc              *time.Location
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Get("/telemetri/terbaru", auth, h.Terbaru)
	api.Get("/telemetri/riwayat", auth, h.Riwayat)
	api.Get("/statistik", auth, h.Statistik)
	api.Get("/kejadian", auth, h.Kejadian)
}

func intQuery(c fiber.Ctx, key string, def, lo, hi int) int {
	if n, err := strconv.Atoi(c.Query(key, strconv.Itoa(def))); err == nil {
		return max(lo, min(hi, n))
	}
	return def
}

func toPoints(rs []Reading) []Point {
	pts := make([]Point, len(rs))
	for i, r := range rs {
		lv, _ := risk.Parse(r.Risiko)
		pts[i] = Point{
			TS: r.TS, Temp: r.Suhu, Hum: r.Kelembaban, Gas: r.Gas,
			Risk: lv, Fan: r.Kipas, Buzzer: r.Buzzer, Conveyor: r.Konveyor,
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
	rd, err := h.Repo.LatestReading()
	if err != nil {
		return err
	}
	total, err := h.Repo.CountScans()
	if err != nil {
		return err
	}
	today, err := h.Repo.CountScansSince(startOfDay(now, h.Loc).Unix())
	if err != nil {
		return err
	}
	lastScan, err := h.Repo.LastScan()
	if err != nil {
		return err
	}

	online, age := false, int64(-1)
	if rd != nil {
		age = now.Unix() - rd.TS
		online = age <= int64(h.DeviceTimeoutSec)
	}
	return c.JSON(fiber.Map{"data": fiber.Map{
		"pembacaan":  rd,
		"online":     online,
		"umur_detik": age,
		"batas":      h.Thresholds,
		"ventilasi":  h.Vent,
		"barang":     fiber.Map{"total": total, "hari_ini": today, "terakhir": lastScan},
	}})
}

func (h *Handler) Riwayat(c fiber.Ctx) error {
	hours := intQuery(c, "jam", 6, 1, 72)
	since := time.Now().Add(-time.Duration(hours) * time.Hour)
	rs, err := h.Repo.ReadingsSince(since.Unix())
	if err != nil {
		return err
	}
	bucket := max(int64(5), int64(hours*3600/120))
	return c.JSON(fiber.Map{"data": fiber.Map{
		"jam":          hours,
		"bucket_detik": bucket,
		"titik":        Bucketize(toPoints(rs), bucket),
		"batas":        h.Thresholds,
	}})
}

func (h *Handler) Statistik(c fiber.Ctx) error {
	hours := intQuery(c, "jam", 24, 1, 72)
	now := time.Now()
	since := now.Add(-time.Duration(hours) * time.Hour)

	rs, err := h.Repo.ReadingsSince(since.Unix())
	if err != nil {
		return err
	}
	summary := Compute(toPoints(rs), h.Thresholds)

	times, err := h.Repo.ScanTimesSince(since.Unix())
	if err != nil {
		return err
	}
	total, err := h.Repo.CountScans()
	if err != nil {
		return err
	}
	today, err := h.Repo.CountScansSince(startOfDay(now, h.Loc).Unix())
	if err != nil {
		return err
	}

	chartHours := max(6, min(48, hours))
	return c.JSON(fiber.Map{"data": fiber.Map{
		"jam":       hours,
		"ringkasan": summary,
		"barang": fiber.Map{
			"total":         total,
			"hari_ini":      today,
			"dalam_jendela": len(times),
			"laju_per_jam":  float64(int(float64(len(times))/float64(hours)*100+0.5)) / 100,
			"per_jam":       HourlyCounts(times, chartHours, now.Unix()),
		},
		"batas": h.Thresholds,
	}})
}

func (h *Handler) Kejadian(c fiber.Ctx) error {
	list, err := h.Repo.RecentEvents(intQuery(c, "limit", 20, 1, 200))
	if err != nil {
		return err
	}
	return c.JSON(fiber.Map{"data": list})
}
