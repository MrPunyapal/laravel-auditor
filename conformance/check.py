"""Repository-only conformance oracle; not a native adapter or runtime dependency."""
import json
from pathlib import Path

from jsonschema import Draft202012Validator


def reject_duplicate_keys(pairs):
    result = {}
    for key, value in pairs:
        if key in result:
            raise ValueError("duplicate JSON member")
        result[key] = value
    return result


def reject_constant(value):
    raise ValueError(f"invalid JSON constant: {value}")


def reject_float(value):
    raise ValueError(f"non-integer JSON number token: {value}")


def reject_unpaired_surrogates(value):
    if isinstance(value, str):
        if any(0xD800 <= ord(character) <= 0xDFFF for character in value):
            raise ValueError("unpaired Unicode surrogate")
    elif isinstance(value, list):
        for item in value:
            reject_unpaired_surrogates(item)
    elif isinstance(value, dict):
        for key, item in value.items():
            reject_unpaired_surrogates(key)
            reject_unpaired_surrogates(item)
    return value


def parse_json(text):
    return reject_unpaired_surrogates(json.loads(
        text, object_pairs_hook=reject_duplicate_keys, parse_constant=reject_constant,
        parse_float=reject_float
    ))


ROOT = Path(__file__).resolve().parents[1]
SCHEMA = parse_json((ROOT / "contracts/observation-v1.schema.json").read_text(encoding="utf-8"))
Draft202012Validator.check_schema(SCHEMA)
VALIDATOR = Draft202012Validator(SCHEMA)


def encoded(value):
    return json.dumps(value, ensure_ascii=False, separators=(",", ":"), sort_keys=True)


def identity(section, record):
    if section in ("routes", "route_order"):
        return [record["domain"], record["uri"], record["methods"]]
    if section == "schema":
        key = [record[k] for k in ("kind", "connection", "driver", "schema", "table")]
        return key if record["kind"] == "table" else key + [record["name"]]
    if section == "dependencies":
        return [record[k] for k in ("ecosystem", "package", "version")] + [
            record["source"]["kind"], record["source"]["alias"]
        ]
    return [record["kind"], record["reference"]]


def records(section, payload):
    result = {}
    for raw in payload["records"]:
        record = dict(raw)
        for field in ("methods", "constraint_parameters", "scopes", "features"):
            if field in record and record[field] is not None:
                record[field] = sorted(record[field])
        key = encoded(identity(section, record))
        if key in result:
            raise ValueError("ambiguous identity")
        result[key] = record
    return result


def known_source(source):
    return source["kind"] != "unknown" and (
        source["kind"] == "registry" or source["alias"] is not None
    )


def validate(document):
    if not VALIDATOR.is_valid(document):
        raise ValueError("invalid observation schema")
    for section, payload in document["sections"].items():
        records(section, payload)
        for record in payload["records"]:
            if section == "schema" and record["kind"] == "foreign_key":
                if len(record["columns"]) != len(record["target_columns"]):
                    raise ValueError("foreign key arity mismatch")
            if payload["status"] != "observed":
                continue
            if section == "routes" and (
                any(record[k] is None for k in ("middleware", "fallback", "constraint_parameters"))
                or record["method_semantics"] == "unknown"
            ):
                raise ValueError("unknown route metadata")
            if section == "schema" and (
                (record["kind"] == "column" and any(record[k] is None for k in ("nullable", "generated", "hidden")))
                or (record["kind"] == "index" and any(record[k] is None for k in ("unique", "primary")))
                or (record["kind"] == "foreign_key" and any(record[k] is None for k in ("on_update", "on_delete")))
                or (record["driver"] == "pgsql" and (record["schema"] is None or
                    (record["kind"] == "foreign_key" and record["target_schema"] is None)))
            ):
                raise ValueError("unknown schema metadata")
            if section == "dependencies" and (
                record["scopes"] is None or "unknown" in record["scopes"]
                or record["direct"] is None or not known_source(record["source"])
                or (record["replacement"] is not None and not known_source(record["replacement"]["source"]))
            ):
                raise ValueError("unknown dependency metadata")
    routes, order = (document["sections"][k] for k in ("routes", "route_order"))
    if routes["status"] == order["status"] == "observed" and routes["scope"] == order["scope"]:
        if set(records("routes", routes)) != set(records("route_order", order)):
            raise ValueError("route order does not enumerate observed routes")


def compare(before, after, section):
    validate(before)
    validate(after)
    a, b = before["sections"][section], after["sections"][section]
    if a["status"] == b["status"] == "not_requested":
        return {"status": "not_requested"}
    if any(x != "observed" for x in (a["status"], b["status"])):
        return {"status": "incomplete"}
    if a["scope"] != b["scope"] or any(
        before["producer"][k] != after["producer"][k] for k in ("language", "framework")
    ):
        return {"status": "incomparable"}
    old, new = records(section, a), records(section, b)
    common = old.keys() & new.keys()
    return {
        "status": "compared",
        "added": [json.loads(k) for k in sorted(new.keys() - old.keys())],
        "removed": [json.loads(k) for k in sorted(old.keys() - new.keys())],
        "modified": [json.loads(k) for k in sorted(k for k in common if old[k] != new[k])],
        "order_changed": section == "route_order" and (
            [k for k in old if k in common] != [k for k in new if k in common]
        ),
    }


def main():
    cases = parse_json((ROOT / "conformance/cases.json").read_text(encoding="utf-8"))
    ids = set()
    for case in cases:
        assert case["id"] not in ids, case["id"]
        ids.add(case["id"])
        assert case["origin"] == "synthetic" and case["why"]
        try:
            actual = compare(case["before"], case["after"], case["section"])
        except ValueError:
            actual = {"status": "invalid"}
        assert actual == case["expected"], (case["id"], actual, case["expected"])
        if actual["status"] != "invalid":
            assert encoded(actual) == encoded(compare(case["before"], case["after"], case["section"]))
    raw_cases = parse_json((ROOT / "conformance/invalid-json.json").read_text(encoding="utf-8"))
    for case in raw_cases:
        assert case["id"] not in ids and case["origin"] == "synthetic" and case["why"]
        ids.add(case["id"])
        try:
            parse_json(case["input"])
        except ValueError:
            actual = "invalid"
        else:
            actual = "valid"
        assert actual == case["expected"], case["id"]
    print(f"Validated schema and {len(cases)} comparison cases plus {len(raw_cases)} invalid JSON cases.")


if __name__ == "__main__":
    main()
