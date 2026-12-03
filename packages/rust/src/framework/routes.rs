use std::collections::BTreeMap;

use laravel::Application;
use laravel::routing::RouteInfo;
use serde::Serialize;
use serde_json::{Value, json};

use super::{not_requested, unavailable};
use crate::{Error, Observation};

const SCOPE: &str = "route-table.display";

#[derive(Clone, Serialize)]
struct RouteKey {
    domain: Option<String>,
    uri: String,
    methods: Vec<String>,
}

impl RouteKey {
    fn identity(&self) -> Result<String, Error> {
        serde_json::to_string(&(&self.domain, &self.uri, &self.methods)).map_err(|_| Error::Json)
    }
}

#[derive(Serialize)]
#[serde(rename_all = "snake_case")]
enum MethodSemantics {
    Explicit,
    Unknown,
}

#[derive(Serialize)]
struct RouteRecord {
    #[serde(flatten)]
    key: RouteKey,
    name: Option<String>,
    handler: Option<String>,
    middleware: Option<Vec<String>>,
    fallback: Option<bool>,
    method_semantics: MethodSemantics,
    constraint_parameters: Option<Vec<String>>,
}

fn safe_type_path(value: &str) -> bool {
    !value.is_empty()
        && value.len() <= 512
        && value.split("::").all(|part| {
            let mut chars = part.bytes();
            chars
                .next()
                .is_some_and(|c| c.is_ascii_alphabetic() || c == b'_')
                && chars.all(|c| c.is_ascii_alphanumeric() || c == b'_')
        })
}

// Accept only a documented subset of native patterns, without query strings,
// URL credentials, escaped literals, control characters or filesystem syntax.
// Literal path segments and domains are structural evidence, not guaranteed
// secret-free: applications must not place credentials in route definitions.
fn safe_pattern(value: &str, path: bool) -> bool {
    if value.is_empty()
        || value.len() > 1024
        || (path && !value.starts_with('/'))
        || value.contains("//")
        || value.split('/').any(|part| part == "." || part == "..")
    {
        return false;
    }
    let mut in_parameter = false;
    let mut parameter_len = 0;
    for byte in value.bytes() {
        match byte {
            b'{' if !in_parameter => {
                in_parameter = true;
                parameter_len = 0;
            }
            b'}' if in_parameter && parameter_len > 0 => in_parameter = false,
            b'{' | b'}' => return false,
            byte if in_parameter => {
                if !byte.is_ascii_alphanumeric() && !b"_-:*?.".contains(&byte) {
                    return false;
                }
                parameter_len += 1;
            }
            byte if byte.is_ascii_alphanumeric()
                || b"-._~".contains(&byte)
                || (path && byte == b'/') => {}
            _ => return false,
        }
    }
    !in_parameter
}

fn safe_method(value: &str) -> bool {
    if value == "*" {
        return true;
    }
    let mut bytes = value.bytes();
    bytes.next().is_some_and(|byte| byte.is_ascii_uppercase())
        && bytes
            .all(|byte| byte.is_ascii_uppercase() || byte.is_ascii_digit() || b"_-".contains(&byte))
}

fn project_route(route: &RouteInfo) -> Option<RouteRecord> {
    if !safe_pattern(&route.uri, true)
        || route
            .domain
            .as_deref()
            .is_some_and(|domain| !safe_pattern(domain, false))
        || route.methods.is_empty()
        || !route.methods.iter().all(|method| safe_method(method))
    {
        return None;
    }
    let mut methods = route.methods.clone();
    methods.sort();
    if methods.windows(2).any(|pair| pair[0] == pair[1]) {
        return None;
    }
    // GET+HEAD can represent either implicit HEAD or explicit registration.
    // ANY collapses the framework's display method set; never expand it.
    let method_semantics = if methods
        .iter()
        .any(|method| matches!(method.as_str(), "GET" | "ANY" | "*"))
    {
        MethodSemantics::Unknown
    } else {
        MethodSemantics::Explicit
    };
    let middleware = route
        .middleware
        .iter()
        .all(|name| safe_type_path(name))
        .then(|| route.middleware.clone());
    // RouteInfo's target string can be a redirect URL or view description;
    // only a Rust identifier path is safe as a handler identity.
    let handler = safe_type_path(&route.handler).then(|| route.handler.clone());
    Some(RouteRecord {
        key: RouteKey {
            domain: route.domain.clone(),
            uri: route.uri.clone(),
            methods,
        },
        name: None,
        handler,
        middleware,
        fallback: None,
        method_semantics,
        constraint_parameters: None,
    })
}

