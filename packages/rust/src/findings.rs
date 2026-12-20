//! Shared finding and report formats for evidence produced by an auditor or agent.
use std::collections::BTreeMap;
use std::sync::OnceLock;

use serde_json::{Value, json};

use crate::{Error, strict_json};

const FINDING: &str = include_str!("../resources/schema/finding.schema.json");
const BASELINE: &str = include_str!("../resources/schema/findings-baseline.schema.json");
const REPORT: &str = include_str!("../resources/schema/report.schema.json");
const CHANGE_REVIEW: &str = include_str!("../resources/schema/change-review.schema.json");
const RUST_CHANGE_REVIEW: &str = include_str!("../resources/schema/rust-change-review.schema.json");
const FINDING_URI: &str =
    "https://github.com/mrpunyapal/laravel-auditor/schema/finding.schema.json";
const SEVERITIES: [&str; 5] = ["info", "low", "medium", "high", "critical"];

#[derive(Clone, Copy, Debug)]
pub enum Artifact {
    Finding,
    Report,
    Baseline,
    ChangeReview,
    RustChangeReview,
}

impl Artifact {
    /// Read an artifact against its embedded schema without fetching remote references.
    pub fn read(self, input: &str) -> Result<Value, Error> {
        let value = strict_json::parse_with_numbers(input, matches!(self, Self::Baseline))?;
        self.validate(&value)?;
        Ok(value)
    }

    fn validate(self, value: &Value) -> Result<(), Error> {
        static VALIDATORS: [OnceLock<Result<jsonschema::Validator, Error>>; 5] =
            [const { OnceLock::new() }; 5];
        let source = match self {
            Self::Finding => FINDING,
            Self::Report => REPORT,
            Self::Baseline => BASELINE,
            Self::ChangeReview => CHANGE_REVIEW,
            Self::RustChangeReview => RUST_CHANGE_REVIEW,
        };
        let validator = VALIDATORS[self as usize]
            .get_or_init(|| {
                let schema = serde_json::from_str::<Value>(source).map_err(|_| Error::Contract)?;
                let finding =
                    serde_json::from_str::<Value>(FINDING).map_err(|_| Error::Contract)?;
                let registry = jsonschema::Registry::new()
                    .add(FINDING_URI, &finding)
                    .map_err(|_| Error::Contract)?
                    .prepare()
                    .map_err(|_| Error::Contract)?;
                jsonschema::options()
                    .with_registry(&registry)
                    .build(&schema)
                    .map_err(|_| Error::Contract)
            })
            .as_ref()
            .map_err(|error| *error)?;
        if validator.is_valid(value) {
            Ok(())
        } else {
            Err(Error::Schema)
        }
    }
}

/// A validated collection with unique, nonblank IDs, ordered by ID.
#[derive(Debug)]
pub struct Findings(BTreeMap<String, Value>);

impl Findings {
    /// Accept a bare array or an object with a findings array.
    pub fn read(input: &str) -> Result<Self, Error> {
        let document = strict_json::parse_with_numbers(input, false)?;
        let list = document
            .as_array()
            .or_else(|| document["findings"].as_array())
            .ok_or(Error::Schema)?;
        for finding in list {
            Artifact::Finding.validate(finding)?;
        }
        Ok(Self(index(list)?))
    }

    pub fn baseline(&self, with_status: bool) -> Value {
        let findings: Vec<_> = self
            .0
            .values()
            .map(|finding| summary(finding, with_status))
            .collect();
        json!({"format": "laravel-auditor.findings-baseline", "version": if with_status { 2 } else { 1 }, "findings": findings})
    }

