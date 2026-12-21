package auditor_test

import (
	"encoding/json"
	"errors"
	"os"
	"path/filepath"
	"strings"
	"testing"

	"go.laravel.com/console"
)

func writeCiFixture(t *testing.T, value any) string {
	t.Helper()
	raw, err := json.Marshal(value)
	if err != nil {
		t.Fatal(err)
	}
	path := filepath.Join(t.TempDir(), "artifact.json")
	if err := os.WriteFile(path, raw, 0o600); err != nil {
		t.Fatal(err)
	}
	return path
}

func TestCiCommandSeverityThresholdsAndStatuses(t *testing.T) {
	app := boot(t, true)
	findings := []any{
		map[string]any{"id": "critical", "title": "Critical", "domain": "security", "severity": "critical", "confidence": "confirmed", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "high", "title": "High", "domain": "security", "severity": "high", "confidence": "high", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "medium", "title": "Medium", "domain": "security", "severity": "medium", "confidence": "medium", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "low", "title": "Low", "domain": "security", "severity": "low", "confidence": "low", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "info", "title": "Info", "domain": "security", "severity": "info", "confidence": "low", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "fixed", "title": "Fixed", "domain": "security", "severity": "critical", "confidence": "high", "status": "fixed", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "accepted", "title": "Accepted", "domain": "security", "severity": "critical", "confidence": "high", "status": "accepted", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "dismissed", "title": "Dismissed", "domain": "security", "severity": "critical", "confidence": "high", "status": "dismissed", "summary": "Synthetic", "why_it_matters": "Synthetic"},
	}
	path := writeCiFixture(t, findings)

	for _, test := range []struct {
		name      string
		threshold string
		want      string
	}{
		{name: "default high", threshold: "high", want: "2 open findings at or above high"},
		{name: "critical", threshold: "critical", want: "1 open finding at or above critical"},
		{name: "medium", threshold: "medium", want: "3 open findings at or above medium"},
		{name: "low", threshold: "low", want: "4 open findings at or above low"},
		{name: "info", threshold: "info", want: "5 open findings at or above info"},
	} {
		t.Run(test.name, func(t *testing.T) {
			args := []string{"auditor:ci", path}
			if test.threshold != "high" {
				args = append(args, "--fail-on", test.threshold)
			}
			stdout, stderr, err := callWithStreams(t, app, args...)
			var exit *console.ExitError
			if !errors.As(err, &exit) || exit.Code != 1 {
				t.Fatalf("expected exit 1, got stdout=%q stderr=%q err=%v", stdout, stderr, err)
			}
			if stdout != "" || !strings.Contains(stderr, test.want) {
				t.Fatalf("unexpected result stdout=%q stderr=%q", stdout, stderr)
			}
			if strings.Contains(stderr, path) || strings.Contains(stderr, "Synthetic") {
				t.Fatalf("CI output disclosed input details: %q", stderr)
			}
		})
	}
}

func TestCiCommandBaselineAndRegressionPolicies(t *testing.T) {
	app := boot(t, true)
	current := []any{
		map[string]any{"id": "new", "title": "New", "domain": "security", "severity": "high", "confidence": "high", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "raised", "title": "Raised", "domain": "security", "severity": "high", "confidence": "high", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "reopened", "title": "Reopened", "domain": "security", "severity": "high", "confidence": "high", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "persistent", "title": "Persistent", "domain": "security", "severity": "high", "confidence": "high", "summary": "Synthetic", "why_it_matters": "Synthetic"},
		map[string]any{"id": "fixed", "title": "Fixed", "domain": "security", "severity": "high", "confidence": "high", "status": "fixed", "summary": "Synthetic", "why_it_matters": "Synthetic"},
	}
	findingsPath := writeCiFixture(t, current)
	baselineV2 := writeCiFixture(t, map[string]any{
		"format": "laravel-auditor.findings-baseline", "version": 2,
		"findings": []any{
			map[string]any{"id": "raised", "rule_id": "rule", "title": "Raised", "domain": "security", "severity": "low", "status": "open"},
			map[string]any{"id": "reopened", "rule_id": "rule", "title": "Reopened", "domain": "security", "severity": "high", "status": "fixed"},
			map[string]any{"id": "persistent", "rule_id": "rule", "title": "Persistent", "domain": "security", "severity": "high", "status": "open"},
			map[string]any{"id": "fixed", "rule_id": "rule", "title": "Fixed", "domain": "security", "severity": "high", "status": "open"},
		},
	})

	stdout, stderr, err := callWithStreams(t, app, "auditor:ci", findingsPath, "--baseline", baselineV2)
	var exit *console.ExitError
	if !errors.As(err, &exit) || exit.Code != 1 || !strings.Contains(stderr, "CI failed: 1 new open finding at or above high") || stdout != "" {
		t.Fatalf("new-only policy stdout=%q stderr=%q err=%v", stdout, stderr, err)
	}
	stdout, stderr, err = callWithStreams(t, app, "auditor:ci", findingsPath, "--baseline", baselineV2, "--fail-on-regression")
	if !errors.As(err, &exit) || exit.Code != 1 || stdout != "" ||
		!strings.Contains(stderr, "CI failed: 3 new or regressed open findings at or above high") {
		t.Fatalf("regression policy stdout=%q stderr=%q err=%v", stdout, stderr, err)
	}

	baselineV1 := writeCiFixture(t, map[string]any{
		"format": "laravel-auditor.findings-baseline", "version": 1,
		"findings": []any{
			map[string]any{"id": "new", "rule_id": "rule", "title": "New", "domain": "security", "severity": "high"},
			map[string]any{"id": "raised", "rule_id": "rule", "title": "Raised", "domain": "security", "severity": "low"},
			map[string]any{"id": "reopened", "rule_id": "rule", "title": "Reopened", "domain": "security", "severity": "high"},
			map[string]any{"id": "persistent", "rule_id": "rule", "title": "Persistent", "domain": "security", "severity": "high"},
			map[string]any{"id": "fixed", "rule_id": "rule", "title": "Fixed", "domain": "security", "severity": "high"},
		},
	})
	if stdout, _, err := callWithStreams(t, app, "auditor:ci", findingsPath, "--baseline", baselineV1); err != nil || stdout != "" {
		t.Fatalf("version 1 new-only policy: stdout=%q err=%v", stdout, err)
	}
	if _, _, err := callWithStreams(t, app, "auditor:ci", findingsPath, "--baseline", baselineV1, "--fail-on-regression"); err == nil || !strings.Contains(err.Error(), "version 2") {
		t.Fatalf("version 1 regression policy should fail closed: %v", err)
	}
}

