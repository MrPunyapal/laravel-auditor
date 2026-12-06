package auditor_test

import (
	"bytes"
	"encoding/json"
	"os"
	"path/filepath"
	"strings"
	"testing"

	"github.com/MrPunyapal/laravel-auditor/packages/go"
	laravel "go.laravel.com"
	"go.laravel.com/config"
	"go.laravel.com/console"
	"go.laravel.com/crypt"
	"go.laravel.com/routing"
	"go.laravel.com/web"
)

func boot(t *testing.T, enabled bool) *laravel.App {
	t.Helper()
	t.Chdir(t.TempDir())
	cfg := config.Default()
	cfg.App.Env = config.Testing
	cfg.App.Key = crypt.GenerateKey(cfg.App.Cipher)
	options := laravel.Options{
		Config: cfg,
		Env:    config.NewEnv(nil),
		Middleware: func(m *laravel.Middleware, _ *config.Config) {
			m.Global.Append(web.MiddlewareFunc(fixtureGlobal))
		},
		Routes: laravel.Routes{
			Web: func(route *routing.Router, _ *config.Config) {
				route.Get("/auditor-fixture/{id}", func(*web.Request) *web.Response {
					return web.Text("fixture")
				}).Name("fixture.show").Middleware(web.MiddlewareFunc(fixtureFirst), web.MiddlewareFunc(fixtureSecond))
				route.Post("/synthetic-sensitive-token", func(*web.Request) *web.Response {
					return web.Text("fixture")
				})
			},
		},
	}
	if enabled {
		pkg := auditor.New()
		pkg.RouteDisclosure = func(r web.Route) bool { return r.Name == "fixture.show" }
		pkg.RouteScope = "public-fixture"
		pkg.RouteSymbolPrefixes = []string{"github.com/MrPunyapal/laravel-auditor/packages/go_test."}
		options.Packages = []laravel.Package{pkg}
	}
	app, err := laravel.New(options)
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() {
		if err := app.Close(); err != nil {
			t.Error(err)
		}
	})
	return app
}

func fixtureFirst(r *web.Request, next web.Next) *web.Response  { return next(r) }
func fixtureSecond(r *web.Request, next web.Next) *web.Response { return next(r) }
func fixtureGlobal(r *web.Request, next web.Next) *web.Response { return next(r) }

func call(t *testing.T, app *laravel.App, args ...string) (string, error) {
	t.Helper()
	stdout, _, err := callWithStreams(t, app, args...)
	return stdout, err
}

func callWithStreams(t *testing.T, app *laravel.App, args ...string) (string, string, error) {
	t.Helper()
	var stdout, stderr bytes.Buffer
	err := app.Call(t.Context(), console.New(nil, &stdout, &stderr), args...)
	return stdout.String(), stderr.String(), err
}

const emptyObservation = `{
  "format":"laravel-auditor-observation","version":1,
  "producer":{"language":"go","framework":"laravel","framework_version":"v0.1.1","version":"dev"},
  "sections":{
    "routes":{"status":"observed","scope":"registered","reason":null,"records":[]},
    "route_order":{"status":"observed","scope":"registered","reason":null,"records":[]},
    "schema":{"status":"not_requested","scope":"default","reason":"not_requested","records":[]},
    "dependencies":{"status":"not_requested","scope":"modules","reason":"not_requested","records":[]},
    "authorization":{"status":"not_requested","scope":"source","reason":"not_requested","records":[]},
    "migrations":{"status":"not_requested","scope":"source","reason":"not_requested","records":[]}
  }
}`

func TestNativeCompare(t *testing.T) {
	app := boot(t, true)
	path := filepath.Join(t.TempDir(), "snapshot.json")
	if err := os.WriteFile(path, []byte(emptyObservation), 0o600); err != nil {
		t.Fatal(err)
	}
	out, err := call(t, app, "auditor:compare", path, path)
	if err != nil {
		t.Fatal(err)
	}
	var results map[string]struct {
		Status string
		Added  []json.RawMessage
	}
	if err := json.Unmarshal([]byte(out), &results); err != nil {
		t.Fatal(err)
	}
	if len(results) != 6 || results["routes"].Status != "compared" ||
		results["routes"].Added == nil || len(results["routes"].Added) != 0 ||
		results["schema"].Status != "not_requested" {
		t.Fatalf("unexpected result: %s", out)
	}
	if _, err := call(t, app, "auditor:compare", "--help"); err != nil {
		t.Fatal(err)
	}
	if _, err := call(t, app, "auditor:compare", "nonexistent.json", path); err == nil {
		t.Fatal("missing input did not fail")
	}
	if err := os.WriteFile(path, []byte("{\"secret\":\"synthetic-sensitive-value\"}"), 0o600); err != nil {
		t.Fatal(err)
	}
	out, err = call(t, app, "auditor:compare", path, path)
	if err == nil || out != "" || bytes.Contains([]byte(err.Error()), []byte("synthetic-sensitive-value")) {
		t.Fatal("invalid input was accepted or leaked")
	}
}

