package auditor

import (
	"encoding/json"
	"errors"
	"os"
	"path/filepath"
	"slices"
	"strings"
	"testing"
)

func writeFixture(t *testing.T, root, name, text string) string {
	t.Helper()
	file := filepath.Join(root, name)
	if err := os.MkdirAll(filepath.Dir(file), 0o755); err != nil {
		t.Fatal(err)
	}
	if err := os.WriteFile(file, []byte(text), 0o600); err != nil {
		t.Fatal(err)
	}
	return file
}

func TestResolvedModuleGraph(t *testing.T) {
	root := t.TempDir()
	t.Setenv("GOWORK", "off")
	writeFixture(t, root, "app/go.mod", "module example.com/app\n\ngo 1.27\n\n"+
		"require (\n example.com/direct v1.2.0\n example.com/transitive v0.1.1 // indirect\n)\n"+
		"replace example.com/direct => ../synthetic-private-local\n"+
		"replace example.com/transitive => ../transitive\n")
	writeFixture(t, root, "synthetic-private-local/go.mod", "module example.com/direct\n\ngo 1.27\n\nrequire example.com/transitive v0.1.1\n")
	writeFixture(t, root, "transitive/go.mod", "module example.com/transitive\n\ngo 1.27\n")
	graph := DependencyGraph{Directory: filepath.Join(root, "app"), Scope: "single",
		AllowModule: func(string) bool { return true },
		LocalAlias:  func(path string) string { return "fixture-" + filepath.Base(path) + "-revision" }}
	section := graph.collect(t.Context())
	if section.Status != "observed" || len(section.Records) != 2 ||
		section.Records[0]["direct"] != true || section.Records[1]["direct"] != false {
		t.Fatalf("unexpected resolved graph: %#v", section)
	}
	raw, err := json.Marshal(section)
	if err != nil || strings.Contains(string(raw), "synthetic-private-local") || !strings.Contains(string(raw), "fixture-direct-revision") {
		t.Fatalf("unexpected local identity: %s", raw)
	}

	work := writeFixture(t, root, "go.work", "go 1.27\n\nuse (\n ./app\n ./second\n)\n")
	writeFixture(t, root, "second/go.mod", "module example.com/second\n\ngo 1.27\n")
	t.Setenv("GOWORK", work)
	graph.Scope = "workspace"
	section = graph.collect(t.Context())
	if section.Status != "partial" || len(section.Records) != 2 || section.Records[0]["direct"] != nil {
		t.Fatalf("unexpected workspace graph: %#v", section)
	}
	if _, err := os.Stat(work + ".sum"); !errors.Is(err, os.ErrNotExist) {
		t.Fatal("collecting the graph changed the application workspace")
	}

	graph.AllowModule = func(string) bool { return false }
	section = graph.collect(t.Context())
	if section.Status != "partial" || len(section.Records) != 0 || section.Reason != "redacted" {
		t.Fatalf("unexpected private graph: %#v", section)
	}
}

func TestSelectedSource(t *testing.T) {
	root := t.TempDir()
	writeFixture(t, root, "migrations/fixture.go", `package migrations

import (
	gate "go.laravel.com/auth"
	"go.laravel.com/db"
	s "go.laravel.com/schema"
	"go.laravel.com/web"
)

//line /synthetic-private-source/file.go:999
func Check() gate.Ability[int] { return nil }

func authorize() { _ = gate.Authorize[int](nil, Check()) }
func shadow(gate struct{ Authorize func() }) { gate.Authorize() }
type Form struct{}
func (Form) Authorize(*web.Request) error { return nil }

var All = []db.Migration{
	{Name: "synthetic-private-name", Run: change, NoTransaction: true},
}
func change() error {
	return s.Alter(nil, "synthetic-private-table", func(t *s.Blueprint) {
		t.DropColumn("synthetic-private-column")
	})
}
`)
	source := SourceScope{Root: root, Scope: "fixture", Files: []string{"migrations/fixture.go"}}
	auth, migrations := source.collect(t.Context())
	if auth.Status != "partial" || len(auth.Records) != 3 || migrations.Status != "partial" || len(migrations.Records) != 1 {
		t.Fatalf("unexpected source evidence: %#v %#v", auth, migrations)
	}
	result, err := migrationRisk(&source)(t.Context(), []string{"pgsql"})
	if err != nil {
		t.Fatal(err)
	}
	indicators := result.(record)["indicators"].([]migrationIndicator)
	if len(indicators) != 3 || !slices.ContainsFunc(indicators, func(i migrationIndicator) bool { return i.Operation == "DropColumn" }) {
		t.Fatalf("unexpected migration indicators: %#v", indicators)
	}
	raw, err := json.Marshal([]any{auth, migrations, result})
	if err != nil || strings.Contains(string(raw), "synthetic-private") {
		t.Fatalf("source leaked: %s", raw)
	}

	source.Files = []string{"../secret.go"}
	auth, migrations = source.collect(t.Context())
	if auth.Status != "failed" || migrations.Status != "failed" || len(auth.Records)+len(migrations.Records) != 0 {
		t.Fatal("escaped source file was accepted")
	}
}
