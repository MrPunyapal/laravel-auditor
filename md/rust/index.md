---
title: Laravel Auditor for Rust
description: Development-only Laravel Rust evidence collection and agent-assisted review.
order: 1
slug: index
---

Laravel Auditor captures structural evidence from a booted Laravel Rust application and supports audits performed by developers and existing coding agents. The published crate 0.2.0 supports Laravel Rust `>=0.2.0, <0.3.0` and Rust 1.99 or later. The previous crate 0.1.0 requires exactly Laravel Rust `=0.1.5`. Laravel Rust 0.1.x is outside this compatibility range because Cargo treats the two framework lines as separate pre-1.0 APIs. The provider registers console commands only.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.
