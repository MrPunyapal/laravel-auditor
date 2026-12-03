# Laravel Auditor for Rust

Laravel Auditor captures structural evidence from a booted Laravel Rust application and supports audits performed by developers and existing coding agents. The unpublished crate targets Laravel Rust 0.1.5 and Rust 1.99 or later. The provider registers console commands only.

## Install for development

Add the local checkout or unpacked `.crate` directory as an optional application dependency. In this example the application uses SQLite. Choose `database-postgres` or `database-mysql` for those drivers, or omit database features for route, source and Cargo evidence only.

```toml
[dependencies]
laravel-auditor = { path = "../laravel-auditor/packages/rust", optional = true, features = ["database-sqlite"] }

[features]
auditor = ["dep:laravel-auditor"]
```

In the official application's `src/app.rs`, register the provider on its existing builder.

```rust
let builder = laravel::Application::configure();
#[cfg(feature = "auditor")]
let builder = builder.with_providers(|providers| {
    providers.add(laravel_auditor::AuditorServiceProvider);
});
// Continue the application's existing builder chain with `builder`.
```

Keep the application feature out of default and production build configurations. A dependency in `Cargo.lock` can be inactive. Check the resolved production tree with `cargo tree --edges normal,build` and check the application's `list` output with its production build flags. `--all-features` includes Auditor when the application declares it. A portable-only library consumer can use `default-features = false` without Laravel.

## Capture and compare

```sh
cargo run --quiet --features auditor -- auditor:context --routes --source-root . --manifest-path Cargo.toml > before.json
cargo run --quiet --features auditor -- auditor:snapshot --routes --source-root . --manifest-path Cargo.toml > after.json
cargo run --quiet --features auditor -- auditor:compare before.json after.json
cargo run --quiet --features auditor -- auditor:compare before.json after.json --section route_order
cargo run --quiet --features auditor -- auditor:context --connection reporting
```

`auditor:context` and `auditor:snapshot` are aliases. Routes, source, dependencies and database reads are explicitly selected. A database-enabled build also reads compiled migration registrations. Use a stable lowercase connection alias for `--connection`.

Compare observations from the same application and intended environment. Single-section comparison emits the portable result. All-section comparison returns a map of the six results. Exit 0 means the operation completed. Check section states for `observed`, `partial`, `failed`, `unsupported` or `not_requested`, and comparison states for `compared`, `incomplete`, `incomparable` or `not_requested`. Invalid input or a command-level error exits 1 with a sanitized diagnostic. Partial sections retain safe records for inspection. Portable comparison requires both sides to be observed.

| Section | Scope and limits |
| --- | --- |
| Routes and order | `route-table.display` reflects the displayed native table, including retained fallback entries. It lists grouped and route-level middleware type names where representable. Laravel 0.1.5 omits fallback flags and constraints from `RouteInfo`, and GET can include framework-provided HEAD. ANY keeps its display token. Nonempty route metadata is partial. Safe, unique display identities can still yield observed order. Order describes the displayed table, with retained fallbacks at the end. Global middleware, health checks, asset serving and dispatch precedence are outside this scope. |
| Schema | `schema.<driver>.<alias>.base-tables` describes Laravel's configured reader. SQLite reads the main schema, PostgreSQL reads base tables on the active search path, and MySQL/MariaDB read the selected database. Compare with the same connection selection and PostgreSQL search path. The catalog includes tables, columns, native types, nullability, generated/hidden flags, ordered index keys and paired foreign keys. PostgreSQL namespaces are retained. SQLite foreign keys get a structural identity derived from the ordered source columns, target table and ordered target columns. Unsupported index forms, untyped or literal-bearing types, implicit foreign key target columns, cross-database references and redactions make coverage partial. Catalog reads are sequential. Run comparisons against stable catalogs. |
| Cargo dependencies | `cargo.locked.workspace.default.all-targets` covers resolved workspace dependency edges from `cargo metadata --format-version 1 --frozen`. An explicit `--target x86_64-unknown-linux-gnu` gives a target-specific scope. Prepare a current lockfile and local Cargo cache before capture. `direct` means reachable by an edge from a workspace member. `scopes` are the incoming dependency kinds, and features are Cargo's unified default-feature resolution for this metadata invocation. Unreferenced workspace roots are outside the dependency list. Source aliases are digests of workspace-relative manifest paths or sanitized remote identity, with the resolved commit included for Git. Sources outside the workspace without safe aliases make coverage partial. Effective patched packages appear with their resolved identities. Replacement configuration and the exact application's compile-time feature set are outside this scope. |
| Authorization | `rust.syntax.src` scans ordinary Rust syntax under `src/` for policy attributes, ability declarations and authorization call-site candidates. References are relative paths with per-file evidence ordinals. Macro expansion, semantic name resolution, runtime registration and authorization outcomes are outside this scope. |
| Migrations | Source scope inspects conventional Rust files under `database/migrations/`. The database feature adds runtime registrations via Laravel's pinned migration registry. `--connection` adds applied names from the framework's `migrations` table using the configured reader. Scope labels identify the requested layers and connection. This command reads names only and does not run migrations. Source, registered and applied records have distinct kinds and can legitimately disagree. |

