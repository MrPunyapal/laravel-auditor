use std::io::{self, Read};
use std::path::Path;

use cap_std::{ambient_authority, fs::Dir};
use serde_json::{Value, json};
use syn::{
    Attribute, Expr, ExprCall, ExprMethodCall, ImplItem, ItemImpl, Macro, Meta, Token, UseRename,
    punctuated::Punctuated, visit::Visit,
};

use super::safe_identifier;

pub(super) const AUTH_SCOPE: &str = "rust.syntax.src";
pub(super) const MIGRATIONS_SCOPE: &str = "rust.syntax.database.migrations";

#[derive(Default)]
pub(super) struct Evidence {
    pub records: Vec<Value>,
    pub incomplete: bool,
    parsed_file: bool,
}

pub(super) fn authorization(root: &Path) -> io::Result<Evidence> {
    let (_, src) = source_root(root)?;
    let evidence = scan_directory(src, "src", |file, path, evidence| {
        let mut visitor = Authorization {
            path,
            sequence: 0,
            evidence,
        };
        visitor.visit_file(file);
    })?;
    require_scanned_source(&evidence)?;
    Ok(evidence)
}

pub(super) fn migrations(root: &Path) -> io::Result<Evidence> {
    scan_migrations(root, |file, path, evidence| {
        if file.items.iter().any(is_migration) {
            evidence
                .records
                .push(json!({"kind": "source_declaration", "reference": path}));
        }
        evidence.incomplete |= has_opaque_migration_macro(file);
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
            let path = &item.mac.path.segments;
            path.first()
                .is_some_and(|segment| segment.ident == "laravel")
                && (path.last().is_some_and(|segment| segment.ident == "tables")
                    || (path.len() == 3 && path[1].ident == "session" && path[2].ident == "table"))
        }
        _ => false,
    }
}

fn has_opaque_migration_macro(file: &syn::File) -> bool {
    file.items.iter().any(|item| matches!(item, syn::Item::Macro(item_macro) if item_macro.ident.is_none() && !is_migration(item)))
}

