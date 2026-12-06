"""Helpers for deciding whether a Go changelog change is a release candidate."""

import re

_VERSION = re.compile(r"^## \[(v0\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*))\](?:$|[ (])")


def first_version(changelog: str) -> str:
    for line in changelog.splitlines():
        if line.startswith("## "):
            match = _VERSION.match(line)
            if match is None:
                raise ValueError("First Go changelog entry must identify a stable v0 release")
            return match.group(1)
    raise ValueError("Go changelog has no release heading")


def is_release_candidate(candidate: str, base: str | None) -> bool:
    """Only a version bump needs registry-availability and duplicate-tag checks."""
    return base is None or first_version(candidate) != first_version(base)
