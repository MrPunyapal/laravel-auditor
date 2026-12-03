use std::collections::{BTreeMap, BTreeSet};
use std::path::{Path, PathBuf};
use std::process::Command;

use serde::Deserialize;
use serde_json::{Value, json};
use sha2::{Digest, Sha256};
use url::Url;

use super::{failed, observed, safe_identifier};

pub(super) const SCOPE: &str = "cargo.locked.workspace.manifest-dir.default";

#[derive(Deserialize)]
struct Metadata {
    packages: Vec<Package>,
    workspace_members: BTreeSet<String>,
    workspace_root: PathBuf,
    resolve: Resolve,
}

#[derive(Deserialize)]
struct Package {
    id: String,
    name: String,
    version: String,
    source: Option<String>,
    manifest_path: PathBuf,
    dependencies: Vec<Declaration>,
    targets: Vec<Target>,
}

#[derive(Deserialize)]
struct Declaration {
    name: String,
    rename: Option<String>,
    kind: Option<String>,
    target: Option<String>,
    source: Option<String>,
    optional: bool,
}

#[derive(Deserialize)]
struct Target {
    name: String,
    kind: Vec<String>,
}

#[derive(Deserialize)]
struct Resolve {
    nodes: Vec<Node>,
}

#[derive(Deserialize)]
struct Node {
    id: String,
    deps: Vec<Edge>,
    features: BTreeSet<String>,
}

#[derive(Deserialize)]
struct Edge {
    name: String,
    pkg: String,
    dep_kinds: Vec<DepKind>,
}

#[derive(Deserialize)]
struct DepKind {
    kind: Option<String>,
    target: Option<String>,
}

fn digest(value: &str) -> String {
    format!("sha256:{:x}", Sha256::digest(value))
}

fn source(package: &Package, root: &Path) -> Option<(&'static str, Option<String>)> {
    let Some(source) = package.source.as_deref() else {
        let relative = package.manifest_path.strip_prefix(root).ok()?;
        let path = relative
            .iter()
            .map(|part| part.to_str())
            .collect::<Option<Vec<_>>>()?;
        return Some(("local", Some(digest(&path.join("/")))));
    };
    let (kind, raw_url) = source.split_once('+')?;
    let mut url = Url::parse(raw_url).ok()?;
    if !matches!(url.scheme(), "http" | "https" | "ssh" | "git") || !url.has_host() {
        return None;
    }
    let revision = url.fragment().map(str::to_owned);
    url.set_fragment(None);
    url.set_query(None);
    url.set_username("").ok()?;
    url.set_password(None).ok()?;
    match kind {
        "registry" | "sparse"
            if matches!(
                url.as_str(),
                "https://github.com/rust-lang/crates.io-index" | "https://index.crates.io/"
            ) =>
        {
            Some(("registry", None))
        }
        "registry" | "sparse" => Some(("registry", Some(digest(url.as_str())))),
        "git" => {
            let revision = revision?;
            if !matches!(revision.len(), 40 | 64)
                || !revision.bytes().all(|byte| byte.is_ascii_hexdigit())
            {
                return None;
            }
            Some((
                "git",
                Some(digest(&format!("{url}#{}", revision.to_ascii_lowercase()))),
            ))
        }
        _ => None,
    }
}

pub(super) fn capture(manifest: &Path, target: Option<&str>) -> Value {
    let scope = match target {
        Some(target) => format!("{SCOPE}.target.{target}"),
        None => format!("{SCOPE}.all-targets"),
    };
    let Ok(manifest) = manifest.canonicalize() else {
        return failed(&scope);
    };
    let Some(directory) = manifest.parent() else {
        return failed(&scope);
    };
    let mut cargo = Command::new("cargo");
    cargo.current_dir(directory);
    cargo
        .args([
            "metadata",
            "--format-version",
            "1",
            "--frozen",
            "--manifest-path",
        ])
        .arg(manifest);
    if let Some(target) = target {
        cargo.args(["--filter-platform", target]);
    }
    let metadata = cargo
        .output()
        .ok()
        .filter(|output| output.status.success())
        .and_then(|output| serde_json::from_slice::<Metadata>(&output.stdout).ok());
    metadata.map_or_else(|| failed(&scope), |metadata| project(&scope, metadata))
}