func TestOfficialRouteMetadata(t *testing.T) {
	app := boot(t, true)
	out, err := call(t, app, "route:list", "--json", "--name=fixture.show")
	if err != nil {
		t.Fatal(err)
	}
	var rows []struct {
		Name       string
		URI        string
		Methods    []string
		Middleware []string
	}
	if err := json.Unmarshal([]byte(out), &rows); err != nil {
		t.Fatal(err)
	}
	if len(rows) != 1 || rows[0].Name != "fixture.show" ||
		rows[0].URI != "/auditor-fixture/{id}" || len(rows[0].Middleware) == 0 {
		t.Fatalf("unexpected framework route metadata: %s", out)
	}
	found := false
	for _, method := range rows[0].Methods {
		if method == "GET" {
			found = true
		}
	}
	if !found || len(app.Routes()) == 0 {
		t.Fatal("missing actual registered route metadata")
	}
	t.Logf("official route:list metadata: %s", out)
}

func TestWithoutPackage(t *testing.T) {
	app := boot(t, false)
	if _, err := call(t, app, "auditor:compare", "--help"); err == nil {
		t.Fatal("auditor command registered without package")
	}
}

func TestNativeSnapshot(t *testing.T) {
	app := boot(t, true)
	standalone := boot(t, false)
	if len(app.Routes()) != len(standalone.Routes()) {
		t.Fatal("registering Auditor changed the route table")
	}
	out, err := call(t, app, "auditor:snapshot")
	if err != nil {
		t.Fatal(err)
	}
	if bytes.Contains([]byte(out), []byte("synthetic-sensitive-token")) {
		t.Fatal("unapproved route leaked")
	}
	var doc struct {
		Sections map[string]struct {
			Status  string
			Reason  string
			Records []map[string]any
		}
	}
	if err := json.Unmarshal([]byte(out), &doc); err != nil {
		t.Fatal(err)
	}
	routes := doc.Sections["routes"]
	order := doc.Sections["route_order"]
	if routes.Status != "partial" || order.Status != "partial" ||
		routes.Reason != "redacted" || order.Reason != "redacted" ||
		len(routes.Records) != 1 || len(order.Records) != 1 ||
		routes.Records[0]["uri"] != "/auditor-fixture/{id}" ||
		routes.Records[0]["method_semantics"] != "unknown" ||
		routes.Records[0]["fallback"] != nil ||
		routes.Records[0]["constraint_parameters"] != nil ||
		doc.Sections["schema"].Status != "not_requested" {
		t.Fatalf("unexpected snapshot: %s", out)
	}
	middleware, ok := routes.Records[0]["middleware"].([]any)
	if !ok || len(middleware) < 2 || !strings.HasSuffix(middleware[len(middleware)-2].(string), ".fixtureFirst") ||
		!strings.HasSuffix(middleware[len(middleware)-1].(string), ".fixtureSecond") || strings.Contains(out, ".fixtureGlobal") {
		t.Fatalf("unexpected route middleware scope or order: %s", out)
	}
	path := filepath.Join(t.TempDir(), "snapshot.json")
	if err := os.WriteFile(path, []byte(out), 0o600); err != nil {
		t.Fatal(err)
	}
	compared, err := call(t, app, "auditor:compare", path, path)
	if err != nil {
		t.Fatal(err)
	}
	var sections map[string]struct{ Status string }
	if err := json.Unmarshal([]byte(compared), &sections); err != nil {
		t.Fatal(err)
	}
	if sections["routes"].Status != "incomplete" || sections["route_order"].Status != "incomplete" {
		t.Fatal("partial snapshot was treated as comparable")
	}
}