pub(super) fn migration_risk(root: &Path) -> io::Result<Value> {
    let mut evidence = scan_migrations(root, |file, path, evidence| {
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
        evidence.incomplete |= has_opaque_migration_macro(file)
            || file
                .items
                .iter()
                .any(|item| matches!(item, syn::Item::Macro(_) if is_migration(item)));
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
    fn visit_macro(&mut self, _mac: &'ast Macro) {
        self.evidence.incomplete = true;
    }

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

fn source_root(root: &Path) -> io::Result<(Dir, Dir)> {
    let root = Dir::open_ambient_dir(root, ambient_authority())?;
    if !root.symlink_metadata("Cargo.toml")?.is_file() || !root.symlink_metadata("src")?.is_dir() {
        return Err(io::ErrorKind::InvalidInput.into());
    }
    let src = root.open_dir("src")?;
    Ok((root, src))
}

fn require_scanned_source(evidence: &Evidence) -> io::Result<()> {
    if !evidence.parsed_file && !evidence.incomplete {
        return Err(io::ErrorKind::NotFound.into());
    }
    Ok(())
}

fn scan_migrations(
    root: &Path,
    visit: impl Fn(&syn::File, &str, &mut Evidence),
) -> io::Result<Evidence> {
    let (root, src) = source_root(root)?;
    let mut evidence = scan(&root, "database/migrations", visit)?;
    if !evidence.parsed_file && !evidence.incomplete {
        let source = scan_directory(src, "src", |_, _, _| {})?;
        require_scanned_source(&source)?;
        evidence.incomplete = !source.parsed_file;
    }
    Ok(evidence)
}

fn scan(
    root: &Dir,
    directory: &str,
    visit: impl Fn(&syn::File, &str, &mut Evidence),
) -> io::Result<Evidence> {
    let mut current = root.try_clone()?;
    for component in directory.split('/') {
        match current.symlink_metadata(component) {
            Ok(metadata) if metadata.file_type().is_dir() => {
                current = current.open_dir(component)?
            }
            Err(error) if error.kind() == io::ErrorKind::NotFound => return Ok(Evidence::default()),
            Err(error) => return Err(error),
            _ => return Err(io::ErrorKind::InvalidInput.into()),
        }
    }
    scan_directory(current, directory, visit)
}

fn scan_directory(
    current: Dir,
    directory: &str,
    visit: impl Fn(&syn::File, &str, &mut Evidence),
) -> io::Result<Evidence> {
    let mut evidence = Evidence::default();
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
                    evidence.parsed_file = true;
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

fn auth_required(attr: &Attribute) -> bool {
    if !attr.path().is_ident("validate") {
        return false;
    }
    let Ok(parts) = attr.parse_args_with(Punctuated::<Meta, Token![,]>::parse_terminated) else {
        return false;
    };
    parts
        .iter()
        .any(|part| matches!(part, Meta::Path(path) if path.is_ident("authenticated")))
}

impl<'ast> Visit<'ast> for Authorization<'_> {
    fn visit_use_rename(&mut self, alias: &'ast UseRename) {
        if matches!(
            alias.ident.to_string().as_str(),
            "policy" | "Ability" | "authorize" | "validate" | "can" | "cannot"
        ) {
            self.evidence.incomplete = true;
        }
    }

    fn visit_macro(&mut self, mac: &'ast Macro) {
        if mac
            .path
            .segments
            .last()
            .is_some_and(|segment| segment.ident == "include")
        {
            self.evidence.incomplete = true;
        }
    }

    fn visit_item_struct(&mut self, item: &'ast syn::ItemStruct) {
        // Validate generates this check from a setting on a named-field input struct.
        if matches!(item.fields, syn::Fields::Named(_)) && item.attrs.iter().any(auth_required) {
            self.record("call_site");
        }
        syn::visit::visit_item_struct(self, item);
    }

    fn visit_attribute(&mut self, attribute: &'ast Attribute) {
        if attribute
            .path()
            .segments
            .last()
            .is_some_and(|segment| segment.ident == "validate")
        {
            match attribute.parse_args_with(Punctuated::<Meta, Token![,]>::parse_terminated) {
                Ok(parts) => {
                    for part in parts {
                        if part.path().is_ident("authorize") {
                            self.record("call_site");
                        }
                    }
                }
                Err(_) => {
                    self.evidence.incomplete = true;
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
            for member in &item.items {
                if matches!(member, ImplItem::Fn(method) if method.sig.ident != "before") {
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

#[cfg(test)]
mod tests {
    use super::*;

    fn inspect(source: &str) -> Evidence {
        let mut evidence = Evidence::default();
        Authorization {
            path: "src/policy.rs",
            sequence: 0,
            evidence: &mut evidence,
        }
        .visit_file(&syn::parse_file(source).unwrap());
        evidence
    }

    #[test]
    fn authenticated_inputs_record_one_request_check() {
        for source in [
            "#[laravel::input] #[validate(authenticated)] struct Edit { title: String }",
            "#[derive(Validate)] #[validate(authenticated, rules = Self::rules)] struct Edit {}",
            "#[validate(authorize(Posts::edit))] struct Edit {}",
        ] {
            let evidence = inspect(source);
            assert!(!evidence.incomplete);
            assert_eq!(
                evidence.records,
                [json!({"kind": "call_site", "reference": "src/policy.rs#1"})],
                "{source}"
            );
        }
    }

    #[test]
    fn public_inputs_and_unrelated_rules_do_not_imply_authentication() {
        let evidence = inspect(
            r#"
            #[laravel::input] #[validate(anyone)] struct Public { title: String }
            struct Fields { #[validate(authenticated)] name: String }
            #[other::validate(authenticated)] struct Other {}
            #[validate(authenticated = false)] struct Value {}
            #[validate(custom(authenticated))] struct Nested {}
            "#,
        );
        assert!(!evidence.incomplete);
        assert!(evidence.records.is_empty());
    }

    #[test]
    fn policy_abilities_include_all_visibilities() {
        let policy = json!({"kind": "policy_declaration", "reference": "src/policy.rs#1"});
        let ability = json!({"kind": "ability_declaration", "reference": "src/policy.rs#2"});
        for method in [
            "fn delete(_: &User) -> bool { true }",
            "pub(crate) fn update(_: &User) -> bool { true }",
            "pub fn view(_: &User) -> bool { true }",
        ] {
            let evidence = inspect(&format!("#[policy] impl Posts {{ {method} }}"));
            assert!(!evidence.incomplete);
            assert_eq!(
                evidence.records,
                [policy.clone(), ability.clone()],
                "{method}"
            );
        }
    }

    #[test]
    fn before_hooks_and_unannotated_helpers_are_not_abilities() {
        let hook =
            inspect("#[policy] impl Posts { pub fn before(_: &User) -> Option<bool> { None } }");
        assert!(!hook.incomplete);
        assert_eq!(
            hook.records,
            [json!({"kind": "policy_declaration", "reference": "src/policy.rs#1"})]
        );
        let helper = inspect("impl Posts { pub fn owns(_: &User) -> bool { true } }");
        assert!(!helper.incomplete);
        assert!(helper.records.is_empty());
    }

    #[test]
    fn policy_evidence_keeps_call_sites_and_redacts_source_when_partial() {
        let evidence = inspect(
            r#"
            use laravel::auth::policy as renamed;
            #[renamed] impl Hidden { pub fn hidden(_: &User) -> bool { true } }
            #[laravel::auth::policy]
            impl Posts {
                pub fn before(_: &User, _: &str) -> Option<bool> { None }
                pub(crate) fn edit(_: &User) -> bool { true }
                fn delete(_: &User) -> bool { true }
                pub fn view(_: &User) -> bool { true }
            }
            fn check() { user.authorize(Posts::edit, "canary-secret"); }
        "#,
        );
        assert!(evidence.incomplete);
        assert_eq!(
            evidence.records,
            [
                json!({"kind": "policy_declaration", "reference": "src/policy.rs#1"}),
                json!({"kind": "ability_declaration", "reference": "src/policy.rs#2"}),
                json!({"kind": "ability_declaration", "reference": "src/policy.rs#3"}),
                json!({"kind": "ability_declaration", "reference": "src/policy.rs#4"}),
                json!({"kind": "call_site", "reference": "src/policy.rs#5"}),
            ]
        );
    }
}
