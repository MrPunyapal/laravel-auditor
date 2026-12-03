package auditor_test

import (
	"os"
	"path/filepath"
	"strings"
	"testing"
)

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
