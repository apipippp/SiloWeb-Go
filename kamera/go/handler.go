// Package kamera menyajikan file snapshot JPEG hasil pemindaian QR dan daftar galeri snapshot.
package kamera

import (
	"os"
	"path/filepath"
	"strings"

	"github.com/gofiber/fiber/v3"

	"silo-web-go/core/config"
	"silo-web-go/core/httpx"
	"silo-web-go/core/store"
)

type Handler struct {
	Store *store.Store
	Cfg   config.Config
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Get("/snapshots/:file", h.SnapshotFile)
	api.Get("/kamera/snapshots", auth, h.DaftarSnapshot)
}

// SnapshotFile menyajikan berkas gambar JPEG tangkapan kamera.
func (h *Handler) SnapshotFile(c fiber.Ctx) error {
	name := filepath.Base(strings.TrimSpace(c.Params("file")))
	if name == "" || name == "." || name == ".." || !strings.HasSuffix(strings.ToLower(name), ".jpg") {
		return httpx.Fail(c, fiber.StatusBadRequest, "Nama file tidak valid")
	}
	full := filepath.Join(filepath.Dir(h.Cfg.DBPath), "snapshots", name)
	if _, err := os.Stat(full); err != nil {
		return httpx.Fail(c, fiber.StatusNotFound, "Snapshot tidak ditemukan")
	}
	c.Set("Cache-Control", "public, max-age=3600")
	return c.SendFile(full)
}

// DaftarSnapshot mengembalikan daftar batch terbaru yang memiliki tangkapan kamera.
func (h *Handler) DaftarSnapshot(c fiber.Ctx) error {
	limit := httpx.IntQuery(c, "limit", 12, 1, 60)
	scans, err := h.Store.RecentScans(limit * 2)
	if err != nil {
		return err
	}
	type item struct {
		BatchID  string `json:"batch_id"`
		Material string `json:"material"`
		TS       int64  `json:"ts"`
		Snapshot string `json:"snapshot"`
	}
	out := make([]item, 0, limit)
	for _, sc := range scans {
		if sc.Snapshot == "" {
			continue
		}
		out = append(out, item{
			BatchID:  sc.BatchID,
			Material: sc.Material,
			TS:       sc.TS,
			Snapshot: sc.Snapshot,
		})
		if len(out) >= limit {
			break
		}
	}
	return httpx.OK(c, out)
}
