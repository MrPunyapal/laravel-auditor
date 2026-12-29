---
title: Laravel Auditor
description: Evidence-first audit tooling for Laravel PHP, Rust and Go applications.
order: 1
slug: index
---

Laravel Auditor equips existing coding agents and developers with structured evidence, audit knowledge and a repeatable review workflow. It is an early 0.x development tool, not an autonomous scanner, production monitor or automatic fixer. The agent remains responsible for application-specific reasoning and verification.

<span id="why-it-exists" aria-hidden="true"></span>
<span id="who-is-it-for" aria-hidden="true"></span>

<span id="choose-your-framework" aria-hidden="true"></span>
## Choose your Laravel implementation

<span id="what-the-package-provides" aria-hidden="true"></span>
<span id="quick-start" aria-hidden="true"></span>

| Package | Published version | Framework and toolchain | Start here |
| --- | --- | --- | --- |
| PHP | [v0.11.1](https://packagist.org/packages/mrpunyapal/laravel-auditor#v0.11.1) | Laravel 12/13; see tested matrix | [PHP installation](../php/installation.md) |
| Rust | [0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) | Laravel Rust exactly 0.7.0 on Rust 1.99+. [0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) supports Laravel Rust 0.5.x. [0.3.0](https://crates.io/crates/laravel-auditor/0.3.0) supports Laravel Rust 0.4.x. [0.2.1](https://crates.io/crates/laravel-auditor/0.2.1) supports Laravel Rust 0.2.x. Historical 0.1.0 requires Laravel Rust `=0.1.5` | [Rust installation](../rust/installation.md) |
| Go | [v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) | Laravel Go v0.5.0 baseline on Go 1.27+; [public v0.4.1 consumer verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920). [v0.3.0](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0) targets Laravel Go v0.4.0. [v0.2.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1) targets Laravel Go v0.2.0. | [Go installation](../go/installation.md) |

Use the documentation switcher to move between implementations. All three are published independently; their commands, scopes, integrations and artifact formats differ.

<span id="how-it-works" aria-hidden="true"></span>
<span id="what-the-ai-agent-provides" aria-hidden="true"></span>
## How an audit works

Discover → Scope → Investigate → Verify → Report.

Collect facts from the application, scope relevant domains, investigate source and evidence, verify consequences, and report only substantiated findings. Structural observations and migration indicators are not vulnerabilities by themselves. Distinguish severity from confidence and incomplete evidence from evidence of absence.

<span id="what-it-does-not-do" aria-hidden="true"></span>
## Evidence and limitations

Native packages implement portable observation v1. PHP snapshots have their own contract. Compare observations from the same application, intended environment and compatible scope; cross-framework snapshots are not interchangeable.

Install only for development and audit trusted application code. Application boot can execute application-defined behavior even when Auditor itself collects read-only evidence. Review artifact contents before sharing.

<span id="next" aria-hidden="true"></span>
## Explore

- [Architecture and compatibility](architecture.md)
- [Methodology and evidence contracts](methodology.md)
- [Roadmap](roadmap.md)
- [Contributing](contributing.md)
- [Release preparation](releasing.md)
