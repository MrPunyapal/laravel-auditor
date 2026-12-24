package auditor

import (
	"context"
	"encoding/json"
	"errors"
	"os"
	"path/filepath"
	"reflect"
	"slices"
	"strings"
	"testing"

	"go.laravel.com/auth"
)

func contextAwareAuthorizationAPIUsage(ctx context.Context, user *int, ability auth.Ability[int], guest auth.GuestAbility[int]) {
	_ = auth.Authorize(ctx, ability)
	_, _ = auth.Can(ctx, ability)
	_, _ = auth.Allows(ctx, user, guest)
	_ = auth.AuthorizeFor(ctx, user, guest)
	_ = auth.Authorize[int](ctx, ability)
	_, _ = auth.Can[int](ctx, ability)
	_, _ = auth.Allows[int](ctx, user, guest)
	_ = auth.AuthorizeFor[int](ctx, user, guest)
	_, _ = ability.Allowed(ctx)
	_, _ = guest.Allowed(ctx)
}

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

	work := writeFixture(t, root, "go.work", "go 1.27\n\nuse (\n ./app\n ./second\n)\n\nreplace example.com/transitive => ./transitive\n")
	writeFixture(t, root, "second/go.mod", "module example.com/second\n\ngo 1.27\n\nrequire example.com/transitive v0.1.1\n")
	t.Setenv("GOWORK", work)
	graph.Scope = "workspace"
	section = graph.collect(t.Context())
	if section.Status != "observed" || len(section.Records) != 2 || section.Records[0]["direct"] != true ||
		section.Records[1]["direct"] != true || !strings.Contains(section.Scope, ":workspace:") {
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

func TestVersionedModuleReplacement(t *testing.T) {
	root := t.TempDir()
	t.Setenv("GOWORK", "off")
	writeFixture(t, root, "go.mod", "module example.com/fixture\n\ngo 1.27\n\nrequire example.com v1.2.0\n"+
		"replace example.com => github.com/google/uuid v1.6.0\n")
	sums, err := os.ReadFile("go.sum")
	if err != nil {
		t.Fatal(err)
	}
	writeFixture(t, root, "go.sum", string(sums))
	graph := DependencyGraph{Directory: root, Scope: "replacement", AllowModule: func(string) bool { return true }}
	section := graph.collect(t.Context())
	if section.Status != "observed" {
		t.Fatalf("expected versioned build list: %#v", section)
	}
	for _, module := range section.Records {
		if module["package"] == "example.com" {
			replacement, ok := module["replacement"].(record)
			if !ok || module["version"] != "v1.2.0" || replacement["package"] != "github.com/google/uuid" || replacement["version"] != "v1.6.0" {
				t.Fatalf("unexpected replacement: %#v", module)
			}
			return
		}
	}
	t.Fatal("original module identity missing")
}

func TestSelectedSource(t *testing.T) {
	root := t.TempDir()
	writeFixture(t, root, "migrations/fixture.go", `package migrations

import (
	"context"
	gate "go.laravel.com/auth"
	"go.laravel.com/db"
	s "go.laravel.com/schema"
	"go.laravel.com/web"
)

//line /synthetic-private-source/file.go:999
func Check() gate.Ability[int] {
	return func(context.Context, *int) error { return nil }
}
func GuestCheck() gate.GuestAbility[int] {
	return func(context.Context, *int) error { return nil }
}

func authorize(ctx context.Context, user *int) {
	_ = gate.Authorize(ctx, Check())
	_, _ = gate.Can(ctx, Check())
	_, _ = gate.Allows(ctx, user, GuestCheck())
	_ = gate.AuthorizeFor(ctx, user, GuestCheck())
	_ = gate.Authorize[int](ctx, Check())
	_, _ = gate.Can[int](ctx, Check())
	_, _ = gate.Allows[int](ctx, user, GuestCheck())
	_ = gate.AuthorizeFor[int](ctx, user, GuestCheck())
}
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
	if auth.Status != "partial" || len(auth.Records) != 11 || migrations.Status != "partial" || len(migrations.Records) != 1 {
		t.Fatalf("unexpected source evidence: %#v %#v", auth, migrations)
	}
	authKinds := map[string]int{}
	for _, item := range auth.Records {
		authKinds[item["kind"].(string)]++
	}
	if authKinds["ability_declaration"] != 2 || authKinds["call_site"] != 8 || authKinds["policy_declaration"] != 1 {
		t.Fatalf("context-aware authorization forms were not all recorded: %#v", authKinds)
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

func TestSelectedAbilityAllowed(t *testing.T) {
	root := t.TempDir()
	writeFixture(t, root, "policy.go", `package policy
import (
	"context"
	gate "go.laravel.com/auth"
)
type Other struct { Allowed func(context.Context) (bool, error) }
//line /synthetic-private-source/file.go:999
func check(ctx context.Context, ability gate.Ability[int], guest gate.GuestAbility[int], other Other) {
	ability.Allowed(ctx)
	guest.Allowed(ctx)
	var local gate.GuestAbility[int] = guest
	local.Allowed(ctx)
	_ = ability.Allowed
	other.Allowed(ctx)
	{
		ability := other
		ability.Allowed(ctx)
	}
	inferred := guest
	inferred.Allowed(ctx)
	var copied = ability
	copied.Allowed(ctx)
}
type Helper struct { Check gate.Ability[int] }
func (Helper) Allowed(context.Context) bool { return true }
func (h Helper) Before(ctx context.Context) {
	h.Allowed(ctx)
	h.Check.Allowed(ctx)
}
`)
	source := SourceScope{Root: root, Scope: "fixture", Files: []string{"policy.go"}}
	auth, migrations := source.collect(t.Context())
	want := []record{
		{"kind": "call_site", "reference": "policy.go:9:2"},
		{"kind": "call_site", "reference": "policy.go:10:2"},
		{"kind": "call_site", "reference": "policy.go:12:2"},
	}
	if auth.Scope != "go-source:fixture" || auth.Status != "partial" || auth.Reason != "incomplete_metadata" || !reflect.DeepEqual(auth.Records, want) {
		t.Fatalf("unexpected ability evidence: %#v", auth)
	}
	if migrations.Status != "partial" || len(migrations.Records) != 0 {
		t.Fatalf("unexpected migration evidence: %#v", migrations)
	}
}

func TestRedactedVersionedReplacement(t *testing.T) {
	graph := DependencyGraph{AllowModule: func(path string) bool { return path == "example.com" }}
	section := graph.buildList("fixture", []listedModule{
		{Path: "example.com", Version: "v1.2.0", Replace: &listedModule{Path: "private.example/module", Version: "v1.3.0"}},
	}, false)
	if section.Status != "partial" || section.Reason != "redacted" || len(section.Records) != 0 {
		t.Fatal("redacted replacement was represented as absent")
	}
}

func TestMigrationSchemaBuilder(t *testing.T) {
	root := t.TempDir()
	writeFixture(t, root, "migration.go", `package migrations
import (
	"context"
	store "go.laravel.com/db"
	"go.laravel.com/schema"
)

var migration = store.Migration{Name: "synthetic-private", Run: change}
//line /synthetic-private/file.go:900
func change(ctx context.Context) error {
	schema.Drop(ctx, "synthetic-private")
	store.From(ctx).Schema().Drop(ctx, "synthetic-private")
	store.From(ctx).Schema().DropIfExists(ctx, "synthetic-private")
	store.From(ctx).Schema().Rename(ctx, "old", "new")
	store.From(ctx).Schema().DropAllTables(ctx)
	store.From(ctx).Schema().Alter(ctx, "synthetic-private", func(t *store.Blueprint) {
		t.DropColumn("synthetic-private")
	})
	{
		var store Other
		store.From(ctx).Schema().DropAllTables(ctx)
	}
	builder := store.From(ctx).Schema()
	return builder.DropAllTables(ctx)
}
type Other struct {
	From func(context.Context) Other
	Schema func() Other
	DropAllTables func(context.Context) error
}
`)
	source := SourceScope{Root: root, Scope: "fixture", Files: []string{"migration.go"}}
	result, err := migrationRisk(&source)(t.Context(), nil)
	if err != nil {
		t.Fatal(err)
	}
	want := []migrationIndicator{
		{"Drop", "migration.go:11:2"},
		{"Drop", "migration.go:12:2"},
		{"DropIfExists", "migration.go:13:2"},
		{"Rename", "migration.go:14:2"},
		{"DropAllTables", "migration.go:15:2"},
		{"Alter", "migration.go:16:2"},
		{"DropColumn", "migration.go:17:3"},
	}
	if result.(record)["coverage"] != "partial" || !slices.Equal(result.(record)["indicators"].([]migrationIndicator), want) {
		t.Fatalf("unexpected migration risk: %#v", result)
	}
	raw, err := json.Marshal(result)
	var saved any
	if err != nil || strings.Contains(string(raw), "synthetic-private") || json.Unmarshal(raw, &saved) != nil || !validMigrationRisk(saved) {
		t.Fatalf("invalid or unredacted migration risk: %s", raw)
	}
}
