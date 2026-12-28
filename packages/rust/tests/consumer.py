"""CI-only clean-room test of the packaged library in the official Laravel app."""
import argparse
import json
import os
from pathlib import Path
import re
import sqlite3
import subprocess
import sys
import tarfile
import tempfile

ROOT = Path(__file__).resolve().parents[3]
sys.path.insert(0, str(ROOT / ".github" / "scripts"))
from check_registry_archive_readme import check_archive

FRAMEWORK_FIXTURES = {
    "0.5.0": ("2b825621c61a6118256dcc3186a084f18ef2da4b", "0.5", "    Application::configure()\n        .with_migrations"),
    "0.7.0": ("6f13e0f7ab4a0382e915c1e3bc6dbfe2dda8f546", "0.7", "    Application::configure()\n        .with_migrations"),
}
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
    match = re.fullmatch(r"laravel-auditor-(\d+\.\d+\.\d+)\.crate", archive.name)
    assert match, f"unexpected crate archive name: {archive.name}"
    package_version = match.group(1)
    check_archive("rust", package_version, archive)
    with tarfile.open(archive, "r:gz") as package:
        members = package.getmembers()
        assert all(member.isfile() or member.isdir() for member in members)
        names = {member.name for member in members}
        top = f"laravel-auditor-{package_version}/"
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
                for name in ("finding", "report", "findings-baseline", "change-review", "rust-change-review")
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
exclude = ["old", "new", "dormant"]
[features]
default = ["dep:old"]
[dependencies]
member = { path = "member" }
old = { package = "example", path = "old", features = ["fixture-feature"], optional = true }
dormant = { path = "dormant", optional = true }
[target.'cfg(unix)'.dependencies]
new = { package = "example", path = "new" }
''')
    (directory / "src").mkdir()
    (directory / "src/lib.rs").write_text("")
    for name, package, version in [("old", "example", "1.0.0"), ("new", "example", "2.0.0"), ("member", "member", "0.1.0"), ("dormant", "dormant", "0.1.0")]:
        crate = directory / name
        (crate / "src").mkdir(parents=True)
        (crate / "src/lib.rs").write_text("")
        (crate / "Cargo.toml").write_text(
            f'[package]\nname = "{package}"\nversion = "{version}"\nedition = "2024"\n'
            '[features]\nfixture-feature = []\n'
        )
    run(CARGO + ["generate-lockfile", "--offline"], directory)
    return manifest


def assert_cargo_config(binary, temp):
    root = temp / "config-workspace"
    root.mkdir()
    manifest = root / "Cargo.toml"
    manifest.write_text('[workspace]\nresolver = "3"\nmembers = ["member"]\nexclude = ["root-copy", "member-copy"]\n')
    for name, package in (("member", "config-member"), ("root-copy", "auditor-config-fixture"), ("member-copy", "auditor-config-fixture")):
        directory = root / name
        (directory / "src").mkdir(parents=True)
        (directory / "src/lib.rs").write_text("")
        (directory / "Cargo.toml").write_text(f'[package]\nname = "{package}"\nversion = "1.0.0"\nedition = "2024"\n')
    member = root / "member"
    with (member / "Cargo.toml").open("a") as file:
        file.write('[dependencies]\nauditor-config-fixture = "1"\n')
    for directory, path in ((root, "root-copy"), (member, "../member-copy")):
        config = directory / ".cargo"
        config.mkdir()
        (config / "config.toml").write_text(f'[patch.crates-io]\nauditor-config-fixture = {{ path = "{path}" }}\n')
    run(CARGO + ["generate-lockfile", "--offline"], root)

    # The compiled app runs from a tree with its own unrelated Cargo config.
    # Cargo must discover config for the selected manifest instead.
    caller = temp / "caller"
    (caller / ".cargo").mkdir(parents=True)
    (caller / ".cargo/config.toml").write_text("canary-caller-config-secret invalid toml")

    def capture(manifest):
        result = run([str(binary), "auditor:context", "--manifest-path", str(manifest)], caller)
        assert "canary-caller-config-secret" not in result.stdout + result.stderr
        assert str(root) not in result.stdout + result.stderr
        return json.loads(result.stdout)["sections"]["dependencies"]

    first = capture(Path(os.path.relpath(manifest, caller)))
    second = capture(member / "Cargo.toml")
    aliases = []
    for section in (first, second):
        assert section["status"] == "partial" and section["reason"] == "incomplete_metadata", section
        record = next(item for item in section["records"] if item["package"] == "auditor-config-fixture")
        assert record["source"]["kind"] == "local" and record["replacement"] is None
        aliases.append(record["source"]["alias"])
    assert aliases[0] != aliases[1]

    # Use a real cached registry dependency, then force Cargo to use a vendor directory.
    vendor = temp / "vendored-app"
    (vendor / "src").mkdir(parents=True)
    (vendor / "src/lib.rs").write_text("")
    (vendor / "Cargo.toml").write_text('[package]\nname = "vendored-app"\nversion = "1.0.0"\nedition = "2024"\n[dependencies]\nitoa = "1"\n')
    run(CARGO + ["generate-lockfile", "--offline"], vendor)
    config = run(CARGO + ["vendor", "--frozen", "vendor"], vendor).stdout
    (vendor / ".cargo").mkdir()
    (vendor / ".cargo/config.toml").write_text(config)
    lock = (vendor / "Cargo.lock").read_bytes()
    vendored = capture(vendor / "Cargo.toml")
    assert vendored["status"] == "partial" and vendored["reason"] == "incomplete_metadata", vendored
    record = next(item for item in vendored["records"] if item["package"] == "itoa")
    assert record["source"] == {"kind": "registry", "alias": None} and record["replacement"] is None
    assert (vendor / "Cargo.lock").read_bytes() == lock
    print("Cargo: manifest-directory config, workspace patch resolution and frozen vendor replacement verified.")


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
            CREATE TABLE audit_fixture.migrations (migration text);
            INSERT INTO audit_fixture.migrations VALUES ('applied_visible');
            GRANT SELECT ON audit_fixture.migrations TO audit_reader;
            CREATE ROLE audit_restricted LOGIN PASSWORD 'canary-db-secret';
            CREATE SCHEMA audit_private;
            CREATE TABLE audit_private.migrations (migration text);
            INSERT INTO audit_private.migrations VALUES ('canary-ledger-secret');
            ALTER ROLE audit_restricted IN DATABASE auditdb SET search_path TO audit_private;
        '''], app)
        additions += '''    database.add_connection("audit-postgres", ConnectionConfig::new("postgres://audit_reader:canary-db-secret@127.0.0.1:5432/auditdb"));
    database.add_connection("audit-postgres-restricted", ConnectionConfig::new("postgres://audit_restricted:canary-db-secret@127.0.0.1:5432/auditdb"));
'''
    for driver, port in (("mysql", 3306), ("mariadb", 3307)):
        service = os.environ.get(f"AUDITOR_TEST_{driver.upper()}")
        if not service:
            continue
        run(["docker", "exec", service, driver, "-uroot", "-pfixture-root", "auditdb", "-e", '''
            CREATE TABLE parent (first INT, second INT, PRIMARY KEY(second, first));
            CREATE TABLE child (a INT, z INT, marker VARCHAR(100) DEFAULT 'canary-default-secret' COMMENT 'canary-comment-secret',
                computed INT GENERATED ALWAYS AS (CHAR_LENGTH(marker)) STORED,
                CONSTRAINT pair_fk FOREIGN KEY(a, z) REFERENCES parent(second, first) ON DELETE CASCADE);
            CREATE INDEX composite ON child(z, a);
            INSERT INTO child(marker) VALUES ('canary-row-secret');
            CREATE TABLE visible_columns (shown INT, concealed TEXT);
            CREATE TABLE invisible_table (id INT);
            CREATE TABLE migrations (migration VARCHAR(100));
            INSERT INTO migrations VALUES ('applied_visible'), ('applied_duplicate'), ('applied_duplicate');
            CREATE DATABASE audit_empty;
            CREATE USER 'audit_reader'@'%' IDENTIFIED BY 'canary-db-secret';
            GRANT SELECT ON auditdb.* TO 'audit_reader'@'%';
            GRANT SELECT ON audit_empty.* TO 'audit_reader'@'%';
            CREATE USER 'audit_restricted'@'%' IDENTIFIED BY 'canary-db-secret';
            GRANT SELECT ON auditdb.parent TO 'audit_restricted'@'%';
            GRANT SELECT (shown) ON auditdb.visible_columns TO 'audit_restricted'@'%';
        '''], app)
        for suffix, account, database in (("", "audit_reader", "auditdb"),
                                           ("-restricted", "audit_restricted", "auditdb"),
                                           ("-missing", "audit_reader", "audit_empty")):
            additions += f'    database.add_connection("audit-{driver}{suffix}", ConnectionConfig::new("{driver}://{account}:canary-db-secret@127.0.0.1:{port}/{database}"));\n'
    insert(app / "src/config/database.rs", "    database\n}", additions + "    database\n}")
    return sqlite


