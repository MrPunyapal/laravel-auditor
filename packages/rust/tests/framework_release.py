import json
import os
from pathlib import Path
import re
import tomllib
import urllib.request

request = urllib.request.Request(
    "https://crates.io/api/v1/crates/laravel-rust/versions?per_page=100",
    headers={"User-Agent": "laravel-auditor-compatibility-check"},
)
with urllib.request.urlopen(request, timeout=20) as response:
    versions = json.load(response)["versions"]
manifest = tomllib.loads((Path(__file__).resolve().parents[1] / "Cargo.toml").read_text())
pin = manifest["dependencies"]["laravel-rust"]["version"]
if not re.fullmatch(r"=\d+\.\d+\.\d+", pin) or manifest["dependencies"]["laravel_database"]["version"] != pin:
    raise SystemExit("Expected identical exact Laravel Rust and database pins")
compatible = pin[1:]
stable = {item["num"] for item in versions if not item.get("yanked") and re.fullmatch(r"\d+\.\d+\.\d+", item["num"])}
if compatible not in stable:
    raise SystemExit(f"Laravel Rust {compatible} unavailable on crates.io")
with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as output:
    output.write(f"latest_compatible={compatible}\n")
print(f"Pinned Laravel Rust release: {compatible}")
latest = max(stable, key=lambda version: tuple(map(int, version.split("."))))
if latest != compatible:
    print(f"::notice::Newer Laravel Rust release detected ({latest}). Exact pin remains {compatible} pending review.")
