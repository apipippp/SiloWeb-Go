package auth

// User adalah akun operator/admin yang berhak masuk ke dashboard.
type User struct {
	ID           int64  `json:"id"`
	Email        string `json:"email"`
	Nama         string `json:"nama"`
	PasswordHash string `json:"-"`
}
