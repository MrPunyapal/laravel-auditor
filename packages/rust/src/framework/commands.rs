use std::collections::BTreeMap;
use std::path::{Path, PathBuf};

use laravel::Application;
use laravel::console::{Console, clap};

use serde_json::{Value, json};

use crate::findings::{Artifact, Baseline as SavedBaseline, Findings};
use crate::{Observation, Section};

use super::{
    dependencies, failed, git, not_requested, observed, routes, safe_identifier, source,
    unavailable,
};

/// Capture selected application evidence as a portable observation.
#[derive(clap::Parser)]
#[command(name = "auditor:context", visible_alias = "auditor:snapshot")]
pub(super) struct Context {
    /// Disclose route identities, handler and middleware type names.
    #[arg(long)]
    routes: bool,
    /// Manifest for locked, offline Cargo metadata collection.
    #[arg(long)]
    manifest_path: Option<PathBuf>,
    /// Filter the Cargo graph to this target triple.
    #[arg(long, requires = "manifest_path", value_parser = scope_label)]
    target: Option<String>,
    /// Application root for syntax evidence under src and database/migrations.
    #[arg(long)]
    source_root: Option<PathBuf>,
    /// Inspect this named Laravel database connection and its migration ledger.
    #[arg(long, value_parser = scope_label)]
    connection: Option<String>,
}

fn scope_label(value: &str) -> Result<String, &'static str> {
    if safe_identifier(value)
        && value.as_bytes()[0].is_ascii_alphanumeric()
        && !value.bytes().any(|byte| byte.is_ascii_uppercase())
    {
        Ok(value.to_owned())
    } else {
        Err("expected a lowercase ASCII scope label")
    }
}

#[laravel::console::command]
impl Context {
    async fn handle(self, app: &Application, console: &mut Console) -> laravel::Result<u8> {
        match self
            .capture(app)
            .await
            .and_then(|observation| observation.to_json())
        {
            Ok(json) => {
                console.line(json);
                Ok(0)
            }
            Err(error) => {
                console.error(error.to_string());
                Ok(1)
            }
        }
    }
}

impl Context {
    async fn capture(&self, app: &Application) -> Result<Observation, crate::Error> {
        let mut document = routes::route_document(app, self.routes)?;
        let sections = &mut document["sections"];
        sections["dependencies"] = match &self.manifest_path {
            Some(manifest) => dependencies::capture(manifest, self.target.as_deref()),
            None => not_requested(dependencies::SCOPE),
        };
        sections["authorization"] = match &self.source_root {
            Some(root) => match source::authorization(root) {
                Ok(evidence) => observed(
                    source::AUTH_SCOPE,
                    evidence.incomplete.then_some("incomplete_metadata"),
                    evidence.records,
                ),
                Err(_) => failed(source::AUTH_SCOPE),
            },
            None => not_requested(source::AUTH_SCOPE),
        };
        sections["migrations"] = self.capture_migrations(app, sections).await;
        Observation::from_json(&document.to_string())
    }