Use a development application and a read-only database account or a disposable database fixture. The framework can run application-defined boot or connection initialization code when it opens the configured connection. Auditor itself issues catalog reads and, when selected, reads migration names. It does not query application rows or emit defaults, comments, expressions, credentials, raw source, absolute paths or raw driver errors. Route literals, identifier names, feature names and repository-relative references are application-controlled. Review those fields before sharing an observation. The portable reader validates structure and coverage, and callers remain responsible for the sensitivity of imported data.

## Source review, reports and agent skills

```sh
cargo run --quiet --features auditor -- auditor:migration-risk --source-root .
cargo run --quiet --features auditor -- auditor:baseline --findings findings.json --with-status > baseline.json
cargo run --quiet --features auditor -- auditor:report --findings findings.json --baseline baseline.json --domain database > report.json
cargo run --quiet --features auditor -- auditor:install --agent codex --dry-run
cargo run --quiet --features auditor -- auditor:install --agent codex
```

Migration signals identify selected syntactic operations, including drops, changes and raw SQL calls. Inspect the referenced source and confirm driver behavior before assigning consequences. Portable changes and migration signals are distinct from findings.

`auditor:report` accepts a shared JSON findings array or an object containing one. Supply `--domain` for each domain actually audited. Optional baseline input uses the shared v1 or v2 format. Version 2 records lifecycle status and enables reopened detection. Both versions can detect severity increases. An absent finding ID only indicates absence from the current input. The Rust library exposes schema validation for findings, reports, baselines and existing change-review artifacts. Reports serialize the caller's findings, so review sensitive details in those inputs before export.

`auditor:install` copies embedded skills into `.agents/skills/` for `codex` or `.claude/skills/` for `claude`. It supports a project `--root` and a no-write `--dry-run`. Repeating an installation preserves identical files. A conflicting file stops installation and preserves its content.

## Validation and packaging

Run the following from the repository root. Local database integration exercises SQLite. CI adds read-only PostgreSQL and MySQL consumers using disposable services. The packaged-crate test clones a pinned official application and installs the extracted crate from outside the repository.

```sh
python3 packages/sync-native-resources.py --package rust --check
cargo +1.99.0 fmt --manifest-path packages/rust/Cargo.toml --check
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --all-features
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --no-default-features
cargo +1.99.0 clippy --manifest-path packages/rust/Cargo.toml --all-targets --all-features -- -D warnings
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.1.0.crate
```

Repository integration tests read canonical fixtures directly. The archive embeds the shared contracts and methodology plus Rust-specific skills. Python is only used by repository validation. The crate manifest keeps publishing disabled.
