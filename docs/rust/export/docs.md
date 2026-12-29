# Laravel Auditor for Rust

> Development-only Laravel Rust evidence collection and agent-assisted review.

Laravel Auditor captures structural evidence from a booted Laravel Rust application and supports audits performed by developers and existing coding agents. [Auditor 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0 and Rust 1.99 or later. For Laravel Rust 0.5.x, keep [Auditor 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1). For Laravel Rust 0.4.x, use [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, use Auditor 0.2.1. Verify a single framework and database component version, 0.7.0, with `cargo tree --features auditor -i laravel-rust` and `cargo tree --features auditor -i laravel-rust-database` when database features are enabled. The provider registers console commands only.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.


---

# Installation and production builds

> Install Laravel Auditor for Rust and keep its provider out of production builds.

## Install with Cargo

[`laravel-auditor` 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0 and Rust 1.99 or later. For Laravel Rust 0.5.x, keep [Auditor 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1). For Laravel Rust 0.4.x, keep [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, keep Auditor 0.2.1. Auditor 0.1.0 remains available for applications pinned to Laravel Rust 0.1.5.

Add the crate as an optional dependency and enable the SQLite collector when needed. Choose `database-postgres` or `database-mysql` for those drivers, or omit database features for route, source and Cargo evidence only:

```toml
[dependencies]
laravel-auditor = { version = "=0.5.0", optional = true, features = ["database-sqlite"] }
```

With SQLite enabled, verify `cargo tree --features auditor -i laravel-rust` and `cargo tree --features auditor -i laravel-rust-database` each resolve a single 0.7.0 version. The [public registry consumer proof](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) verifies an official Laravel Rust 0.7.0 application without a local replacement.

For monorepo development, use this path dependency in place of the crates.io version requirement:

```toml
[dependencies]
laravel-auditor = { path = "../laravel-auditor/packages/rust", optional = true, features = ["database-sqlite"] }
```

Keep the application feature so production builds can exclude Auditor:

```toml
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

After registration, verify commands with `cargo run --quiet --features auditor -- list`, then [capture a first observation](context.md).


---

# Configuration, context and snapshots

> Select Rust evidence scopes and compare saved portable observations.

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
| Routes and order | `route-table.display` reflects the displayed native table, including retained fallback entries. It lists grouped and route-level middleware type names where representable. The framework adds a GET/HEAD API fallback. Auditor does not capture fallback flags or constraints from `RouteInfo`, and GET can include framework-provided HEAD. ANY keeps its display token. Nonempty route metadata is partial. Safe, unique display identities can still yield observed order. Order describes the displayed table, with retained fallbacks at the end. Global middleware, health checks, asset serving and dispatch precedence are outside this scope. |
| Schema | `schema.<driver>.<alias>.base-tables` describes Laravel's configured reader. SQLite reads the main schema, PostgreSQL reads base tables on the active search path, and MySQL/MariaDB read the account-visible metadata in the selected database. MySQL and MariaDB always report partial coverage because `INFORMATION_SCHEMA` can hide tables and columns. Capture works with a restricted account. The catalog includes tables, columns, native types, nullability, generated/hidden flags, ordered index keys and paired foreign keys. PostgreSQL namespaces are retained. SQLite foreign keys get a structural identity derived from their ordered source and target columns and target table. If a native SQLite index is named `primary` and a synthetic rowid primary index projects to that name, both are omitted and coverage is partial. Unsupported index forms, untyped or literal-bearing types, implicit foreign key target columns, cross-database references and redactions also make coverage partial. Compare stable catalogs on the same connection and PostgreSQL search path. |
| Cargo dependencies | `cargo.locked.workspace.manifest-dir.default.all-targets` covers resolved workspace dependency edges from `cargo metadata --format-version 1 --frozen`. An explicit `--target x86_64-unknown-linux-gnu` gives a target-specific scope. Cargo runs in the selected manifest's canonical parent directory. A workspace manifest uses the root's configuration. A member manifest also picks up that member's configuration. Cargo applies its normal ancestor and Cargo home configuration. Use the same manifest and invocation context when comparing. Prepare a current lockfile and local Cargo cache before capture. `direct` means an incoming edge from a workspace member. `scopes` includes incoming dependency kinds and `optional` for an activated edge backed by an optional declaration. Features are Cargo's unified default-feature resolution for this invocation. Inactive optional declarations and unreferenced workspace roots are outside the resolved package list. Source aliases digest workspace-relative manifest paths or sanitized remote identities, including the immutable Git revision. Effective patched packages retain their resolved identities. Registry or Git declarations make replacement coverage partial because metadata alone cannot establish the underlying source or vendor substitution. In that case `replacement: null` leaves replacement evidence unknown. |
| Authorization | `rust.syntax.src` scans ordinary Rust syntax under `src/` for policy attributes, ability declarations and authorization call-site candidates. The supplied application root needs `Cargo.toml` and readable Rust source under `src/`. A missing or empty source tree fails capture. Malformed files, recognized authorization aliases and opaque `include!` calls make coverage partial. In `#[policy]` blocks, methods of any visibility count as ability candidates except the `before` hook. A bare `authenticated` in `#[validate(...)]` on a struct with named fields counts as one `call_site` candidate. `anyone` and field rules do not count as authentication checks. References use relative paths and per-file ordinals that can shift across Auditor versions. Compare snapshots captured with the same version. Macro expansion, semantic name resolution, runtime registration and authorization outcomes are outside this scope. |
| Migrations | Source scope inspects conventional Rust files under `database/migrations/`. That directory can be absent for a verified source tree. Laravel Rust 0.7.0 declares migrations with the module-level `laravel::db::migrations!` macro and passes its generated function to the builder; Auditor uses the database component’s internal enumeration trait to read registered names. Source capture recognizes `laravel::session::table!()` independently. `--connection` reads applied names from the configured reader's migrations ledger. Proven absent ledgers contribute no applied records. Unreadable or ambiguous ledger lookups make coverage partial and preserve registered and source evidence. Duplicate applied names are omitted. Source, registered and applied records have distinct kinds and can legitimately disagree. |

Use a development application and a read-only database account or a disposable database fixture. The framework can run application-defined boot or connection initialization code when it opens the configured connection. Auditor itself issues catalog reads and, when selected, reads migration names. It does not query application rows or emit defaults, comments, expressions, credentials, raw source, absolute paths or raw driver errors. Route literals, identifier names, feature names and repository-relative references are application-controlled. Review those fields before sharing an observation. The portable reader validates structure and coverage, and callers remain responsible for the sensitivity of imported data.

Continue to [agent setup and review](change-review.md).


---

# Agents, findings and change review

> Install Rust skills, review migration indicators and produce findings reports.

## Source review, reports and agent skills

```sh
cargo run --quiet --features auditor -- auditor:migration-risk --source-root .
cargo run --quiet --features auditor -- auditor:baseline --findings findings.json --with-status > baseline.json
cargo run --quiet --features auditor -- auditor:report --findings findings.json --baseline baseline.json --domain database > report.json
cargo run --quiet --features auditor -- auditor:review before.json after.json --findings findings.json --baseline baseline.json --migration-risk migration-risk.json > review.json
cargo run --quiet --features auditor -- auditor:ci --findings findings.json --fail-on high
cargo run --quiet --features auditor -- auditor:ci --findings findings.json --baseline baseline.json --fail-on-regression
cargo run --quiet --features auditor -- auditor:install --agent codex --dry-run
cargo run --quiet --features auditor -- auditor:install --agent codex
```

Migration signals identify selected syntactic operations, including drops, changes and raw SQL calls. Inspect the referenced source and confirm driver behavior before assigning consequences. Portable changes and migration signals are distinct from findings. `auditor:review` combines comparisons of two saved portable observations with optional validated findings, baseline and Rust migration-risk artifacts. By default it reads only the supplied files. It does not capture new evidence, run migrations or assess deployment safety. Review the output and supplied findings before sharing them.

## Optional Git provenance

Run the review from the checkout whose Git state you want to describe. These examples use the application's `auditor` feature described in the installation guide.

```sh
cargo run --quiet --features auditor -- auditor:review before.json after.json --git-base main --git-head HEAD > review.json
cargo run --quiet --features auditor -- auditor:review before.json after.json --git-base main --git-head HEAD --format text
```

Both revisions are required when requesting provenance. The optional `git_provenance` field records their resolved full commit IDs, the current checkout ID, its attached or detached mode, shallow status and the working-tree state. A dirty checkout includes tracked or untracked changes reported by Git. It does not represent an exact copy of the checkout commit. Ignored files are outside the working-tree check. Git index settings such as assume-unchanged and sparse checkout can limit what status reports.

Missing revisions remain null. Shallow history, failed inspection and unresolved identities are reported in `reasons` with incomplete or unavailable status. A failed working-tree check stays unknown. The reader uses local, read-only Git commands and does not fetch, switch revisions or execute historical application code. It excludes paths, remote URLs, credentials, commit messages, identities and file contents.

Complete provenance requires all three commit IDs, known checkout and working-tree states, non-shallow history and no reasons. Incomplete provenance lists the reasons corresponding to missing or limited evidence. Unavailable provenance has null IDs and unknown states. `not_repository` requires Git's explicit absence diagnostic. `not_worktree` identifies a location outside a worktree, and `repository_inspection_failed` covers ambiguous or failed inspection without exposing Git diagnostics.

Git metadata describes the checkout when the review runs. It cannot authenticate the supplied observations or establish which commit produced them. The requested head can differ from the checkout. The optional field belongs to the Rust review envelope and older strict readers may need updating to accept it. Reviews without Git options retain their existing JSON shape.

`auditor:ci` fails on open findings at or above `--fail-on` (default `high`). With `--baseline`, only new open findings are considered. `--fail-on-regression` also fails on severity increases or reopened open findings and requires a version 2 baseline created with `auditor:baseline --with-status`. Version 1 baselines support new-finding checks only. Exit 0 means the selected policy passed; exit 1 means blocking findings or invalid input; exit 2 means command argument parsing failed. The command does not infer audit scope or inspect Git changes.

## Feature parity with the PHP package

| PHP capability | Rust coverage |
| --- | --- |
| Context and snapshot workflows | Native provider, capture and comparison for all six portable sections. Route capture is opt-in and display-level. PHP snapshot and diff artifacts use their own schemas. |
| Migration review | Registered, declared and applied evidence with structural operation candidates. Arbitrary Rust, helper calls, macros and transaction or locking behavior require source review and driver verification. |
| Findings, baseline and review workflows | Shared JSON findings reports and baseline v1/v2 comparisons, a native versioned Rust change-review envelope with optional local Git provenance, and an opt-in `auditor:ci` severity/new/regression gate. Rust does not generate PHP snapshot or PHP change-review artifacts, or provide SARIF, GitHub annotations, Git diff scope, or dependency advisory ingestion. |
| Ecosystem context and agent tools | Cargo metadata and project-local Codex and Claude skills. Composer advisory checks, Eloquent and PHP-specific rules, Laravel Boost adapters and the PHP MCP server are PHP integrations. |

`auditor:report` accepts a shared JSON findings array or an object containing one. Supply `--domain` for each domain actually audited. Optional baseline input uses the shared v1 or v2 format. Version 2 records lifecycle status and enables reopened detection. Both versions can detect severity increases. An absent finding ID only indicates absence from the current input. The Rust library exposes schema validation for findings, reports, baselines, the PHP change-review artifact and the native Rust change-review artifact. Reports and change reviews serialize the supplied findings, so review sensitive details in those inputs before export.

`auditor:install` copies embedded skills into `.agents/skills/` for `codex` or `.claude/skills/` for `claude`. It supports a project `--root` and a no-write `--dry-run`. Repeating an installation preserves identical files. A conflicting file stops installation and preserves its content.

## Moving or renaming a queued job

Portable observations omit queued job names. In the earlier Laravel Rust 0.5.0 implementation (verify the corresponding behavior in the framework version your app runs),
[`Job::NAME`](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/queue/src/queue/job.rs#L22-L29)
defaults to the type path. The [worker resolves the stored name](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/queue/src/queue/payload.rs#L166-L184)
before restoring the job. A module move can therefore strand earlier
jobs even if `handle` stays the same.

Compare the old producer's name with the names registered by each worker
that can receive its jobs. Check the reverse direction during a rolling
deployment. If the old name was `app::jobs::SendReceipt`, preserve that
exact value with `#[job(name = "app::jobs::SendReceipt")]` on the renamed
type's `impl`. Keep names unique within the worker build.

Verify with synthetic prior-version data in isolation. Check both name
resolution and decoding. Keep one missing-name case as a negative control.
A rename alone cannot establish failed work. Check for a retained handler,
separate queues or a verified drain before reporting deployment risk.

## First audit

Install the Codex or Claude skill using the commands above, capture relevant evidence in a trusted application (see [context and snapshots](context.md)), then ask your coding agent to apply the installed audit workflow, verify evidence in source, and write shared-schema findings. Use `auditor:review` to combine saved observations and any findings or artifacts that apply. Do not interpret a successful comparison as a clean audit.


---

# Packaging and troubleshooting

> Verify the Rust package and check production exclusion and evidence prerequisites.

## Validation and packaging

Run the following from the repository root. The packaged-crate test installs the extracted crate into the pinned official Laravel Rust v0.7.0 application skeleton. The framework dependency is exactly pinned to 0.7.0; the normal and scheduled/manual compatibility lanes assert the exact resolved framework and database packages through `cargo metadata`. The [published 0.5.0 consumer proof](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) separately verifies the public registry archive and exact dependencies without a local replacement. SQLite runs locally by default. CI adds PostgreSQL 16, MySQL 8.4 and MariaDB 11.8 fixtures, including restricted views of catalog metadata and migration ledgers.

```sh
python3 packages/sync-native-resources.py --package rust --check
cargo +1.99.0 fmt --manifest-path packages/rust/Cargo.toml --check
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --all-features
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --no-default-features
cargo +1.99.0 clippy --manifest-path packages/rust/Cargo.toml --all-targets --all-features -- -D warnings
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.5.0.crate --framework-version 0.7.0 --expected-framework-version 0.7.0
```

Repository integration tests read canonical fixtures directly. The archive embeds the shared contracts and methodology plus Rust-specific skills. Python is only used by repository validation. The scheduled lane reports newer upstream minor releases for human review but never widens the dependency range or updates the manifest automatically. The crate manifest permits crates.io publication only; packaging and verification do not publish. See the [release preparation guide](../overview/releasing.md).

## Troubleshooting

- Missing commands: confirm the application feature and provider registration.
- Cargo evidence unavailable: prepare the lockfile and cache and use a consistent manifest invocation context.
- Partial evidence: inspect scope and section state; do not treat it as unchanged.