    async fn capture_migrations(&self, app: &Application, sections: &mut Value) -> Value {
        let mut scope = if cfg!(any(
            feature = "database-sqlite",
            feature = "database-postgres",
            feature = "database-mysql"
        )) {
            "migrations.registered"
        } else {
            source::MIGRATIONS_SCOPE
        }
        .to_owned();
        let mut records = Vec::new();
        let mut reason = None;
        let mut collected = cfg!(any(
            feature = "database-sqlite",
            feature = "database-postgres",
            feature = "database-mysql"
        ));
        #[cfg(any(
            feature = "database-sqlite",
            feature = "database-postgres",
            feature = "database-mysql"
        ))]
        {
            for name in super::database::registered(app).await {
                if safe_identifier(&name) {
                    records.push(json!({"kind": "registered", "reference": name}));
                } else {
                    reason = Some("redacted");
                }
            }
        }
        #[cfg(not(any(
            feature = "database-sqlite",
            feature = "database-postgres",
            feature = "database-mysql"
        )))]
        let _ = app;
        if let Some(root) = &self.source_root {
            if cfg!(any(
                feature = "database-sqlite",
                feature = "database-postgres",
                feature = "database-mysql"
            )) {
                scope.push_str(".syntax");
            }
            match source::migrations(root) {
                Ok(evidence) => {
                    collected = true;
                    records.extend(evidence.records);
                    if evidence.incomplete {
                        reason = Some("incomplete_metadata");
                    }
                }
                Err(_) => reason = Some("incomplete_metadata"),
            }
        }
        if let Some(alias) = &self.connection {
            scope.push_str(".ledger.");
            scope.push_str(alias);
            #[cfg(any(
                feature = "database-sqlite",
                feature = "database-postgres",
                feature = "database-mysql"
            ))]
            {
                let (schema, ledger) = super::database::capture(app, alias).await;
                sections["schema"] = schema;
                if ledger["status"] == "observed" || ledger["status"] == "partial" {
                    collected = true;
                    if let Some(entries) = ledger["records"].as_array() {
                        records.extend(entries.iter().cloned());
                    }
                }
                reason = match ledger["status"].as_str() {
                    Some("observed") => reason,
                    Some("partial") if ledger["reason"] == "ambiguous_identity" => {
                        Some("ambiguous_identity")
                    }
                    Some("partial") if ledger["reason"] == "redacted" => Some("redacted"),
                    _ => Some("incomplete_metadata"),
                };
            }
            #[cfg(not(any(
                feature = "database-sqlite",
                feature = "database-postgres",
                feature = "database-mysql"
            )))]
            {
                sections["schema"] = unavailable("schema.unavailable");
                reason = Some("incomplete_metadata");
            }
        } else {
            sections["schema"] = not_requested("schema.connection");
        }
        if collected {
            observed(&scope, reason, records)
        } else if self.source_root.is_some()
            || cfg!(any(
                feature = "database-sqlite",
                feature = "database-postgres",
                feature = "database-mysql"
            ))
        {
            failed(&scope)
        } else {
            unavailable(&scope)
        }
    }
}

/// Compare two saved portable observations without collecting new evidence.
#[derive(clap::Parser)]
#[command(name = "auditor:compare")]
pub(super) struct Compare {
    /// Path to the earlier observation.
    before: PathBuf,
    /// Path to the later observation.
    after: PathBuf,
    /// Compare one section, rather than returning a map of all six sections.
    #[arg(long, value_parser = ["routes", "route_order", "schema", "dependencies", "authorization", "migrations"])]
    section: Option<String>,
}

#[laravel::console::command]
impl Compare {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        match compare_files(&self.before, &self.after, self.section.as_deref()) {
            Ok(json) => {
                console.line(json);
                Ok(0)
            }
            Err(message) => {
                console.error(message);
                Ok(1)
            }
        }
    }
}

fn read_observation(path: &Path, label: &str) -> Result<Observation, String> {
    let input = std::fs::read_to_string(path)
        .map_err(|_| format!("could not read the {label} observation as UTF-8 JSON"))?;
    Observation::from_json(&input).map_err(|error| format!("invalid {label} observation: {error}"))
}

fn compare_files(before: &Path, after: &Path, section: Option<&str>) -> Result<String, String> {
    let before = read_observation(before, "before")?;
    let after = read_observation(after, "after")?;
    if let Some(name) = section {
        let section = Section::ALL
            .into_iter()
            .find(|section| section.as_str() == name)
            .ok_or_else(|| "unknown comparison section".to_owned())?;
        let result = before
            .compare(&after, section)
            .map_err(|error| error.to_string())?;
        return serde_json::to_string(&result)
            .map_err(|_| "could not encode comparison".to_owned());
    }
    let results = Section::ALL
        .into_iter()
        .map(|section| {
            before
                .compare(&after, section)
                .map(|result| (section.as_str(), result))
        })
        .collect::<Result<BTreeMap<_, _>, _>>()
        .map_err(|error| error.to_string())?;
    serde_json::to_string(&results).map_err(|_| "could not encode comparison".to_owned())
}

