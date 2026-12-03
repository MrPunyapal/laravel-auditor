"""CI-only clean-room test of the packaged library in the official Laravel app."""
import argparse
import json
import os
from pathlib import Path
import sqlite3
import subprocess
import tarfile
import tempfile

ROOT = Path(__file__).resolve().parents[3]
SKELETON = "53c0ea15446e62fa719844c8b0a7426e72fc8baa"
CARGO = ["cargo", f"+{os.environ.get('AUDITOR_RUST_TOOLCHAIN', '1.99.0')}"]


def run(args, cwd, *, expected=0):
    result = subprocess.run(args, cwd=cwd, text=True, capture_output=True)
    if result.returncode != expected:
        raise RuntimeError(
            f"command failed ({result.returncode}, expected {expected}): "
            f"{args[0]}\n{result.stderr[-6000:]}"
        )
    return result


def verify_archive(archive, directory):
    with tarfile.open(archive, "r:gz") as package:
        members = package.getmembers()
        assert all(member.isfile() or member.isdir() for member in members)
        names = {member.name for member in members}
        top = "laravel-auditor-0.1.0/"
        assert top + "Cargo.toml" in names
        assert top + "tests/conformance.rs" not in names
        assert top + "tests/consumer.py" not in names
        for name in ("laravel-rust-audit", "laravel-rust-audit-database", "laravel-rust-audit-dependencies"):
            assert top + f"resources/skills/{name}/SKILL.md" in names
        for source, destination in [
            ("LICENSE.md", "LICENSE.md"),
            ("contracts/observation-v1.schema.json", "resources/observation-v1.schema.json"),
            ("contracts/methodology.md", "resources/methodology.md"),
            *[
                (f"resources/auditor/schema/{name}.schema.json", f"resources/schema/{name}.schema.json")
                for name in ("finding", "report", "findings-baseline", "change-review")
            ],
        ]:
            assert package.extractfile(top + destination).read() == (ROOT / source).read_bytes()
        package.extractall(directory, filter="data")
    return directory / top.rstrip("/")


def insert(path, old, new):
    text = path.read_text()
    assert text.count(old) == 1, f"unexpected upstream file: {path.name}"
    path.write_text(text.replace(old, new))


def cargo_fixture(directory):
    directory.mkdir()
    manifest = directory / "Cargo.toml"
    manifest.write_text('''[package]
name = "graph-fixture"
version = "0.1.0"
edition = "2024"
[workspace]
members = ["member"]
exclude = ["old", "new"]
[dependencies]
member = { path = "member" }
old = { package = "example", path = "old", features = ["fixture-feature"] }
[target.'cfg(unix)'.dependencies]
new = { package = "example", path = "new" }
''')
    (directory / "src").mkdir()
    (directory / "src/lib.rs").write_text("")
    for name, package, version in [("old", "example", "1.0.0"), ("new", "example", "2.0.0"), ("member", "member", "0.1.0")]:
        crate = directory / name
        (crate / "src").mkdir(parents=True)
        (crate / "src/lib.rs").write_text("")
        (crate / "Cargo.toml").write_text(
            f'[package]\nname = "{package}"\nversion = "{version}"\nedition = "2024"\n'
            '[features]\nfixture-feature = []\n'
        )
    run(CARGO + ["generate-lockfile", "--offline"], directory)
    return manifest


