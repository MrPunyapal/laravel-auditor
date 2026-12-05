"""Repository-only native resource synchronization."""
import argparse
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PACKAGES = {
    "go": {
        "LICENSE.md": "LICENSE.md",
        "contracts/observation-v1.schema.json": "internal/observation/observation-v1.schema.json",
        "contracts/methodology.md": "resources/methodology.md",
        **{
            f"resources/auditor/schema/{name}.schema.json": f"resources/schema/{name}.schema.json"
            for name in ("finding", "findings-baseline", "report")
        },
        "conformance/findings-v1.json": "testdata/findings-v1.json",
    },
    "rust": {
        "LICENSE.md": "LICENSE.md",
        "contracts/observation-v1.schema.json": "resources/observation-v1.schema.json",
        "contracts/methodology.md": "resources/methodology.md",
        **{
            f"resources/auditor/schema/{name}.schema.json": f"resources/schema/{name}.schema.json"
            for name in ("change-review", "finding", "findings-baseline", "report", "rust-change-review")
        },
        "conformance/findings-v1.json": "tests/fixtures/findings-v1.json",
    },
}


def checked_path(relative):
    path = ROOT
    for component in Path(relative).parts:
        if component in ("", ".", "..") or Path(component).is_absolute():
            raise ValueError("unsafe native resource path")
        path = path / component
        if path.is_symlink():
            raise ValueError(f"symlink not allowed: {relative}")
    return path


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--check", action="store_true")
    parser.add_argument("--package", choices=PACKAGES, default="rust")
    args = parser.parse_args()
    drift = []
    for source, relative in PACKAGES[args.package].items():
        src = checked_path(source)
        destination = f"packages/{args.package}/{relative}"
        dst = checked_path(destination)
        expected = src.read_bytes()
        if dst.exists() and dst.read_bytes() == expected:
            continue
        if args.check:
            drift.append(destination)
        else:
            dst.parent.mkdir(parents=True, exist_ok=True)
            dst.write_bytes(expected)
    for name in drift:
        print(f"Resource drift: {name}")
    return int(bool(drift))


if __name__ == "__main__":
    raise SystemExit(main())
