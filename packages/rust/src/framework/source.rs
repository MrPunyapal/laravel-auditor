use std::io::{self, Read};
use std::path::Path;

use cap_std::{ambient_authority, fs::Dir};
use serde_json::{Value, json};
use syn::{
    Attribute, Expr, ExprCall, ExprMethodCall, ImplItem, ItemImpl, Meta, Token,
    punctuated::Punctuated, visit::Visit,
};

use super::safe_identifier;

pub(super) const AUTH_SCOPE: &str = "rust.syntax.src";
pub(super) const MIGRATIONS_SCOPE: &str = "rust.syntax.database.migrations";

#[derive(Default)]
pub(super) struct Evidence {
    pub records: Vec<Value>,
    pub incomplete: bool,
}

pub(super) fn authorization(root: &Path) -> io::Result<Evidence> {
    scan(root, "src", |file, path, evidence| {
        let mut visitor = Authorization {
            path,
            sequence: 0,
            evidence,
        };
        visitor.visit_file(file);
    })
}

pub(super) fn migrations(root: &Path) -> io::Result<Evidence> {
    scan(root, "database/migrations", |file, path, evidence| {
        if file.items.iter().any(is_migration) {
            evidence
                .records
                .push(json!({"kind": "source_declaration", "reference": path}));
        }
    })
}

fn is_migration(item: &syn::Item) -> bool {
    match item {
        syn::Item::Fn(item) => {
            item.sig.ident == "migrate"
                && item.sig.asyncness.is_some()
                && matches!(item.vis, syn::Visibility::Public(_))
        }
        syn::Item::Macro(item) => {
            item.mac
                .path
                .segments
                .last()
                .is_some_and(|segment| segment.ident == "tables")
                && item
                    .mac
                    .path
                    .segments
                    .first()
                    .is_some_and(|segment| segment.ident == "laravel")
        }
        _ => false,
    }
}

pub(super) fn migration_risk(root: &Path) -> io::Result<Value> {
    let mut evidence = scan(root, "database/migrations", |file, path, evidence| {
        let mut visitor = MigrationRisk {
            path,
            sequence: 0,
            evidence,
        };
        for item in &file.items {
            if let syn::Item::Fn(function) = item
                && function.sig.ident == "migrate"
            {
                visitor.visit_block(&function.block);
            }
        }
    })?;
    evidence
        .records
        .sort_by(|a, b| a["reference"].as_str().cmp(&b["reference"].as_str()));
    Ok(
        json!({"scope": MIGRATIONS_SCOPE, "status": if evidence.incomplete { "partial" } else { "observed" },
        "signals": evidence.records}),
    )
}

struct MigrationRisk<'a> {
    path: &'a str,
    sequence: usize,
    evidence: &'a mut Evidence,
}

impl<'ast> Visit<'ast> for MigrationRisk<'_> {
    fn visit_expr_method_call(&mut self, call: &'ast ExprMethodCall) {
        let signal = match call.method.to_string().as_str() {
            "drop" | "drop_if_exists" | "drop_column" | "drop_columns" | "truncate" => {
                Some("destructive_operation_candidate")
            }
            "change" | "rename" | "rename_column" => Some("structural_change_candidate"),
            "query" | "statement" | "unprepared" => Some("sql_review_candidate"),
            _ => None,
        };
        if let Some(signal) = signal {
            self.sequence += 1;
            self.evidence.records.push(
                json!({"kind": signal, "reference": format!("{}#{}", self.path, self.sequence)}),
            );
        }
        syn::visit::visit_expr_method_call(self, call);
    }
}

