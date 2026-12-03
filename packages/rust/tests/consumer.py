"""CI-only clean-room test of the packaged library in the official Laravel app."""
import argparse
import json
import os
from pathlib import Path
import subprocess
import tarfile
import tempfile

ROOT = Path(__file__).resolve().parents[3]
SKELETON = "53c0ea15446e62fa719844c8b0a7426e72fc8baa"
PACKAGE = ROOT / "packages/rust"
CARGO = ["cargo", "+1.99.0"]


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


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    args = parser.parse_args()
    archive = args.archive.resolve()
    with tempfile.TemporaryDirectory(prefix="auditor-consumer-", dir=os.environ.get("RUNNER_TEMP")) as temp:
        temp = Path(temp)
        crate = verify_archive(archive, temp)
        app = temp / "app"
        run(["git", "clone", "https://github.com/laravel/rust.git", str(app)], temp)
        run(["git", "checkout", "--detach", SKELETON], app)
        insert(
            app / "Cargo.toml",
            'laravel-rust = { version = "0.1",',
            'laravel-auditor = { path = ' + json.dumps(str(crate)) + ', optional = true }\n'
            'laravel-rust = { version = "=0.1.5",',
        )
        with (app / "Cargo.toml").open("a") as manifest:
            manifest.write('\n[features]\nauditor = ["dep:laravel-auditor"]\n')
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
        assert "auditor:context" not in command(False, "list").stdout
        native = json.loads(command(False, "route:list", "--json").stdout)
        assert native
        default_symbols = run(["nm", "-C", str(binary)], app).stdout
        assert "laravel_auditor::" not in default_symbols
        print("Default consumer: Auditor dependency, registration and symbols absent.")

        enabled_tree = run(CARGO + ["tree", "--features", "auditor", "--edges", "normal,build"], app).stdout
        assert "laravel-auditor" in enabled_tree
        help_text = command(True, "list").stdout
        assert "auditor:context" in help_text and "auditor:compare" in help_text
        enabled_symbols = run(["nm", "-C", str(binary)], app).stdout
        assert "laravel_auditor::" in enabled_symbols
        assert json.loads(command(True, "route:list", "--json").stdout) == native
        output = command(True, "auditor:context").stdout
        assert "auditor-test-secret" not in output
        assert command(True, "auditor:snapshot").stdout == output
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
        assert rows["/api/audit-head"]["methods"] == ["HEAD"]
        assert rows["/api/audit-redirect"]["handler"] is None
        assert rows["/"]["middleware"] == native[0]["middleware"]
        assert all(sections[key]["status"] == "unsupported"
                   for key in ("schema", "dependencies", "authorization", "migrations"))
        print(f"Enabled consumer: native commands, route order and redaction verified ({len(native)} routes).")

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
