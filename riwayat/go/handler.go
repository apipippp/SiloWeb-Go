// Package riwayat menangani endpoint daftar barang masuk dan detail tracking batch QR.
package riwayat

import (
	"encoding/json"

	"github.com/gofiber/fiber/v3"

	"silo-web-go/core/httpx"
	"silo-web-go/core/model"
	"silo-web-go/core/store"
)

type Handler struct {
	Store *store.Store
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Get("/barang", auth, h.Barang)
	api.Get("/tracking", auth, h.Daftar)
	api.Get("/tracking/:kode", auth, h.Detail)
}

func toTracking(list []model.Scan) []model.TrackingItem {
	out := make([]model.TrackingItem, 0, len(list))
	for _, sc := range list {
		var data json.RawMessage
		if json.Valid([]byte(sc.Payload)) {
			data = json.RawMessage(sc.Payload)
		}
		out = append(out, model.TrackingItem{Scan: sc, Data: data})
	}
	return out
}

func (h *Handler) Barang(c fiber.Ctx) error {
	list, err := h.Store.RecentScans(httpx.IntQuery(c, "limit", 20, 1, 200))
	if err != nil {
		return err
	}
	return httpx.OK(c, list)
}

func (h *Handler) Daftar(c fiber.Ctx) error {
	list, err := h.Store.RecentTracking(httpx.IntQuery(c, "limit", 50, 1, 500))
	if err != nil {
		return err
	}
	return httpx.OK(c, toTracking(list))
}

func (h *Handler) Detail(c fiber.Ctx) error {
	sc, err := h.Store.TrackingByBatch(c.Params("kode"))
	if err != nil {
		return err
	}
	if sc == nil {
		return httpx.Fail(c, fiber.StatusNotFound, "Batch tidak ditemukan")
	}
	return httpx.OK(c, toTracking([]model.Scan{*sc})[0])
}
