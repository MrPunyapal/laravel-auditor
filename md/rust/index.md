---
title: Laravel Auditor for Rust
description: Development-only Laravel Rust evidence collection and agent-assisted review.
order: 1
slug: index
---

Laravel Auditor captures structural evidence from a booted Laravel Rust application and supports audits performed by developers and existing coding agents. [Auditor 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0 and Rust 1.99 or later. For Laravel Rust 0.5.x, keep [Auditor 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1). For Laravel Rust 0.4.x, use [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, use Auditor 0.2.1. Verify a single framework and database component version, 0.7.0, with `cargo tree --features auditor -i laravel-rust` and `cargo tree --features auditor -i laravel-rust-database` when database features are enabled. The provider registers console commands only.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.
