package ringkasan

import (
	"math"

	"silo-web-go/core/risk"
)

// Point adalah satu titik pembacaan sensor untuk agregasi grafik riwayat.
type Point struct {
	TS   int64
	Temp float64
	Hum  float64
	Gas  float64
	Risk risk.Level
}

// Bucket adalah rata-rata data dalam satu interval waktu untuk grafik.
type Bucket struct {
	TS         int64      `json:"ts"`
	Suhu       float64    `json:"suhu"`
	Kelembaban float64    `json:"kelembaban"`
	Gas        float64    `json:"gas"`
	Risiko     risk.Level `json:"risiko"`
	N          int        `json:"n"`
}

func round2(v float64) float64 {
	return math.Round(v*100) / 100
}

// Bucketize merata-ratakan titik data per interval bucketSec detik.
func Bucketize(points []Point, bucketSec int64) []Bucket {
	if bucketSec < 1 {
		bucketSec = 1
	}
	var out []Bucket
	var sumT, sumH, sumG float64
	var n int
	var worst risk.Level
	var key int64 = -1

	flush := func() {
		if n == 0 {
			return
		}
		fn := float64(n)
		out = append(out, Bucket{
			TS:         key,
			Suhu:       round2(sumT / fn),
			Kelembaban: round2(sumH / fn),
			Gas:        round2(sumG / fn),
			Risiko:     worst,
			N:          n,
		})
	}
	for _, p := range points {
		k := p.TS / bucketSec * bucketSec
		if k != key {
			flush()
			key, sumT, sumH, sumG, n, worst = k, 0, 0, 0, 0, risk.Normal
		}
		sumT += p.Temp
		sumH += p.Hum
		sumG += p.Gas
		n++
		if p.Risk.Rank() > worst.Rank() {
			worst = p.Risk
		}
	}
	flush()
	return out
}
