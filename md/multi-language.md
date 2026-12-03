# Multi-language architecture and native handoff

**Status:** PHP is the only released package. This foundation defines proposed portable observation v1 and synthetic conformance. Rust and Go are planned, not implemented or published.

Laravel Auditor supports existing agents with deterministic read-only facts and evidence-first methodology, not a universal scanner, autonomous agent, service or production dependency. Native APIs are the strongest evidence sources. One repository keeps contracts, examples and review in sync while packages release independently. Keep PHP at root for Composer discovery, installs, tags and namespaces. No cross-language execution, FFI, WASM, subprocess bridge or shared binary; reconsider only with measured duplication and distribution benefits.

## Ownership and packaging

- Root composer.json, src/, config/, resources/auditor/, resources/boost/, tests/ and workbench/ retain existing PHP behavior.
- contracts/ owns the new observation schema and semantics. Existing resources/auditor/schema/ owns finding/report/baseline/change-review schemas; do not duplicate canonical sources.
- conformance/ owns synthetic fixtures and a repository-only oracle; no package invokes it at runtime.
- contracts/methodology.md owns common contributor policy for new native resources. Existing PHP guidance and Boost sync stay unchanged. Composer/Eloquent/Pest/Filament/Livewire rules are not native rules.
- Future packages/rust/ and packages/go/ own native collectors, rules, commands and agent adapters. At implementation time copy needed canonical resources/schemas into each package using deterministic explicit allowlist sync (copy bytes, no timestamps/symlinks, idempotent, check-only drift detection, no overwrite outside owned targets, preserve license). No parent paths at runtime. Introduce sync with first native package and reuse in second; no sync is needed before a second consumer exists.
- Root git archive excludes contracts/, conformance/ and packages/. Existing PHP resources remain included. Native archives must include vendored contracts/resources, not symlinks or parent references. Verify Composer dist/source separately (source checkout naturally contains monorepo).

## Releases

| Package | Location | Example tag | Registry |
| --- | --- | --- | --- |
| PHP | root | v0.8.0 | Packagist: mrpunyapal/laravel-auditor |
| Rust | packages/rust/ | rust/v0.1.0 | crates.io; laravel-auditor name provisional |
| Go | packages/go/ | packages/go/v0.1.0 | github.com/MrPunyapal/laravel-auditor/packages/go |

Examples only, not release decisions. Go tags use subdirectory prefix; v2+ needs /v2 (etc.) in module path and corresponding major tag; [Go module reference](https://go.dev/ref/mod#vcs-version). See [Cargo packaging](https://doc.rust-lang.org/cargo/reference/publishing.html); verify crate name availability before publishing. Keep PHP root tags/changelog; namespaced tags skip PHP changelog workflow. Native release notes use explicit previous native tags rather than repository-global generated notes. Maintainers review affected conformance/packaging before release. Package and contract versions independent; document supported versions. No publish workflows or credentials until packages exist.

## PR 2 — Rust

Inspected upstream [framework](https://github.com/laravel/rust-framework) manifest: crate laravel-rust, library laravel; [skeleton](https://github.com/laravel/rust) specifies Rust 1.99 and dependency 0.1. Reverify published versions. Inspect native service provider, CLI, route table, middleware, typed authorization, registered migrations and schema APIs against pinned commit. Use optional Cargo dependency and explicit application feature. Verify feature-enabled and default production builds; optional deps may appear in Cargo.lock. Dev-dependency alone does not establish app command registration.

Implement native commands, collectors, snapshots/comparisons, source evidence and agent resources. Verify booted application, route order and implicit methods, route/global middleware limits, policy declarations/call sites, registered vs applied migrations, actual SQLite/PostgreSQL/MySQL driver support, read-only catalog/privacy tests, cargo metadata (features, targets, workspace, multiple versions). Run rustfmt, Clippy, cargo tests, toolchain/feature matrix, synthetic conformance, cargo package and archive inspection; install/use packaged crate in clean directory without repository parent. Default build excludes Auditor code/registration.

## PR 3 — Go

Inspected upstream [framework](https://github.com/laravel/go-framework) manifest: go.laravel.com, Go 1.27; [skeleton](https://github.com/laravel/go) requires v0.1.1. Reverify published versions. Inspect native laravel.Package registration, CLI, route enumeration, middleware, typed abilities, registered migrations and schema APIs against pinned commit. Use build-tag guarded registration; default binary excludes Auditor code. Build tags are not Composer require-dev: dependencies can remain in go.mod/go.sum after tidy.

Implement equivalent native commands/collectors, not a PHP line-by-line port. Verify booted application, route/middleware limits, authorization call sites, source vs registered/applied migrations, read-only SQLite/PostgreSQL/MySQL drivers where supported, module graph using go list -m / appropriate graph commands (replacements, direct/transitive, workspace), privacy and conformance. Run gofmt, go vet, go test, supported toolchain matrix and both build-tag modes. Validate nested module archive and installation in clean external module; embed resources, no parent paths. Use subdirectory tags.

## Acceptance for either native PR

Reuse portable schema and fixtures directly with native runtime. Keep raw metadata separate; document unsupported/partial capabilities. Test actual booted framework and database fixtures, same-scope comparison, failure/redaction, dev-only exclusion, package archive and clean-room installation. Keep native CI independent but trigger on shared contract/resource changes; avoid path-filter required-check deadlocks. No telemetry, endpoints, secrets, source dumps, row data, destructive commands or unsupported security/deployment claims.

PHP regressions remain governed by composer test and existing CI matrix. Run composer docs:build; generated site handled by existing main docs workflow. Repository-only conformance CI validates contract without native packages. PR 2 and PR 3 proceed independently after foundation merges; revise contract centrally rather than divergent copies.