fn scan(
    root: &Path,
    directory: &str,
    visit: impl Fn(&syn::File, &str, &mut Evidence),
) -> io::Result<Evidence> {
    let mut evidence = Evidence::default();
    let mut current = Dir::open_ambient_dir(root, ambient_authority())?;
    for component in directory.split('/') {
        match current.symlink_metadata(component) {
            Ok(metadata) if metadata.file_type().is_dir() => {
                current = current.open_dir(component)?
            }
            Err(error) if error.kind() == io::ErrorKind::NotFound => return Ok(evidence),
            _ => {
                evidence.incomplete = true;
                return Ok(evidence);
            }
        }
    }
    let mut directories = vec![(current, directory.to_owned())];
    while let Some((directory, prefix)) = directories.pop() {
        for entry in directory.entries()? {
            let entry = entry?;
            let kind = entry.file_type()?;
            if kind.is_symlink() {
                evidence.incomplete = true;
                continue;
            }
            let filename = entry.file_name();
            let Some(name) = filename.to_str() else {
                evidence.incomplete = true;
                continue;
            };
            if kind.is_dir() && safe_identifier(name) {
                directories.push((entry.open_dir()?, format!("{prefix}/{name}")));
            } else if kind.is_dir() {
                evidence.incomplete = true;
            } else if kind.is_file()
                && let Some(stem) = name.strip_suffix(".rs")
            {
                if !safe_identifier(stem) {
                    evidence.incomplete = true;
                    continue;
                }
                const MAX_FILE: u64 = 1024 * 1024;
                let mut input = String::new();
                let result = entry.open()?.take(MAX_FILE + 1).read_to_string(&mut input);
                if result.is_ok_and(|size| size as u64 <= MAX_FILE)
                    && let Ok(file) = syn::parse_file(&input)
                {
                    visit(&file, &format!("{prefix}/{name}"), &mut evidence);
                } else {
                    evidence.incomplete = true;
                }
            }
        }
    }
    Ok(evidence)
}

struct Authorization<'a> {
    path: &'a str,
    sequence: usize,
    evidence: &'a mut Evidence,
}

impl Authorization<'_> {
    fn record(&mut self, kind: &str) {
        self.sequence += 1;
        self.evidence
            .records
            .push(json!({"kind": kind, "reference": format!("{}#{}", self.path, self.sequence)}));
    }
}

impl<'ast> Visit<'ast> for Authorization<'_> {
    fn visit_attribute(&mut self, attribute: &'ast Attribute) {
        if attribute
            .path()
            .segments
            .last()
            .is_some_and(|segment| segment.ident == "validate")
            && let Ok(parts) =
                attribute.parse_args_with(Punctuated::<Meta, Token![,]>::parse_terminated)
        {
            for part in parts {
                if part.path().is_ident("authorize") {
                    self.record("call_site");
                }
            }
        }
        syn::visit::visit_attribute(self, attribute);
    }
    fn visit_item_impl(&mut self, item: &'ast ItemImpl) {
        if item.trait_.as_ref().is_some_and(|(_, path, _)| {
            path.segments
                .last()
                .is_some_and(|segment| segment.ident == "Ability")
        }) {
            self.record("ability_declaration");
        } else if item.attrs.iter().any(|attribute| {
            attribute
                .path()
                .segments
                .last()
                .is_some_and(|segment| segment.ident == "policy")
        }) {
            self.record("policy_declaration");
            for method in &item.items {
                if matches!(method, ImplItem::Fn(method) if matches!(method.vis, syn::Visibility::Public(_)))
                {
                    self.record("ability_declaration");
                }
            }
        }
        syn::visit::visit_item_impl(self, item);
    }

    fn visit_expr_method_call(&mut self, call: &'ast ExprMethodCall) {
        if matches!(
            call.method.to_string().as_str(),
            "authorize" | "can" | "cannot"
        ) && !call.args.is_empty()
        {
            self.record("call_site");
        }
        syn::visit::visit_expr_method_call(self, call);
    }

    fn visit_expr_call(&mut self, call: &'ast ExprCall) {
        if matches!(&*call.func, Expr::Path(path) if path.path.segments.last().is_some_and(|segment| segment.ident == "authorize"))
        {
            self.record("call_site");
        }
        syn::visit::visit_expr_call(self, call);
    }
}
