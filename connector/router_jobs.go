package main

import (
	"context"
	"errors"
	"io"
	"net/http"
	"path/filepath"
)

func validateTypedJob(s state, j connectorJob, routerJob bool) error {
	if !routerJob {
		return validateJob(s, j)
	}
	if (j.Type != "ROUTER_INSPECT" && j.Type != "PPP_DISCOVER") || !jobIDPattern.MatchString(j.Router) || j.RouterRevision == 0 || !localReference.MatchString(j.Reference) {
		return errors.New("target atau operasi router tidak sah")
	}
	common := j
	common.Type = "CONNECTOR_DIAGNOSTIC"
	return validateJob(s, common)
}
func routerCycle(ctx context.Context, s state, dir string, c *http.Client, out io.Writer) error {
	return typedJobCycle(ctx, s, filepath.Join(dir, "router-tasks"), func(ctx context.Context, op string, p []byte) (jobResponse, error) {
		return sendJob(ctx, c, s, "router-"+op, p)
	}, func(_ string, j connectorJob) (string, any) {
		secret, e := readRouterSecret(dir, j.Reference)
		if e != nil {
			return "LOCAL_SECRET_UNAVAILABLE", nil
		}
		code, obs := inspectRouter(ctx, secret, j.Type == "PPP_DISCOVER")
		if obs == nil {
			return code, nil
		}
		return code, obs
	}, out, true)
}
