//! Integration with official Laravel Rust 0.4.x applications.
mod commands;
#[cfg(any(
    feature = "database-sqlite",
    feature = "database-postgres",
    feature = "database-mysql"
))]
mod database;
mod dependencies;
mod git;
mod install;
mod routes;
mod source;

use laravel::container::Registrar;
use laravel::foundation::ServiceProvider;
use serde_json::{Value, json};

pub use routes::capture_route_context;

fn section(status: &str, scope: &str, reason: Option<&str>, records: Vec<Value>) -> Value {
    json!({"status": status, "scope": scope, "reason": reason, "records": records})
}

fn unavailable(scope: &str) -> Value {
    section(
        "unsupported",
        scope,
        Some("unsupported_capability"),
        Vec::new(),
    )
}

fn not_requested(scope: &str) -> Value {
    section("not_requested", scope, Some("not_requested"), Vec::new())
}

fn failed(scope: &str) -> Value {
    section("failed", scope, Some("collection_failed"), Vec::new())
}

fn observed(scope: &str, reason: Option<&str>, records: Vec<Value>) -> Value {
    let status = if reason.is_some() {
        "partial"
    } else {
        "observed"
    };
    section(status, scope, reason, records)
}

fn safe_identifier(value: &str) -> bool {
    !value.is_empty()
        && value.len() <= 128
        && value
            .bytes()
            .all(|byte| byte.is_ascii_alphanumeric() || matches!(byte, b'_' | b'-'))
}

/// Explicit, development-only registration. No HTTP routes or boot hooks.
#[derive(Debug, Default)]
pub struct AuditorServiceProvider;

impl ServiceProvider for AuditorServiceProvider {
    fn register(&self, app: &mut Registrar) {
        app.commands().add::<commands::Context>();
        app.commands().add::<commands::Compare>();
        app.commands().add::<commands::Review>();
        app.commands().add::<commands::Ci>();
        app.commands().add::<commands::Report>();
        app.commands().add::<commands::Baseline>();
        app.commands().add::<commands::MigrationRisk>();
        app.commands().add::<install::Install>();
    }
}
