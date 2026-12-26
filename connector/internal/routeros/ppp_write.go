package routeros

import (
	"context"
	"strings"
)

type PPPRequest struct {
	Phase       string `json:"phase"`
	Username    string `json:"ppp_username"`
	Profile     string `json:"ppp_profile"`
	Fingerprint string `json:"fingerprint"`
}

type PPPState struct {
	Disabled bool   `json:"disabled"`
	Sessions int    `json:"sessions"`
	Version  string `json:"version"`
	Model    string `json:"model"`
}

type PPPResult struct {
	Code           string    `json:"code"`
	Before         *PPPState `json:"before"`
	After          *PPPState `json:"after"`
	WriteAttempted bool      `json:"write_attempted"`
}

// Per fase hanya operasi tetap yang telah disetujui cloud. Tidak ada perintah bebas.
func planPPP(r PPPRequest, o *Observation) ([][]string, *PPPState, string) {
	if r.Phase != "PREPARE" && r.Phase != "DISABLE" && r.Phase != "DISCONNECT" && r.Phase != "ENABLE" && r.Phase != "VERIFY" {
		return nil, nil, "INVALID_REQUEST"
	}
	if o == nil || r.Fingerprint == "" || o.Fingerprint != r.Fingerprint {
		return nil, nil, "IDENTITY_CONFLICT"
	}
	permissions := map[string]bool{}
	for _, permission := range strings.Split(o.Permissions, ",") {
		if permission == "" || strings.HasPrefix(permission, "!") {
			continue
		}
		if permission != "read" && permission != "write" && permission != "api" {
			return nil, nil, "PERMISSION_DENIED"
		}
		permissions[permission] = true
	}
	if !permissions["read"] || !permissions["api"] || (r.Phase != "VERIFY" && !permissions["write"]) {
		return nil, nil, "PERMISSION_DENIED"
	}
	var secret map[string]string
	for _, row := range o.Secrets {
		if row["name"] == r.Username {
			if secret != nil {
				return nil, nil, "TARGET_CONFLICT"
			}
			secret = row
		}
	}
	if secret == nil || secret[".id"] == "" || secret["profile"] != r.Profile || secret["service"] != "pppoe" || (secret["disabled"] != "true" && secret["disabled"] != "false") {
		return nil, nil, "TARGET_CONFLICT"
	}
	state := &PPPState{Disabled: secret["disabled"] == "true", Version: o.Version, Model: o.Model}
	sessions := []string{}
	for _, row := range o.Active {
		if row["name"] == r.Username {
			if row["service"] != "pppoe" || row[".id"] == "" {
				return nil, nil, "TARGET_CONFLICT"
			}
			sessions = append(sessions, row[".id"])
		}
	}
	if len(sessions) > 16 {
		return nil, nil, "RESULT_LIMIT"
	}
	state.Sessions = len(sessions)
	commands := [][]string{}
	switch r.Phase {
	case "DISABLE":
		if !state.Disabled {
			commands = append(commands, []string{"/ppp/secret/set", "=.id=" + secret[".id"], "=disabled=yes"})
		}
	case "ENABLE":
		if state.Disabled {
			commands = append(commands, []string{"/ppp/secret/set", "=.id=" + secret[".id"], "=disabled=no"})
		}
	case "DISCONNECT":
		if !state.Disabled {
			return nil, state, "DECISION_CHANGED"
		}
		for _, id := range sessions {
			commands = append(commands, []string{"/ppp/active/remove", "=.id=" + id})
		}
	}
	return commands, state, "COMPLETED"
}

// Baca sebelum dan sesudah memakai sambungan TLS/identitas yang sama. Kesalahan
// sesudah pengiriman tidak diulang: cloud harus membuat pemeriksaan baca ulang.
func ApplyPPP(ctx context.Context, s Credentials, request PPPRequest) PPPResult {
	result := PPPResult{}
	code, _ := withAPI(ctx, s, func(api *rosAPI) (string, *Observation) {
		code, observation := inspectAPI(api, s, true)
		if code != "COMPLETED" {
			return code, nil
		}
		commands, before, code := planPPP(request, observation)
		result.Before = before
		if code != "COMPLETED" {
			return code, nil
		}
		if len(commands) == 0 {
			result.After = before
			return "COMPLETED", nil
		}
		for _, command := range commands {
			if ctx.Err() != nil {
				return "EXECUTION_UNKNOWN", nil
			}
			result.WriteAttempted = true
			if _, err := api.command(command, nil); err != nil {
				return "EXECUTION_UNKNOWN", nil
			}
		}
		code, observation = inspectAPI(api, s, true)
		if code != "COMPLETED" {
			return "EXECUTION_UNKNOWN", nil
		}
		request.Phase = "VERIFY"
		_, after, code := planPPP(request, observation)
		result.After = after
		return code, nil
	})
	result.Code = code
	return result
}