def configure_catalogs(app):
    sqlite = app / "database/canary-path-secret.sqlite"
    with sqlite3.connect(sqlite) as conn:
        conn.executescript('''
            CREATE TABLE parent (first INTEGER NOT NULL, second INTEGER NOT NULL, PRIMARY KEY(second, first));
            CREATE TABLE child (a INT, z INT, marker TEXT DEFAULT 'canary-default-secret',
                computed INT GENERATED ALWAYS AS (a + 1) VIRTUAL,
                FOREIGN KEY (a, z) REFERENCES parent(second, first) ON DELETE CASCADE);
            CREATE INDEX composite ON child(z, a);
            CREATE INDEX redacted_partial ON child(a) WHERE marker = 'canary-predicate-secret';
            CREATE TABLE migrations (migration TEXT);
            INSERT INTO migrations VALUES ('2000_01_01_000001_applied_fixture');
            INSERT INTO child(marker) VALUES ('canary-row-secret');
        ''')
    additions = '''    database.add_connection("audit-sqlite", ConnectionConfig::new("sqlite://database/canary-path-secret.sqlite?mode=ro"));
'''
    pg = os.environ.get("AUDITOR_TEST_POSTGRES")
    if pg:
        run(["docker", "exec", pg, "psql", "-v", "ON_ERROR_STOP=1", "-U", "postgres", "-d", "auditdb", "-c", '''
            CREATE SCHEMA audit_fixture;
            CREATE TABLE audit_fixture.parent (first INT, second INT, PRIMARY KEY(second, first));
            CREATE TABLE audit_fixture.child (a INT, z INT, marker TEXT DEFAULT 'canary-default-secret',
                computed INT GENERATED ALWAYS AS (a + 1) STORED,
                CONSTRAINT pair_fk FOREIGN KEY(a, z) REFERENCES audit_fixture.parent(second, first) ON DELETE CASCADE);
            CREATE INDEX composite ON audit_fixture.child(z, a);
            COMMENT ON COLUMN audit_fixture.child.marker IS 'canary-comment-secret';
            INSERT INTO audit_fixture.child(marker) VALUES ('canary-row-secret');
            CREATE ROLE audit_reader LOGIN PASSWORD 'canary-db-secret';
            GRANT USAGE ON SCHEMA audit_fixture TO audit_reader;
            GRANT SELECT ON ALL TABLES IN SCHEMA audit_fixture TO audit_reader;
            ALTER ROLE audit_reader IN DATABASE auditdb SET search_path TO audit_fixture;
            ALTER ROLE audit_reader SET default_transaction_read_only TO on;
        '''], app)
        additions += '''    database.add_connection("audit-postgres", ConnectionConfig::new("postgres://audit_reader:canary-db-secret@127.0.0.1:5432/auditdb"));
'''
    mysql = os.environ.get("AUDITOR_TEST_MYSQL")
    if mysql:
        run(["docker", "exec", mysql, "mysql", "-uroot", "-pfixture-root", "auditdb", "-e", '''
            CREATE TABLE parent (first INT, second INT, PRIMARY KEY(second, first));
            CREATE TABLE child (a INT, z INT, marker VARCHAR(100) DEFAULT 'canary-default-secret' COMMENT 'canary-comment-secret',
                computed INT GENERATED ALWAYS AS (CHAR_LENGTH(marker)) STORED,
                CONSTRAINT pair_fk FOREIGN KEY(a, z) REFERENCES parent(second, first) ON DELETE CASCADE);
            CREATE INDEX composite ON child(z, a);
            INSERT INTO child(marker) VALUES ('canary-row-secret');
            CREATE USER 'audit_reader'@'%' IDENTIFIED BY 'canary-db-secret';
            GRANT SELECT ON auditdb.* TO 'audit_reader'@'%';
        '''], app)
        additions += '''    database.add_connection("audit-mysql", ConnectionConfig::new("mysql://audit_reader:canary-db-secret@127.0.0.1:3306/auditdb"));
'''
    insert(app / "src/config/database.rs", "    database\n}", additions + "    database\n}")
    return sqlite