fn project(scope: &str, metadata: Metadata) -> Value {
    let packages: BTreeMap<_, _> = metadata
        .packages
        .iter()
        .map(|package| (package.id.as_str(), package))
        .collect();
    let mut incoming = BTreeMap::<&str, (bool, BTreeSet<&str>)>::new();
    let nodes: BTreeMap<_, _> = metadata
        .resolve
        .nodes
        .iter()
        .map(|node| (node.id.as_str(), node))
        .collect();
    let mut incomplete = false;
    for node in nodes.values() {
        let Some(parent) = packages.get(node.id.as_str()) else {
            incomplete = true;
            continue;
        };
        let workspace = metadata.workspace_members.contains(&node.id);
        for edge in &node.deps {
            let Some(child) = packages.get(edge.pkg.as_str()) else {
                incomplete = true;
                continue;
            };
            let entry = incoming.entry(&edge.pkg).or_default();
            entry.0 |= workspace;
            for kind in &edge.dep_kinds {
                entry.1.insert(match kind.kind.as_deref() {
                    None => "runtime",
                    Some("dev") => "development",
                    Some("build") => "build",
                    _ => "unknown",
                });
                let mut declarations = parent.dependencies.iter().filter(|decl| {
                    decl.name == child.name
                        && decl.kind == kind.kind
                        && decl.target == kind.target
                        && matches_edge_name(decl, child, &edge.name)
                });
                match declarations.next() {
                    Some(decl) if declarations.next().is_none() => {
                        if decl.optional {
                            entry.1.insert("optional");
                        }
                        // Metadata preserves logical registry/Git IDs even when
                        // Cargo obtains the package from a configured substitute.
                        incomplete |= decl.source.is_some() || child.source.is_some();
                    }
                    _ => incomplete = true,
                }
            }
        }
    }
    let mut reason = incomplete.then_some("incomplete_metadata");
    let mut records = BTreeMap::new();
    let mut duplicates = BTreeSet::new();
    for package in &metadata.packages {
        let Some(node) = nodes.get(package.id.as_str()) else {
            continue;
        };
        let Some((direct, scopes)) = incoming.get(package.id.as_str()) else {
            continue;
        };
        let (kind, alias) = source(package, &metadata.workspace_root).unwrap_or_else(|| {
            reason.get_or_insert("incomplete_metadata");
            ("unknown", None)
        });
        if !safe_identifier(&package.name) || !safe_version(&package.version) {
            reason = Some("redacted");
            continue;
        }
        if scopes.is_empty() || scopes.contains("unknown") {
            reason.get_or_insert("incomplete_metadata");
        }
        let features = node
            .features
            .iter()
            .all(|feature| safe_identifier(feature))
            .then_some(&node.features);
        if features.is_none() {
            reason = Some("redacted");
        }
        let key = (&package.name, &package.version, kind, alias.clone());
        if records.insert(key.clone(), json!({
            "ecosystem": "cargo", "package": package.name, "version": package.version,
            "source": {"kind": kind, "alias": alias}, "scopes": (!scopes.is_empty()).then_some(scopes),
            "direct": direct, "features": features, "workspace": metadata.workspace_members.contains(&package.id),
            "replacement": null,
        })).is_some() {
            duplicates.insert(key);
        }
    }
    if !duplicates.is_empty() {
        reason = Some("ambiguous_identity");
        for key in duplicates {
            records.remove(&key);
        }
    }
    observed(scope, reason, records.into_values().collect())
}

fn matches_edge_name(decl: &Declaration, child: &Package, edge_name: &str) -> bool {
    if let Some(rename) = &decl.rename {
        return rename.replace('-', "_") == edge_name;
    }
    child.targets.iter().any(|target| {
        target
            .kind
            .iter()
            .any(|kind| matches!(kind.as_str(), "lib" | "rlib" | "dylib" | "proc-macro"))
            && target.name.replace('-', "_") == edge_name
    })
}

fn safe_version(version: &str) -> bool {
    !version.is_empty()
        && version.len() <= 128
        && version
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || matches!(byte, b'.' | b'-' | b'+'))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn git_identity_depends_on_repository_and_revision_without_credentials() {
        let alias = |source_uri: &str| {
            let package = Package {
                id: String::new(),
                name: "fixture".into(),
                version: "1.0.0".into(),
                source: Some(source_uri.into()),
                manifest_path: PathBuf::new(),
                dependencies: Vec::new(),
                targets: Vec::new(),
            };
            source(&package, Path::new("."))
        };
        let original = alias(
            "git+https://user:canary@example.test/project?branch=main#aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa",
        );
        assert_eq!(
            original,
            alias(
                "git+https://example.test/project?tag=release#aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa"
            )
        );
        assert_ne!(
            original,
            alias("git+https://example.test/project#bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb")
        );
        assert_ne!(
            original,
            alias("git+https://example.test/other#aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa")
        );
        assert!(alias("git+https://example.test/project?branch=main").is_none());
        assert!(
            alias("git+file:///path/to/repo#aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa").is_none()
        );
    }
}
