use std::collections::BTreeSet;
use std::fs;
use std::path::Path;

use laravel_auditor::{Observation, Section, parse_portable_json};
use serde_json::{Value, json};

#[test]
fn every_shared_comparison_case() {
    let path = Path::new(env!("CARGO_MANIFEST_DIR")).join("../../conformance/cases.json");
    let cases: Value = serde_json::from_str(&fs::read_to_string(path).unwrap()).unwrap();
    let mut ids = BTreeSet::new();
    for case in cases.as_array().unwrap() {
        let id = case["id"].as_str().unwrap();
        assert!(ids.insert(id), "duplicate fixture {id}");
        let section = Section::ALL
            .into_iter()
            .find(|section| Some(section.as_str()) == case["section"].as_str())
            .unwrap();
        let before = Observation::from_json(&case["before"].to_string());
        let after = Observation::from_json(&case["after"].to_string());
        let actual = match (before, after) {
            (Ok(before), Ok(after)) => {
                let result = before.compare(&after, section).unwrap();
                let normalized = before.to_json().unwrap();
                let roundtrip = Observation::from_json(&normalized).unwrap();
                assert_eq!(normalized, roundtrip.to_json().unwrap(), "{id}");
                assert_eq!(result, roundtrip.compare(&after, section).unwrap(), "{id}");
                serde_json::to_value(result).unwrap()
            }
            _ => json!({"status":"invalid"}),
        };
        assert_eq!(case["expected"], actual, "{id}");
    }
    assert!(!ids.is_empty(), "empty conformance corpus");
}

#[test]
fn every_shared_raw_input_case() {
    let path = Path::new(env!("CARGO_MANIFEST_DIR")).join("../../conformance/invalid-json.json");
    let cases: Value = serde_json::from_str(&fs::read_to_string(path).unwrap()).unwrap();
    let mut ids = BTreeSet::new();
    for case in cases.as_array().unwrap() {
        let id = case["id"].as_str().unwrap();
        assert!(ids.insert(id), "duplicate raw fixture {id}");
        let input = case["input"].as_str().unwrap();
        let actual = if parse_portable_json(input).is_err() {
            "invalid"
        } else {
            "valid"
        };
        assert_eq!(case["expected"], actual, "{id}");
    }
    assert!(!ids.is_empty(), "empty raw conformance corpus");
}