/// Capture route table display evidence, not effective authorization or matching.
/// RouteInfo omits fallback flags and constraints, so nonempty route metadata
/// is partial; route order may be observed within its narrower display scope.
pub fn capture_route_context(app: &Application) -> Result<Observation, Error> {
    let document = route_document(app, true)?;
    Observation::from_json(&serde_json::to_string(&document).map_err(|_| Error::Json)?)
}

pub(super) fn route_document(app: &Application, disclose: bool) -> Result<Value, Error> {
    let mut candidates = Vec::new();
    let mut counts = BTreeMap::<String, usize>::new();
    let mut redacted_identity = false;
    let mut redacted_middleware = false;
    for route in app.routes().iter().filter(|_| disclose) {
        let Some(record) = project_route(route) else {
            redacted_identity = true;
            continue;
        };
        redacted_middleware |= record.middleware.is_none();
        let identity = record.key.identity()?;
        *counts.entry(identity.clone()).or_default() += 1;
        candidates.push((identity, record));
    }
    let ambiguous = counts.values().any(|count| *count > 1);
    let mut records = Vec::new();
    let mut order = Vec::new();
    for (identity, record) in candidates {
        if counts[&identity] == 1 {
            order.push(record.key.clone());
            records.push(record);
        }
    }
    let order_reason = if ambiguous {
        Some("ambiguous_identity")
    } else if redacted_identity {
        Some("redacted")
    } else {
        None
    };
    let route_reason = order_reason.or({
        if redacted_middleware {
            Some("redacted")
        } else if !records.is_empty() {
            Some("incomplete_metadata")
        } else {
            None
        }
    });
    let status = |reason: Option<&str>| {
        if reason.is_some() {
            "partial"
        } else {
            "observed"
        }
    };
    Ok(json!({
        "format": "laravel-auditor-observation",
        "version": 1,
        "producer": {
            "language": "rust",
            "framework": "laravel",
            "framework_version": laravel::VERSION,
            "version": env!("CARGO_PKG_VERSION"),
        },
        "sections": {
            "routes": if !disclose { not_requested(SCOPE) } else { json!({
                "status": status(route_reason),
                "scope": SCOPE,
                "reason": route_reason,
                "records": records
            }) },
            "route_order": if !disclose { not_requested(SCOPE) } else { json!({
                "status": status(order_reason),
                "scope": SCOPE,
                "reason": order_reason,
                "records": order
            }) },
            "schema": unavailable("schema.unavailable"),
            "dependencies": unavailable("cargo.unavailable"),
            "authorization": unavailable("authorization.unavailable"),
            "migrations": unavailable("migrations.unavailable")
        }
    }))
}

#[cfg(test)]
mod tests {
    use super::{safe_pattern, safe_type_path};

    #[test]
    fn allowlist_excludes_native_target_values_and_middleware_arguments() {
        for value in ["app::routes::handler", "laravel::session::StartSession"] {
            assert!(safe_type_path(value));
        }
        for value in [
            "redirect 302 Found → https://user:secret@example.org",
            "app::routes::{{closure}}",
            "Middleware<SECRET>",
            "view /home/private/template",
        ] {
            assert!(!safe_type_path(value));
        }
        assert!(safe_pattern("/users/{user:slug}", true));
        assert!(safe_pattern("/files/{*path}", true));
        assert!(safe_pattern("/{name?}", true));
        assert!(safe_pattern("{account}.example.org", false));
        for value in [
            "/x?token=secret",
            "/x#secret",
            "/a/%73ecret",
            "/../secret",
            "https://example.org",
        ] {
            assert!(!safe_pattern(value, true));
        }
    }
}
