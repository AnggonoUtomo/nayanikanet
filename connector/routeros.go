package main

import (
	"context"
	"nayanikanet/local-connector/internal/routeros"
)

type routerObservation = routeros.Observation

// Kredensial connector tetap berasal dari penyimpanan lokal; tidak dikirim ke cloud.
func inspectRouter(ctx context.Context, s routerSecret, discovery bool) (string, *routerObservation) {
	return routeros.Inspect(ctx, routeros.Credentials{
		Host: s.Host, Port: s.Port, Username: s.Username, Password: s.Password,
		CA: s.CA, ServerName: s.ServerName,
	}, discovery)
}
