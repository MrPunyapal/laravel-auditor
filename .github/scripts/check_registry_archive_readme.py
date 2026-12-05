#!/usr/bin/env python3
"""Check the installation guidance shipped in native registry archives."""

from __future__ import annotations

import argparse
import re
import tarfile
import tomllib
import zipfile
from pathlib import Path

GO_MODULE = "github.com/MrPunyapal/laravel-auditor/packages/go"


def _reject_stale_status(text: str) -> None:
    if re.search(
        r"\b(?:unpublished|not yet published|not published yet|not published to crates\.io|not yet available|not available yet|publication candidate)\b",
        text,
        re.IGNORECASE,
    ):
        raise ValueError("README contains publication status that can become stale")


def validate_rust_readme(text: str, version: str) -> None:
    _reject_stale_status(text)
    install = text.split("## Install with Cargo", 1)
    if len(install) != 2:
        raise ValueError("Rust README is missing its Cargo installation section")
    install_section = install[1].split("## ", 1)[0]
    first_toml = re.search(r"```toml\s*(.*?)```", install_section, re.DOTALL)
    if first_toml is None:
        raise ValueError("Rust README is missing its Cargo dependency example")
    try:
        dependencies = tomllib.loads(first_toml.group(1)).get("dependencies", {})
    except tomllib.TOMLDecodeError as error:
        raise ValueError("Rust Cargo install example is not valid TOML") from error
    auditor = dependencies.get("laravel-auditor") if isinstance(dependencies, dict) else None
    if isinstance(auditor, str):
        requirement = auditor
        source = {}
    elif isinstance(auditor, dict):
        requirement = auditor.get("version")
        source = auditor
    else:
        requirement = None
        source = {}
    if any(key in source for key in ("path", "git", "registry", "registry-index")):
        raise ValueError("Rust primary install example must use the crates.io registry, not a local or alternate source")
    if source.get("package", "laravel-auditor") != "laravel-auditor":
        raise ValueError("Rust Cargo install example must use the laravel-auditor package name")
    if requirement != f"={version}":
        raise ValueError(f"Rust Cargo install example must use registry version {version}")


def validate_go_readme(text: str, version: str) -> None:
    _reject_stale_status(text)
    install = text.split("## Install the module", 1)
    if len(install) != 2:
        raise ValueError("Go README is missing its module installation section")
    install_section = install[1].split("## ", 1)[0]
    first_go = re.search(r"```(?:sh|shell|bash)\s*(.*?)```", install_section, re.DOTALL)
    if first_go is not None and re.search(r"-replace\b", first_go.group(1)):
        raise ValueError("Go primary install example must use the registry, not a local replacement")
    # Keep the primary example a single command, not an arbitrary shell script.
    command = rf"go[ \t]+get[ \t]+{re.escape(GO_MODULE)}@v{re.escape(version)}"
    if first_go is None or re.fullmatch(command, first_go.group(1).strip()) is None:
        raise ValueError(f"Go install example must use registry version v{version} in a standalone command")


def check_archive(kind: str, version: str, archive_path: Path) -> None:
    if kind == "rust":
        with tarfile.open(archive_path, "r:gz") as archive:
            readmes = [member for member in archive.getmembers() if member.isfile() and member.name.endswith("/README.md")]
            if len(readmes) != 1:
                raise ValueError("crate archive must contain exactly one package README")
            file = archive.extractfile(readmes[0])
            if file is None:
                raise ValueError("crate README could not be read")
            validate_rust_readme(file.read().decode("utf-8"), version)
    else:
        with zipfile.ZipFile(archive_path) as archive:
            readmes = [name for name in archive.namelist() if name.endswith("/README.md")]
            if len(readmes) != 1:
                raise ValueError("Go module archive must contain exactly one package README")
            validate_go_readme(archive.read(readmes[0]).decode("utf-8"), version)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("kind", choices=("rust", "go"))
    parser.add_argument("version", help="native Auditor package version, without a Go v prefix")
    parser.add_argument("archive", type=Path)
    args = parser.parse_args()
    try:
        check_archive(args.kind, args.version, args.archive)
    except (OSError, UnicodeError, tarfile.TarError, zipfile.BadZipFile, ValueError) as error:
        parser.error(str(error))
    print(f"Verified {args.kind} {args.version} registry README in {args.archive}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
