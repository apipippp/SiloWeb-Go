// Package kendali 100% mandiri (tanpa import internal core/*):
// memvalidasi perintah aktuator lalu meneruskannya ke broker MQTT atau simulator.
package kendali

import (
	"encoding/json"
	"strings"

	"github.com/gofiber/fiber/v3"
)

type Publisher interface {
	Publish(payload []byte) error
}

type Handler struct {
	Ctl Publisher
}

var allowedCommands = map[string][]string{
	"fan":      {"ON", "OFF"},
	"vent":     {"OPEN", "CLOSE"},
	"mode":     {"AUTO", "MANUAL"},
	"conveyor": {"START", "STOP"},
	"reject":   {"PUSH", "OPEN", "CLOSE"},
}

func (h *Handler) Register(api fiber.Router, auth fiber.Handler) {
	api.Post("/kontrol", auth, h.Kirim)
}

func (h *Handler) Kirim(c fiber.Ctx) error {
	var body map[string]string
	if err := json.Unmarshal(c.Body(), &body); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"pesan": `Body harus berupa JSON, contoh: {"fan":"ON"}`})
	}
	cmd := map[string]string{}
	for k, v := range body {
		allowed, known := allowedCommands[k]
		if !known {
			return c.Status(fiber.StatusUnprocessableEntity).JSON(fiber.Map{"pesan": "Perintah tidak dikenal: " + k})
		}
		v = strings.ToUpper(strings.TrimSpace(v))
		valid := false
		for _, a := range allowed {
			if a == v {
				valid = true
				break
			}
		}
		if !valid {
			return c.Status(fiber.StatusUnprocessableEntity).JSON(fiber.Map{"pesan": "Nilai tidak valid untuk " + k + ": " + v})
		}
		cmd[k] = v
	}
	if len(cmd) == 0 {
		return c.Status(fiber.StatusUnprocessableEntity).JSON(fiber.Map{"pesan": "Tidak ada perintah"})
	}
	payload, err := json.Marshal(cmd)
	if err != nil {
		return err
	}
	if err := h.Ctl.Publish(payload); err != nil {
		return c.Status(fiber.StatusBadGateway).JSON(fiber.Map{"pesan": "Gagal mengirim perintah: " + err.Error()})
	}
	return c.JSON(fiber.Map{"pesan": "Perintah terkirim", "data": cmd})
}