def assert_catalog(command, alias, driver):
    result = command(True, "auditor:context", "--connection", alias)
    for secret in ("canary-path-secret", "canary-default-secret", "canary-row-secret", "canary-db-secret", "canary-comment-secret", "canary-predicate-secret", "auditdb"):
        assert secret not in result.stdout and secret not in result.stderr, alias
    sections = json.loads(result.stdout)["sections"]
    schema = sections["schema"]
    assert schema["status"] == ("partial" if driver == "sqlite" else "observed"), schema
    assert schema["scope"] == f"schema.{driver}.{alias}.base-tables"
    records = schema["records"]
    assert all(record["schema"] == ("audit_fixture" if driver == "pgsql" else None) for record in records)
    assert any(record.get("name") == "computed" and record["generated"] for record in records)
    assert not any(record.get("name") == "redacted_partial" for record in records)
    index = next(record for record in records if record.get("name") == "composite")
    assert index["columns"] == ["z", "a"]
    key = next(record for record in records if record["kind"] == "foreign_key")
    assert key["columns"] == ["a", "z"] and key["target_columns"] == ["second", "first"]
    assert key["on_delete"] == "cascade"
    assert sections["migrations"]["status"] == "observed"
    print(f"{driver}: read-only catalog, composite keys, generated state and privacy verified.")
    return sections["migrations"]["records"]


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    args = parser.parse_args()
    archive = args.archive.resolve()
    with tempfile.TemporaryDirectory(prefix="auditor-consumer-", dir=os.environ.get("RUNNER_TEMP")) as temp:
        temp = Path(temp)
        crate = verify_archive(archive, temp)
        app = temp / "app"
        os.environ["CARGO_TARGET_DIR"] = str(app / "target")
        run(["git", "clone", "https://github.com/laravel/rust.git", str(app)], temp)
        run(["git", "checkout", "--detach", SKELETON], app)
        insert(
            app / "Cargo.toml",
            'laravel-rust = { version = "0.1",',
            'laravel-auditor = { path = ' + json.dumps(str(crate)) + ', optional = true }\n'
            'laravel-rust = { version = "=0.1.5",',
        )
        with (app / "Cargo.toml").open("a") as manifest:
            manifest.write('\n[features]\nauditor = ["dep:laravel-auditor", "laravel-auditor/database-sqlite", "laravel-auditor/database-postgres", "laravel-auditor/database-mysql"]\n')
        insert(
            app / "src/app.rs",
            "    Application::configure()\n        .with_migrations",
            "    let builder = Application::configure();\n"
            '    #[cfg(feature = "auditor")]\n'
            "    let builder = builder.with_providers(|providers| {\n"
            "        providers.add(laravel_auditor::AuditorServiceProvider);\n"
            "    });\n"
            "    builder\n        .with_migrations",
        )
        sqlite = configure_catalogs(app)
        sqlite_before = sqlite.read_bytes()
        migration = app / "database/migrations/2000_01_01_000002_fixture.rs"
        migration.write_text('''use laravel::db::AnyTransaction;

pub async fn migrate(tx: &mut AnyTransaction<'_>) -> laravel::Result<()> {
    if false { tx.query("canary-source-secret").statement().await?; }
    Ok(())
}
''')
        # This source is scanned but deliberately outside the module graph.
        (app / "src/auditor_fixture.rs").write_text('''#[laravel::auth::policy]
impl FixturePolicy { pub fn view() -> bool { true } }
async fn sample(user: User) { user.authorize(FixturePolicy::view, "canary-source-secret").await; }
''')
        insert(
            app / "src/routes/api.rs",
            "    route.fallback(",
            '    route.post("/audit-post", async || "ok");\n'
            '    route.put("/audit-put", async || "ok");\n'
            '    route.patch("/audit-patch", async || "ok");\n'
            '    route.delete("/audit-delete", async || "ok");\n'
            '    route.options("/audit-options", async || "ok");\n'
            '    route.on(&[laravel::axum::http::Method::HEAD], "/audit-head", async || "ok");\n'
            '    route.any("/audit-any", async || "ok");\n'
            '    route.redirect("/audit-redirect", "https://example.org/?token=auditor-test-secret");\n'
            '    route.domain("{account}.example.test").group(|route| {\n'
            '        route.get("/audit-domain/{user}", async || "ok");\n'
            '    });\n'
            "    route.fallback(",
        )
        binary = app / "target/debug/laravel-rust-skeleton"

        def command(feature, *arguments, expected=0):
            flags = ["--features", "auditor"] if feature else ["--no-default-features"]
            return run(CARGO + ["run", "--quiet", *flags, "--", *arguments], app, expected=expected)

        tree = run(CARGO + ["tree", "--no-default-features", "--edges", "normal,build"], app).stdout
        assert "laravel-auditor" not in tree
        assert "auditor:" not in command(False, "list").stdout
        native = json.loads(command(False, "route:list", "--json").stdout)
        assert native
        default_symbols = run(["nm", "-C", str(binary)], app).stdout
        assert "laravel_auditor::" not in default_symbols
        print("Default consumer: Auditor dependency, registration and symbols absent.")

        enabled_tree = run(CARGO + ["tree", "--features", "auditor", "--edges", "normal,build"], app).stdout
        assert "laravel-auditor" in enabled_tree
        help_text = command(True, "list").stdout
        assert all(f"auditor:{name}" in help_text for name in
                   ("context", "compare", "report", "baseline", "migration-risk", "install"))
        enabled_symbols = run(["nm", "-C", str(binary)], app).stdout
        assert "laravel_auditor::" in enabled_symbols
        assert json.loads(command(True, "route:list", "--json").stdout) == native
        assert json.loads(command(True, "auditor:context").stdout)["sections"]["routes"]["status"] == "not_requested"
        output = command(True, "auditor:context", "--routes").stdout
        assert "auditor-test-secret" not in output
        assert command(True, "auditor:snapshot", "--routes").stdout == output
        observation = json.loads(output)
        assert observation["producer"]["framework_version"] == "0.1.5"
        sections = observation["sections"]
        assert sections["routes"]["status"] == "partial"
        assert sections["route_order"]["status"] == "observed"
        expected_order = [
            {"domain": route["domain"], "uri": route["uri"], "methods": sorted(route["methods"])}
            for route in native
        ]
        assert sections["route_order"]["records"] == expected_order
        rows = {record["uri"]: record for record in sections["routes"]["records"]}
        assert rows["/api/audit-any"]["methods"] == ["ANY"]
        assert rows["/api/audit-any"]["method_semantics"] == "unknown"
        assert rows["/api/audit-head"]["methods"] == ["HEAD"]
        assert rows["/api/audit-head"]["method_semantics"] == "explicit"
        assert rows["/api/audit-redirect"]["handler"] is None
        assert rows["/"]["middleware"] == native[0]["middleware"]
        assert rows["/"]["method_semantics"] == "unknown"
        assert all(sections[key]["status"] == "not_requested" for key in ("schema", "dependencies", "authorization"))
        assert {"kind": "registered", "reference": migration.stem} in sections["migrations"]["records"]
        print(f"Enabled consumer: native commands, route order and redaction verified ({len(native)} routes).")

        ledger = assert_catalog(command, "audit-sqlite", "sqlite")
        assert {"kind": "applied", "reference": "2000_01_01_000001_applied_fixture"} in ledger
        assert sqlite.read_bytes() == sqlite_before
        schema_before = temp / "schema-before.json"
        schema_after = temp / "schema-after.json"
        with sqlite3.connect(sqlite) as conn:
            conn.execute("DROP INDEX redacted_partial")
        schema_before.write_text(command(True, "auditor:context", "--connection", "audit-sqlite").stdout)
        with sqlite3.connect(sqlite) as conn:
            conn.execute("CREATE TABLE audited_change (identifier TEXT NOT NULL)")
        schema_after.write_text(command(True, "auditor:context", "--connection", "audit-sqlite").stdout)
        changes = json.loads(command(True, "auditor:compare", str(schema_before), str(schema_after), "--section", "schema").stdout)
        assert changes == {"status": "compared", "added": [
            ["column", "audit-sqlite", "sqlite", None, "audited_change", "identifier"],
            ["table", "audit-sqlite", "sqlite", None, "audited_change"],
        ], "removed": [], "modified": [], "order_changed": False}
        if os.environ.get("AUDITOR_TEST_POSTGRES"):
            assert_catalog(command, "audit-postgres", "pgsql")
        if os.environ.get("AUDITOR_TEST_MYSQL"):
            assert_catalog(command, "audit-mysql", "mysql")
        failed = command(True, "auditor:context", "--connection", "missing-fixture")
        assert json.loads(failed.stdout)["sections"]["schema"]["status"] == "failed"
        assert "missing-fixture" not in failed.stderr

        manifest = cargo_fixture(temp / "canary-cargo-path-secret")
        capture = command(True, "auditor:context", "--source-root", str(app), "--manifest-path", str(manifest))
        assert all(secret not in capture.stdout + capture.stderr for secret in ("canary-source-secret", "canary-cargo-path-secret"))
        sections = json.loads(capture.stdout)["sections"]
        assert {record["kind"] for record in sections["authorization"]["records"]} >= {"policy_declaration", "ability_declaration", "call_site"}
        assert {"kind": "source_declaration", "reference": f"database/migrations/{migration.name}"} in sections["migrations"]["records"]
        deps = sections["dependencies"]
        assert deps["status"] == "observed", deps
        versions = {record["version"]: record for record in deps["records"] if record["package"] == "example"}
        assert set(versions) == {"1.0.0", "2.0.0"}
        assert versions["1.0.0"]["features"] == ["fixture-feature"]
        assert any(record["workspace"] and record["direct"] for record in deps["records"])
        invalid_root = command(True, "auditor:context", "--source-root", str(temp / "canary-missing-source"))
        assert json.loads(invalid_root.stdout)["sections"]["authorization"]["status"] == "failed"
        assert "canary-missing-source" not in invalid_root.stdout + invalid_root.stderr
        target = command(True, "auditor:context", "--manifest-path", str(manifest), "--target", "x86_64-pc-windows-msvc")
        records = json.loads(target.stdout)["sections"]["dependencies"]["records"]
        assert all(record["version"] != "2.0.0" for record in records)
        lock = manifest.with_name("Cargo.lock")
        lock.unlink()
        missing_lock = command(True, "auditor:context", "--manifest-path", str(manifest))
        assert json.loads(missing_lock.stdout)["sections"]["dependencies"]["status"] == "failed"
        assert not lock.exists()
        assert "canary-cargo-path-secret" not in missing_lock.stdout + missing_lock.stderr
        risk = command(True, "auditor:migration-risk", "--source-root", str(app))
        assert "canary-source-secret" not in risk.stdout + risk.stderr
        assert any(signal["kind"] == "sql_review_candidate" for signal in json.loads(risk.stdout)["signals"])

        findings = ROOT / "resources/auditor/examples/findings.json"
        baseline = temp / "baseline.json"
        baseline.write_text(command(True, "auditor:baseline", "--findings", str(findings), "--with-status").stdout)
        report = json.loads(command(True, "auditor:report", "--findings", str(findings), "--baseline", str(baseline)).stdout)
        assert not report["baseline"]["regressions"] and report["baseline"]["summary"]["persistent"] > 0
        dry_run = command(True, "auditor:install", "--agent", "codex", "--root", str(temp), "--dry-run")
        assert all(skill["status"] == "would_install" for skill in json.loads(dry_run.stdout)["skills"])
        assert not (temp / ".agents").exists()
        command(True, "auditor:install", "--agent", "codex", "--root", str(temp))
        repeated = command(True, "auditor:install", "--agent", "codex", "--root", str(temp))
        assert all(skill["status"] == "unchanged" for skill in json.loads(repeated.stdout)["skills"])
        existing = temp / ".agents/skills/laravel-rust-audit/SKILL.md"
        existing.write_text("existing skill")
        command(True, "auditor:install", "--agent", "codex", "--root", str(temp), expected=1)
        assert existing.read_text() == "existing skill"
        external = temp / "external"
        external.mkdir()
        (app / ".claude").symlink_to(external, target_is_directory=True)
        command(True, "auditor:install", "--agent", "claude-code", "--root", str(app), expected=1)
        assert not list(external.iterdir())

        before = temp / "before.json"
        after = temp / "after.json"
        cases = json.loads((ROOT / "conformance/cases.json").read_text())
        case = next(case for case in cases if case["expected"]["status"] == "compared")
        before.write_text(json.dumps(case["before"], ensure_ascii=False))
        after.write_text(json.dumps(case["after"], ensure_ascii=False))
        actual = command(True, "auditor:compare", str(before), str(after),
                         "--section", case["section"]).stdout
        assert json.loads(actual) == case["expected"]
        before.write_text('{"version":1,"version":2}')
        invalid = command(True, "auditor:compare", str(before), str(after), expected=1)
        assert not invalid.stdout.strip()
        assert "invalid before observation: invalid portable JSON" in invalid.stderr
        assert str(before) not in invalid.stderr
        print("Native compare: fixture result, invalid input exit code and path redaction verified.")


if __name__ == "__main__":
    main()
