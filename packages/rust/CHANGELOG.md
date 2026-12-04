# Laravel Auditor for Rust — Changelog

## Unreleased

- Support Laravel Rust 0.2.x with a compatible dependency range. The minimum framework line moves from 0.1.x to 0.2.x because Cargo treats those pre-1.0 framework APIs as distinct crate types; applications on 0.1.x must remain on the previous Auditor release.
- Validate the packaged crate against the official Laravel Rust 0.2.0 application and run a weekly latest-compatible framework check.

## [0.1.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.1.0) — 2026-12-03

- Native development-only Laravel Rust service provider and console commands, with optional application feature registration and verified production exclusion.
- Portable observation v1 validation, normalization and comparison, including shared conformance fixtures.
- Opt-in route and middleware evidence, database catalog inspection, resolved Cargo metadata, selected authorization and migration evidence, and migration risk indicators.
- Shared findings reports, v1/v2 baseline comparison, and embedded native Codex and Claude audit skills.
- Independent Cargo distribution with embedded schemas, methodology and resources; packaged-crate clean-room application tests.

Targets Laravel Rust 0.1.5 and Rust 1.99+. Observations can be partial or unavailable; structural signals do not establish effective authorization, security or deployment safety. The PHP unified review, CI severity gate, MCP, SARIF and GitHub annotations are not Rust features. See README.md for exact scope and setup.

Published to crates.io on 2026-12-03 as laravel-auditor 0.1.0.