/// Review explicitly saved observations and optional findings artifacts.
#[derive(clap::Parser)]
#[command(name = "auditor:review")]
pub(super) struct Review {
    /// The earlier portable observation.
    before: PathBuf,
    /// The later portable observation.
    after: PathBuf,
    /// Optional validated findings JSON.
    #[arg(long)]
    findings: Option<PathBuf>,
    /// Optional findings baseline; requires --findings.
    #[arg(long, requires = "findings")]
    baseline: Option<PathBuf>,
    /// Optional Rust migration-risk output from auditor:migration-risk.
    #[arg(long)]
    migration_risk: Option<PathBuf>,
    /// Requested base revision in the current Git repository.
    #[arg(long, requires = "git_head")]
    git_base: Option<String>,
    /// Requested head revision in the current Git repository.
    #[arg(long, requires = "git_base")]
    git_head: Option<String>,
    /// Output format for the review.
    #[arg(long, default_value = "json", value_parser = ["json", "text"])]
    format: String,
}

#[laravel::console::command]
impl Review {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        let text_output = self.format == "text";
        match self.render() {
            Ok(value) => {
                console.line(if text_output {
                    review_text(&value)
                } else {
                    value.to_string()
                });
                Ok(0)
            }
            Err(message) => {
                console.error(message);
                Ok(1)
            }
        }
    }
}

impl Review {
    fn render(self) -> Result<Value, &'static str> {
        let before = read_observation(&self.before, "before")
            .map_err(|_| "could not read or validate before observation")?;
        let after = read_observation(&self.after, "after")
            .map_err(|_| "could not read or validate after observation")?;
        let comparison = Section::ALL
            .into_iter()
            .map(|section| {
                before
                    .compare(&after, section)
                    .and_then(|result| serde_json::to_value(result).map_err(|_| crate::Error::Json))
                    .map(|result| (section.as_str(), result))
            })
            .collect::<Result<BTreeMap<_, _>, _>>()
            .map_err(|_| "could not compare observations")?;

        let findings = self
            .findings
            .map(|path| read_findings(&path).map_err(|_| "could not read or validate findings"))
            .transpose()?;
        let baseline = self
            .baseline
            .map(|path| {
                let input = std::fs::read_to_string(path).map_err(|_| "could not read baseline")?;
                SavedBaseline::read(&input).map_err(|_| "invalid baseline document")
            })
            .transpose()?;
        let baseline_result = match (&findings, baseline) {
            (Some(findings), Some(baseline)) => {
                let compared = baseline.compare(findings);
                Some(json!({
                    "new": finding_ids(&compared["new"]),
                    "persistent": finding_ids(&compared["persistent"]),
                    "absent": finding_ids(&compared["absent"]),
                    "regressions": compared["regressions"]
                }))
            }
            _ => None,
        };
        let migration_risk = self
            .migration_risk
            .map(|path| {
                let input = std::fs::read_to_string(path)
                    .map_err(|_| "could not read migration-risk artifact")?;
                crate::parse_portable_json(&input).map_err(|_| "invalid migration-risk artifact")
            })
            .transpose()?;
        let values = findings.as_ref().map(Findings::values);
        let mut value = json!({
            "format": "laravel-auditor-rust-change-review",
            "version": 1,
            "scope": "explicit_saved_observations",
            "comparison": comparison,
            "findings_count": values.as_ref().map(Vec::len),
            "findings": values,
            "baseline": baseline_result,
            "migration_risk": migration_risk,
            "limitations": [
                "Compare observations from the same application and intended scope.",
                "Structural changes require human verification and do not prove exploitability or deployment safety.",
                "An absent baseline finding is not proof of remediation."
            ]
        });
        if let (Some(base), Some(head)) = (&self.git_base, &self.git_head) {
            value["git_provenance"] = git::collect(base, head);
        }
        Artifact::RustChangeReview
            .read(&value.to_string())
            .map_err(|_| "could not validate change-review output")?;
        Ok(value)
    }
}