func TestCiCommandInvalidInputFailsClosed(t *testing.T) {
	app := boot(t, true)
	valid := writeCiFixture(t, []any{})
	missing := filepath.Join(t.TempDir(), "private-missing-findings.json")
	if stdout, _, err := callWithStreams(t, app, "auditor:ci", missing); err == nil || stdout != "" || strings.Contains(err.Error(), missing) {
		t.Fatalf("missing findings were not rejected safely: stdout=%q err=%v", stdout, err)
	}
	malformed := writeCiFixture(t, map[string]any{"findings": "not-an-array"})
	if stdout, _, err := callWithStreams(t, app, "auditor:ci", malformed); err == nil || stdout != "" || strings.Contains(err.Error(), malformed) {
		t.Fatalf("malformed findings were not rejected safely: stdout=%q err=%v", stdout, err)
	}
	baseline := writeCiFixture(t, []any{})
	if stdout, _, err := callWithStreams(t, app, "auditor:ci", valid, "--baseline", baseline); err == nil || stdout != "" || strings.Contains(err.Error(), baseline) {
		t.Fatalf("malformed baseline was not rejected safely: stdout=%q err=%v", stdout, err)
	}
	if _, _, err := callWithStreams(t, app, "auditor:ci", valid, "--fail-on", "urgent"); err == nil || !strings.Contains(err.Error(), "--fail-on") {
		t.Fatalf("invalid threshold should be a usage error: %v", err)
	}
	if _, _, err := callWithStreams(t, app, "auditor:ci", valid, "--fail-on-regression"); err == nil || !strings.Contains(err.Error(), "--fail-on-regression") {
		t.Fatalf("regression mode without baseline should be a usage error: %v", err)
	}
	if _, _, err := callWithStreams(t, app, "auditor:ci", valid, "--baseline="); err == nil || !strings.Contains(err.Error(), "--baseline") {
		t.Fatalf("empty baseline path should be a usage error: %v", err)
	}
}