def database_context(command, alias):
    result = command(True, "auditor:context", "--connection", alias)
    for secret in ("canary-path-secret", "canary-default-secret", "canary-row-secret", "canary-db-secret", "canary-comment-secret", "canary-predicate-secret", "canary-ledger-secret", "auditdb", "audit_empty"):
        assert secret not in result.stdout and secret not in result.stderr, alias
    return json.loads(result.stdout)["sections"]


def assert_catalog(command, alias, driver):
    sections = database_context(command, alias)
    schema = sections["schema"]
    assert schema["status"] == ("observed" if driver == "pgsql" else "partial"), schema
    assert schema["scope"] == f"schema.{driver}.{alias}.base-tables"
    records = schema["records"]
    assert all(record["schema"] == ("audit_fixture" if driver == "pgsql" else None) for record in records)
    assert any(record.get("name") == "computed" and record["generated"] for record in records)
    assert not any(record.get("name") == "redacted_partial" for record in records)
    index = next(record for record in records if record.get("name") == "composite")
    assert index["columns"] == ["z", "a"]
    keys = [record for record in records if record["kind"] == "foreign_key"]
    # MariaDB can conceal part or all of its FK metadata from SELECT accounts.
    if driver != "mariadb":
        assert len(keys) == 1
    for key in keys:
        assert key["columns"] == ["a", "z"] and key["target_columns"] == ["second", "first"]
        assert key["on_delete"] in ({"cascade", None} if driver == "mariadb" else {"cascade"})
    print(f"{driver}: read-only catalog, composite indexes, generated state and privacy verified ({len(keys)} visible foreign keys).")
    return sections["migrations"]