    /// Build a compatible JSON report. Domains are supplied by the actual audit scope.
    pub fn report(&self, domains_run: &[String], baseline: Option<&Baseline>) -> Value {
        let mut findings: Vec<_> = self.0.values().collect();
        findings.sort_by_key(|finding| std::cmp::Reverse(severity(&finding["severity"])));
        let mut counts_by_severity: BTreeMap<&str, usize> =
            SEVERITIES.into_iter().map(|name| (name, 0)).collect();
        let mut counts_by_domain = BTreeMap::new();
        for finding in &findings {
            if let Some(count) =
                counts_by_severity.get_mut(finding["severity"].as_str().unwrap_or_default())
            {
                *count += 1;
            }
            *counts_by_domain
                .entry(finding["domain"].as_str().unwrap_or_default())
                .or_insert(0) += 1;
        }
        let key_risks: Vec<_> = findings
            .iter()
            .copied()
            .filter(|f| severity(&f["severity"]) >= 3)
            .collect();
        let mut report = json!({"meta": {"producer": "laravel-auditor-rust"}, "project": {}, "domains_run": domains_run,
            "summary": {"total_findings": findings.len(), "counts_by_severity": counts_by_severity, "counts_by_domain": counts_by_domain},
            "key_risks": key_risks, "findings": findings});
        if let Some(baseline) = baseline {
            report["baseline"] = baseline.compare(self);
        }
        report.sort_all_objects();
        report
    }

    /// Return validated findings in deterministic ID order.
    #[cfg(feature = "framework")]
    pub(crate) fn values(&self) -> Vec<Value> {
        self.0.values().cloned().collect()
    }
}

/// A findings baseline compatible with shared versions 1 and 2.
#[derive(Debug)]
pub struct Baseline {
    findings: BTreeMap<String, Value>,
    with_status: bool,
}

impl Baseline {
    pub fn read(input: &str) -> Result<Self, Error> {
        let document = Artifact::Baseline.read(input)?;
        Ok(Self {
            findings: index(document["findings"].as_array().ok_or(Error::Schema)?)?,
            with_status: document["version"] == 2,
        })
    }

    /// Compare by stable ID. An absent ID means it was absent from this input.
    pub fn compare(&self, findings: &Findings) -> Value {
        let mut new = Vec::new();
        let mut new_states = Vec::new();
        let mut persistent = Vec::new();
        let mut states = Vec::new();
        let mut regressions = Vec::new();
        for (id, finding) in &findings.0 {
            let Some(previous) = self.findings.get(id) else {
                new.push(summary(finding, false));
                new_states.push(json!({"id": id, "state": "new"}));
                continue;
            };
            let current = summary(finding, self.with_status);
            let previous_status = previous["status"].as_str();
            let current_status = status(finding);
            let increased = severity(&current["severity"]) > severity(&previous["severity"]);
            let reopened =
                previous_status.is_some_and(|status| status != "open") && current_status == "open";
            if increased || reopened {
                regressions.push(json!({"id": id, "previous_severity": previous["severity"], "current_severity": current["severity"],
                    "previous_status": previous_status, "current_status": current_status, "severity_increased": increased, "reopened": reopened}));
            }
            states.push(json!({"id": id, "state": if *previous == current { "unchanged" } else { "updated" }}));
            persistent.push(summary(finding, false));
        }
        new_states.append(&mut states);
        let absent: Vec<_> = self
            .findings
            .iter()
            .filter(|(id, _)| !findings.0.contains_key(*id))
            .map(|(_, entry)| entry)
            .collect();
        json!({"summary": {"new": new.len(), "persistent": persistent.len(), "absent": absent.len()},
            "new": new, "persistent": persistent, "absent": absent, "status_history_available": self.with_status,
            "regressions": regressions, "states": new_states,
            "notes": ["An absent ID means it was absent from the current findings file.", "Use findings produced with the same audit scope."]})
    }

    #[cfg(feature = "framework")]
    pub(crate) fn has_status_history(&self) -> bool {
        self.with_status
    }
}

fn index(list: &[Value]) -> Result<BTreeMap<String, Value>, Error> {
    let mut indexed = BTreeMap::new();
    for finding in list {
        let id = finding["id"]
            .as_str()
            .filter(|id| !id.trim().is_empty())
            .ok_or(Error::Schema)?;
        if indexed.insert(id.to_owned(), finding.clone()).is_some() {
            return Err(Error::AmbiguousIdentity);
        }
    }
    Ok(indexed)
}