func TestFindingWorkflowsAndSkillInstallation(t *testing.T) {
	app := boot(t, true)
	write := func(name, text string) string {
		t.Helper()
		path := filepath.Join(t.TempDir(), name)
		if err := os.WriteFile(path, []byte(text), 0o600); err != nil {
			t.Fatal(err)
		}
		return path
	}
	previous := write("old.json", `[{"id":"database-1","title":"Inspect the migration","domain":"database",
		"severity":"low","confidence":"medium","status":"accepted","summary":"Evidence","why_it_matters":"Impact"}]`)
	current := write("current.json", `[{"id":"database-1","title":"Inspect the migration","domain":"database",
		"severity":"high","confidence":"medium","summary":"Evidence","why_it_matters":"Impact"}]`)
	out, err := call(t, app, "auditor:report", current)
	if err != nil || !strings.Contains(out, `"total_findings":1`) {
		t.Fatalf("report %q: %v", out, err)
	}
	out, err = call(t, app, "auditor:baseline", previous)
	if err != nil || !strings.Contains(out, `"version":2`) {
		t.Fatalf("baseline %q: %v", out, err)
	}
	baseline := write("baseline.json", out)
	out, err = call(t, app, "auditor:baseline:compare", baseline, current)
	if err != nil || !strings.Contains(out, `"reopened":true`) || !strings.Contains(out, `"severity_increased":true`) {
		t.Fatalf("finding regression %q: %v", out, err)
	}
	observation := write("observation.json", emptyObservation)
	out, err = call(t, app, "auditor:review", observation, observation)
	if err != nil || !strings.Contains(out, `"findings_count":null`) {
		t.Fatalf("observation review %q: %v", out, err)
	}
	out, err = call(t, app, "auditor:review", observation, observation, current, baseline)
	if err != nil || !strings.Contains(out, `"findings_count":1`) || !strings.Contains(out, `"reopened":true`) {
		t.Fatalf("combined review %q: %v", out, err)
	}
	out, err = call(t, app, "auditor:migration-risk", "pgsql")
	if err != nil || !strings.Contains(out, `"coverage":"not_requested"`) {
		t.Fatalf("migration risk %q: %v", out, err)
	}
	risk := write("risk.json", out)
	out, err = call(t, app, "auditor:review", "--migration-risk", risk, observation, observation)
	if err != nil || !strings.Contains(out, `"migration_risk":{"coverage":"not_requested"`) {
		t.Fatalf("migration risk review %q: %v", out, err)
	}
	invalid := write("invalid.json", `[{"id":"synthetic_private","id":"duplicate"}]`)
	out, err = call(t, app, "auditor:report", invalid)
	if err == nil || out != "" || strings.Contains(err.Error(), "synthetic_private") {
		t.Fatalf("invalid input %q: %v", out, err)
	}

	_, err = call(t, app, "auditor:install", "codex")
	if err != nil {
		t.Fatal(err)
	}
	_, err = call(t, app, "auditor:install", "codex")
	if err != nil {
		t.Fatal("repeated installation:", err)
	}
	skill := filepath.Join(".agents", "skills", "laravel-auditor-go", "SKILL.md")
	raw, err := os.ReadFile(skill)
	if err != nil || !strings.Contains(string(raw), "name: laravel-auditor-go") {
		t.Fatal("skill was not installed")
	}
	if err := os.WriteFile(skill, []byte("custom content"), 0o600); err != nil {
		t.Fatal(err)
	}
	if _, err := call(t, app, "auditor:install", "codex"); err == nil {
		t.Fatal("installer accepted conflicting files")
	}
	if raw, err := os.ReadFile(skill); err != nil || string(raw) != "custom content" {
		t.Fatal("installer changed a conflicting file")
	}
}

func TestReviewRejectsUnsafeMigrationReferences(t *testing.T) {
	app := boot(t, true)
	dir := t.TempDir()
	observation := filepath.Join(dir, "observation.json")
	if err := os.WriteFile(observation, []byte(emptyObservation), 0o600); err != nil {
		t.Fatal(err)
	}
	risk := filepath.Join(dir, "risk.json")
	for _, ref := range []string{"/private/migrations.go:10:1", "../../private/migrations.go:10:1", "app/../migrations.go:10:1", "app/./migrations.go:10:1", "app//migrations.go:10:1", "app/migrations.go:0:1", "app/migrations.go:1:0", "app/migrations.go:1:1"} {
		t.Run(ref, func(t *testing.T) {
			raw := `{"format":"laravel-auditor-go-migration-risk","version":1,"coverage":"partial","driver_guidance":null,"indicators":[{"operation":"Drop","reference":"` + ref + `"}],"limitations":[]}`
			if err := os.WriteFile(risk, []byte(raw), 0o600); err != nil {
				t.Fatal(err)
			}
			out, err := call(t, app, "auditor:review", "--migration-risk", risk, observation, observation)
			if ref == "app/migrations.go:1:1" {
				if err != nil || !strings.Contains(out, ref) {
					t.Fatal("valid source reference rejected:", err)
				}
			} else if err == nil || out != "" || strings.Contains(err.Error(), ref) {
				t.Fatal("unsafe source reference accepted or disclosed")
			}
		})
	}
}

func TestReviewGitFlagsPaired(t *testing.T) {
	app := boot(t, true)
	path := filepath.Join(t.TempDir(), "observation.json")
	if err := os.WriteFile(path, []byte(emptyObservation), 0600); err != nil {
		t.Fatal(err)
	}
	for _, flag := range []string{"--git-base", "--git-head"} {
		if _, err := call(t, app, "auditor:review", flag, "HEAD", path, path); err == nil {
			t.Fatalf("%s accepted alone", flag)
		}
	}
	out, err := call(t, app, "auditor:review", "--git-base", "HEAD", "--git-head", "HEAD", path, path)
	if err != nil || !strings.Contains(out, "\"git_provenance\"") {
		t.Fatalf("paired flags: %v %s", err, out)
	}
}