def assert_sql_visibility(command, driver):
    ledger = assert_catalog(command, f"audit-{driver}", driver)
    assert ledger["status"] == "partial" and ledger["reason"] == "ambiguous_identity", ledger
    assert [record["reference"] for record in ledger["records"] if record["kind"] == "applied"] == ["applied_visible"]
    restricted = database_context(command, f"audit-{driver}-restricted")
    schema = restricted["schema"]
    assert schema["status"] == "partial" and schema["reason"] == "incomplete_metadata", schema
    assert {record["table"] for record in schema["records"] if record["kind"] == "table"} == {"parent", "visible_columns"}
    assert {record["name"] for record in schema["records"] if record["table"] == "visible_columns" and record["kind"] == "column"} == {"shown"}
    assert restricted["migrations"]["status"] == "partial", restricted["migrations"]
    assert all(record["kind"] != "applied" for record in restricted["migrations"]["records"])
    absent = database_context(command, f"audit-{driver}-missing")
    assert absent["schema"]["status"] == "partial" and absent["schema"]["records"] == []
    assert absent["migrations"]["status"] == "observed", absent["migrations"]
    assert all(record["kind"] != "applied" for record in absent["migrations"]["records"])
    print(f"{driver}: restricted catalog and absent, inaccessible, and duplicate ledger evidence verified.")


