"""Validate the optional Composer review contract, not the portable observation schema."""
import json
from pathlib import Path

from jsonschema import Draft202012Validator


root = Path(__file__).resolve().parents[1]
schema_path = root / "resources/auditor/schema/change-review.schema.json"
rust_copy = root / "packages/rust/resources/schema/change-review.schema.json"
assert schema_path.read_bytes() == rust_copy.read_bytes()
schema = json.loads(schema_path.read_text(encoding="utf-8"))
comparison = {
    "$schema": schema["$schema"],
    "$ref": "#/$defs/composerDependencyComparison",
    "$defs": schema["$defs"],
}
Draft202012Validator.check_schema(comparison)
validator = Draft202012Validator(comparison)


def report(status, before, after, **changes):
    return {
        "status": status,
        "added": [],
        "removed": [],
        "modified": [],
        "evidence": {"before": before, "after": after},
        **changes,
    }


observed = {"status": "observed"}
omitted = {"status": "not_requested"}
partial = {"status": "partial", "reason": "lockfile_freshness_unavailable"}
unavailable = {"status": "unavailable", "reason": "lockfile_missing"}
entry = {
    "name": "audit-fixture/test-tool",
    "version": "2.0.0",
    "scope": "development",
    "relationship": "direct",
}

cases = [
    ("compared", True, report("compared", observed, observed, added=[entry])),
    ("incomplete", True, report("incomplete", partial, observed)),
    ("unavailable", True, report("incomplete", observed, unavailable)),
    ("omitted", True, report("omitted", omitted, partial)),
    ("compared without evidence", False, report("compared", partial, observed)),
    ("incomplete omitted side", False, report("incomplete", partial, omitted)),
    ("incomplete changes", False, report("incomplete", partial, observed, added=[entry])),
    ("omitted without unrequested side", False, report("omitted", unavailable, observed)),
    ("reason on observed", False, report("compared", {"status": "observed", "reason": "lockfile_missing"}, observed)),
    ("missing partial reason", False, report("incomplete", {"status": "partial"}, observed)),
    ("wrong partial reason", False, report("incomplete", {"status": "partial", "reason": "lockfile_missing"}, observed)),
    ("wrong unavailable reason", False, report("incomplete", {"status": "unavailable", "reason": "manifest_lock_mismatch"}, observed)),
]
for name, accepted, fixture in cases:
    errors = list(validator.iter_errors(fixture))
    assert (not errors) == accepted, (name, [error.message for error in errors])

print(f"Validated {len(cases)} Composer dependency review schema cases.")
