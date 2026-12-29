---
title: Architecture and compatibility
description: Independent PHP, Rust and Go packages with shared evidence contracts and explicit coverage boundaries.
og_title: Laravel Auditor multi-language architecture
og_description: Independent native packages with common evidence contracts and fixtures.
order: 2
slug: architecture
---

# Multi-language architecture

PHP v0.11.1, [Rust 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) and [Go v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) are published independently. The native packages share portable observation v1.

| Package | Framework and toolchain | Guide |
| --- | --- | --- |
| PHP | CI-tested: PHP 8.3/8.4/8.5 with Laravel 12; PHP 8.4/8.5/8.6 with Laravel 13. PHP 8.3/Laravel 13 is not in the current matrix. | [PHP installation](../php/installation.md) |
| Rust | Crate 0.5.0 requires exactly Laravel Rust 0.7.0. Crate 0.4.1 supports Laravel Rust 0.5.x. Crate 0.3.0 supports Laravel Rust 0.4.x. Crate 0.2.1 requires Laravel Rust `>=0.2.0, <0.3.0`; Rust 1.99+ (1.99.0 and 1.100.1 tested). Historical 0.1.0 requires Laravel Rust `=0.1.5`. | [crate 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) · [crate 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) · [crate 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0) · [crate 0.2.1](https://crates.io/crates/laravel-auditor/0.2.1) · [Rust guide](../rust/index.md) |
| Go | Module v0.4.1 targets Laravel Go v0.5.0 and the published module is [verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920). Module v0.3.0 targets Laravel Go v0.4.0. Module v0.2.1 targets Laravel Go v0.2.0 after its breaking authorization callback changes; Go 1.27+ (1.27.0 and 1.27.5 tested). Historical v0.1.0 targets Laravel Go v0.1.1. | [module v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) · [module v0.3.0](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0) · [module v0.2.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1) · [Go guide](../go/index.md) |

Laravel 13's [official PHP support range](https://laravel.com/php/docs/13.x/releases) is PHP 8.3–8.5; the PHP 8.6 job checks package compatibility beyond supported versions.

Native integrations target the official [Laravel Rust](https://github.com/laravel/rust-framework) and [Laravel Go](https://github.com/laravel/go-framework) projects, not unrelated Laravel-inspired frameworks.

## Ownership and packaging

- Root composer.json, src/, config/, resources/auditor/, resources/boost/, tests/ and workbench/ retain existing PHP behavior and public interfaces.
- contracts/ owns portable observation v1, its semantics and common methodology. Existing resources/auditor/schema/ owns canonical finding/report/baseline/change-review schemas.
- conformance/ owns 65 comparison fixtures and 7 raw-input fixtures, plus a repository-only oracle. Native implementations test against the same expected outcomes.
- packages/rust/ and packages/go/ own native integration, commands, collectors and skills. The deterministic packages/sync-native-resources.py script copies the explicit allowlist of shared resources into each package. Check-only mode verifies exact bytes; package runtime never reads from a repository parent directory.
- PHP git archives exclude native packages, contracts and repository-only conformance files. Composer source installs can contain the complete repository. Native archive and clean-room consumer tests verify independent distribution.

No shared executable core, FFI, cross-language subprocess bridge, telemetry or mandatory cross-language runtime is introduced.

## Capabilities and differences

| Evidence or workflow | PHP | Rust | Go |
| --- | --- | --- | --- |
| Route and middleware evidence | PHP snapshots and collectors | Portable observation | Portable observation |
| Authorization | PHP registry and policy metadata | Selected Rust source evidence | Selected Go source evidence |
| Database shape | Optional PHP schema snapshot | Opt-in catalog | Opt-in catalog |
| Migrations | Structural and selected PHP source review | Registered, declared and applied evidence; selected source indicators | Registered, declared and applied evidence; selected source indicators |
| Dependencies | Composer/npm context and advisory exports | Resolved Cargo metadata | Resolved Go module build list |
| Findings and baselines | Existing reports and v1/v2 baselines | Native JSON reports and baseline comparison | Native reports and v1/v2 baseline comparison |
| Unified review | PHP review, provenance, Git scope and CI gate | Native review combines portable comparison and supplied findings/artifacts; migration source and risk indicators remain separate | Native portable review combining supplied evidence |
| Agent setup | Boost, standalone skills and MCP | Native Codex and Claude skills | Native Codex, Claude Code and Copilot skills |

Full PHP workflow parity is not claimed. Native commands have different flags and artifact formats. Consult each native guide for exact commands, disclosure configuration and unsupported features. PHP snapshot v1 is not portable observation v1. Compare portable observations only when producer language/framework, section scope and intended application environment match; this is not cross-framework equivalence verification.

## Evidence boundaries

Rust database features enumerate registered migrations through `MigrationsInternals::by_name` in `laravel-rust-database`. The [weekly Rust workflow](https://github.com/MrPunyapal/laravel-auditor/actions/workflows/rust.yml) checks the exactly pinned framework against the official app and verifies registered migration names; newer versions require human review. A change to that internal trait requires review. Source declarations and applied ledger entries cannot establish registration.

Native capture boots trusted application code. Explicitly enable audit integration only in development/test builds, using an optional application Cargo feature or a Go build tag. Default production builds exclude Auditor when the documented registration pattern is used. Optional dependencies can remain in manifests or lockfiles without being linked.

Route metadata cannot establish complete effective middleware, precedence or authorization. Source inspection is limited to selected recognizable declarations and calls, never execution of migration source. Catalogs can have restricted visibility, particularly MySQL/MariaDB; unsupported or redacted data must remain partial or unavailable. Dependencies require local resolution metadata; unknown replacement identities remain partial. Collectors exclude database rows, raw credentials and source dumps. Review disclosure policies and caller-supplied findings before sharing artifacts. A comparison of incomplete evidence is not a clean audit.

## Release and validation

Each package has its own release version. PHP root tags remain unchanged; Rust uses namespaced Git tags and Cargo versions, and Go uses module-directory tags. The [release preparation guide](releasing.md) defines candidate versions, registry checks, tag isolation, packaging verification and the manual approval boundary.

The implementation was validated through shared fixtures, the PHP compatibility matrix, native integration and database fixtures, production exclusion, privacy regressions and clean-room package installation. Review the [combined main workflows](https://github.com/MrPunyapal/laravel-auditor/actions) for the exact tested commit and toolchains. New releases require verification of their own candidate commit.