def assert_source_visibility(command, temp):
    root = temp / "canary-deployed-source-secret"
    (root / "src").mkdir(parents=True)

    def capture():
        actual = command(True, "auditor:context", "--source-root", str(root))
        assert root.name not in actual.stdout + actual.stderr
        return json.loads(actual.stdout)["sections"]

    wrong_root = capture()
    assert wrong_root["authorization"]["status"] == "failed"
    (root / "Cargo.toml").write_text('[package]\nname = "source-fixture"\nversion = "0.1.0"\n')
    missing = capture()
    assert missing["authorization"]["status"] == "failed" and missing["migrations"]["status"] == "partial"
    command(True, "auditor:migration-risk", "--source-root", str(root), expected=1)

    (root / "src/lib.rs").write_text("pub fn healthy() {}\n")
    empty = capture()
    assert empty["authorization"]["status"] == "observed" and empty["authorization"]["records"] == []
    assert empty["migrations"]["status"] == "observed"
    assert all(record["kind"] == "registered" for record in empty["migrations"]["records"])

    (root / "src/lib.rs").write_text('''#[laravel::input]
#[validate(authenticated)]
struct Edit { title: String }
#[laravel::input]
#[validate(anyone)]
struct Public { title: String }
''')
    inputs = capture()["authorization"]
    assert inputs["status"] == "observed"
    assert inputs["records"] == [{"kind": "call_site", "reference": "src/lib.rs#1"}]

    (root / "src/lib.rs").write_text('''use laravel::auth::policy as renamed_policy;
#[renamed_policy]
impl Alias { pub fn execute() {} }
include!("canary-deployed-source-secret");
fn inspect() { subject.authorize(Policy::view, data); }
''')
    (root / "src/broken.rs").write_text("fn { canary-deployed-source-secret")
    migrations = root / "database/migrations"
    migrations.mkdir(parents=True)
    (migrations / "direct.rs").write_text("laravel::cache::tables!();")
    (migrations / "sessions.rs").write_text("laravel::session::table!();")
    (migrations / "opaque.rs").write_text("external::tables!();")
    partial = capture()
    assert partial["authorization"]["status"] == "partial"
    assert [record["kind"] for record in partial["authorization"]["records"]] == ["call_site"]
    assert partial["migrations"]["status"] == "partial"
    assert [record["reference"] for record in partial["migrations"]["records"] if record["kind"] == "source_declaration"] == ["database/migrations/direct.rs", "database/migrations/sessions.rs"]
    risk = json.loads(command(True, "auditor:migration-risk", "--source-root", str(root)).stdout)
    assert risk["status"] == "partial" and risk["signals"] == []
    print("Source: unavailable trees, valid empty evidence, aliases, malformed syntax and opaque macros verified.")