fn review_text(review: &Value) -> String {
    let mut lines = vec!["Rust change review".to_owned()];
    if let Some(git) = review.get("git_provenance") {
        lines.push(format!(
            "Git provenance: {}",
            git["status"].as_str().unwrap_or("unknown")
        ));
        for field in [
            "base",
            "head",
            "checkout",
            "worktree",
            "checkout_mode",
            "shallow",
        ] {
            lines.push(format!("  {field}: {}", git[field]));
        }
        lines.push(format!("  limitations: {}", git["reasons"]));
        lines.push("Git metadata does not authenticate the supplied observations.".to_owned());
    }
    lines.push("Review data".to_owned());
    lines.push(serde_json::to_string_pretty(review).unwrap_or_else(|_| review.to_string()));
    lines.join("\n")
}

fn finding_ids(findings: &Value) -> Vec<String> {
    findings
        .as_array()
        .into_iter()
        .flatten()
        .filter_map(|finding| finding["id"].as_str().map(str::to_owned))
        .collect()
}

/// Apply a fail-closed severity policy to explicitly supplied findings.
#[derive(clap::Parser)]
#[command(name = "auditor:ci")]
pub(super) struct Ci {
    /// JSON findings array, findings wrapper, or report produced by an audit agent.
    #[arg(long)]
    findings: PathBuf,
    /// Minimum severity that fails CI.
    #[arg(long = "fail-on", default_value = "high", value_parser = ["critical", "high", "medium", "low", "info"])]
    fail_on: String,
    /// Optional same-scope findings baseline.
    #[arg(long)]
    baseline: Option<PathBuf>,
    /// Fail for new or regressed open findings; requires a v2 status-aware baseline.
    #[arg(long, requires = "baseline")]
    fail_on_regression: bool,
}

#[laravel::console::command]
impl Ci {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        let finding_scope = match (self.baseline.is_some(), self.fail_on_regression) {
            (false, _) => "open findings",
            (true, false) => "new open findings",
            (true, true) => "new or regressed open findings",
        };
        match self.evaluate() {
            Ok(blocking) if blocking.is_empty() => {
                console.line(format!(
                    "CI passed: no {finding_scope} at or above {}.",
                    self.fail_on,
                ));
                Ok(0)
            }
            Ok(blocking) => {
                console.error(format!(
                    "CI failed: {} {finding_scope} at or above {}: {}",
                    blocking.len(),
                    self.fail_on,
                    blocking.join(", ")
                ));
                Ok(1)
            }
            Err(message) => {
                console.error(message);
                Ok(1)
            }
        }
    }
}

impl Ci {
    fn evaluate(&self) -> Result<Vec<String>, &'static str> {
        let findings =
            read_findings(&self.findings).map_err(|_| "could not read or validate findings")?;
        let baseline = self
            .baseline
            .as_ref()
            .map(|path| {
                let input = std::fs::read_to_string(path).map_err(|_| "could not read baseline")?;
                SavedBaseline::read(&input).map_err(|_| "invalid baseline document")
            })
            .transpose()?;
        if self.fail_on_regression
            && !baseline
                .as_ref()
                .is_some_and(SavedBaseline::has_status_history)
        {
            return Err("--fail-on-regression requires a version 2 status-aware --baseline");
        }
        let values = findings.values();

        let candidates = match &baseline {
            Some(baseline) => {
                let comparison = baseline.compare(&findings);
                let mut ids = finding_ids(&comparison["new"])
                    .into_iter()
                    .collect::<std::collections::BTreeSet<_>>();
                if self.fail_on_regression {
                    ids.extend(
                        comparison["regressions"]
                            .as_array()
                            .into_iter()
                            .flatten()
                            .filter_map(|entry| entry["id"].as_str().map(str::to_owned)),
                    );
                }
                ids
            }
            None => values
                .iter()
                .filter_map(|finding| finding["id"].as_str().map(str::to_owned))
                .collect(),
        };
        let threshold = severity_rank(&self.fail_on).ok_or("unknown severity threshold")?;
        Ok(values
            .iter()
            .filter(|finding| {
                candidates.contains(finding["id"].as_str().unwrap_or_default())
                    && finding["status"].as_str().unwrap_or("open") == "open"
                    && finding["severity"]
                        .as_str()
                        .and_then(severity_rank)
                        .is_some_and(|rank| rank >= threshold)
            })
            .filter_map(|finding| finding["id"].as_str().map(str::to_owned))
            .collect())
    }
}

