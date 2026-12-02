// Package kamera mandiri: menyajikan berkas JPEG snapshot & galeri kamera tanpa bergantung pada core/store atau core/config.
package kamera

import (
	"os"
	"path/filepath"
	"strings"

	"github.com/gofiber/fiber/v3"

	"silo-web-go/core/httpx"
)

type Handler struct {
	Repo        *Repository
	SnapshotDir string
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Get("/snapshots/:file", h.SnapshotFile)
	api.Get("/kamera/snapshots", auth, h.DaftarSnapshot)
}

func (h *Handler) SnapshotFile(c fiber.Ctx) error {
	name := filepath.Base(strings.TrimSpace(c.Params("file")))
	if name == "" || name == "." || name == ".." || !strings.HasSuffix(strings.ToLower(name), ".jpg") {
		return httpx.Fail(c, fiber.StatusBadRequest, "Nama file tidak valid")
	}
	full := filepath.Join(h.SnapshotDir, name)
	if _, err := os.Stat(full); err != nil {
		return httpx.Fail(c, fiber.StatusNotFound, "Snapshot tidak ditemukan")
	}
	c.Set("Cache-Control", "public, max-age=3600")
	return c.SendFile(full)
}

func (h *Handler) DaftarSnapshot(c fiber.Ctx) error {
	limit := httpx.IntQuery(c, "limit", 12, 1, 60)
	list, err := h.Repo.DaftarSnapshot(limit)
	if err != nil {
		return err
	}
	return httpx.OK(c, list)
}