def verify_framework_graph(metadata, expected):
    def unique(name):
        packages = [p for p in metadata["packages"] if p["name"] == name]
        assert len(packages) == 1, (name, [p["id"] for p in packages])
        return packages[0]

    facade = unique("laravel-rust")
    database = unique("laravel-rust-database")
    auditor = unique("laravel-auditor")
    for package in (facade, database):
        assert package["version"] == expected, package["id"]
        assert package["source"] == "registry+https://github.com/rust-lang/crates.io-index", package["id"]

    graph = metadata["resolve"]
    edges = {node["id"]: set(node["dependencies"]) for node in graph["nodes"]}
    assert {facade["id"], auditor["id"]} <= edges[graph["root"]]
    assert {facade["id"], database["id"]} <= edges[auditor["id"]]
    assert database["id"] in edges[facade["id"]]
    print(f"Shared registry dependencies: {facade['id']}, {database['id']}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    parser.add_argument("--framework-version", choices=FRAMEWORK_FIXTURES, default=os.environ.get("AUDITOR_FRAMEWORK_VERSION", "0.7.0"))
    parser.add_argument("--expected-framework-version", default="0.7.0")
    args = parser.parse_args()
    archive = args.archive.resolve()
    skeleton, framework_dependency, app_configuration = FRAMEWORK_FIXTURES[args.framework_version]
    with tempfile.TemporaryDirectory(prefix="auditor-consumer-", dir=os.environ.get("RUNNER_TEMP")) as temp:
        temp = Path(temp)
        crate = verify_archive(archive, temp)
        app = temp / "app"
        os.environ.setdefault("CARGO_TARGET_DIR", str(app / "target"))
        run(["git", "clone", "https://github.com/laravel/rust.git", str(app)], temp)
        run(["git", "checkout", "--detach", skeleton], app)
        assert run(["git", "rev-parse", "HEAD"], app).stdout.strip() == skeleton
        cargo = app / "Cargo.toml"
        dependency = (
            f'laravel-rust = {{ version = "{framework_dependency}", '
            'features = ["database-postgres", "redis", "sqs"] }\n'
        )
        lines = cargo.read_text().splitlines(keepends=True)
        if lines.count(dependency) != 1:
            raise RuntimeError("Unexpected starter laravel-rust dependency")
        lines.insert(lines.index(dependency),
                     'laravel-auditor = { path = ' + json.dumps(str(crate)) + ', optional = true }\n')
        cargo.write_text("".join(lines))
        with (app / "Cargo.toml").open("a") as manifest:
            manifest.write('\n[features]\nauditor = ["dep:laravel-auditor", "laravel-auditor/database-sqlite", "laravel-auditor/database-postgres", "laravel-auditor/database-mysql"]\n')
        insert(
            app / "src/app.rs",
            app_configuration,
            "    let builder = Application::configure();\n"
            '    #[cfg(feature = "auditor")]\n'
            "    let builder = builder.with_providers(|providers| {\n"
            "        providers.add(laravel_auditor::AuditorServiceProvider);\n"
            "    });\n"
            "    builder\n        .with_migrations",
        )
        run(CARGO + ["update", "-p", "laravel-rust", "--precise", args.expected_framework_version], app)
        sqlite = configure_catalogs(app)
        sqlite_before = sqlite.read_bytes()
        migration = app / "database/migrations/2000_01_01_000002_fixture.rs"
        migration.write_text('''use laravel::db::Transaction;

pub async fn migrate(tx: &mut Transaction<'_>) -> laravel::Result<()> {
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
            '    route.get("/version",',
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
            '    route.get("/version",',
        )
        binary = Path(os.environ["CARGO_TARGET_DIR"]) / "debug/laravel-rust-skeleton"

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
        metadata = json.loads(run(CARGO + ["metadata", "--format-version", "1", "--locked", "--features", "auditor"], app).stdout)
        verify_framework_graph(metadata, args.expected_framework_version)
        help_text = command(True, "list").stdout
        assert all(f"auditor:{name}" in help_text for name in
                   ("context", "compare", "review", "ci", "report", "baseline", "migration-risk", "install"))
        enabled_symbols = run(["nm", "-C", str(binary)], app).stdout
        assert "laravel_auditor::" in enabled_symbols
        assert json.loads(command(True, "route:list", "--json").stdout) == native
        assert json.loads(command(True, "auditor:context").stdout)["sections"]["routes"]["status"] == "not_requested"
        output = command(True, "auditor:context", "--routes").stdout
        assert "auditor-test-secret" not in output
        assert command(True, "auditor:snapshot", "--routes").stdout == output
        observation = json.loads(output)
        observed_framework = observation["producer"]["framework_version"]
        assert observed_framework == args.expected_framework_version
        sections = observation["sections"]
        assert any(
            record["kind"] == "registered" and "create_users_table" in record["reference"]
            for record in sections["migrations"]["records"]
        ), sections["migrations"]
        assert sections["routes"]["status"] == "partial"
        assert sections["route_order"]["status"] == "observed"
        expected_order = [
            {"domain": route["domain"], "uri": route["uri"], "methods": sorted(route["methods"])}
            for route in native
        ]
        assert sections["route_order"]["records"] == expected_order
        rows = {record["uri"]: record for record in sections["routes"]["records"]}
        assert rows["/api/{fallback}"]["methods"] == ["GET", "HEAD"]
        assert rows["/api/audit-any"]["methods"] == ["ANY"]
        assert rows["/api/{fallback}"]["methods"] == ["GET", "HEAD"]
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
        assert ledger["status"] == "observed"
        assert {"kind": "applied", "reference": "2000_01_01_000001_applied_fixture"} in ledger["records"]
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
        with sqlite3.connect(sqlite) as conn:
            conn.executescript('CREATE TABLE pk_collision (id INTEGER PRIMARY KEY, x TEXT); DROP TABLE migrations;')
        before_collision = database_context(command, "audit-sqlite")
        assert before_collision["schema"]["status"] == "observed"
        assert any(record["table"] == "pk_collision" and record.get("name") == "primary" and record.get("columns") == ["id"]
                   for record in before_collision["schema"]["records"])
        assert before_collision["migrations"]["status"] == "observed"
        assert all(record["kind"] == "registered" for record in before_collision["migrations"]["records"])
        with sqlite3.connect(sqlite) as conn:
            conn.execute('CREATE INDEX "primary" ON pk_collision(x)')
        collision = database_context(command, "audit-sqlite")["schema"]
        assert collision["status"] == "partial" and collision["reason"] == "ambiguous_identity", collision
        assert all(record["table"] != "pk_collision" or record["kind"] != "index" for record in collision["records"])
        print("SQLite: same-name synthetic and native indexes omitted and marked ambiguous.")
        if os.environ.get("AUDITOR_TEST_POSTGRES"):
            pg = assert_catalog(command, "audit-postgres", "pgsql")
            assert pg["status"] == "observed" and {"kind": "applied", "reference": "applied_visible"} in pg["records"], pg
            inaccessible = database_context(command, "audit-postgres-restricted")["migrations"]
            assert inaccessible["status"] == "partial" and all(record["kind"] != "applied" for record in inaccessible["records"])
        for driver in ("mysql", "mariadb"):
            if os.environ.get(f"AUDITOR_TEST_{driver.upper()}"):
                assert_sql_visibility(command, driver)
        failed = command(True, "auditor:context", "--connection", "missing-fixture")
        assert json.loads(failed.stdout)["sections"]["schema"]["status"] == "failed"
        assert "missing-fixture" not in failed.stderr

        manifest = cargo_fixture(temp / "canary-cargo-path-secret")
        capture = command(True, "auditor:context", "--source-root", str(app), "--manifest-path", str(manifest))
        assert all(secret not in capture.stdout + capture.stderr for secret in ("canary-source-secret", "canary-cargo-path-secret"))
        sections = json.loads(capture.stdout)["sections"]
        assert {record["kind"] for record in sections["authorization"]["records"]} >= {"policy_declaration", "ability_declaration", "call_site"}
        assert {"kind": "source_declaration", "reference": f"database/migrations/{migration.name}"} in sections["migrations"]["records"]
        assert {"kind": "source_declaration", "reference": "database/migrations/0001_01_01_000001_create_sessions_table.rs"} in sections["migrations"]["records"]
        deps = sections["dependencies"]
        assert deps["status"] == "observed", deps
        versions = {record["version"]: record for record in deps["records"] if record["package"] == "example"}
        assert set(versions) == {"1.0.0", "2.0.0"}
        assert versions["1.0.0"]["features"] == ["fixture-feature"]
        assert versions["1.0.0"]["scopes"] == ["optional", "runtime"]
        assert versions["2.0.0"]["scopes"] == ["runtime"]
        assert all(record["package"] != "dormant" for record in deps["records"])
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
        assert_source_visibility(command, temp)
        assert_cargo_config(binary, temp)

        findings = ROOT / "resources/auditor/examples/findings.json"
        baseline = temp / "baseline.json"
        baseline.write_text(command(True, "auditor:baseline", "--findings", str(findings), "--with-status").stdout)
        report = json.loads(command(True, "auditor:report", "--findings", str(findings), "--baseline", str(baseline)).stdout)
        assert not report["baseline"]["regressions"] and report["baseline"]["summary"]["persistent"] > 0
        ci_high = command(True, "auditor:ci", "--findings", str(findings), expected=1)
        assert "F-2026-0001" in ci_high.stderr and "at or above high" in ci_high.stderr
        assert command(True, "auditor:ci", "--findings", str(findings), "--fail-on", "critical").stdout
        ci_medium = command(True, "auditor:ci", "--findings", str(findings), "--fail-on", "medium", expected=1)
        assert "F-2026-0001" in ci_medium.stderr and "F-2026-0002" in ci_medium.stderr
        baseline_ci = command(True, "auditor:ci", "--findings", str(findings), "--baseline", str(baseline))
        assert "no new open findings" in baseline_ci.stdout
        closed_history = json.loads(findings.read_text())
        for finding in closed_history["findings"]:
            finding["status"] = "fixed"
        closed_findings = temp / "closed-findings.json"
        closed_findings.write_text(json.dumps(closed_history))
        assert command(True, "auditor:ci", "--findings", str(closed_findings)).stdout
        baseline_v1 = temp / "baseline-v1.json"
        baseline_v1.write_text(command(True, "auditor:baseline", "--findings", str(findings)).stdout)
        assert command(True, "auditor:ci", "--findings", str(findings), "--baseline", str(baseline_v1)).stdout
        assert command(True, "auditor:ci", "--findings", str(findings), "--baseline", str(baseline_v1),
                       "--fail-on-regression", expected=1).stdout == ""
        fixed_history = json.loads(findings.read_text())
        fixed_history["findings"][0]["status"] = "fixed"
        fixed_findings = temp / "fixed-findings.json"
        fixed_findings.write_text(json.dumps(fixed_history))
        fixed_baseline = temp / "fixed-baseline.json"
        fixed_baseline.write_text(command(True, "auditor:baseline", "--findings", str(fixed_findings),
                                          "--with-status").stdout)
        reopened = command(True, "auditor:ci", "--findings", str(findings), "--baseline", str(fixed_baseline),
                           "--fail-on-regression", expected=1)
        assert "F-2026-0001" in reopened.stderr and "F-2026-0002" not in reopened.stderr
        assert "new or regressed open findings" in reopened.stderr
        malformed_findings = temp / "malformed-findings.json"
        malformed_findings.write_text('{"findings": [], "findings": []}')
        malformed_ci = command(True, "auditor:ci", "--findings", str(malformed_findings), expected=1)
        assert malformed_ci.stdout == "" and "could not read or validate findings" in malformed_ci.stderr
        assert str(malformed_findings) not in malformed_ci.stderr
        malformed_baseline = temp / "malformed-baseline.json"
        malformed_baseline.write_text("[]")
        invalid_baseline_ci = command(True, "auditor:ci", "--findings", str(findings),
                                      "--baseline", str(malformed_baseline), expected=1)
        assert invalid_baseline_ci.stdout == "" and "invalid baseline document" in invalid_baseline_ci.stderr
        assert str(malformed_baseline) not in invalid_baseline_ci.stderr
        missing_findings = command(True, "auditor:ci", "--findings", str(temp / "missing-findings.json"), expected=1)
        assert missing_findings.stdout == "" and "could not read or validate findings" in missing_findings.stderr
        assert str(temp) not in missing_findings.stderr
        assert command(True, "auditor:ci", "--findings", str(findings), "--fail-on", "urgent", expected=2).stdout == ""
        review_before = temp / "review-before.json"
        review_after = temp / "review-after.json"
        review_before.write_text(output)
        review_after.write_text(output)
        risk_path = temp / "migration-risk.json"
        risk_path.write_text(risk.stdout)
        review = json.loads(command(True, "auditor:review", str(review_before), str(review_after),
                                    "--findings", str(findings), "--baseline", str(baseline),
                                    "--migration-risk", str(risk_path)).stdout)
        assert review["format"] == "laravel-auditor-rust-change-review" and review["version"] == 1
        assert set(review["comparison"]) == {"routes", "route_order", "schema", "dependencies", "authorization", "migrations"}
        assert review["comparison"]["dependencies"]["status"] == "not_requested"
        assert review["findings_count"] == len(review["findings"]) > 0
        assert review["baseline"]["persistent"] and not review["baseline"]["regressions"]
        assert review["migration_risk"]["scope"] == "rust.syntax.database.migrations"
        assert "deployment safety" in " ".join(review["limitations"])
        assert "git_provenance" not in review
        # Exercise the installed command against a local, synthetic Git repository.
        provenance_repo = temp / "provenance-fixture"
        provenance_repo.mkdir()
        run(["git", "init", "-b", "main"], provenance_repo)
        (provenance_repo / "marker").write_text("synthetic")
        run(["git", "add", "marker"], provenance_repo)
        run(["git", "-c", "user.name=Synthetic", "-c", "user.email=synthetic@example.invalid",
             "-c", "core.hooksPath=", "commit", "-m", "synthetic"], provenance_repo)
        commit = run(["git", "rev-parse", "HEAD"], provenance_repo).stdout.strip()
        args = [str(binary), "auditor:review", str(review_before), str(review_after),
                "--git-base", "HEAD", "--git-head", "HEAD"]
        git_review = json.loads(run(args, provenance_repo).stdout)["git_provenance"]
        assert git_review["base"] == git_review["head"] == git_review["checkout"] == commit
        assert git_review["status"] == "complete" and git_review["worktree"] == "clean"
        (provenance_repo / "untracked-private").write_text("private")
        text = run([*args, "--format", "text"], provenance_repo).stdout
        assert "Git provenance: complete" in text and '"dirty"' in text
        assert "untracked-private" not in text and str(provenance_repo) not in text
        malformed_risk = temp / "invalid-risk.json"
        malformed_risk.write_text("[]")
        assert command(True, "auditor:review", str(review_before), str(review_after),
                       "--migration-risk", str(malformed_risk), expected=1).stdout == ""
        assert command(True, "auditor:review", str(review_before), str(review_after),
                       "--baseline", str(baseline), expected=2).stdout == ""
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