fn severity_rank(severity: &str) -> Option<usize> {
    ["info", "low", "medium", "high", "critical"]
        .iter()
        .position(|candidate| *candidate == severity)
}

/// Render a shared JSON report from explicit findings.
#[derive(clap::Parser)]
#[command(name = "auditor:report")]
pub(super) struct Report {
    #[arg(long)]
    findings: PathBuf,
    #[arg(long)]
    baseline: Option<PathBuf>,
    #[arg(long = "domain", value_parser = ["security", "performance", "architecture", "database", "testing", "conventions"])]
    domains: Vec<String>,
}

#[laravel::console::command]
impl Report {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        Ok(emit(self.render(), console))
    }
}

impl Report {
    fn render(self) -> Result<Value, &'static str> {
        let findings = read_findings(&self.findings)?;
        let baseline = self
            .baseline
            .map(|path| {
                let json =
                    std::fs::read_to_string(path).map_err(|_| "could not read baseline JSON")?;
                SavedBaseline::read(&json).map_err(|_| "invalid baseline document")
            })
            .transpose()?;
        let mut domains = self.domains;
        domains.sort();
        domains.dedup();
        Ok(findings.report(&domains, baseline.as_ref()))
    }
}

/// Export a deterministic version 1 or status-aware version 2 findings baseline.
#[derive(clap::Parser)]
#[command(name = "auditor:baseline")]
pub(super) struct Baseline {
    #[arg(long)]
    findings: PathBuf,
    #[arg(long)]
    with_status: bool,
}

#[laravel::console::command]
impl Baseline {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        Ok(emit(
            read_findings(&self.findings).map(|findings| findings.baseline(self.with_status)),
            console,
        ))
    }
}

/// List syntactic migration operations that warrant review.
#[derive(clap::Parser)]
#[command(name = "auditor:migration-risk")]
pub(super) struct MigrationRisk {
    #[arg(long, default_value = ".")]
    source_root: PathBuf,
}

#[laravel::console::command]
impl MigrationRisk {
    async fn handle(self, console: &mut Console) -> laravel::Result<u8> {
        let result = source::migration_risk(&self.source_root)
            .map_err(|_| "could not read migration source");
        Ok(emit(result, console))
    }
}

fn read_findings(path: &Path) -> Result<Findings, &'static str> {
    let json = std::fs::read_to_string(path).map_err(|_| "could not read findings JSON")?;
    Findings::read(&json).map_err(|_| "invalid findings document")
}

fn emit(result: Result<Value, &'static str>, console: &mut Console) -> u8 {
    match result {
        Ok(json) => {
            console.line(json.to_string());
            0
        }
        Err(error) => {
            console.error(error);
            1
        }
    }
}

#[cfg(test)]
mod review_tests {
    use super::*;
    use clap::Parser;

    #[test]
    fn git_options_are_paired_and_default_output_remains_json() {
        let default = Review::try_parse_from(["auditor:review", "before", "after"]).unwrap();
        assert!(default.git_base.is_none() && default.git_head.is_none());
        assert_eq!(default.format, "json");
        assert!(
            Review::try_parse_from(["auditor:review", "before", "after", "--git-base", "main"])
                .is_err()
        );
        assert!(
            Review::try_parse_from(["auditor:review", "before", "after", "--git-head", "HEAD"])
                .is_err()
        );
        let requested = Review::try_parse_from([
            "auditor:review",
            "before",
            "after",
            "--git-base",
            "main",
            "--git-head",
            "HEAD",
            "--format",
            "text",
        ])
        .unwrap();
        assert_eq!(requested.format, "text");
        let text = review_text(&json!({"git_provenance": {
            "status": "incomplete", "worktree": "unknown", "reasons": ["base_unresolved"]
        }}));
        assert!(text.contains("Git provenance: incomplete"));
        assert!(text.contains("base_unresolved"));
        assert!(text.contains("does not authenticate"));
    }
}
