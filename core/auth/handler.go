// Package auth menangani autentikasi JWT (HS256), login, profil, logout, dan health check.
package auth

import (
	"encoding/json"
	"strings"
	"time"

	"github.com/gofiber/fiber/v3"
	"github.com/golang-jwt/jwt/v5"
	"golang.org/x/crypto/bcrypt"

	"silo-web-go/core/config"
	"silo-web-go/core/httpx"
	"silo-web-go/core/store"
)

type Handler struct {
	Store *store.Store
	Cfg   config.Config
}

func (h *Handler) Register(api fiber.Router) {
	api.Get("/health", h.Health)
	api.Post("/auth/login", h.Login)
	api.Get("/auth/profil", h.Middleware, h.Profil)
	api.Post("/auth/logout", h.Middleware, h.Logout)
}

func (h *Handler) Middleware(c fiber.Ctx) error {
	hdr := c.Get("Authorization")
	if !strings.HasPrefix(hdr, "Bearer ") {
		return httpx.Fail(c, fiber.StatusUnauthorized, "Token tidak ditemukan")
	}
	raw := strings.TrimPrefix(hdr, "Bearer ")
	claims := &jwt.RegisteredClaims{}
	tok, err := jwt.ParseWithClaims(raw, claims, func(*jwt.Token) (any, error) {
		return []byte(h.Cfg.JWTSecret), nil
	}, jwt.WithValidMethods([]string{"HS256"}))
	if err != nil || !tok.Valid {
		return httpx.Fail(c, fiber.StatusUnauthorized, "Token tidak valid atau kedaluwarsa")
	}
	c.Locals("email", claims.Subject)
	return c.Next()
}

func (h *Handler) Login(c fiber.Ctx) error {
	var in struct {
		Email    string `json:"email"`
		Password string `json:"password"`
	}
	if err := json.Unmarshal(c.Body(), &in); err != nil || in.Email == "" || in.Password == "" {
		return httpx.Fail(c, fiber.StatusUnprocessableEntity, "Email dan password wajib diisi")
	}
	u, err := h.Store.UserByEmail(strings.ToLower(strings.TrimSpace(in.Email)))
	if err != nil {
		return err
	}
	if u == nil || bcrypt.CompareHashAndPassword([]byte(u.PasswordHash), []byte(in.Password)) != nil {
		return httpx.Fail(c, fiber.StatusUnauthorized, "Email atau password salah")
	}
	exp := time.Now().Add(time.Duration(h.Cfg.JWTHours) * time.Hour)
	token, err := jwt.NewWithClaims(jwt.SigningMethodHS256, jwt.RegisteredClaims{
		Subject:   u.Email,
		ExpiresAt: jwt.NewNumericDate(exp),
		IssuedAt:  jwt.NewNumericDate(time.Now()),
	}).SignedString([]byte(h.Cfg.JWTSecret))
	if err != nil {
		return err
	}
	return httpx.OK(c, fiber.Map{
		"token":       token,
		"kedaluwarsa": exp.Unix(),
		"user":        fiber.Map{"email": u.Email, "nama": u.Nama},
	})
}

func (h *Handler) Profil(c fiber.Ctx) error {
	email, _ := c.Locals("email").(string)
	u, err := h.Store.UserByEmail(email)
	if err != nil {
		return err
	}
	if u == nil {
		return httpx.Fail(c, fiber.StatusUnauthorized, "Pengguna tidak ditemukan")
	}
	return httpx.OK(c, fiber.Map{"email": u.Email, "nama": u.Nama})
}

func (h *Handler) Logout(c fiber.Ctx) error {
	return c.JSON(fiber.Map{"pesan": "Berhasil keluar"})
}

func (h *Handler) Health(c fiber.Ctx) error {
	return c.JSON(fiber.Map{"status": "ok", "waktu": time.Now().Unix()})
}
