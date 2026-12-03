# Laravel Auditor for Rust (work in progress)

Unpublished development branch; **not yet feature-complete**. The initial
portable observation library and native route context/compare commands target
the published Laravel Rust 0.1.5 and Rust 1.99 or later. The provider registers
console commands only, not routes, services, migrations or boot hooks.

## Development-only installation

Add the unpublished checkout as an optional application dependency:

```toml
[dependencies]
laravel-auditor = { path = "../laravel-auditor/packages/rust", optional = true }

[features]
auditor = ["dep:laravel-auditor"]
```

In the official application's `src/app.rs`, use the application builder:

```rust
let builder = laravel::Application::configure();
#[cfg(feature = "auditor")]
let builder = builder.with_providers(|providers| {
    providers.add(laravel_auditor::AuditorServiceProvider);
});
// Continue the skeleton's existing builder chain.
```

```sh
cargo run --features auditor -- auditor:context > before.json
cargo run --features auditor -- auditor:snapshot > after.json
cargo run --features auditor -- auditor:compare before.json after.json
cargo run --features auditor -- auditor:compare before.json after.json --section route_order
```

The two capture commands are aliases. Single-section compare emits the exact
portable result; all-section compare returns a map of section results. Exit 0
means the operation completed, not that evidence was complete or unchanged.
Invalid JSON, schema or read errors exit 1 without printing input data or paths.
CLI syntax errors use the framework's argument handling. Default application
builds must omit the auditor feature and registration. Optional dependencies
can still appear in Cargo.lock; features unify across dependency edges.

## Evidence scope

The `route-table.display` scope describes the official RouteTable's displayed
registered routes (including retained fallbacks), not all HTTP responses:
health checks, static assets and global middleware are not in this boundary.
Route order is registration order followed by retained fallbacks, not a
claim about dispatch precedence.

Laravel 0.1.5 exposes URI, domain, method display, handler/target text, and
group/route middleware type names. It does not expose a fallback flag or
constraint metadata, so nonempty routes are partial; GET+HEAD and ANY have
unknown declaration semantics. ANY remains the native display token. Route
order is observed only if all display identities are safe and unambiguous.
Colliding identities are omitted from both sections. Unsafe patterns are
omitted rather than changed. Middleware names must be plain Rust identifier
paths; if any entry is unsafe the list is null. Redirect destinations,
view/component descriptions, closure handler names, generic type arguments
and unsupported patterns are not serialized. Literal safe-shaped route
segments and domains may still be sensitive: never put secrets into route
definitions and treat observations as potentially sensitive. This allowlist
is not a universal secret detector.

Schema, dependencies, authorization and migrations currently return
unsupported, not observed empty. Findings/report workflows and agent resource
installation are not yet implemented. The reader validates the canonical
schema and semantic rules; it is not a producer privacy sanitizer. Callers
must establish matching project and environment before comparison. No global
security/deployment verdict is emitted.

## Validation

From the repository root:

```sh
python3 packages/sync-native-resources.py --check
cargo fmt --manifest-path packages/rust/Cargo.toml --check
cargo test --manifest-path packages/rust/Cargo.toml
cargo test --manifest-path packages/rust/Cargo.toml --no-default-features
cargo clippy --manifest-path packages/rust/Cargo.toml --all-targets -- -D warnings
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.1.0.crate
```

Repository integration tests read canonical fixtures directly; they are not
included in the package archive. The consumer test extracts the packaged
crate and checks the pinned official skeleton in a disposable directory.
Python is repository-only and never called by the installed Rust library.
The package uses `publish = false` while incomplete. Do not publish.
