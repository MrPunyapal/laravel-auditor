# Laravel Auditor for Rust — Changelog

## [0.5.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.5.0) - 2026-12-29

- Require exactly Laravel Rust 0.7.0 for the framework integration. The database features use the matching 0.7.0 database component. Rust 1.99 remains the minimum. For Laravel Rust 0.5.x, keep Auditor 0.4.1.
- Check the packaged crate in the official 0.7.0 starter and verify shared registry dependencies, production exclusion and database evidence. Portable observation v1 is unchanged.

## [0.4.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.4.1) - 2026-12-25

- Count policy methods of every visibility as ability candidates and exclude the `before` hook (#101).
- Recognize `#[validate(authenticated)]` on named-field input structs as a request authorization check. Public inputs and field rules do not count as authentication checks (#105).
- Authorization ordinals can shift. Capture both sides of a comparison with the same Auditor version. Portable observation v1 is unchanged.

## [0.4.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.4.0) - 2026-12-22

- Target Laravel Rust 0.5.x on Rust 1.99+, upgrading the framework and database component together. Continue using Auditor 0.3.0 with Laravel Rust 0.4.x.
- Include optional read-only Git provenance in change reviews without embedding raw source or authenticating evidence.
- Update the official application fixture and compatible-patch qualification for Laravel Rust 0.5.0. Portable observation v1 and the PHP/Go editions remain unchanged.

## [0.3.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.3.0) — 2026-12-18

- Target Laravel Rust 0.4.x on Rust 1.99+. Use Auditor 0.2.1 with Laravel Rust 0.2.x.
- Use the unified connection, row and structured database errors. Keep registered migrations through the database component’s internal enumeration trait.
- Recognize the session table migration and verify the framework API fallback, single dependency resolution and default-build exclusion against the official v0.4.0 application. Portable observation v1 is unchanged.

## [0.2.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.2.1) — 2026-12-06

- Correct the crate README to describe this package version and use its registry installation requirement.
- Add archive checks that reject stale publication notices and incorrect or local-only installation instructions.
- No runtime behavior, framework requirements or public APIs changed.

## [0.2.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.2.0) — 2026-12-05

- Support Laravel Rust 0.2.x with a compatible dependency range (`>=0.2.0, <0.3.0`). The previous Auditor 0.1.0 requires exactly Laravel Rust 0.1.5; this is a breaking framework compatibility change because Cargo treats the pre-1.0 framework lines as distinct crate types.
- Validate the packaged crate against the official Laravel Rust 0.2.0 application and run a weekly latest-compatible framework check.

This breaking compatibility release requires Rust 1.99+ and supports Laravel Rust `>=0.2.0, <0.3.0`; Auditor 0.1.0 required exactly Laravel Rust `=0.1.5`. Published to crates.io on 2026-12-05 as `laravel-auditor` 0.2.0.

## [0.1.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.1.0) — 2026-12-03

- Native development-only Laravel Rust service provider and console commands, with optional application feature registration and verified production exclusion.
- Portable observation v1 validation, normalization and comparison, including shared conformance fixtures.
- Opt-in route and middleware evidence, database catalog inspection, resolved Cargo metadata, selected authorization and migration evidence, and migration risk indicators.
- Shared findings reports, v1/v2 baseline comparison, and embedded native Codex and Claude audit skills.
- Independent Cargo distribution with embedded schemas, methodology and resources; packaged-crate clean-room application tests.

Targets Laravel Rust 0.1.5 and Rust 1.99+. Observations can be partial or unavailable; structural signals do not establish effective authorization, security or deployment safety. The PHP unified review, CI severity gate, MCP, SARIF and GitHub annotations are not Rust features. See README.md for exact scope and setup.

Published to crates.io on 2026-12-03 as laravel-auditor 0.1.0.
