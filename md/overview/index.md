---
title: Laravel Auditor
description: Evidence-first audit tooling for Laravel PHP, Rust and Go applications.
order: 1
slug: index
---

Laravel Auditor equips existing coding agents and developers with structured evidence, audit knowledge and a repeatable review workflow. It is an early 0.x development tool, not an autonomous scanner, production monitor or automatic fixer. The agent remains responsible for application-specific reasoning and verification.

## Choose your Laravel implementation

| Package | Published version | Framework and toolchain | Start here |
| --- | --- | --- | --- |
| PHP | [v0.8.0](https://packagist.org/packages/mrpunyapal/laravel-auditor) | Laravel 12/13; see tested matrix | [PHP installation](../php/installation.md) |
| Rust | [0.1.0](https://crates.io/crates/laravel-auditor) | Laravel Rust 0.1.5; Rust 1.99+ | [Rust installation](../rust/installation.md) |
| Go | [v0.1.0](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.1.0) | Laravel Go 0.1.1; Go 1.27 | [Go installation](../go/installation.md) |

Use the documentation switcher to move between implementations. All three are published independently; their commands, scopes, integrations and artifact formats differ.

## How an audit works

Discover → Scope → Investigate → Verify → Report.

Collect facts from the application, scope relevant domains, investigate source and evidence, verify consequences, and report only substantiated findings. Structural observations and migration indicators are not vulnerabilities by themselves. Distinguish severity from confidence and incomplete evidence from evidence of absence.

## Evidence and limitations

Native packages implement portable observation v1. PHP snapshots have their own contract. Compare observations from the same application, intended environment and compatible scope; cross-framework snapshots are not interchangeable.

Install only for development and audit trusted application code. Application boot can execute application-defined behavior even when Auditor itself collects read-only evidence. Review artifact contents before sharing.

## Explore

- [Architecture and compatibility](architecture.md)
- [Methodology and evidence contracts](methodology.md)
- [Roadmap](roadmap.md)
- [Contributing](contributing.md)
- [Release preparation](releasing.md)
