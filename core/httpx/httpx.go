// Package httpx berisi helper respons JSON seragam untuk semua modul API Go.
package httpx

import (
	"errors"
	"strconv"

	"github.com/gofiber/fiber/v3"
)

// ErrorHandler memformat semua galat tak tertangani menjadi JSON {"pesan": ...}.
func ErrorHandler(c fiber.Ctx, err error) error {
	code := fiber.StatusInternalServerError
	msg := "Terjadi kesalahan pada server"
	var fe *fiber.Error
	if errors.As(err, &fe) {
		code, msg = fe.Code, fe.Message
	}
	return c.Status(code).JSON(fiber.Map{"pesan": msg})
}

func OK(c fiber.Ctx, data any) error {
	return c.JSON(fiber.Map{"data": data})
}

func Fail(c fiber.Ctx, code int, msg string) error {
	return c.Status(code).JSON(fiber.Map{"pesan": msg})
}

func IntQuery(c fiber.Ctx, key string, def, lo, hi int) int {
	n, err := strconv.Atoi(c.Query(key, strconv.Itoa(def)))
	if err != nil {
		return def
	}
	return max(lo, min(hi, n))
}
