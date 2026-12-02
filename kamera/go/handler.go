// Package kamera 100% mandiri (tanpa import internal core/*):
// menyajikan berkas JPEG snapshot & galeri foto barang VALID.
package kamera

import (
	"os"
	"path/filepath"
	"strconv"
	"strings"

	"github.com/gofiber/fiber/v3"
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
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"pesan": "Nama file tidak valid"})
	}
	full := filepath.Join(h.SnapshotDir, name)
	if _, err := os.Stat(full); err != nil {
		return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"pesan": "Snapshot tidak ditemukan"})
	}
	c.Set("Cache-Control", "public, max-age=3600")
	return c.SendFile(full)
}

func (h *Handler) DaftarSnapshot(c fiber.Ctx) error {
	limit := 12
	if n, err := strconv.Atoi(c.Query("limit", "12")); err == nil {
		limit = max(1, min(60, n))
	}
	list, err := h.Repo.DaftarSnapshot(limit)
	if err != nil {
		return err
	}
	return c.JSON(fiber.Map{"data": list})
}
