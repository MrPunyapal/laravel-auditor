# Conformance fixtures

cases.json is an array of self-contained synthetic cases: unique id, why, origin, section, complete before/after observations and expected result for that section. Invalid means reject either input before comparison. All other sections are explicit (usually not_requested). See [semantics](../contracts/README.md). Native implementations must read these fixtures directly with their own runtime; do not invoke the oracle in deployed packages.

Repository maintenance: install the development-only Python dependency with `python -m pip install jsonschema==4.26.0`, then run `python conformance/check.py`. The oracle checks Draft 2020-12 schema validity, semantic validity and expected outputs. It is not shipped or imported by any package. It is not a privacy sanitizer: producers enforce privacy and native readers reject duplicate JSON object keys. Native acceptance also needs actual framework collection and privacy redaction tests, not just synthetic cases.
