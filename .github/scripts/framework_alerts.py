"""Report stable framework lines ahead of the native package manifest."""
import argparse
import json
import os
from pathlib import Path
import re
import subprocess
import tomllib
import urllib.request

ROOT = Path(__file__).resolve().parents[2]
INDEX = {
    "rust": "https://index.crates.io/la/ra/laravel-rust",
    "go": "https://proxy.golang.org/go.laravel.com/@v/list",
}


def supported(language, root=ROOT):
    if language == "rust":
        manifest = tomllib.loads((root / "packages/rust/Cargo.toml").read_text())
        requirement = manifest["dependencies"]["laravel-rust"]["version"]
        if re.fullmatch(r"=\d+\.\d+\.\d+", requirement):
            requirement = requirement[1:]
        match = re.fullmatch(r"(?:>=\s*)?(\d+)\.(\d+)\.\d+(?:,\s*<\d+\.\d+\.\d+)?", requirement)
    else:
        manifest = (root / "packages/go/go.mod").read_text()
        match = re.search(r"(?m)^[ \t]*(?:require\s+)?go\.laravel\.com\s+v(\d+)\.(\d+)\.\d+\s*$", manifest)
    if not match:
        raise ValueError(f"Unsupported {language} framework requirement")
    return tuple(map(int, match.groups()))


def newer_lines(language, data, current):
    versions = []
    for line in data.splitlines():
        if language == "rust":
            entry = json.loads(line)
            if entry["yanked"]:
                continue
            line = entry["vers"]
        match = re.fullmatch(r"v?(\d+)\.(\d+)\.(\d+)", line)
        if match:
            versions.append(tuple(map(int, match.groups())))
    if not versions or max(versions)[:2] < current:
        raise ValueError(f"No stable {language} release at or above the declared line")
    # Keep the highest stable patch per new line, even if several minors shipped.
    return {(a, b): patch for a, b, patch in sorted(versions) if (a, b) > current}


def notify(language, current, releases, repo, existing, create):
    name = {"rust": "Rust", "go": "Go"}[language]
    for (major, minor), patch in releases.items():
        title = f"Review Laravel {name} {major}.{minor}.x compatibility"
        if title in existing:
            print(f"Already tracked: {title}")
            continue
        tag = f"v{major}.{minor}.{patch}"
        upstream = f"https://github.com/laravel/{language}-framework"
        body = f"""Laravel {name} {tag} is available. Auditor targets {current[0]}.{current[1]}.x.

- [ ] Review [framework changes]({upstream}/blob/{tag}/CHANGELOG.md), [upgrade notes]({upstream}/blob/{tag}/docs/upgrade.md) and the [official application](https://github.com/laravel/{language}/releases/tag/{tag}).
- [ ] Check toolchain minimums and verify one resolved framework version in the packaged consumer.
- [ ] Exercise routes, authorization, migrations, SQLite, PostgreSQL, MySQL and MariaDB. Verify portable conformance and production exclusion.
- [ ] Update packages/{language}, CI, badges, installation examples and release notes in a focused PR, or document why support is deferred. Run the independent release preflight before requesting publication approval.
"""
        print(f"::warning::{title} ({tag})")
        if create:
            subprocess.run(["gh", "issue", "create", "--repo", repo, "--title", title, "--body", body], check=True)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("language", choices=INDEX)
    parser.add_argument("--create", action="store_true")
    args = parser.parse_args()
    current = supported(args.language)
    request = urllib.request.Request(INDEX[args.language], headers={"User-Agent": "laravel-auditor-framework-check"})
    with urllib.request.urlopen(request, timeout=30) as response:
        releases = newer_lines(args.language, response.read().decode(), current)
    print(f"{args.language} supports {current[0]}.{current[1]}.x, found {len(releases)} newer lines")
    repo = os.environ.get("GITHUB_REPOSITORY")
    existing = []
    if args.create and releases:
        existing = subprocess.check_output([
            "gh", "api", "--paginate", f"repos/{repo}/issues?state=all&per_page=100",
            "--jq", ".[] | select(.pull_request == null) | .title",
        ], text=True).splitlines()
    notify(args.language, current, releases, repo, existing, args.create)


if __name__ == "__main__":
    main()