fn severity(value: &Value) -> usize {
    SEVERITIES
        .iter()
        .position(|name| value == *name)
        .unwrap_or(0)
}

fn status(finding: &Value) -> &str {
    finding["status"].as_str().unwrap_or("open")
}

fn summary(finding: &Value, with_status: bool) -> Value {
    let mut value = json!({"id": finding["id"], "rule_id": finding["rule_id"].as_str().unwrap_or_default(),
        "title": finding["title"], "domain": finding["domain"], "severity": finding["severity"]});
    if with_status {
        value["status"] = json!(status(finding));
    }
    value
}

#[cfg(test)]
mod tests {
    use super::*;

    const CONFORMANCE: &str = include_str!("../tests/fixtures/findings-v1.json");

    fn fixture(id: &str, severity: &str, status: &str) -> Value {
        json!({"id": id, "title": "Fixture", "domain": "database", "severity": severity,
            "status": status, "confidence": "high", "summary": "evidence-canary", "why_it_matters": "fixture",
            "metadata": {"measurement": 1.5}})
    }

    #[test]
    fn shared_reports_and_baselines_preserve_lifecycle_evidence() {
        let historical = Findings::read(
            &json!([
                fixture("same", "low", "fixed"),
                fixture("absent", "low", "open")
            ])
            .to_string(),
        )
        .unwrap();
        let current = Findings::read(
            &json!([
                fixture("same", "high", "open"),
                fixture("new", "low", "open")
            ])
            .to_string(),
        )
        .unwrap();
        for with_status in [false, true] {
            let baseline = historical.baseline(with_status).to_string();
            assert!(!baseline.contains("evidence-canary"));
            let baseline = Baseline::read(&baseline).unwrap();
            let report = current.report(&["database".to_owned()], Some(&baseline));
            let report = Artifact::Report.read(&report.to_string()).unwrap();
            assert_eq!(
                report["baseline"]["summary"],
                json!({"new": 1, "persistent": 1, "absent": 1})
            );
            let regression = &report["baseline"]["regressions"][0];
            assert_eq!(regression["severity_increased"], true);
            assert_eq!(regression["reopened"], with_status);
            assert_eq!(
                regression["previous_status"],
                if with_status {
                    json!("fixed")
                } else {
                    Value::Null
                }
            );
        }
    }

