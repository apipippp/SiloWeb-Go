// Package mqttclient 100% mandiri (tanpa import internal core/*):
// menghubungkan backend ke broker MQTT untuk subscribe telemetri/scan dan publish kontrol.
package mqttclient

import (
	"errors"
	"fmt"
	"log"
	"time"

	mqtt "github.com/eclipse/paho.mqtt.golang"
)

type Options struct {
	Broker         string
	Username       string
	Password       string
	TopicTelemetry string
	TopicScan      string
	TopicControl   string
	OnTelemetry    func(payload []byte)
	OnScan         func(payload []byte)
}

type Client struct {
	opts Options
	c    mqtt.Client
}

func New(opts Options) *Client {
	return &Client{opts: opts}
}

func (m *Client) Connect() {
	clientID := fmt.Sprintf("silo-backend-%d", time.Now().UnixNano()%1_000_000)
	opts := mqtt.NewClientOptions().
		AddBroker(m.opts.Broker).
		SetClientID(clientID).
		SetCleanSession(true).
		SetAutoReconnect(true).
		SetConnectRetry(true).
		SetConnectRetryInterval(5 * time.Second).
		SetKeepAlive(30 * time.Second)
	if m.opts.Username != "" {
		opts.SetUsername(m.opts.Username).SetPassword(m.opts.Password)
	}

	opts.SetOnConnectHandler(func(cl mqtt.Client) {
		log.Printf("MQTT terhubung ke %s", m.opts.Broker)
		if t := cl.Subscribe(m.opts.TopicTelemetry, 1, func(_ mqtt.Client, msg mqtt.Message) {
			if m.opts.OnTelemetry != nil {
				m.opts.OnTelemetry(msg.Payload())
			}
		}); t.Wait() && t.Error() != nil {
			log.Printf("MQTT gagal subscribe %s: %v", m.opts.TopicTelemetry, t.Error())
		}
		if t := cl.Subscribe(m.opts.TopicScan, 1, func(_ mqtt.Client, msg mqtt.Message) {
			if m.opts.OnScan != nil {
				m.opts.OnScan(msg.Payload())
			}
		}); t.Wait() && t.Error() != nil {
			log.Printf("MQTT gagal subscribe %s: %v", m.opts.TopicScan, t.Error())
		}
	})
	opts.SetConnectionLostHandler(func(_ mqtt.Client, err error) {
		log.Printf("MQTT terputus: %v (mencoba tersambung lagi)", err)
	})

	m.c = mqtt.NewClient(opts)
	m.c.Connect()
}

func (m *Client) Publish(payload []byte) error {
	if m.c == nil || !m.c.IsConnectionOpen() {
		return errors.New("broker MQTT belum terhubung")
	}
	t := m.c.Publish(m.opts.TopicControl, 1, false, payload)
	if !t.WaitTimeout(5 * time.Second) {
		return errors.New("waktu habis saat mengirim ke broker")
	}
	return t.Error()
}
