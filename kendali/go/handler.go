// Package kendali memvalidasi perintah aktuator (kipas, ventilasi, konveyor, mode, servo rejector)
// lalu meneruskannya ke broker MQTT atau simulator.
package kendali

import (
	"encoding/json"
	"strings"

	"github.com/gofiber/fiber/v3"

	"silo-web-go/core/httpx"
)

// Publisher mengirim perintah kontrol dalam format JSON ke perangkat.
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
		return httpx.Fail(c, fiber.StatusBadRequest, `Body harus berupa JSON, contoh: {"fan":"ON"}`)
	}
	cmd := map[string]string{}
	for k, v := range body {
		allowed, known := allowedCommands[k]
		if !known {
			return httpx.Fail(c, fiber.StatusUnprocessableEntity, "Perintah tidak dikenal: "+k)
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
			return httpx.Fail(c, fiber.StatusUnprocessableEntity, "Nilai tidak valid untuk "+k+": "+v)
		}
		cmd[k] = v
	}
	if len(cmd) == 0 {
		return httpx.Fail(c, fiber.StatusUnprocessableEntity, "Tidak ada perintah")
	}
	payload, err := json.Marshal(cmd)
	if err != nil {
		return err
	}
	if err := h.Ctl.Publish(payload); err != nil {
		return httpx.Fail(c, fiber.StatusBadGateway, "Gagal mengirim perintah: "+err.Error())
	}
	return c.JSON(fiber.Map{"pesan": "Perintah terkirim", "data": cmd})
}
