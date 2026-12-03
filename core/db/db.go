// Package db hanya bertugas membuka koneksi SQLite, menyiapkan skema tabel,
// dan pembersihan retensi data lama. Query tiap fitur berada di folder job masing-masing.
package db

import (
	"database/sql"
	"os"
	"path/filepath"

	_ "modernc.org/sqlite"
)

var schema = []string{
	`CREATE TABLE IF NOT EXISTS users (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		email TEXT NOT NULL UNIQUE,
		nama TEXT NOT NULL,
		password_hash TEXT NOT NULL
	)`,
	`CREATE TABLE IF NOT EXISTS readings (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		ts INTEGER NOT NULL,
		device_id TEXT NOT NULL,
		temperature REAL NOT NULL,
		humidity REAL NOT NULL,
		gas_level REAL NOT NULL,
		risk TEXT NOT NULL,
		fan INTEGER NOT NULL,
		buzzer INTEGER NOT NULL,
		mode TEXT NOT NULL,
		conveyor TEXT NOT NULL,
		distance_cm REAL NOT NULL DEFAULT 0,
		vent INTEGER NOT NULL DEFAULT 0
	)`,
	`CREATE INDEX IF NOT EXISTS idx_readings_ts ON readings(ts)`,
	`CREATE TABLE IF NOT EXISTS scans (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		ts INTEGER NOT NULL,
		device_id TEXT NOT NULL,
		batch_id TEXT NOT NULL UNIQUE,
		material TEXT NOT NULL DEFAULT ''
	)`,
	`CREATE INDEX IF NOT EXISTS idx_scans_ts ON scans(ts)`,
	`CREATE TABLE IF NOT EXISTS events (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		ts INTEGER NOT NULL,
		device_id TEXT NOT NULL,
		jenis TEXT NOT NULL,
		level TEXT NOT NULL,
		pesan TEXT NOT NULL
	)`,
	`CREATE INDEX IF NOT EXISTS idx_events_ts ON events(ts)`,
}

func Open(path string) (*sql.DB, error) {
	if dir := filepath.Dir(path); dir != "." {
		if err := os.MkdirAll(dir, 0o755); err != nil {
			return nil, err
		}
	}
	dsn := "file:" + path + "?_pragma=busy_timeout(5000)&_pragma=journal_mode(WAL)&_pragma=foreign_keys(1)"
	conn, err := sql.Open("sqlite", dsn)
	if err != nil {
		return nil, err
	}
	conn.SetMaxOpenConns(1)
	for _, q := range schema {
		if _, err := conn.Exec(q); err != nil {
			conn.Close()
			return nil, err
		}
	}
	if err := ensureColumn(conn, "scans", "payload", "TEXT NOT NULL DEFAULT ''"); err != nil {
		conn.Close()
		return nil, err
	}
	if err := ensureColumn(conn, "scans", "snapshot", "TEXT NOT NULL DEFAULT ''"); err != nil {
		conn.Close()
		return nil, err
	}
	if err := ensureColumn(conn, "readings", "vent", "INTEGER NOT NULL DEFAULT 0"); err != nil {
		conn.Close()
		return nil, err
	}
	return conn, nil
}

func ensureColumn(conn *sql.DB, table, col, def string) error {
	rows, err := conn.Query(`SELECT name FROM pragma_table_info(?)`, table)
	if err != nil {
		return err
	}
	found := false
	for rows.Next() {
		var name string
		if err := rows.Scan(&name); err != nil {
			rows.Close()
			return err
		}
		if name == col {
			found = true
		}
	}
	rows.Close()
	if found {
		return nil
	}
	_, err = conn.Exec("ALTER TABLE " + table + " ADD COLUMN " + col + " " + def)
	return err
}

func PurgeOlderThan(conn *sql.DB, ts int64) error {
	for _, t := range []string{"readings", "events"} {
		if _, err := conn.Exec(`DELETE FROM `+t+` WHERE ts < ?`, ts); err != nil {
			return err
		}
	}
	return nil
}
