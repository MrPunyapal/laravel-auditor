---
title: Multi-language architecture
description: Shared observation contracts and implementation handoff for planned Laravel Rust and Go packages.
og_title: Laravel Auditor multi-language architecture
og_description: Independent native packages with common evidence contracts and fixtures.
order: 16
slug: multi-language
---

# Multi-language architecture and native handoff

**Status:** PHP is the only released package. The native packages use the portable observation v1 contract and shared conformance fixtures. See the [Rust package documentation](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/rust) for development installation, evidence scopes, and verification.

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

Inspected upstream [framework](https://github.com/laravel/rust-framework) manifest: crate laravel-rust, library laravel; [skeleton](https://github.com/laravel/rust) specifies Rust 1.99 and dependency 0.1. Reverify published versions. Source inspection at [8e5cd9b](https://github.com/laravel/rust-framework/commit/8e5cd9b7918d1bc53e1bda85065f3d4a66903118) confirms ServiceProvider/Providers in [foundation/provider.rs](https://github.com/laravel/rust-framework/blob/8e5cd9b7918d1bc53e1bda85065f3d4a66903118/src/foundation/provider.rs), Router methods and fallback in [routing/router.rs](https://github.com/laravel/rust-framework/blob/8e5cd9b7918d1bc53e1bda85065f3d4a66903118/crates/http/src/routing/router.rs), typed Ability/Authorizable in [auth/policy.rs](https://github.com/laravel/rust-framework/blob/8e5cd9b7918d1bc53e1bda85065f3d4a66903118/crates/http/src/auth/policy.rs), catalog reads in [schema/inspect.rs](https://github.com/laravel/rust-framework/blob/8e5cd9b7918d1bc53e1bda85065f3d4a66903118/crates/database/src/db/schema/inspect.rs), and migration registration/by_name in [migrations.rs](https://github.com/laravel/rust-framework/blob/8e5cd9b7918d1bc53e1bda85065f3d4a66903118/crates/database/src/db/migrations.rs). Verify CLI and RouteTable enumeration against the pinned compatible release; source inspection does not prove a booted integration. Use optional Cargo dependency and explicit application feature. Verify feature-enabled and default production builds; optional deps may appear in Cargo.lock. Dev-dependency alone does not establish app command registration.

Implement native commands, collectors, snapshots/comparisons, source evidence and agent resources. Verify booted application, route order and implicit methods, route/global middleware limits, policy declarations/call sites, registered vs applied migrations, actual SQLite/PostgreSQL/MySQL driver support, read-only catalog/privacy tests, cargo metadata (features, targets, workspace, multiple versions). Run rustfmt, Clippy, cargo tests, toolchain/feature matrix, synthetic conformance, cargo package and archive inspection; install/use packaged crate in clean directory without repository parent. Default build excludes Auditor code/registration.

## PR 3 — Go

Inspected the upstream [framework](https://github.com/laravel/go-framework) manifest: module `go.laravel.com`, Go 1.27. The current [`laravel/go` skeleton](https://github.com/laravel/go/blob/0.x/go.mod) requires `go.laravel.com v0.1.0`; treat these as mutable 0.x observations and reverify the exact commits and published versions during implementation. Source inspection at [f4620ed](https://github.com/laravel/go-framework/commit/f4620ed7a36346886f0d6c09e8a3aaf1cf951538) confirms Package and Registrar.Commands/Migrations in [package.go](https://github.com/laravel/go-framework/blob/f4620ed7a36346886f0d6c09e8a3aaf1cf951538/package.go), Router.Routes in [routing/table.go](https://github.com/laravel/go-framework/blob/f4620ed7a36346886f0d6c09e8a3aaf1cf951538/routing/table.go), Ability and Authorize in [auth/policy.go](https://github.com/laravel/go-framework/blob/f4620ed7a36346886f0d6c09e8a3aaf1cf951538/auth/policy.go), and Tables/Columns/Indexes/ForeignKeys in [schema/schema.go](https://github.com/laravel/go-framework/blob/f4620ed7a36346886f0d6c09e8a3aaf1cf951538/schema/schema.go). Verify CLI and effective metadata against the pinned compatible release; source inspection does not prove booted integration. Use build-tag guarded registration; default binary excludes Auditor code. Build tags are not Composer require-dev: dependencies can remain in go.mod/go.sum after tidy.

Implement equivalent native commands/collectors, not a PHP line-by-line port. Verify booted application, route/middleware limits, authorization call sites, source vs registered/applied migrations, read-only SQLite/PostgreSQL/MySQL drivers where supported, module graph using go list -m / appropriate graph commands (replacements, direct/transitive, workspace), privacy and conformance. Run gofmt, go vet, go test, supported toolchain matrix and both build-tag modes. Validate nested module archive and installation in clean external module; embed resources, no parent paths. Use subdirectory tags.

## Acceptance for either native PR

Reuse portable schema and fixtures directly with native runtime. Keep raw metadata separate; document unsupported/partial capabilities. Test actual booted framework and database fixtures, same-scope comparison, failure/redaction, dev-only exclusion, package archive and clean-room installation. Keep native CI independent but trigger on shared contract/resource changes; avoid path-filter required-check deadlocks. No telemetry, endpoints, secrets, source dumps, row data, destructive commands or unsupported security/deployment claims.

PHP regressions remain governed by composer test and existing CI matrix. Run composer docs:build; the PR PHP matrix checks a docs build on one Linux job, and the existing main docs workflow generates/publishes the site. Repository-only conformance CI validates contract without native packages. PR 2 and PR 3 proceed independently after foundation merges; revise contract centrally rather than divergent copies.
