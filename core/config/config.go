// Package config 100% mandiri (tanpa import internal core/*):
// membaca seluruh pengaturan dari environment variable dan berkas .env.
package config

import (
	"bufio"
	"os"
	"strconv"
	"strings"
)

type Thresholds struct {
	WarnTemp    float64
	WarnHum     float64
	WarnGas     float64
	CritTemp    float64
	CritHum     float64
	CritGas     float64
	WarnTempOff float64
	WarnHumOff  float64
	WarnGasOff  float64
	CritTempOff float64
	CritHumOff  float64
	CritGasOff  float64
}

type VentThresholds struct {
	Temp     float64
	Hum      float64
	Gas      float64
	TempHyst float64
	HumHyst  float64
	GasHyst  float64
}

type Config struct {
	Port        string
	DBPath      string
	JWTSecret   string
	JWTHours    int
	AdminEmail  string
	AdminName   string
	AdminPass   string
	CORSOrigins []string
	Timezone    string

	MQTTBroker     string
	MQTTUsername   string
	MQTTPassword   string
	TopicTelemetry string
	TopicScan      string
	TopicControl   string

	Simulator        bool
	SimBackfillHours int
	RetentionDays    int
	DeviceTimeoutSec int

	Thresholds Thresholds
	Vent       VentThresholds
}

func LoadDotEnv(path string) {
	f, err := os.Open(path)
	if err != nil {
		return
	}
	defer f.Close()
	sc := bufio.NewScanner(f)
	for sc.Scan() {
		line := strings.TrimSpace(sc.Text())
		if line == "" || strings.HasPrefix(line, "#") {
			continue
		}
		k, v, ok := strings.Cut(line, "=")
		if !ok {
			continue
		}
		k = strings.TrimSpace(k)
		v = strings.Trim(strings.TrimSpace(v), `"'`)
		if _, exists := os.LookupEnv(k); !exists {
			os.Setenv(k, v)
		}
	}
}

func str(key, def string) string {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		return v
	}
	return def
}

func integer(key string, def int) int {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		if n, err := strconv.Atoi(v); err == nil {
			return n
		}
	}
	return def
}

func float(key string, def float64) float64 {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		if n, err := strconv.ParseFloat(v, 64); err == nil {
			return n
		}
	}
	return def
}

func boolean(key string, def bool) bool {
	if v := strings.TrimSpace(os.Getenv(key)); v != "" {
		if b, err := strconv.ParseBool(v); err == nil {
			return b
		}
	}
	return def
}

func Load() Config {
	LoadDotEnv(".env")

	th := Thresholds{
		WarnTemp:    float("TH_WARN_TEMP", 35),
		WarnHum:     float("TH_WARN_HUM", 65),
		WarnGas:     float("TH_WARN_GAS", 2200),
		CritTemp:    float("TH_CRIT_TEMP", 40),
		CritHum:     float("TH_CRIT_HUM", 75),
		CritGas:     float("TH_CRIT_GAS", 3000),
		WarnTempOff: float("TH_WARN_TEMP_OFF", 33),
		WarnHumOff:  float("TH_WARN_HUM_OFF", 62),
		WarnGasOff:  float("TH_WARN_GAS_OFF", 2050),
		CritTempOff: float("TH_CRIT_TEMP_OFF", 38),
		CritHumOff:  float("TH_CRIT_HUM_OFF", 72),
		CritGasOff:  float("TH_CRIT_GAS_OFF", 2800),
	}

	vt := VentThresholds{
		Temp:     float("VENT_TEMP", 33),
		Hum:      float("VENT_HUM", 62),
		Gas:      float("VENT_GAS", 2050),
		TempHyst: float("VENT_TEMP_HYST", 2),
		HumHyst:  float("VENT_HUM_HYST", 3),
		GasHyst:  float("VENT_GAS_HYST", 100),
	}

	origins := []string{}
	for _, o := range strings.Split(str("CORS_ORIGINS", "http://localhost:8000,http://127.0.0.1:8000"), ",") {
		if o = strings.TrimSpace(o); o != "" {
			origins = append(origins, o)
		}
	}

	return Config{
		Port:        str("PORT", "3000"),
		DBPath:      str("DB_PATH", "data/silo.db"),
		JWTSecret:   str("JWT_SECRET", "ganti-rahasia-ini-sebelum-dipakai"),
		JWTHours:    integer("JWT_HOURS", 8),
		AdminEmail:  str("ADMIN_EMAIL", "admin@silo.local"),
		AdminName:   str("ADMIN_NAME", "Admin Silo"),
		AdminPass:   str("ADMIN_PASSWORD", "admin123"),
		CORSOrigins: origins,
		Timezone:    str("TIMEZONE", "Asia/Jakarta"),

		MQTTBroker:     str("MQTT_BROKER", "tcp://broker.hivemq.com:1883"),
		MQTTUsername:   str("MQTT_USERNAME", ""),
		MQTTPassword:   str("MQTT_PASSWORD", ""),
		TopicTelemetry: str("TOPIC_TELEMETRY", "silo/scm/telemetry/data"),
		TopicScan:      str("TOPIC_SCAN", "silo/scm/scan"),
		TopicControl:   str("TOPIC_CONTROL", "silo/scm/telemetry/control"),

		Simulator:        boolean("SIMULATOR", false),
		SimBackfillHours: integer("SIM_BACKFILL_HOURS", 6),
		RetentionDays:    integer("RETENTION_DAYS", 30),
		DeviceTimeoutSec: integer("DEVICE_TIMEOUT_SEC", 30),

		Thresholds: th,
		Vent:       vt,
	}
}
