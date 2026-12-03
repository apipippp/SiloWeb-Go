// Package riwayat 100% mandiri (tanpa import internal core/*):
// endpoint daftar barang masuk & detail tracking batch QR.
package riwayat

import (
	"encoding/json"
	"strconv"

	"github.com/gofiber/fiber/v3"
)

type Handler struct {
	Repo *Repository
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Get("/barang", auth, h.Barang)
	api.Get("/tracking", auth, h.Daftar)
	api.Get("/tracking/:kode", auth, h.Detail)
}

func limitQuery(c fiber.Ctx, def, hi int) int {
	if n, err := strconv.Atoi(c.Query("limit", strconv.Itoa(def))); err == nil {
		return max(1, min(hi, n))
	}
	return def
}

func toTracking(list []Scan) []TrackingItem {
	out := make([]TrackingItem, 0, len(list))
	for _, sc := range list {
		var data json.RawMessage
		if json.Valid([]byte(sc.Payload)) {
			data = json.RawMessage(sc.Payload)
		}
		out = append(out, TrackingItem{Scan: sc, Data: data})
	}
	return out
}

func (h *Handler) Barang(c fiber.Ctx) error {
	list, err := h.Repo.RecentScans(limitQuery(c, 20, 200))
	if err != nil {
		return err
	}
	return c.JSON(fiber.Map{"data": list})
}

func (h *Handler) Daftar(c fiber.Ctx) error {
	list, err := h.Repo.RecentTracking(limitQuery(c, 50, 500))
	if err != nil {
		return err
	}
	return c.JSON(fiber.Map{"data": toTracking(list)})
}

func (h *Handler) Detail(c fiber.Ctx) error {
	sc, err := h.Repo.TrackingByBatch(c.Params("kode"))
	if err != nil {
		return err
	}
	if sc == nil {
		return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"pesan": "Batch tidak ditemukan"})
	}
	return c.JSON(fiber.Map{"data": toTracking([]Scan{*sc})[0]})
}
