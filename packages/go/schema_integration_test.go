package auditor_test

import (
	"context"
	"encoding/json"
	"net/url"
	"os"
	"strings"
	"testing"

	auditor "github.com/MrPunyapal/laravel-auditor/packages/go"
	laravel "go.laravel.com"
	"go.laravel.com/config"
	"go.laravel.com/crypt"
	"go.laravel.com/db"
	"go.laravel.com/db/mysql"
	"go.laravel.com/db/postgres"
	"go.laravel.com/db/sqlite"
)

func TestCatalogAndMigrationLedger(t *testing.T) {
	cases := []struct {
		name, url string
		driver    db.Driver
	}{
		{"sqlite", "sqlite::memory:", sqlite.Driver},
		{"pgsql", os.Getenv("AUDITOR_TEST_POSTGRES"), postgres.Driver},
		{"mysql", os.Getenv("AUDITOR_TEST_MYSQL"), mysql.Driver},
		{"mariadb", os.Getenv("AUDITOR_TEST_MARIADB"), mysql.Driver},
	}
	for _, tc := range cases {
		t.Run(tc.name, func(t *testing.T) {
			if tc.url == "" {
				t.Skip("dedicated fixture database not configured")
			}
			t.Chdir(t.TempDir())
			cfg := config.Default()
			cfg.App.Env = config.Testing
			cfg.App.Key = crypt.GenerateKey(cfg.App.Cipher)
			cfg.Database.URL = tc.url
			pkg := auditor.New()
			pkg.Schema = &auditor.SchemaScope{Alias: "fixture", Scope: "fixture-catalog",
				AllowTable: func(_ string, name string) bool { return name != "private_fixture" }}
			neverRun := func(_ context.Context) error { t.Fatal("migration ran during snapshot"); return nil }
			registered := []db.Migration{
				{Name: "001_fixture", Run: neverRun},
				{Name: "002_pending", Run: neverRun},
			}
			pkg.Migrations = &auditor.MigrationScope{Scope: "fixture-ledger", Registered: registered,
				AllowName: func(name string) bool { return strings.HasSuffix(name, "_fixture") || name == "002_pending" }}
			var auditQueries []string
			recordQueries := false
			app, err := laravel.New(laravel.Options{Config: cfg, Env: config.NewEnv(nil),
				Drivers: []db.Driver{tc.driver}, Packages: []laravel.Package{pkg}, Migrations: registered,
				QueryListener: func(_ context.Context, query db.ExecutedQuery) {
					if recordQueries {
						auditQueries = append(auditQueries, strings.ToLower(strings.TrimSpace(query.SQL)))
					}
				}})
			if err != nil {
				t.Fatal("boot test application:", err)
			}
			t.Cleanup(func() { _ = app.Close() })
			// Fixtures are constructed by the test, outside the auditor command.
			ctx := app.Context(t.Context())
			conn := db.From(ctx)
			if _, err := conn.Exec(ctx, "create table audit_composite (a integer not null, b integer not null, primary key (a, b))"); err != nil {
				t.Fatal("create complete catalog fixture:", err)
			}
			out, err := call(t, app, "auditor:snapshot")
			if err != nil {
				t.Fatal(err)
			}
			var initial struct {
				Sections map[string]struct {
					Status  string
					Reason  string
					Records []map[string]any
				}
			}
			if err := json.Unmarshal([]byte(out), &initial); err != nil {
				t.Fatal(err)
			}
			catalog := initial.Sections["schema"]
			wantStatus := "observed"
			if tc.name == "mysql" || tc.name == "mariadb" {
				wantStatus = "partial"
			}
			if catalog.Status != wantStatus {
				t.Fatalf("unexpected catalog coverage: %s", out)
			}
			foundPrimary := false
			for _, row := range catalog.Records {
				if row["table"] == "audit_composite" && row["kind"] == "index" && row["primary"] == true {
					cols := row["columns"].([]any)
					foundPrimary = len(cols) == 2 && cols[0] == "a" && cols[1] == "b"
				}
			}
			if !foundPrimary {
				t.Fatalf("missing ordered composite primary key: %s", out)
			}
			if tc.name == "sqlite" || tc.name == "pgsql" {
				if _, err := conn.Exec(ctx, "create index audit_expression on audit_composite ((a + b)) where a > 0"); err != nil {
					t.Fatal("create partial expression index:", err)
				}
				out, err = call(t, app, "auditor:snapshot")
				if err != nil || json.Unmarshal([]byte(out), &initial) != nil {
					t.Fatal("cannot capture partial index:", err)
				}
				if initial.Sections["schema"].Status != "partial" || strings.Contains(out, "audit_expression") {
					t.Fatalf("unrepresentable index was not omitted: %s", out)
				}
			}
			if _, err := conn.Exec(ctx, "drop table audit_composite"); err != nil {
				t.Fatal("drop catalog fixture:", err)
			}
			for _, stmt := range []string{
				"create table audit_parent (id integer primary key)",
				"create table audit_child (id integer primary key, parent_id integer, label varchar(64) default 'synthetic_private_default' not null, generated_id integer generated always as (id + 1) stored, constraint audit_parent_fk foreign key (parent_id) references audit_parent(id) on delete cascade)",
				"create unique index audit_child_label on audit_child (label, parent_id)",
				"create table private_fixture (secret varchar(64))",
				"insert into audit_child (id, label) values (1, 'synthetic_private_row')",
				"create table migrations (id integer primary key, migration varchar(255), batch integer)",
				"insert into migrations (id, migration, batch) values (1, '001_fixture', 1)",
			} {
				if _, err := conn.Exec(ctx, stmt); err != nil {
					t.Fatal("create catalog fixture:", err)
				}
			}
			recordQueries = true
			out, err = call(t, app, "auditor:snapshot")
			recordQueries = false
			if err != nil {
				t.Fatal(err)
			}
			if len(auditQueries) == 0 {
				t.Fatal("no database evidence queries executed")
			}
			for _, query := range auditQueries {
				if !strings.HasPrefix(query, "select ") || strings.Contains(query, "column_default") || strings.Contains(query, "dflt_value") {
					t.Fatalf("unexpected snapshot query: %s", query)
				}
			}
			for _, secret := range []string{"synthetic_private_default", "synthetic_private_row", "private_fixture", "auditor_fixture"} {
				if strings.Contains(out, secret) {
					t.Fatal("snapshot disclosed private fixture metadata")
				}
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
			got := map[string]map[string]any{}
			for _, r := range doc.Sections["schema"].Records {
				if n, ok := r["name"].(string); ok {
					got[r["kind"].(string)+":"+n] = r
				}
			}
			if doc.Sections["schema"].Status != "partial" || got["column:generated_id"]["generated"] != true ||
				got["index:audit_child_label"]["unique"] != true || got["column:generated_id"]["driver"] != tc.name {
				t.Fatalf("unexpected catalog evidence: %s", out)
			}
			if tc.name != "sqlite" && got["foreign_key:audit_parent_fk"]["on_delete"] != "cascade" {
				t.Fatalf("missing foreign key: %s", out)
			}
			ledger := doc.Sections["migrations"]
			if ledger.Status != "observed" || len(ledger.Records) != 3 {
				t.Fatalf("unexpected migration ledger: %s", out)
			}
			for _, stmt := range []string{
				"insert into migrations (id, migration, batch) values (2, '001_fixture', 2)",
				"insert into migrations (id, migration, batch) values (3, '003_fixture', 0)",
				"insert into migrations (id, migration, batch) values (4, '004_fixture', 2)",
				"insert into migrations (id, migration, batch) values (5, '005_fixture', null)",
			} {
				if _, err := conn.Exec(ctx, stmt); err != nil {
					t.Fatal("insert malformed ledger fixture:", err)
				}
			}
			if tc.name == "sqlite" {
				if _, err := conn.Exec(ctx, "insert into migrations (id, migration, batch) values (6, '006_fixture', 'invalid')"); err != nil {
					t.Fatal("insert nonnumeric SQLite ledger batch:", err)
				}
			}
			out, err = call(t, app, "auditor:snapshot")
			if err != nil || json.Unmarshal([]byte(out), &doc) != nil {
				t.Fatal("cannot read snapshot of ambiguous ledger:", err)
			}
			ledger = doc.Sections["migrations"]
			if ledger.Status != "partial" || ledger.Reason != "ambiguous_identity" || len(ledger.Records) != 3 {
				t.Fatalf("unexpected ambiguous ledger: %s", out)
			}
			for _, row := range ledger.Records {
				if row["kind"] == "applied" && row["reference"] != "004_fixture" {
					t.Fatal("ambiguous or invalid applied identity emitted")
				}
			}
		})
	}
}

func TestRestrictedCatalog(t *testing.T) {
	for _, tc := range []struct {
		name string
		env  string
	}{
		{"mysql", "AUDITOR_TEST_MYSQL_RESTRICTED"},
		{"mariadb", "AUDITOR_TEST_MARIADB_RESTRICTED"},
	} {
		t.Run(tc.name, func(t *testing.T) {
			url := os.Getenv(tc.env)
			if url == "" {
				t.Skip("restricted fixture database not configured")
			}
			t.Chdir(t.TempDir())
			cfg := config.Default()
			cfg.App.Env = config.Testing
			cfg.App.Key = crypt.GenerateKey(cfg.App.Cipher)
			cfg.Database.URL = url
			pkg := auditor.New()
			pkg.Schema = &auditor.SchemaScope{Alias: "fixture", Scope: "restricted",
				AllowTable: func(_ string, _ string) bool { return true }}
			app, err := laravel.New(laravel.Options{Config: cfg, Env: config.NewEnv(nil),
				Drivers: []db.Driver{mysql.Driver}, Packages: []laravel.Package{pkg}})
			if err != nil {
				t.Fatal("boot restricted catalog fixture:", err)
			}
			t.Cleanup(func() { _ = app.Close() })
			out, err := call(t, app, "auditor:snapshot")
			if err != nil {
				t.Fatal(err)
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
			catalog := doc.Sections["schema"]
			if catalog.Status != "partial" || catalog.Reason != "incomplete_metadata" ||
				!strings.Contains(out, "auditor_privilege_probe") || !strings.Contains(out, "visible_id") || strings.Contains(out, "hidden_id") {
				t.Fatalf("restricted catalog was not captured conservatively: %s", out)
			}
		})
	}
}

func bootCatalogProbe(t *testing.T, databaseURL string, driver db.Driver) *laravel.App {
	t.Helper()
	t.Chdir(t.TempDir())
	cfg := config.Default()
	cfg.App.Env = config.Testing
	cfg.App.Key = crypt.GenerateKey(cfg.App.Cipher)
	cfg.Database.URL = databaseURL
	pkg := auditor.New()
	pkg.Schema = &auditor.SchemaScope{Alias: "fixture", Scope: "catalog-probe",
		AllowTable: func(_, _ string) bool { return true }}
	app, err := laravel.New(laravel.Options{Config: cfg, Env: config.NewEnv(nil),
		Drivers: []db.Driver{driver}, Packages: []laravel.Package{pkg}})
	if err != nil {
		t.Fatal("boot catalog fixture:", err)
	}
	t.Cleanup(func() { _ = app.Close() })
	return app
}

func catalogWithSetting(t *testing.T, databaseURL, setting, value string) string {
	t.Helper()
	u, err := url.Parse(databaseURL)
	if err != nil {
		t.Fatal("invalid fixture database URL")
	}
	q := u.Query()
	q.Set(setting, value)
	u.RawQuery = q.Encode()
	return u.String()
}

func probeCatalog(t *testing.T, app *laravel.App) (string, []map[string]any) {
	t.Helper()
	out, err := call(t, app, "auditor:snapshot")
	var doc struct {
		Sections map[string]struct {
			Status  string
			Records []map[string]any
		}
	}
	if err != nil || json.Unmarshal([]byte(out), &doc) != nil {
		t.Fatal("cannot read catalog probe snapshot:", err)
	}
	section := doc.Sections["schema"]
	return section.Status, section.Records
}

func TestPostgresSameNamedTables(t *testing.T) {
	databaseURL := os.Getenv("AUDITOR_TEST_POSTGRES")
	if databaseURL == "" {
		t.Skip("dedicated PostgreSQL fixture database not configured")
	}
	app := bootCatalogProbe(t, catalogWithSetting(t, databaseURL, "search_path", "auditor_one,auditor_two"), postgres.Driver)
	ctx := app.Context(t.Context())
	for _, sql := range []string{
		"create schema auditor_one",
		"create schema auditor_two",
		"create table auditor_one.audit_collision (first_id integer primary key, other_id integer)",
		"create table auditor_two.audit_collision (second_id integer primary key)",
		"alter table auditor_one.audit_collision add constraint audit_cross_schema_fk foreign key (other_id) references auditor_two.audit_collision(second_id)",
	} {
		if _, err := db.From(ctx).Exec(ctx, sql); err != nil {
			t.Fatal("create PostgreSQL catalog fixture:", err)
		}
	}
	t.Cleanup(func() {
		for _, sql := range []string{"drop schema auditor_one cascade", "drop schema auditor_two cascade"} {
			if _, err := db.From(ctx).Exec(context.Background(), sql); err != nil {
				t.Error("clean up PostgreSQL catalog fixture:", err)
			}
		}
	})
	status, records := probeCatalog(t, app)
	want := map[string]bool{
		"auditor_one:first_id":  false,
		"auditor_two:second_id": false,
		"auditor_one:fk":        false,
	}
	for _, r := range records {
		if r["table"] != "audit_collision" {
			continue
		}
		schema := r["schema"].(string)
		switch r["kind"] {
		case "index":
			if r["primary"] == true {
				cols := r["columns"].([]any)
				key := schema + ":" + cols[0].(string)
				if len(cols) != 1 || (key != "auditor_one:first_id" && key != "auditor_two:second_id") {
					t.Fatalf("primary key attributed to wrong schema: %v", r)
				}
				want[key] = true
			}
		case "foreign_key":
			cols := r["target_columns"].([]any)
			want["auditor_one:fk"] = schema == "auditor_one" && r["target_schema"] == "auditor_two" &&
				r["target_table"] == "audit_collision" && len(cols) == 1 && cols[0] == "second_id"
		}
	}
	if status != "observed" || !want["auditor_one:first_id"] || !want["auditor_two:second_id"] || !want["auditor_one:fk"] {
		t.Fatalf("unexpected PostgreSQL catalog coverage: %s %v", status, want)
	}
}

func TestMySQLGeneratedInvisiblePrimaryKey(t *testing.T) {
	databaseURL := os.Getenv("AUDITOR_TEST_MYSQL_GIPK")
	if databaseURL == "" {
		t.Skip("dedicated MySQL generated-key fixture database not configured")
	}
	for _, visibility := range []string{"ON", "OFF"} {
		t.Run(visibility, func(t *testing.T) {
			app := bootCatalogProbe(t, catalogWithSetting(t, databaseURL, "show_gipk_in_create_table_and_information_schema", visibility), mysql.Driver)
			status, records := probeCatalog(t, app)
			var table, column, primary bool
			for _, r := range records {
				if r["table"] != "audit_generated_key" {
					continue
				}
				switch r["kind"] {
				case "table":
					table = true
				case "column":
					column = column || (r["name"] == "my_row_id" && r["hidden"] == true)
				case "index":
					primary = primary || r["primary"] == true
				}
			}
			visible := visibility == "ON"
			if status != "partial" || !table || column != visible || primary != visible {
				t.Fatalf("unexpected generated key evidence with visibility %s: %s table=%t hidden column=%t primary=%t", visibility, status, table, column, primary)
			}
		})
	}
}
