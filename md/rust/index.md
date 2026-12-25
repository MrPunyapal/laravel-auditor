---
title: Laravel Auditor for Rust
description: Development-only Laravel Rust evidence collection and agent-assisted review.
order: 1
slug: index
---

Laravel Auditor captures structural evidence from a booted Laravel Rust application and supports audits performed by developers and existing coding agents. [Auditor 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) supports Laravel Rust `>=0.5.0, <0.6.0` and Rust 1.99 or later. For Laravel Rust 0.4.x, use [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, use Auditor 0.2.1. Verify a single 0.5.x framework with `cargo tree --features auditor -i laravel-rust`. The provider registers console commands only.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.
