#!/usr/bin/env python3
"""Read-only registry checks before publishing the Rust crate."""

from __future__ import annotations

import json
import re
import sys
import tomllib
import urllib.error
import urllib.request
from collections.abc import Callable
from pathlib import Path
from typing import Any

EXPECTED_REPOSITORY = "https://github.com/MrPunyapal/laravel-auditor"
USER_AGENT = "laravel-auditor-release-preflight (https://github.com/MrPunyapal/laravel-auditor)"
NUMERIC = r"(?:0|[1-9][0-9]*)"
IDENTIFIER = r"(?:0|[1-9][0-9]*|[0-9A-Za-z-]*[A-Za-z-][0-9A-Za-z-]*)"
SEMVER = re.compile(
    rf"^{NUMERIC}\.{NUMERIC}\.{NUMERIC}"
    rf"(?:-{IDENTIFIER}(?:\.{IDENTIFIER})*)?"
    r"(?:\+[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*)?$"
)


class PreflightError(Exception):
    """A registry result could not safely establish publication readiness."""


def _registry_response(candidate: str, open_url: Callable[..., Any]) -> dict[str, Any] | None:
    request = urllib.request.Request(
        f"https://crates.io/api/v1/crates/{candidate}",
        headers={"User-Agent": USER_AGENT},
    )
    try:
        with open_url(request, timeout=30) as response:
            data = json.load(response)
    except urllib.error.HTTPError as error:
        if error.code == 404:
            error.close()
            return None
        error.close()
        raise PreflightError(f"Registry lookup failed with HTTP {error.code}; publication blocked.") from error
    except (TimeoutError, OSError, json.JSONDecodeError) as error:
        raise PreflightError("Registry lookup failed or returned invalid JSON; publication blocked.") from error

    if not isinstance(data, dict):
        raise PreflightError("Registry response had an unexpected schema; publication blocked.")
    return data


def _canonical_crate_name(name: str) -> str:
    return name.replace("_", "-").lower()


def check_candidate(
    candidate: str,
    version: str,
    open_url: Callable[..., Any] = urllib.request.urlopen,
) -> str:
    data = _registry_response(candidate, open_url)
    if data is None:
        return f"{candidate}: registry returned 404; no crate found by this name."

    crate = data.get("crate")
    versions = data.get("versions")
    if (
        not isinstance(crate, dict)
        or not isinstance(crate.get("id"), str)
        or _canonical_crate_name(crate["id"]) != _canonical_crate_name(candidate)
        or not isinstance(versions, list)
    ):
        raise PreflightError("Registry response had an unexpected schema or identity; publication blocked.")

    repository = crate.get("repository")
    if not isinstance(repository, str) or repository.rstrip("/").removesuffix(".git").lower() != EXPECTED_REPOSITORY.lower():
        raise PreflightError("Crate exists with a different or absent repository; publication blocked.")

    seen_versions: set[str] = set()
    candidate_exists = False
    for item in versions:
        if (
            not isinstance(item, dict)
            or not isinstance(item.get("num"), str)
            or not SEMVER.fullmatch(item["num"])
            or not isinstance(item.get("yanked"), bool)
        ):
            raise PreflightError("Registry response had an unexpected version schema; publication blocked.")
        published_version = item["num"]
        if published_version in seen_versions:
            raise PreflightError("Registry response contained duplicate versions; publication blocked.")
        seen_versions.add(published_version)
        candidate_exists |= published_version == version

    if candidate_exists:
        raise PreflightError(f"Version {version} already exists (including yanked versions); publication blocked.")
    return f"{candidate}: existing crate points to this repository. Verify ownership separately."


def preflight(name: str, version: str, open_url: Callable[..., Any] = urllib.request.urlopen) -> list[str]:
    if name != "laravel-auditor":
        raise PreflightError("Review crate identity before changing it.")
    messages = [check_candidate(candidate, version, open_url) for candidate in dict.fromkeys((name, name.replace("-", "_")))]
    messages.append("Lookup is not a reservation or proof of ownership. No publication was attempted.")
    return messages


def main() -> int:
    try:
        with Path("packages/rust/Cargo.toml").open("rb") as manifest:
            package = tomllib.load(manifest)["package"]
        if package.get("publish") != ["crates-io"]:
            raise PreflightError("Unexpected publish registry.")
        for message in preflight(package["name"], package["version"]):
            print(message)
    except (OSError, KeyError, tomllib.TOMLDecodeError, PreflightError) as error:
        print(str(error), file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
