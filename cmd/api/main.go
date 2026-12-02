package main

import (
	"context"
	"errors"
	"log"
	"os"
	"os/signal"
	"path/filepath"
	"strings"
	"syscall"
	"time"

	_ "time/tzdata"

	"github.com/gofiber/fiber/v3"
	"github.com/gofiber/fiber/v3/middleware/cors"
	"golang.org/x/crypto/bcrypt"

	"silo-web-go/core/auth"
	"silo-web-go/core/config"
	"silo-web-go/core/db"
	"silo-web-go/core/ingest"
	mqttclient "silo-web-go/core/mqtt"
	"silo-web-go/core/sim"
	kamera "silo-web-go/kamera/go"
	kendali "silo-web-go/kendali/go"
	ringkasan "silo-web-go/ringkasan/go"
	riwayat "silo-web-go/riwayat/go"
)

func main() {
	cfg := config.Load()

	if cfg.JWTSecret == "ganti-rahasia-ini-sebelum-dipakai" {
		log.Println("PERINGATAN: JWT_SECRET masih bawaan. Ganti di berkas .env sebelum produksi.")
	}

	conn, err := db.Open(cfg.DBPath)
	if err != nil {
		log.Fatalf("gagal membuka database: %v", err)
	}
	defer conn.Close()

	// Auth mandiri
	authRepo := &auth.Repository{DB: conn}
	hash, err := bcrypt.GenerateFromPassword([]byte(cfg.AdminPass), bcrypt.DefaultCost)
	if err != nil {
		log.Fatal(err)
	}
	if err := authRepo.UpsertUser(strings.ToLower(cfg.AdminEmail), cfg.AdminName, string(hash)); err != nil {
		log.Fatalf("gagal membuat akun admin: %v", err)
	}

	loc, err := time.LoadLocation(cfg.Timezone)
	if err != nil {
		log.Printf("zona waktu %q tidak dikenal, memakai UTC+7", cfg.Timezone)
		loc = time.FixedZone("WIB", 7*3600)
	}

	snapshotDir := filepath.Join(filepath.Dir(cfg.DBPath), "snapshots")
	ingestSvc := ingest.New(&ingest.Repository{DB: conn}, cfg.Thresholds, snapshotDir)

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	var ctl kendali.Publisher
	if cfg.Simulator {
		sm := sim.New(ingestSvc, cfg.Vent)
		if err := sm.Backfill(cfg.SimBackfillHours); err != nil {
			log.Fatalf("gagal mengisi data awal simulator: %v", err)
		}
		go sm.Run(ctx)
		ctl = sm
		log.Println("MODE SIMULATOR aktif: data dibangkitkan otomatis, MQTT tidak dipakai")
	} else {
		mc := mqttclient.New(cfg, ingestSvc)
		mc.Connect()
		ctl = mc
	}

	// Pembersihan data lama otomatis
	go func() {
		purge := func() {
			cutoff := time.Now().AddDate(0, 0, -cfg.RetentionDays).Unix()
			if err := db.PurgeOlderThan(conn, cutoff); err != nil {
				log.Printf("gagal membersihkan data lama: %v", err)
			}
		}
		purge()
		tk := time.NewTicker(time.Hour)
		defer tk.Stop()
		for {
			select {
			case <-ctx.Done():
				return
			case <-tk.C:
				purge()
			}
		}
	}()

	app := fiber.New(fiber.Config{
		ErrorHandler: func(c fiber.Ctx, err error) error {
			code, msg := fiber.StatusInternalServerError, "Terjadi kesalahan pada server"
			var fe *fiber.Error
			if errors.As(err, &fe) {
				code, msg = fe.Code, fe.Message
			}
			return c.Status(code).JSON(fiber.Map{"pesan": msg})
		},
	})
	app.Use(cors.New(cors.Config{
		AllowOrigins: cfg.CORSOrigins,
		AllowMethods: []string{"GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"},
		AllowHeaders: []string{"Origin", "Content-Type", "Accept", "Authorization"},
	}))

	// Daftarkan tiap modul job secara terpisah & eksplisit
	api := app.Group("/api")

	authH := &auth.Handler{Repo: authRepo, JWTSecret: cfg.JWTSecret, JWTHours: cfg.JWTHours}
	authH.Register(api)

	(&ringkasan.Handler{
		Repo:             &ringkasan.Repository{DB: conn},
		Thresholds:       cfg.Thresholds,
		Vent:             cfg.Vent,
		DeviceTimeoutSec: cfg.DeviceTimeoutSec,
		Loc:              loc,
	}).Register(api, authH.Middleware)

	(&riwayat.Handler{
		Repo: &riwayat.Repository{DB: conn},
	}).Register(api, authH.Middleware)

	(&kendali.Handler{
		Ctl: ctl,
	}).Register(api, authH.Middleware)

	(&kamera.Handler{
		Repo:        &kamera.Repository{DB: conn},
		SnapshotDir: snapshotDir,
	}).Register(api, authH.Middleware)

	go func() {
		<-ctx.Done()
		_ = app.Shutdown()
	}()

	log.Printf("Silo Go API berjalan di http://localhost:%s  (CORS: %v)", cfg.Port, cfg.CORSOrigins)
	if err := app.Listen(":" + cfg.Port); err != nil {
		log.Fatal(err)
	}
}
