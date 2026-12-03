package auth

import (
	"database/sql"
	"errors"
)

// Repository menangani query tabel users khusus modul autentikasi.
type Repository struct {
	DB *sql.DB
}

func (r *Repository) UpsertUser(email, nama, hash string) error {
	_, err := r.DB.Exec(
		`INSERT INTO users(email, nama, password_hash) VALUES(?,?,?)
		 ON CONFLICT(email) DO UPDATE SET nama=excluded.nama, password_hash=excluded.password_hash`,
		email, nama, hash,
	)
	return err
}

func (r *Repository) UserByEmail(email string) (*User, error) {
	var u User
	err := r.DB.QueryRow(`SELECT id, email, nama, password_hash FROM users WHERE email = ?`, email).
		Scan(&u.ID, &u.Email, &u.Nama, &u.PasswordHash)
	if errors.Is(err, sql.ErrNoRows) {
		return nil, nil
	}
	if err != nil {
		return nil, err
	}
	return &u, nil
}
