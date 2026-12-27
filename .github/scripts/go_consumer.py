"""Install a disposable versioned Auditor module in the official Laravel Go app."""
import json
import os
from pathlib import Path
import subprocess
import sys
import tempfile

MODULE = "github.com/MrPunyapal/laravel-auditor/packages/go"
SKELETONS = {
    "v0.5.0": "c849ba1bbb40510e741e1e896210f492895a72f8",
    "v0.7.0": "18fecaf2fbb700cb649cdd4cb9f738cc797e3316",
}


def verify(app, version, framework):
    def run(*args):
        return subprocess.check_output(args, cwd=app, text=True).strip()

    skeleton = SKELETONS[framework]
    run("git", "clone", "--quiet", "--depth=1", f"--branch={framework}", "https://github.com/laravel/go.git", ".")
    assert run("git", "rev-parse", "HEAD") == skeleton
    main = app / "main.go"
    original = main.read_text()
    assert original.count("laravel.Run(bootstrap.Options())") == 1
    main.write_text(original.replace("laravel.Run(bootstrap.Options())", """options := bootstrap.Options()
    options.Packages = append(options.Packages, auditorPackages()...)
    laravel.Run(options)"""))
    (app / "disabled.go").write_text("""//go:build !auditor

package main

import laravel "go.laravel.com"

func auditorPackages() []laravel.Package { return nil }
""")
    (app / "enabled.go").write_text(f"""//go:build auditor

package main

import (
    "{MODULE}"
    laravel "go.laravel.com"
    "go.laravel.com/web"
)

func auditorPackages() []laravel.Package {{
    pkg := auditor.New()
    pkg.RouteDisclosure = func(web.Route) bool {{ return true }}
    pkg.Source = &auditor.SourceScope{{Root: ".", Scope: "skeleton", Files: []string{{"database/migrations/migrations.go"}}}}
    return []laravel.Package{{pkg}}
}}
""")
    run("go", "mod", "edit", f"-require={MODULE}@{version}")
    run("go", "mod", "tidy")
    assert run("go", "list", "-m", MODULE) == f"{MODULE} {version}"
    assert run("go", "list", "-m", "go.laravel.com") == f"go.laravel.com {framework}"
    assert not json.loads(run("go", "mod", "edit", "-json")).get("Replace")
    run("go", "mod", "verify")
    routes = []
    for enabled in (False, True):
        binary = str(app / ("enabled" if enabled else "default"))
        run("go", "build", *(["-tags", "auditor"] if enabled else []), "-o", binary, ".")
        modules = run("go", "version", "-m", binary)
        assert (MODULE in modules) == enabled
        assert modules.count("dep\tgo.laravel.com\t") == 1
        assert modules.count(f"dep\tgo.laravel.com\t{framework}\t") == 1
        assert modules.count(f"dep\t{MODULE}\t{version}\t") == int(enabled)
        assert "\t=>\t" not in modules
        assert ("auditor:snapshot" in run(binary, "list")) == enabled
        routes.append(json.loads(run(binary, "route:list", "--json")))
    assert routes[0] == routes[1]
    snapshot = json.loads(run(binary, "auditor:snapshot"))
    assert snapshot["producer"]["framework_version"] == framework
    sections = snapshot["sections"]
    records = {item["uri"]: item for item in sections["routes"]["records"]}
    assert records["/{fallback...}"]["methods"] == ["GET", "HEAD"]
    assert records["/api/version"]["method_semantics"] == "unknown"
    assert len([m for m in sections["migrations"]["records"] if m["kind"] == "source_declaration"]) == 4
    print("Official app verified with and without Auditor", framework, version)


if __name__ == "__main__":
    if not __debug__ or len(sys.argv) not in (2, 3):
        raise SystemExit("Run without -O: go_consumer.py VERSION [FRAMEWORK]")
    framework = sys.argv[2] if len(sys.argv) == 3 else "v0.5.0"
    os.environ["GOWORK"] = "off"
    with tempfile.TemporaryDirectory() as directory:
        verify(Path(directory), sys.argv[1], framework)
