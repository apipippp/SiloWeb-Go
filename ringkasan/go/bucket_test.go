package ringkasan

import (
	"testing"

	"silo-web-go/core/risk"
)

func TestBucketize(t *testing.T) {
	pts := []Point{
		{TS: 0, Temp: 30, Risk: risk.Normal},
		{TS: 30, Temp: 32, Risk: risk.Warning},
		{TS: 60, Temp: 40, Risk: risk.Normal},
		{TS: 90, Temp: 42, Risk: risk.Critical},
	}
	b := Bucketize(pts, 60)
	if len(b) != 2 {
		t.Fatalf("len = %d", len(b))
	}
	if b[0].Suhu != 31 || b[0].Risiko != risk.Warning || b[0].N != 2 {
		t.Errorf("bucket 0 = %+v", b[0])
	}
	if b[1].Suhu != 41 || b[1].Risiko != risk.Critical {
		t.Errorf("bucket 1 = %+v", b[1])
	}
}
