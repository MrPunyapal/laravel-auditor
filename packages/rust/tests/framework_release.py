import json
import os
import re
import urllib.request

request = urllib.request.Request(
    "https://crates.io/api/v1/crates/laravel-rust/versions?per_page=100",
    headers={"User-Agent": "laravel-auditor-compatibility-check"},
)
with urllib.request.urlopen(request, timeout=20) as response:
    versions = json.load(response)["versions"]
compatible = []
newer = []
for item in versions:
    version = item["num"]
    if item.get("yanked") or "-" in version or " +" in version:
        continue
    match = re.fullmatch(r"0\.(\d+)\.(\d+)", version)
    if not match:
        continue
    minor = int(match.group(1))
    if minor == 2:
        compatible.append((int(match.group(2)), version))
    elif minor > 2:
        newer.append((minor, int(match.group(2)), version))
if not compatible:
    raise SystemExit("No stable Laravel Rust 0.2.x release found on crates.io")
latest = max(compatible)[1]
with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as output:
    output.write(f"latest_compatible={latest}\n")
print(f"Latest compatible Laravel Rust release: {latest}")
if newer:
    print(f"::notice::Newer Laravel Rust minor release detected ({max(newer)[2]}). Compatibility range remains <0.3.0 pending review.")