    #[test]
    fn invalid_identity_and_duplicate_json_members_are_rejected() {
        let finding = fixture("same", "low", "open");
        assert_eq!(
            Findings::read(&json!([finding, finding]).to_string()).unwrap_err(),
            Error::AmbiguousIdentity
        );
        assert_eq!(
            Findings::read(r#"{"findings":[],"findings":[]}"#).unwrap_err(),
            Error::Json
        );
        assert_eq!(
            Baseline::read(
                r#"{"format":"laravel-auditor.findings-baseline","version":1.0,"findings":[]}"#
            )
            .unwrap_err(),
            Error::Json
        );
    }

    #[test]
    fn native_rust_change_review_schema_is_independent_and_strict() {
        let review = json!({
            "format": "laravel-auditor-rust-change-review",
            "version": 1,
            "scope": "explicit_saved_observations",
            "comparison": {
                "routes": {"status": "not_requested"},
                "route_order": {"status": "incomplete"},
                "schema": {"status": "incomparable"},
                "dependencies": {"status": "not_requested"},
                "authorization": {"status": "not_requested"},
                "migrations": {"status": "incomplete"}
            },
            "findings_count": null,
            "findings": null,
            "baseline": null,
            "migration_risk": null,
            "limitations": ["Explicit input only"]
        });
        assert!(Artifact::RustChangeReview.read(&review.to_string()).is_ok());

        let mut with_git = review.clone();
        with_git["git_provenance"] = json!({
            "status": "incomplete", "base": null, "head": "0123456789012345678901234567890123456789",
            "checkout": null, "worktree": "unknown", "checkout_mode": "unknown", "shallow": true,
            "reasons": ["base_unresolved", "checkout_unresolved", "checkout_mode_unknown", "worktree_unknown", "shallow_history"], "evidence_authenticated": false
        });
        assert!(
            Artifact::RustChangeReview
                .read(&with_git.to_string())
                .is_ok()
        );
        with_git["git_provenance"]["evidence_authenticated"] = json!(true);
        assert_eq!(
            Artifact::RustChangeReview
                .read(&with_git.to_string())
                .unwrap_err(),
            Error::Schema
        );
        with_git["git_provenance"]["evidence_authenticated"] = json!(false);
        with_git["git_provenance"]["base"] = json!("private/path");
        assert_eq!(
            Artifact::RustChangeReview
                .read(&with_git.to_string())
                .unwrap_err(),
            Error::Schema
        );

        let mut invalid = review;
        invalid["format"] = json!("laravel-auditor-change-review");
        assert_eq!(
            Artifact::RustChangeReview
                .read(&invalid.to_string())
                .unwrap_err(),
            Error::Schema
        );
    }

    #[test]
    fn shared_findings_fixture_matches_lifecycle_and_compatibility_expectations() {
        let fixture: Value = serde_json::from_str(CONFORMANCE).unwrap();
        let current = Findings::read(&fixture["lifecycle"]["current"].to_string()).unwrap();
        let expected = &fixture["lifecycle"]["expected"];

        for (version, history_available) in [("v1", false), ("v2", true)] {
            let baseline =
                Baseline::read(&fixture["lifecycle"][format!("baseline_{version}")].to_string())
                    .unwrap();
            let comparison = baseline.compare(&current);
            assert_eq!(comparison["summary"], expected["summary"]);
            assert_eq!(comparison["status_history_available"], history_available);

            for (field, expected_field) in [
                ("new", "new_ids"),
                ("persistent", "persistent_ids"),
                ("absent", "absent_ids"),
            ] {
                let actual_ids: Vec<_> = comparison[field]
                    .as_array()
                    .unwrap()
                    .iter()
                    .map(|finding| finding["id"].as_str().unwrap())
                    .collect();
                let expected_ids: Vec<_> = expected[expected_field]
                    .as_array()
                    .unwrap()
                    .iter()
                    .map(|id| id.as_str().unwrap())
                    .collect();
                assert_eq!(actual_ids, expected_ids);
            }

            let regression_ids: Vec<_> = comparison["regressions"]
                .as_array()
                .unwrap()
                .iter()
                .map(|regression| regression["id"].as_str().unwrap())
                .collect();
            let expected_key = format!("{version}_regression_ids");
            let expected_ids: Vec<_> = expected[&expected_key]
                .as_array()
                .unwrap()
                .iter()
                .map(|id| id.as_str().unwrap())
                .collect();
            assert_eq!(regression_ids, expected_ids);

            let reopened: Vec<_> = comparison["regressions"]
                .as_array()
                .unwrap()
                .iter()
                .filter(|regression| regression["reopened"] == true)
                .map(|regression| regression["id"].as_str().unwrap())
                .collect();
            let expected_reopened: Vec<_> = expected["v2_reopened_ids"]
                .as_array()
                .unwrap()
                .iter()
                .map(|id| id.as_str().unwrap())
                .collect();
            assert_eq!(reopened.is_empty(), !history_available);
            if history_available {
                assert_eq!(reopened, expected_reopened);
            }
        }

        assert!(Findings::read(&fixture["compatibility"]["valid_report"].to_string()).is_ok());
        assert!(
            Findings::read(&fixture["compatibility"]["findings_only_wrapper"].to_string()).is_ok()
        );
        assert!(Findings::read(&fixture["compatibility"]["invalid_wrapper"].to_string()).is_err());

        for identity in ["blank", "duplicate"] {
            let input = if identity == "duplicate" {
                json!([
                    fixture["identity"][identity].clone(),
                    fixture["identity"][identity].clone()
                ])
            } else {
                json!([fixture["identity"][identity].clone()])
            };
            assert!(Findings::read(&input.to_string()).is_err());
        }

        let padded = json!([fixture["identity"]["padded"].clone()]);
        assert!(Findings::read(&padded.to_string()).is_ok());
    }
}
