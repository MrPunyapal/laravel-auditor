# overview

# Laravel Auditor

> Evidence-first audit tooling for Laravel PHP, Rust and Go applications.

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


---

# Architecture and compatibility

> Independent PHP, Rust and Go packages with shared evidence contracts and explicit coverage boundaries.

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


---

# Methodology and evidence contracts

> Shared audit workflow, confidence, disclosure and portable evidence boundaries.

## Workflow

1. Discover deterministic evidence about the application and its available collectors.
2. Scope the relevant audit domains; explicitly record unavailable or excluded evidence.
3. Investigate source and collected facts. Trace the actual application behavior, not assumed framework defaults.
4. Verify suspected consequences using independent evidence where possible.
5. Report structured findings with evidence, severity, confidence and a recommendation.

## Severity and confidence

Severity expresses the consequence of a finding; confidence expresses how strongly available evidence supports it. Do not inflate severity to compensate for uncertainty. A structural change, migration signal or missing observation is not sufficient to establish an exploitable defect.

## Artifact contracts

The repository owns canonical [portable observation contracts](https://github.com/MrPunyapal/laravel-auditor/tree/main/contracts) and [finding/report/baseline schemas](https://github.com/MrPunyapal/laravel-auditor/tree/main/resources/auditor/schema). PHP snapshots and PHP change-review artifacts are separate from native portable observation v1. Native review envelopes also differ; see [PHP findings](../php/findings.md), [Rust review](../rust/change-review.md), and [Go review](../go/change-review.md).

Portable comparisons require matching producer language/framework, scope and observed sections. Use the same application and intended environment. Partial, failed, unsupported and not-requested sections cannot establish absence of changes. A comparison is not a clean audit, and an absent finding ID is not proof of remediation.

## Privacy and disclosure

Audit only trusted development applications. Boot may execute application code. Prefer read-only accounts or disposable fixtures where supported. Do not export credentials, application rows, raw source or raw driver errors. Application-controlled identifiers, route literals, dependency identities and caller-supplied findings can still be sensitive. Review artifacts and configured disclosure policies before sharing them.

See [architecture and compatibility](architecture.md) for ownership and implementation-specific evidence boundaries.


---

# Future scope

> Features that may influence architecture but are not part of V1.

For the prioritized development plan and proposed release milestones, see the [development roadmap](roadmap.md). The ideas below may influence later versions; they are not commitments.

## Legacy and standalone support

- **F1: Legacy runner** — Audit older Laravel applications without forcing PHP or Laravel upgrades.
- **F2: Standalone CLI** — A package-runner style command for projects whose runtime is too old for the current package.

## Agent and runtime improvements

- **F8: Runtime verification** — Safe, opt-in checks that turn likely findings into confirmed ones by observing actual behavior.

## Remediation

- **F3: Auto-fix / remediation** — Turn a verified finding into a proposed fix, tests, and a patch. Any implementation must require explicit user approval and stay read-only by default.

## CI and baselines

- **F4: CI policies** — Ignored findings and trend tracking. Status-aware baselines support opt-in severity increase and reopen checks.

## Audit depth

- **F5: More domains** — Deployment, observability, API design domains — only when they stay evidence-first.
- **F6: Deeper ecosystem packs** — Tailwind, Passport, PHPUnit-specific packs — only when they stay evidence-first.

## Reporting

- **F7: Richer reporting** — HTML output, PR comments, TUI, IDE integration. SARIF and GitHub Actions annotations are already available.

## Broader scope

- **F9: Organization policy packs** — Multi-tenant or organization-level rule configuration.
- **F10: Agent profiler** — Understand which agents produce the best findings.
- **F11: Other-framework auditors** — Separate products for non-Laravel frameworks.

## Constraints that survive

These principles apply regardless of which features ship:

- Agent-agnostic core
- Boost optional
- Evidence over guesses
- Read-only by default
- Few high-quality rules
- Never claim more certainty than the evidence supports


---

# Contributing

> How to work on Laravel Auditor locally, including documentation.

Thank you for considering contributing to Laravel Auditor. Please also read [CONTRIBUTING.md](https://github.com/mrpunyapal/laravel-auditor/blob/main/.github/CONTRIBUTING.md).

## Local setup

```bash
composer install
composer build
```

The `build` command sets up the workbench with a SQLite database and runs migrations.

## Run the full validation suite

```bash
composer test
```

This runs PHPStan, Pint, type coverage, and Pest in sequence.

## Individual checks

```bash
composer lint          # Fix code style with Pint
composer lint:check    # Check code style without modifying
composer analyse       # Static analysis with PHPStan
composer test:unit     # Run Pest tests in parallel
composer test:types    # Type coverage (must be 100%)
```

## Documentation

Markdown source lives in `md/overview/`, `md/php/`, `md/rust/` and `md/go/`. Each is an independent Docsmith hub entry. The static site is generated into `docs/` with [Docsmith](https://github.com/MrPunyapal/docsmith).

```bash
composer docs:build
```

**Do not edit `docs/` directly.** Edit the Markdown source in `md/` and rebuild.

### Adding a page

1. Create `md/<hub>/your-page.md` with frontmatter:
   ```yaml
   ---
   title: Your Page
   description: What this page covers.
   og_title: Social title for the page
   og_description: Social description for the page
   order: 11
   slug: your-page
   ---
   ```
2. Run `composer docs:build`.
3. Keep the slug identical to the Markdown filename (flat pages only in the current hub finalizer). The page appears in the navigation based on its `order` value.

### Open Graph images

One Open Graph cover image is generated for each hub; page-specific title and description metadata remain available. They need Node.js, Playwright, and capturist installed once:

```bash
npm install
npx playwright install chromium
```

Set `DOCS_CAPTURE_OG=0` to skip capture (for example, in environments without Node.js).

Page-specific social titles and descriptions use `og_title` and `og_description` frontmatter. A capture-disabled build omits generated image metadata for missing PNG files.

### Docsmith

If Docsmith is missing a feature this package needs, contribute it upstream in [mrpunyapal/docsmith](https://github.com/MrPunyapal/docsmith) rather than forking the builder.

## Shared multi-language foundation

See [multi-language architecture](architecture.md) for native-package scope and ownership. Run the repository-only [conformance check](https://github.com/MrPunyapal/laravel-auditor/tree/main/conformance) when updating shared contracts or fixtures. PHP v0.8.0, Rust 0.3.0 and Go v0.3.0 are independently published. Earlier Rust 0.2.0 and Go v0.2.0 releases targeted Laravel 0.2.


---

# Development roadmap

> Planned milestones for evidence-based Laravel change review, verification, and security intelligence.

# Development roadmap

Last reviewed: 2026-12-18. Latest published PHP release: [v0.8.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/v0.8.0).

Our goal is to help developers answer: **What changed in my Laravel application, what could break, and what evidence supports that conclusion?**

The milestones below are proposals, not release commitments or delivery dates. Version numbers may change based on compatibility, feedback, and implementation evidence. Existing coding agents remain responsible for application-code reasoning; Auditor provides deterministic evidence and a repeatable review workflow.

## Already shipped

- [x] v0.3.0: Composer advisory exports, optional lockfile and production-only auditing, npm audit context, and additional evidence-first security rules.
- [x] v0.4.0: Route and authorization snapshots, optional schema snapshots, structural comparisons, and GitHub Actions annotations.
- [x] v0.5.0: Migration risk indicators, opt-in migration source review, conditional database-driver guidance, and historical findings baselines.
- [x] v0.6.0: Read-only `auditor:review` combining saved snapshots, optional schema risks, and supplied findings/baselines in JSON. Verified PHP 8.6 compatibility with Laravel 13.

Current commands and limitations are documented in [Change review](../php/change-review.md), [Findings and reports](../php/findings.md), [Context snapshots](../php/snapshots.md), and [Migration risk indicators](../php/migration-risk.md).

## v0.7.0 — Practical pull request change review

These features were released in PHP v0.7.0.

- [x] **Regression-aware baselines.** Version 2 records lifecycle status. Opt in to CI checks for increases in severity and reopened findings, in addition to new findings. Existing baselines and the default policy remain supported.
- [x] **Human-readable reports.** Change review supports Markdown and terminal text alongside its versioned JSON report.
- [x] **Snapshot provenance.** Opt-in Git, route cache, and runtime metadata helps compare the conditions under which snapshots were captured. The metadata is unsigned.
- [x] **Unified migration review.** Explicitly select registered migration source and request database guidance when both snapshots include schema evidence.
- [x] **Git-aware artifact review.** Associate explicitly supplied clean snapshots with the local merge base and HEAD. Changed paths are reported separately from complete findings.
- [x] **GitHub Actions example.** Consume trusted artifacts and run separate structural review and findings policy steps. Annotations are optional.

See the [change review guide](../php/change-review.md) for how to capture evidence, review differences, and configure the CI gate.

## Multi-language milestone — released

- [x] Shared portable observation v1, methodology and 72 conformance fixtures.
- [x] Native Go and Rust integrations, development-only registration and production exclusion.
- [x] Independent packaging and resource synchronization, preserving PHP public interfaces.
- [x] Final release readiness and PHP, Rust and Go publications.
- [x] Release Rust 0.3.0 and Go v0.3.0 for Laravel 0.4 and check for new stable framework lines daily.

PHP v0.8.0 marks the repository and distribution transition, not completion of the deeper PHP verification features below. Rust 0.3.0 and Go v0.3.0 support the Laravel 0.4 frameworks. Rust 0.2.1 and Go v0.2.1 remain available for applications on 0.2. See [architecture](architecture.md) and [release preparation](releasing.md).

## Next PHP feature milestone — Deeper Laravel-specific verification (version to be decided)

Extend the existing review contract incrementally rather than introduce unrelated scanners.

- [ ] Configuration compatibility changes using allowlisted, non-secret metadata; no environment values or credentials.
- [ ] Dependency changes using committed lockfile data, including direct/transitive version changes and available advisory context; do not confuse outdated versions with vulnerabilities.
- [ ] Queue, event/listener, and scheduler metadata comparisons, with explicit limits for dynamic registration and runtime behavior.
- [ ] Authorization regression evidence beyond route metadata where it is safe and reproducible; distinguish changed policies/middleware from a demonstrated authorization bypass.
- [ ] Regression fixtures for supported Laravel patterns and database drivers, with coverage boundaries documented.

Exit criteria: new sections are optional, deterministic, versioned where necessary, and distinguish unavailable or unsupported data from unchanged data.

## Subsequent milestone — Optional security intelligence (version to be decided)

Build on existing Composer auditing instead of duplicating Composer or npm scanners.

- [ ] Evaluate advisory enrichment using GitHub Security Advisories and OSV; match and deduplicate CVE, GHSA, and ecosystem advisory identifiers.
- [ ] Enrich applicable findings with CISA Known Exploited Vulnerabilities (KEV) and FIRST EPSS metadata. Keep exploitation probability and known exploitation separate from severity and application-specific exploitability.
- [ ] Verify affected and patched version ranges, including transitive dependencies; offer actionable upgrade guidance without installing or updating packages.
- [ ] Explore Laravel-specific applicability checks grounded in actual code and configuration.

Before implementing any external provider, verify current terms, licensing/attribution, API limits, freshness, caching, timeout/failure behavior, and privacy implications. Network access must be explicit for new integrations, optional, and free of required paid services. Unavailable or stale intelligence must not imply a clean audit.

## Proposed v1.0.0 — Mature verification workflow

Treat 1.0 as a quality and compatibility milestone, not a feature-count target.

- [ ] Stabilize and document public command, config, MCP, finding, snapshot, baseline, and review contracts with a migration policy.
- [ ] Provide controlled, opt-in runtime verification in isolated test environments; no production mutations, no automatic execution of untrusted code, and no claims beyond observed behavior.
- [ ] Evaluate representative Laravel applications using reproducible fixtures and independent expected outcomes; measure false positives, missed findings, coverage, and limitations without inventing benchmarks.
- [ ] Validate Laravel Boost and standalone agent integrations, supported PHP/Laravel combinations, and database-driver behavior.
- [ ] Publish practical end-to-end examples and contributor guidance.

Automatic remediation remains a separate, approval-based future investigation, not a prerequisite for 1.0. See [Future scope](future.md) for other deferred ideas.

## Engineering principles

- Evidence over guesses; severity and confidence are distinct.
- Read-only auditing by default. Report structural observations as observations, not confirmed vulnerabilities or deployment guarantees.
- Agent-agnostic, with optional Laravel Boost integration. Deterministic review features should not require an AI service.
- Free and open-source core; no mandatory paid APIs, hosted service, or telemetry.
- Prefer existing abstractions, small atomic PRs, explicit unknown states, and backward-compatible additions.
- Never execute untrusted migration source or silently run historical application revisions.
- Every feature needs focused regression tests, updated source documentation, and passing applicable CI checks (PHPStan, Pint, Pest, type coverage, supported PHP/Laravel/OS combinations). Rebuild generated documentation via the existing workflow.
- Reassess the roadmap after each milestone using real developer feedback and verified evidence.


---

# Release preparation

> Verify and independently publish Laravel Auditor packages after explicit maintainer authorization.

# Release preparation

This guide is a maintainer runbook for independent package releases. Published versions are recorded below; future publications still require explicit maintainer authorization.

| Distribution | Published version | Tag | Notes |
| --- | --- | --- | --- |
| Composer | v0.11.1 | [v0.11.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/v0.11.1) | [Packagist](https://packagist.org/packages/mrpunyapal/laravel-auditor#v0.11.1); [fresh Composer dist install](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52605689739/job/162782703965) verified with Laravel 13.49.0 and Boost 2.11.2 |
| Cargo | 0.5.0 | [rust/v0.5.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.5.0) | [crates.io](https://crates.io/crates/laravel-auditor/0.5.0) · Laravel Rust exactly 0.7.0 and Rust 1.99+; Trusted Publishing, archive and [clean registry consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) verified |
| Go modules | v0.4.1 | [packages/go/v0.4.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.4.1) | [Go module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) · Laravel Go v0.5.0 baseline and Go 1.27+; public proxy and [clean Laravel Go 0.7.0 consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920) verified |

### Previous native releases

| Distribution | Version | Tag | Notes |
| --- | --- | --- | --- |
| Cargo | 0.4.1 | [rust/v0.4.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.4.1) | [crates.io](https://crates.io/crates/laravel-auditor/0.4.1) · Laravel Rust 0.5.x and Rust 1.99+ |
| Cargo | 0.4.0 | [rust/v0.4.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.4.0) | [crates.io](https://crates.io/crates/laravel-auditor/0.4.0) · Laravel Rust 0.5.x and Rust 1.99+ |
| Cargo | 0.3.0 | [rust/v0.3.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.3.0) | [crates.io](https://crates.io/crates/laravel-auditor/0.3.0) · Laravel Rust 0.4.x and Rust 1.99+ |
| Go modules | v0.4.0 | [packages/go/v0.4.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.4.0) | [Go module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.0) · Laravel Go v0.5.0 and Go 1.27+ |
| Go modules | v0.3.0 | [packages/go/v0.3.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.3.0) | [Go module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0) · Laravel Go v0.4.0 and Go 1.27+ |
| Cargo | 0.2.1 | rust/v0.2.1 | Published on [crates.io](https://crates.io/crates/laravel-auditor/0.2.1); requires Laravel Rust `>=0.2.0, <0.3.0` and Rust 1.99+ |
| Go modules | v0.2.1 | packages/go/v0.2.1 | [Go module documentation](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1); targets Laravel Go v0.2.0 and Go 1.27+ |

Versions are independent from portable observation v1. The repository's historical root tags remain PHP versions. A Go subdirectory module must use its directory-prefixed version tag; v2+ also requires a corresponding module path suffix. See the [Go module reference](https://go.dev/ref/mod#vcs-version) and [Cargo publishing guide](https://doc.rust-lang.org/cargo/reference/publishing.html).

Rust 0.2.0 raises the framework minimum from Laravel Rust 0.1.5 to the 0.2.x line; Cargo treats these pre-1.0 framework lines as distinct crate types. Go v0.2.0 raises its minimum from Laravel Go v0.1.1 to v0.2.0. Neither of those native releases changed the PHP package version.

## Framework release alerts

[Native framework release alerts](https://github.com/MrPunyapal/laravel-auditor/actions/workflows/native-framework-alerts.yml) compares the crates.io index and public Go proxy with the checked-in native manifests daily. A default-branch manual run also creates issues. Pull requests only preview the results. Registry failures fail the job independently of the framework build.

Each newer stable minor or major line gets one maintenance issue per language. Keep its generated title when closing or deferring it so subsequent patch releases do not reopen the discussion. Review the upstream migration guide, update the official skeleton pin, check actual dependency resolution and rerun the package preflight before requesting approval. A notification never changes dependencies, creates tags or publishes a package.

## Required preflight

1. Fetch main and confirm the exact candidate SHA and clean working tree. Review all release-readiness changes. Verify that none of the intended tags already exist remotely. Do not replace any published tag.
2. Require successful PHP, Go, Rust and conformance workflows for the candidate, including database integration, package archives, clean-room consumers and default production build exclusion. Verify documentation build and deployment on the merged tree.
3. Before packaging, finalize each registry-facing README and changelog for the candidate version. Use that version's registry installation command as the primary example, with local source replacement only as secondary development guidance. Avoid publication-status claims in registry READMEs; keep actual availability in this runbook and the website. Build each package, inspect its real archive README, and run the archive README regression check before approving a tag.
4. Verify the shared copies with python3 packages/sync-native-resources.py --check. Review package contents for embedded resources, license and changelog, and confirm no repository-parent dependencies or secret/test credentials in distributions.
5. Run both non-publishing release preflight workflows on the exact candidate ref, supplying its full SHA as `candidate_sha`:
   - **Release preflight** checks crates.io version availability, rejects an existing `rust/v<version>` tag, inspects the actual crate archive README, and runs `cargo publish --dry-run` without uploading.
   - **Go release preflight** rejects an existing `packages/go/<version>` tag or a version already resolved by the public Go proxy, then installs the exact version from a disposable local tag and verifies the module archive and consumer builds. The local tag is confined to the temporary checkout.

   Both workflows use read-only repository permissions, do not persist checkout credentials, and do not publish or create remote tags. A registry or proxy lookup that fails, is blocked or has an ambiguous response does not establish availability. An unoccupied name is not a reservation; verify it again immediately before publication. If the crate name exists, confirm actual crates.io account ownership and publishing permissions before proceeding. The Rust preflight rejects an existing proposed crate version, including yanked versions. A successful lookup does not prove ownership.
6. Confirm that the candidate Rust version matches Cargo.toml, and that Go module identity matches go.mod. Test the intended versioned Go module in a disposable local clone using a temporary local tag, not a pushed tag. Existing clean-room CI demonstrates archive behavior, not public proxy/index propagation.
7. Review each independent changelog and exact release notes. Keep publication availability in website and release-status documentation; do not encode temporary publication state in registry README content.

## Revalidate packages without publishing

From a trusted checkout with the required toolchains and cached or approved dependencies, run the repository's existing PHP test and docs commands, native tests and package verification:

~~~sh
composer test
composer run docs:build
python3 packages/sync-native-resources.py --check
git archive HEAD | tar -tf -
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.5.0.crate --framework-version 0.7.0 --expected-framework-version 0.7.0
~~~

Run Go commands from packages/go:

~~~sh
go mod tidy -diff
go mod verify
go test ./...
go vet ./...
go test -race ./...
~~~

The Go workflow exercises a versioned nested module archive in a clean consumer, and the Rust workflow exercises the extracted crate. Follow package READMEs for disposable server database fixtures. Never run these integration tests against production data. The PHP conformance workflow inspects the root git archive. Composer source installs contain the complete repository; separately verify a real registry dist install after publication. No command above publishes a package.

## Release isolation and approval

The PHP changelog updater handles conventional root v-tags only and ignores namespaced native tags. Do not change that routing to make native tags fit the PHP updater. Keep native changelogs in their package directories; prepare a versioned entry before the authorized native release. Use package-specific release notes, not global auto-generated notes across unrelated tags. Keep native GitHub releases from replacing the PHP latest-release designation unless deliberately changing that convention.

Once explicitly authorized, tag only the exact reviewed commit, using the relevant package tag convention. Verify crate-name ownership or availability immediately before any Cargo upload; never publish to an unrelated registry. Publication requires separate maintainer authorization; the optional Rust pilot below uses a protected OIDC workflow instead of a permanent token. Rust's manifest restricts publication to crates.io. A package tag is itself a public release for Go consumers, even without a GitHub Release, so it requires authorization.

For PHP, publish the authorized conventional GitHub release, verify Packagist synchronization and a clean Composer install. For Go, verify the authorized nested tag via a fresh module consumer without a local replacement or stale cache. For Rust, verify the actual registry crate and clean consuming build after authorized upload. Verify tag and registry version associations, not just a successful upload message.

After each successful publication, update the corresponding release-status documentation and native changelog (if not already finalized). Rebuild docs and verify live navigation. Never announce a registry installation as available until the real registry or module download is confirmed. If any package fails publication, leave its status pending; do not roll back or overwrite an already published version. Release-preparation checks never publish packages; each approved release is tied to its reviewed source commit.

## Rust 0.5.0 Trusted Publishing record (completed)

**Published and verified** — [0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0. The owner-approved [protected publication](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52598502868) and [public registry consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) succeeded, and the [Rust GitHub release](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.5.0) points to the exact source. Registry archive SHA-256: `816b2e3f8505ac771b64d34397c91796d2d59affff8c0a4e9d526c3234c584d3`. Retain [0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) for Laravel Rust 0.5.x. This section records a completed release; never re-dispatch its workflow.

The Rust 0.4.1 pilot completed successfully on December 25, 2026 ([protected publishing run](https://github.com/MrPunyapal/laravel-auditor/actions/runs/51760125274), [public registry consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/51768840803)). The crate archive matched the exact reviewed source and a fresh consumer passed with and without framework support. Its [source commit](https://github.com/MrPunyapal/laravel-auditor/commit/45b92ece9d58110fb300edaab8f9159eaae5a4af) and publishing run are historical. Never dispatch that release again.

Before merging a change to the trusted workflow, the owner must confirm removal of the current trust mapping under the protected release procedure. Review the new control diff separately. Preparation, CI and a dry run grant no upload permission.

### Security controls for future releases (separate maintainer approval required)

1. In the repository's **Settings → Environments**, verify `rust-release`. Set MrPunyapal as the sole required reviewer, allow self-review for the sole maintainer, disable administrator bypass, and allow deployments only from the `main` branch. Add no secrets. This provides a second explicit human approval; it does not protect against compromise of the sole maintainer's account. If the required protections are unavailable, leave trust disabled.
2. In the existing `laravel-auditor` crate's [Trusted Publishing settings](https://crates.io/docs/trusted-publishing), configure the GitHub owner `MrPunyapal`, repository `laravel-auditor`, workflow filename `rust-publish.yml` and environment `rust-release`. Confirm the exact mapping; do not create a weaker mapping or store a long-lived API token.
3. Verify the [GitHub OIDC subject](https://docs.github.com/en/actions/reference/security/oidc). The public repository was created after July 15, 2026 and uses the default immutable subject format: expected `repo:MrPunyapal@53343069/laravel-auditor@1332984685:environment:rust-release`. The expected audience is `crates.io`, and workflow ref is `MrPunyapal/laravel-auditor/.github/workflows/rust-publish.yml@refs/heads/main`. These are documented expectations, not a live token proof. Never log a token.

### Historical owner-only release procedure (completed; do not repeat)

1. The [candidate source](https://github.com/MrPunyapal/laravel-auditor/commit/af3ec1f99d5e9eaa96c2928dd65a173bd13ec306) had tree `e0f4ba6e70901a1cf81e8852d1436c96b578869d`. The five pinned push workflows and the [manual preflight](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52252964793) succeeded on that exact commit on attempt 1.
2. After the control PR merged, the owner separately approved the full reviewed control and source SHA, version and tag.
3. The owner personally dispatched **Publish reviewed Rust crate** from `main`. An earlier dispatch failed safely on the exact-input guard before publication; the corrected run succeeded on its first attempt.
4. After the verification job passed, the owner personally reviewed the deployment and approved `rust-release`. Never automate this approval. Future releases require a new candidate and fresh authorization for both SHAs, version and tag; if main advances, stop and review it.

| Input | Value |
| --- | --- |
| `workflow_sha` | `9f1c6a0c0b247199d288bd56f3fbb2196e7184a3` (historical control commit) |
| `candidate_sha` | `af3ec1f99d5e9eaa96c2928dd65a173bd13ec306` |
| `version` | `0.5.0` |
| `tag` | `rust/v0.5.0` (published from the source commit) |

The read-only verification job checks the reviewed source tree, exact successful CI and same-commit release preflight, registry identity and owner, shared resources, archive README and Cargo dry-run. The publish job remains blocked until the owner manually reviews and approves the `rust-release` deployment in GitHub. Never automate that approval. It then rechecks the exact source, same lockfile resolution, current main, environment protection, approval and unoccupied version/tag before exchanging OIDC for a short-lived publish token. The normal Cargo publication retains package verification. A failed, ambiguous or rate-limited gate blocks upload; do not bypass it or rerun blindly.

The 0.5.0 registry confirmation, fresh consumer, Rust tag and non-Latest GitHub release are complete. For future versions, remove the trust mapping before retiring or modifying the release workflow or environment, require a newly reviewed candidate gate, and keep PHP Latest.

## Package-specific release notes

- PHP: prepare notes from the root changelog entry for the selected v-tag; keep native implementation details separate. Do not claim new PHP collectors or native support through Composer.
- Rust: prepare notes from packages/rust/CHANGELOG.md and its package guide.
- Go: prepare notes from packages/go/CHANGELOG.md and its package guide.

For a future nested Go module version, create and push its directory-prefixed tag (never a root v-tag). The v0.3.0 release used the following commands. Substitute a new version and an approved commit for the next release.

~~~sh
git tag -a packages/go/v0.3.0 <approved-candidate-sha> -m "Laravel Auditor Go v0.3.0"
git push origin refs/tags/packages/go/v0.3.0
~~~

Verify the tagged module from a fresh consumer using `go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0` without a local replacement. Go v0.4.1 resolves through the public proxy and passed the fresh Laravel Go 0.7.0 registry consumer check without changing its v0.5.0 baseline. Rust 0.4.1 and 0.5.0 are published from their respective reviewed source commits, with fresh registry consumers verified. For future releases, require explicit authorization, registry availability, owner permission checks and a successful Cargo dry run.

Native coverage limitations remain documented. No guarantee of audit completeness, security, or deployment safety is implied.

---

# php

# Laravel Auditor for PHP

> Evidence-based, agent-agnostic auditing tools and methodology for Laravel applications.

Laravel Auditor gives an existing AI coding agent the specialized knowledge, structured context, and repeatable methodology it needs to audit a Laravel application well.

It is an **early 0.x development tool**. It is **not** an autonomous scanner, a generic code-review prompt, or a replacement for Laravel Boost. You install it, open Claude / Codex / Cursor / Boost (or another agent), and ask it to audit. The agent remains the reasoning engine. Finding quality depends on that agent following the skill. Laravel Auditor provides the workflow, rules, finding schema, and read-only Laravel context tools.

PHP package requirements: **PHP 8.3+** and **Laravel 12 or 13**. See [tested combinations](../overview/architecture.md); Laravel 13 is tested with PHP 8.4–8.6, including PHP 8.6 compatibility testing beyond Laravel's published support ceiling. Documented command, config, MCP, finding, and rule interfaces are maintained for backward compatibility across 0.x releases.

This guide covers the PHP Composer package. See [releases](https://github.com/MrPunyapal/laravel-auditor/releases) for published versions and the [product overview](../overview/index.md) for Rust and Go.

## Why it exists

AI agents can already read a Laravel codebase. Ask one to "audit my app" without specialized methodology and you will likely get:

- **Guesses about framework behavior** instead of collected project facts. The agent assumes how a package works rather than checking the installed version and its actual configuration.
- **Style opinions reported as high-severity issues**. The agent flags a naming convention it dislikes as a security risk.
- **Invented vulnerabilities from uncommon patterns**. The agent reports a theoretical attack vector that does not apply to this application's actual setup.
- **Serious findings reported without verification**. The agent claims a missing authorization boundary without checking the routes, middleware, or policies.

Laravel Auditor gives the agent a repeatable audit workflow and deterministic project context so it is less likely to guess. Findings are only as good as the agent that follows the skill.

## How it works

The audit follows a structured flow. The agent drives each stage; Laravel Auditor provides the tools and knowledge at each step.

```text
Discover → Scope → Investigate → Verify → Report
```

**Discover.** The agent gathers deterministic project facts: PHP and Laravel versions, database engine, route surface, models, migrations, dependencies, authorization setup, tests, and ecosystem packages. These facts come from Laravel Auditor's context tools, not from guessing.

**Scope.** The agent selects which audit domains actually apply. A queue-less app does not need queue analysis. A pure API app does not need Blade template review.

**Investigate.** The agent examines source code, traces behavior across files, and cross-checks evidence against multiple sources. Rules describe what to look for and what evidence is required.

**Verify.** Before reporting a high-severity finding, the agent verifies it against actual routes, middleware, models, schema, config, or tests. If verification fails, the finding is labeled with lower confidence.

**Report.** The agent produces structured findings with evidence. Laravel Auditor renders them as Markdown, JSON, text, or SARIF, or emits GitHub Actions annotations.

## What the package provides

Laravel Auditor contributes seven things to the audit:

| Component | Purpose |
| --- | --- |
| **Skills** | Step-by-step audit workflows the agent follows |
| **Guidelines** | Principles that govern every finding (evidence-first, read-only, no severity inflation) |
| **Rules** | 87 audit criteria across 6 core domains, describing what to look for and what evidence is required |
| **Context collectors** | 13 read-only collectors that provide deterministic Laravel facts (routes, models, schema, etc.) |
| **MCP server** | A bridge that lets a supported AI agent call the context tools directly |
| **Finding schema** | A structured format for findings with severity, confidence, evidence, and recommendations |
| **Report and CI tooling** | Commands that render reports, emit GitHub Actions annotations, and gate CI on severity |

## What the AI agent provides

The agent provides the reasoning. It reads source code, traces behavior, evaluates context, applies judgment, and produces findings. Laravel Auditor does not replace the agent's intelligence — it focuses it.

## What it does not do

- **Not an autonomous service.** No AI runs without your trigger. You ask your agent to audit; the agent does the work.
- **Not a generic code reviewer.** Laravel Auditor is specifically designed for evidence-based Laravel auditing, not general code quality opinions.
- **Not a replacement for Laravel Boost.** When Boost is installed, Auditor extends it. When Boost is absent, Auditor works standalone.
- **Not a production monitor.** Auditor inspects code and configuration at a point in time. It does not observe runtime behavior.
- **Not an automatic fixer.** V1 is read-only. The agent recommends fixes; it does not apply them.

## Who is it for

Laravel developers who already use an AI coding agent (Claude Code, Codex, Cursor, Gemini, Boost, and similar) and want a more systematic, evidence-driven audit. If you have ever asked an agent to "review my Laravel app" and received a noisy list of opinions, this is for you.

It is not for teams that want a one-click scanner, a production monitor, or an automatic fixer.

## Quick start

```bash
composer require --dev mrpunyapal/laravel-auditor
```

Then either:

```bash
# With Laravel Boost installed:
php artisan boost:install

# Without Boost:
php artisan auditor:install --agents=claude_code
```

Open your AI agent and ask:

> Use the laravel-audit skill to audit this application. Discover the project first, scope the relevant domains, and report only evidenced findings.

The agent follows the skill workflow, uses the context tools to gather facts, applies the rules, and produces structured findings with evidence.

## Next

- [Installation](installation.md) — install and wire the package
- [Usage](usage.md) — commands, workflow, and reporting
- [Agent setup](agents.md) — connect to your specific AI agent


---

# Installation

> Install Laravel Auditor in a Laravel application with or without Laravel Boost.

This guide covers PHP. For official Laravel Rust or Go, use the [Rust guide](../rust/installation.md) or [Go guide](../go/installation.md). Rust and Go are published as independent packages and use their own registry installation and development-only integration; they are not installed through Composer or registered through Boost. See [multi-language architecture](../overview/architecture.md).

Laravel Auditor is an **early 0.x** development dependency. It is an engineering tool used during auditing, not a runtime requirement and not a scanner that runs on its own.

```bash
composer require --dev mrpunyapal/laravel-auditor
```

Requirements: PHP 8.3+ and Laravel 12 or 13. The tested matrix is PHP 8.3–8.5 with Laravel 12, and PHP 8.4–8.6 with Laravel 13; PHP 8.6 is compatibility testing beyond Laravel's published PHP 8.5 ceiling. After install, open your AI agent and ask it to use the `laravel-audit` skill. The agent does the reasoning; this package supplies the workflow and context.

## Decide your integration path

The installation path depends on whether your project uses Laravel Boost.

```text
Install Laravel Auditor
        │
        ├── Using Laravel Boost?
        │       └── Run boost:install / boost:update
        │
        └── Not using Boost?
                └── Run auditor:install --agents=...
```

**If Laravel Boost is already installed**, do not run `auditor:install`. Boost consumes Auditor's skills and guidelines directly from the package's `resources/boost/` directory. Running `auditor:install` would duplicate what Boost already provides.

## With Laravel Boost

```bash
php artisan boost:install
```

After package updates:

```bash
php artisan boost:update
```

During interactive setup, enable skills and guidelines and select `mrpunyapal/laravel-auditor` in the third-party list. Some Boost versions also offer new packages during interactive `boost:update`. Composer scripts and non-interactive updates can skip that prompt.

Run `php artisan auditor:status` from the app root. With Boost installed, it checks the `packages` list in the root `boost.json` without changing it. Review missing or invalid configuration before rerunning setup. The check skips symlinks and limits reads to 64 KiB plus one overflow byte. A selected package can still have missing skills. Verify the generated files for your agent and check MCP separately.

## Standalone (no Boost)

```bash
php artisan auditor:install --agents=claude_code
```

The standalone installer publishes skills and wires the selected agent. Interactive runs ask which agents to configure. Non-interactive runs with no `--agents`, no config, and no project markers wire nothing.

### What it does

The installer is idempotent and safe. It:

- detects whether Laravel Boost is already installed
- publishes skills, guidelines, schemas, and examples to `.ai/`
- asks which AI agent(s) the project uses (or resolves them automatically)
- writes thin adapter files that point the agent at the shared audit knowledge
- copies the `laravel-audit` skill into the agent's native skills directory
- registers the `laravel-auditor` MCP server for agents that support MCP
- publishes `config/laravel-auditor.php` when it is missing
- reports exactly what it created or left unchanged

### What it will not overwrite

The installer respects your project. It will not:

- overwrite user-owned files (like a `CLAUDE.md` you wrote yourself) unless you pass `--force`
- duplicate Boost setup when Boost is detected
- modify application code

### Agent selection

When run interactively, the installer asks which AI agents to configure (pre-selecting any that were detected). In non-interactive environments (CI, scripts), agents are resolved in this order:

1. The `--agents` option (if provided)
2. The `laravel-auditor.agents` config value
3. Project detection (looks for agent-specific files like `CLAUDE.md`, `opencode.json`, or `.github/copilot-instructions.md`)

When none of those resolve, no agents are wired. Re-run with `--agents` to attach skills and MCP for a specific tool. A `.github` or `.vscode` directory alone is not treated as Copilot.

Unknown `--agents` values are skipped with a warning. To wire an agent that is not in the built-in list, add it under `laravel-auditor.custom_agents` and pass that key to `--agents`. See [Agent setup](agents.md).

### Options

```bash
# Preview what would be created without writing anything:
php artisan auditor:install --dry-run

# Refresh Auditor-owned resources (skills, guidelines, adapters):
php artisan auditor:install --force

# Wire only specific agents:
php artisan auditor:install --agents=claude_code,opencode
```

`--force` refreshes Auditor-owned resources. It appends to user-owned files rather than overwriting them, unless the file already contains an `<!-- laravel-auditor -->` marker block, in which case it replaces that block.

## Publish tags

You can also publish individual resource groups with Artisan:

```bash
php artisan vendor:publish --tag="laravel-auditor"
php artisan vendor:publish --tag="laravel-auditor-config"
php artisan vendor:publish --tag="laravel-auditor-resources"
php artisan vendor:publish --tag="laravel-auditor-schema"
php artisan vendor:publish --tag="laravel-auditor-examples"
```

## Verify

After installation, confirm everything is wired correctly:

```bash
php artisan auditor:status
php artisan auditor:rules --applicable
```

`auditor:status` shows the package version, integration mode (Boost or standalone), audit domains, rule counts, and available context tools. `auditor:rules --applicable` lists only the rules that match your project's installed packages.

## Next

- [Agent setup](agents.md) — connect to your specific AI agent
- [Usage](usage.md) — audit workflow and commands
- [MCP tools](mcp.md) — register context tools with your agent


---

# Usage

> Run status, context, rules, reports, and CI with Laravel Auditor.

For application-code audits, ask your AI agent to use the `laravel-audit` skill. The agent reasons and writes findings. The dependency-only command below can also export Composer advisory findings without an AI agent.

## Audit workflow

A complete audit follows these steps:

### 1. Install

```bash
composer require --dev mrpunyapal/laravel-auditor
```

### 2. Connect the agent

With Boost: `php artisan boost:install` (re-run `php artisan boost:update` after package updates, or `boost:update --discover` to pick up newly installed packages). Without Boost: `php artisan auditor:install --agents=claude_code`. See [Installation](installation.md).

### 3. Register context tools (optional)

If your agent supports MCP, register the read-only context tools so the agent can call them directly:

```bash
php artisan auditor:mcp
```

For example, with Claude Code:

```bash
claude mcp add -s local -t stdio laravel-auditor php artisan auditor:mcp -q
```

The agent can also gather the same facts without MCP via `auditor:context`. See [MCP tools](mcp.md).

### 4. Ask the agent to audit

Give the agent a clear instruction:

> Use the laravel-audit skill to audit this application. Discover the project first, scope the relevant domains, and report only evidenced findings.

The agent follows the skill workflow: **Discover** deterministic facts, **Scope** the domains that apply, **Investigate** with source and context, **Verify** high-severity claims, and **Report** structured findings with evidence.

### 5. Render the report

The agent writes findings as JSON. Auditor renders them:

```bash
php artisan auditor:report --findings=storage/auditor-findings.json --format=markdown
```

### 6. Gate CI (optional)

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high
```

CI fails when an open finding meets or exceeds the severity threshold.

## Inspect the project

These commands help you understand what Auditor sees in your application.

```bash
php artisan auditor:status
php artisan auditor:context --list
php artisan auditor:context project_info
php artisan auditor:context subsystems
php artisan auditor:context changed_files
php artisan auditor:context review_scope
php artisan auditor:context routes --output=storage/auditor-routes.json
```

`changed_files` lists uncommitted paths — staged, unstaged, and untracked — so a review can be scoped to the work in progress instead of the whole application. It requires `git` on the host. When git or the repository is missing, the collector returns `available: false` with a `reason` rather than failing. That means the scope is unknown. A clean working tree returns zero files, which is a valid result.

`review_scope` is the default audit. `changed` is the same uncommitted set. `related` adds the view, test, or class those files directly use, and `scope` is the union. An agent reads `scope` and leaves the rest of the application alone. Ask for a whole-application audit when every file should be reviewed. A finding about a related file is still in the review, so render that findings file without `--dirty`. `--dirty` would drop it, because the related file may not be dirty itself.

Tune it with `changed_files.include_untracked`, `changed_files.ignore` (path prefixes), and `changed_files.max_files`.

From PHP:

```php
use LaravelAuditor\Facades\LaravelAuditor;

LaravelAuditor::collect('models');
LaravelAuditor::rules()->count();
```

The `models` collector skips constructors. Review the [model guard evidence](mcp.md)
before relying on `fillable` or `guarded` for an authorization decision.

For nested resources, check the optional [route binding scope](mcp.md) in `auditor:context routes`. A normalized URI can hide a custom binding key.

### Excluding generated skills

If generated skills dominate a review, publish the config with `php artisan vendor:publish --tag="laravel-auditor-config"` if needed. In `config/laravel-auditor.php`, keep the defaults under `changed_files` and append only paths you have verified are generated and safe to skip.

```php
'ignore' => [
    'vendor', 'node_modules', 'storage', 'bootstrap/cache',
    '.claude/skills', '.agents/skills', '.github/skills',
],
```

Each entry matches an exact path or its descendants from the application root. For example, `.github/skills` leaves `.github/skills-local` and `.github/workflows` visible. Keep hand-written skills and agent configuration in scope. Check the result with `php artisan auditor:context review_scope`.

The same list filters `changed_files`, both changed and related paths in `review_scope`, and the changed paths used by `auditor:report` and `auditor:ci` with `--dirty` or `--base`. An available, untruncated empty result means no in-scope changes. Ignored edits can still exist in Git.

## List rules

```bash
php artisan auditor:rules
php artisan auditor:rules --domain=security
php artisan auditor:rules --applicable
php artisan auditor:rules --json
```

`--applicable` hides ecosystem packs whose packages are not installed. For example, Livewire rules are hidden when Livewire is not a dependency.

## Render reports

Preview a report using bundled sample findings (not findings from your project):

```bash
php artisan auditor:report --example
```

Render a report from your own findings:

```bash
php artisan auditor:report --findings=storage/auditor-findings.json
php artisan auditor:report --findings=storage/auditor-findings.json --format=json
php artisan auditor:report --findings=storage/auditor-findings.json --format=sarif
php artisan auditor:report --findings=storage/auditor-findings.json --output=storage/auditor-report.md
```

Report formats: `markdown`, `json`, `text`, `sarif`, `github` (see [GitHub Actions annotations](github-annotations.md); this is not a full report).

Without `--findings` or `--example`, no findings are loaded; this is not a completed audit.

Reports include project facts, severity and domain counts, a **P0-P3 priority synthesis**, evidence, and recommendations. See [Findings and reports](findings.md).

## CI

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high --format=sarif --output=auditor.sarif
```

CI output formats: `text`, `json`, `sarif`, `github`.

The `--fail-on` threshold accepts: `critical`, `high`, `medium`, `low`, `info`.

## Scope a run to a branch or to uncommitted work

Both `auditor:report` and `auditor:ci` accept `--base` and `--dirty`. `--base` is the one that gates a pull request: it keeps findings that reference a file in the committed diff between the merge base of that ref and `HEAD`. `--dirty` keeps findings that reference an uncommitted file. Unrelated pre-existing findings then do not dominate the output or fail the build.

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --base=origin/main --fail-on=high
php artisan auditor:report --findings=storage/auditor-findings.json --base=origin/main
php artisan auditor:report --findings=storage/auditor-findings.json --dirty
php artisan auditor:ci --findings=storage/auditor-findings.json --dirty --fail-on=high
```

`--base=origin/main` works on a clean CI checkout because the commits are still there. The ref must already exist locally. In GitHub Actions, set `fetch-depth: 0` on `actions/checkout` so `origin/main` is fetched. `--dirty` reads the working tree only, so on that same clean checkout it matches no files and gates nothing. Pass both flags when a local run should include committed branch work and uncommitted edits. `--base` alone does not include uncommitted files.

How the scope is decided:

- A finding is in scope when `evidence` or `affected_resources` names one of the changed files.
- Evidence types decide what a file is. `file`, `migration`, and `test` references count as paths; `route`, `config`, `symbol`, `query`, `dependency`, and `log` never do. An unrecognized type falls back to the file extension, so a new type keeps working.
- An absolute reference is resolved against the application base, so `/var/www/app/Models/User.php` matches `app/Models/User.php`.
- A finding with no file reference at all is kept, including when the diff is empty. It cannot be proven unrelated to the change, and dropping it would hide a real problem.
- A rename keeps both the old path and the new path. For staged moves, `changed_files`, `review_scope` and `--dirty` count the deletion and addition separately, regardless of Git rename detection. Each path is filtered independently, so moving a file into an ignored directory still leaves the original path in scope.
- The scope uses the same `changed_files.ignore` list and `changed_files.max_files` cap as the collector. `include_untracked` applies to `--dirty` only. Each run reports the base ref (when set), the file count, the scoped count, and the total.

Both flags need `git` on the host. If the scope cannot be resolved, the command fails with the reason. A missing `--base` ref fails the same way: the command does not fall back to reporting every finding. If the change set is larger than `changed_files.max_files`, the command fails rather than gating on a truncated list.

## Dependency security checks

The `dependencies` collector runs Composer audit by default. It needs Composer and `composer.lock`, uses the installed packages by default, and may contact advisory repositories. To audit the exact committed lockfile without installing dependencies, publish the configuration and set:

```php
'context' => [
    'composer_audit' => true,
    'composer_audit_locked' => true,
    'composer_audit_no_dev' => false,
    'npm_audit' => false,
],
```

Set `composer_audit_no_dev` to `true` for production dependencies only. It composes with locked or installed mode and still includes transitive dependencies. Successful Composer results include `mode` (`installed` or `locked`) and `scope` (`all` or `production`).

```bash
php artisan auditor:context dependencies
php artisan auditor:dependency-findings --output=storage/dependency-findings.json
php artisan auditor:dependency-findings --include-abandoned --output=storage/dependency-findings.json
php artisan auditor:report --findings=storage/dependency-findings.json
php artisan auditor:ci --findings=storage/dependency-findings.json --fail-on=high
```

`auditor:dependency-findings` writes ordinary findings JSON to stdout unless `--output` is supplied. A successful export exits zero even when vulnerabilities were found; use `auditor:ci` for a severity gate. Unavailable or incomplete Composer audits fail the export. The output file is replaced, so use a separate file from agent-produced findings. Its parent directory must already exist.

Advisories become `AUD-DEP-001` security findings with stable IDs. `--include-abandoned` adds low-severity `AUD-DEP-002` maintenance findings. This command does not export ignored advisories, policy filters, cooldown entries, or npm results; inspect those categories separately in dependency context. Confirmed affected dependency versions do not establish application exploitability. See [Findings and reports](findings.md).

For optional npm 7+ production auditing, set `context.npm_audit` to `true`. It requires `package.json` and `package-lock.json` or `npm-shrinkwrap.json`. The collector runs `npm audit --json --omit=dev --ignore-scripts` and returns `npm_audit.available`, `count`, and `vulnerabilities`, or an unavailable reason. Yarn and pnpm lockfiles are not supported. Both scanners are read-only: they do not install, update, or fix dependencies.

When a scanner fails, the dependencies collector reports a fixed reason and the process exit code when available. Inspect detailed diagnostics locally. Raw failure output and process exception messages are omitted from the reason.

Composer context preserves `advisories`, `ignored_advisories`, `abandoned`, `filter`, `cooldown`, and `unreachable_repositories`. An unavailable audit or `complete: false` is not a clean security result. See [Scheduled dependency security checks](security-monitoring.md) for a consumer GitHub Actions example.
## Configuration

Publish `config/laravel-auditor.php` to change the default domain list, extra rule directories, standalone resource target, and default report format.

```bash
php artisan vendor:publish --tag="laravel-auditor-config"
```

Key settings:

- `domains` — which audit domains are advertised in reports
- `rules` — additional directories containing rule definition files
- `resources_target` — where the standalone installer publishes agent resources (default: `.ai`)
- `agents` — default agents for non-interactive installation (built-in keys or `custom_agents` keys)
- `custom_agents` — additional installer targets for agents that are not in the built-in list
- `context.composer_audit` — enable the `composer audit` call from the dependencies collector (on by default; it hits the network and waits up to 60 seconds per collection, so set `false` to skip the shell-out when context collection must stay fully offline or fast)
- `context.composer_audit_locked` — audit exact lockfile versions instead of installed packages (off by default)
- `context.composer_audit_no_dev` — exclude development dependencies from Composer auditing (off by default)
- `context.npm_audit` — enable read-only npm production auditing (off by default)
- `context.test_listing` — enable accurate test case counting via `--list-tests` (off by default)
- `changed_files.include_untracked` — include untracked paths in the `changed_files` collector and in `--dirty` (on by default). `--base` never includes untracked files
- `changed_files.ignore` — repository-relative path prefixes excluded from `changed_files`, `--dirty`, and `--base`
- `changed_files.max_files` — cap on the number of paths returned or gated (default `500`). A scoped command fails when the change set is larger
- `report.format` — default format for `auditor:report`


---

# Agent setup

> Wire Laravel Auditor into Codex, Claude Code, Gemini, Cursor, Copilot, and Laravel Boost.

Laravel Auditor does not run an audit for you. After install, you open your AI agent and ask it to use the `laravel-audit` skill.

Audit knowledge lives once under `resources/auditor`. Agent-specific files are thin adapters that point the agent at that shared knowledge. The same skills, guidelines, and rules work across every supported agent.

## Integration modes

### Laravel Boost

When Boost is installed, Auditor extends it. Boost consumes Auditor's skills and guidelines directly from `resources/boost/`. The context tools are also registered inside Boost's MCP server automatically through `boost.mcp.tools.include`.

If your project already uses Boost, this is the simplest path. Run `boost:install` or `boost:update` and everything is wired.

### Standalone

When Boost is absent, `auditor:install --agents=claude_code` (or your agent) handles the wiring. It publishes skills, guidelines, and schemas to `.ai/`, writes agent adapter files, and registers the MCP server for agents that support it.

Both paths produce the same audit knowledge — they just deliver it differently.

## Supported agents

The standalone installer supports eight agents:

| Agent | Guidelines | Skills | MCP |
| --- | --- | --- | --- |
| OpenCode | `AGENTS.md` | `.agents/skills` | `opencode.json` |
| Claude Code | `CLAUDE.md` | `.claude/skills` | `.mcp.json` |
| Cursor | `.cursor/rules/laravel-auditor.mdc` | `.cursor/skills` | `.cursor/mcp.json` |
| GitHub Copilot | `.github/copilot-instructions.md` | `.github/skills` | `.vscode/mcp.json` |
| Gemini CLI | `GEMINI.md` | `.gemini/skills` | — |
| Codex | `AGENTS.md` | `.agents/skills` | `.codex/config.toml` |
| Junie | `AGENTS.md` | `.junie/skills` | `.junie/mcp/mcp.json` |
| Zed | `AGENTS.md` | `.agents/skills` | `.zed/settings.json` |

Gemini does not support MCP. All other agents receive MCP registration when the installer runs.

## Custom agents

The built-in list stays aligned with Laravel Boost. For any other agent, add an entry under `custom_agents` in `config/laravel-auditor.php` instead of waiting for a first-class installer target.

```php
'custom_agents' => [
    'my_agent' => [
        'display_name' => 'My Agent',
        'guidelines_path' => 'AGENTS.md',
        'skills_path' => '.my-agent/skills',
        'mcp_config_path' => '.my-agent/mcp.json',
        'mcp_config_key' => 'mcpServers',
        'detect_files' => [],
        'detect_paths' => ['.my-agent'],
    ],
],
```

Then wire it like any built-in agent:

```bash
php artisan auditor:install --agents=my_agent
```

You can also put the custom key in `laravel-auditor.agents` for non-interactive installs, or let detection pick it up from `detect_files` / `detect_paths`.

`mcp_config_path` is optional. The installer only auto-registers MCP when that path is a JSON or TOML file. If the agent uses a different config format, omit the path, install skills and guidelines, and register MCP yourself.

## What an adapter file contains

An adapter is a short file that tells the agent where to find the audit skill and guidelines. For example, the `CLAUDE.md` adapter contains:

```markdown
# Laravel Auditor

This project uses Laravel Auditor for evidence-based Laravel audits.

When asked to audit, review, or assess this application, use the `laravel-audit` skill in `.ai/skills/laravel-audit` and follow `.ai/guidelines/core.md`.

Do not modify application code during an audit. Prefer deterministic project facts from `php artisan auditor:status`, `php artisan auditor:rules`, and the Laravel Auditor MCP tools.
```

The adapter does not contain the full skill, guidelines, or rules. It points at the shared copies in `.ai/`.

## Asking the agent to audit

Once the agent is wired, give it a clear instruction:

> Use the laravel-audit skill to audit this application. Discover the project first, scope the relevant domains, and report only evidenced findings.

That is enough to start a full audit. Ready-to-use prompts for common scenarios — full audit, quick discover pass, domain-focused audits, filtered verification of a single suspicion, re-audits after fixes, and DSA reviews — live in one place:

See [Prompt examples](prompts.md).

## Read-only boundary

Auditing must not modify application code. Installation may write Auditor-owned resources (skills, guidelines, adapters, MCP config). It will not overwrite user-owned adapter files or an existing `laravel-auditor` MCP entry without `--force`.


---

# Prompt examples

> Ready-to-use prompts for running Laravel Auditor audits, from a quick discover pass to focused verification and DSA reviews.

Pick the prompt that matches what you want out of the run. Every prompt is read-only: the agent gathers evidence and reports, it never modifies application code.

The default audit is the uncommitted work. Use the whole-application prompt when you want every file reviewed.

## Uncommitted work

The default. The agent reads the dirty files and the view, test, or class they directly use.

```text
Review my uncommitted work using the laravel-audit skill.

1. Call review_scope first. Audit scope only: the dirty files and the views, tests, and classes they directly use.
2. If it returns available: false, git is unavailable — say the scope is unknown. Do not assume nothing changed, and do not start a full audit unless asked.
3. Report truncation as partial coverage. If the available, untruncated changed list is empty, report no in-scope changes and stop. Ignored edits may exist.
4. Pick the domains that match the files in scope (controller changes → security, query changes → performance, migration changes → database).
5. Do not pull the full route, model, or schema inventory. Use a filtered context tool only for a symbol you found in scope.
6. Verify every finding against a file in scope, then report with evidence and fixes. Read-only. Render the findings file without --dirty, because a related file may not itself be dirty.
```

## Whole application

The complete methodology pass over every file: discover, scope, verify, report. This is the prompt to use when you want more than the dirty scope.

```text
Audit the whole application, including files outside the dirty scope.

You are auditing the Laravel application in this project using the Laravel Auditor methodology.

1. Use the laravel-audit skill. Follow its Discover -> Scope -> Verify -> Report workflow.
2. Start by calling the context MCP tools to gather deterministic facts BEFORE reading code:
   - project_info — PHP/Laravel versions, database, ecosystem signals
   - routes — the full route surface
   - models — all models with fillable/guarded, casts, relationships
   - migrations — schema changes over time
   - database_schema — actual tables/columns/indexes/foreign keys
   - dependencies — installed packages and versions
   - configuration — config keys in use
   - policies_authorization — gates, policies, auth middleware
   - jobs_events_schedules — queues, events, cron
   - tests — test suite: framework, case counts (feature/unit)
   - subsystems — ownership-bounded inventory for a DSA-style coordinator audit
3. Scope the relevant domains (e.g., security, database, architecture, testing). Do NOT audit everything superficially — pick the domains with the most risk signal and go deep.
4. For every potential finding, verify against actual files, routes, or schema. Never report a guess.
5. Report findings ranked P0–P3, each with: file/route/schema evidence, the rule violated, why it matters, and a concrete fix.
6. Write findings to storage/auditor-findings.json and render the report with auditor:report.
7. Be read-only. Do not modify any application code.
```

## Quick discover pass

A fast, non-exhaustive first look when you only want orientation:

```text
Start with a Discover phase only: run all 13 context tools, summarize what this app is (framework versions, database, route surface, model list, test coverage), and flag any immediate red flags in 3-5 bullets. Do not write findings yet.
```

## Domain-focused audit

When you already know where the risk is, scope hard instead of skimming everything. This still starts from `review_scope` unless you ask for the whole application:

```text
Audit this application for security issues only, using the laravel-audit skill and its security rules.

1. Pull project_info, routes, policies_authorization, and dependencies first.
2. Focus on authorization boundaries, mass assignment, dangerous file handling, and dependency advisories.
3. Verify every candidate finding against real code before reporting it.
4. Rank findings P0–P3 with concrete evidence and fixes. Read-only.
```

Swap the domain and tool list for `database`, `architecture`, or `testing` as needed.

## Pull request gate

When the user wants CI, or a review, limited to what a branch changed:

```text
Gate this audit on the pull request diff.

1. Write findings to storage/auditor-findings.json. Type file evidence as file, migration, or test.
2. Run: php artisan auditor:ci --findings=storage/auditor-findings.json --base=origin/main --fail-on=high
3. If the command says the base ref cannot be resolved, fetch it. In GitHub Actions set fetch-depth: 0. Do not drop --base and treat a full-repo failure as the pull request result.
4. --dirty is the uncommitted working tree. On a clean checkout it gates nothing. Use it for local edits, or pass it with --base when those edits should count too.
```

## Performance audit

A deep performance pass that verifies before it reports:

```text
Audit this application's performance using the laravel-audit-performance skill.

1. Pull project_info, routes, models, database_schema, and jobs_events_schedules first. Identify the hot paths: high-traffic routes, scheduled commands, queue jobs.
2. Walk each hot path through the skill's pipeline: signal → context → behavior → verification → impact. Investigate N+1 relationship access, materialized aggregates (get()->count()), PHP doing SQL work, queries inside loops, unbounded retrieval, repeated HTTP/storage calls, oversized job payloads, and rendering-path queries — plus Livewire/Filament/Inertia rules where installed.
3. For every candidate optimization, verify semantic equivalence in this exact usage: check whether the collection is reused elsewhere, whether accessors/casts/custom collection classes change semantics, and whether comparison strictness differs between PHP and SQL. If a pattern has another consumer (e.g. a collection counted AND rendered), it is NOT a finding.
4. Describe impact by mechanism ("avoids transferring every matching row into PHP") — never invent multipliers or benchmark numbers.
5. Report findings ranked P0–P3 with severity justified by reach × frequency × amplification. Skip micro-optimizations on bounded data.
6. Write findings to storage/auditor-findings.json with metadata.impact where evidence allows, then render with auditor:report. Read-only.
```

## Focused verification with tool filters

The `routes`, `models`, `database_schema`, and `dependencies` tools accept optional read-only filters. Use them when you are verifying one specific slice instead of exploring:

```text
Verify one suspicion end-to-end using filtered context queries, then report:

1. Call routes with { "uri": "api" } and review every API route's middleware.
2. Call database_schema with { "table": "users" } and check the columns against what the code assumes.
3. Call dependencies with { "package": "sanctum" } and check the version against known advisories.
4. For each problem you can prove with this evidence, write a finding with the rule ID, severity, confidence, and the exact query result you relied on.
5. If the filtered result was empty, say so explicitly — an empty result is evidence too.
```

Filtered responses always include `total_count` (the size of the unfiltered inventory), so you know exactly how much was narrowed. See [MCP tools](mcp.md) for the full filter reference.

## Re-audit after fixes

When findings were addressed and you want a delta check:

```text
Re-audit this application against storage/auditor-findings.json from the previous run.

1. Load the previous findings and re-verify each one against the current code.
2. Update each finding's status to a schema-valid value: fixed, open (still present), accepted (known and tolerated), or dismissed (not applicable).
3. If an area changed into a different problem, close the old finding (fixed or dismissed) and add a new finding with a new id instead of inventing a status.
4. Run a fresh Discover pass to catch anything the previous audit missed.
5. Regenerate the report. Read-only.
```

## DSA / subsystem audit

For a bounded data-structure and ownership review:

```text
Use the laravel-audit-dsa skill. Inventory subsystems, review them in bounded read-only lanes, then rank P0–P3.
```

See [DSA audit](dsa.md) for how the coordinator splits the work.


---

# MCP tools

> Register the Laravel Auditor stdio MCP server and the structured context tools it exposes.

MCP does not audit the app. It only answers the agent's questions with structured Laravel facts (routes, models, schema, and so on) so the agent does not have to guess from raw files.

Laravel Auditor ships a local stdio MCP server that exposes 12 read-only context tools. When Laravel Boost is installed, the same tools are also registered inside Boost's MCP server automatically.

## Register the server

```bash
php artisan auditor:mcp
```

For example, with Claude Code:

```bash
claude mcp add -s local -t stdio laravel-auditor php artisan auditor:mcp -q
```

A client configuration example lives in `resources/auditor/mcp/mcp.json.example`.

## Tools

| Tool | Returns |
| --- | --- |
| `project_info` | PHP/Laravel versions, database engine, ecosystem signals, source layout |
| `routes` | Methods, URIs, names, actions, middleware, optional binding scope |
| `models` | Tables, fillable/guarded, casts, relationships |
| `migrations` | Migration files |
| `database_schema` | Tables, columns, indexes, and foreign keys (read-only) |
| `dependencies` | Direct Composer requirements and versions |
| `configuration` | Config keys and a small set of non-secret values |
| `policies_authorization` | Gates, policies, auth middleware |
| `jobs_events_schedules` | Jobs, events/listeners, schedules |
| `tests` | Framework, test case counts (feature/unit), file layout |
| `subsystems` | Ownership-bounded inventory for a DSA-style coordinator audit |
| `changed_files` | Uncommitted files (staged, unstaged, untracked) for scoping a review |
| `review_scope` | Dirty files plus the view, test, or class they directly use. `scope` is what an agent should read |

The `models` tool and `php artisan auditor:context models` read `fillable`
and `guarded` through getters on a constructor-free instance. Laravel 13
can apply guard attributes later. For example, a model with
`#[Fillable(['title'])]` can report an empty `fillable` list.

On frameworks with the native guard initializer, affected model rows add
one optional field. Existing fields keep their values and types.

```json
{ "mass_assignment": { "status": "partial", "attributes": ["Fillable"] } }
```

The list contains distinct `Fillable`, `Guarded` and `Unguarded` names
found on the class, its ancestors or their directly used traits. Auditor
does not evaluate their arguments or resolve precedence. The field is
absent on Laravel 12 and when no matching declaration is found. Absence
does not establish runtime policy. Check the model, overrides and actual
write path before deciding which fields the caller can change.

The `database_schema` inventory remains available when SQLite reports `snapshot_complete: false`. Causes include generated or hidden columns, partial or expression indexes, descending index keys and non-BINARY collations. Inspect the affected definitions directly. `auditor:snapshot --schema` refuses incomplete metadata.

## Nested route bindings

The PHP `routes` context (CLI, stdio and Boost) adds an optional `binding_scope` object when the route explicitly selects a scoping mode or declares binding fields for route parameters. Consumers with closed output types should allow this key. Existing URIs and filters stay unchanged. Snapshot v1 and its comparisons omit this evidence.

- `mode` records `enforced` for `scopeBindings()`, `prevented` for `withoutScopedBindings()`, or `default` for neither.
- `field_parameters` lists domain and path parameter names in route order when their binding field key exists, even with a null value. The object omits field values and request data.

For `teams/{team}/posts/{post:slug}`, the normalized URI loses `:slug`. With a bound parent and implicit child binding, Laravel can use the parent lookup in default mode because `post` has a field key. Explicit prevention changes that choice. Check the binding middleware, typed parameters, custom resolvers and authorization with a child belonging to another team. Treat missing metadata as unknown across versions. Declarations alone cannot establish access or isolation. See [Laravel's scoped bindings](https://laravel.com/docs/13.x/routing#implicit-model-binding-scoping).

## Optional filters

Four tools accept optional read-only filter arguments so an agent can verify a focused slice instead of pulling the whole inventory. Calling a tool without arguments returns the full unfiltered inventory, including any optional fields that apply.

| Tool | Filter | Matches |
| --- | --- | --- |
| `routes` | `uri`, `name`, `action` | Case-insensitive substring |
| `routes` | `method` | Exact HTTP verb (`GET`, `POST`, ...) |
| `models` | `class`, `table` | Case-insensitive substring |
| `database_schema` | `table` | Case-insensitive substring |
| `dependencies` | `package` | Case-insensitive substring on installed package names |

Example: list only routes under `/api`:

```json
{ "name": "routes", "arguments": { "uri": "api/" } }
```

When a filter is applied, the response keeps every documented field and adds two keys:

- `filtered` — always `true`, so the agent knows the payload is a subset
- `total_count` — the size of the unfiltered inventory, so nothing is silently hidden

Combining filters narrows with AND semantics. Unknown filters are rejected with an error instead of being ignored, so a typo can never masquerade as an unfiltered result. The `dependencies` filter only narrows the `packages` map; `requires`, `requires_dev`, and `composer audit` advisories always stay complete so security data is never filtered away.

Tool output is encoded as compact JSON (no indentation) to keep responses token-lean without dropping any fields.

## Why structured data instead of source dumps

An agent can read files directly, but that gives it raw text without context. Laravel Auditor's tools return structured, filtered, deterministic data. The agent gets the route table as a list of methods, URIs, and middleware — not a PHP file it has to parse. This makes the agent's reasoning faster and more reliable.

## Without MCP

The same context is available without MCP through Artisan:

```bash
php artisan auditor:context project_info
php artisan auditor:context routes --output=storage/auditor-routes.json
php artisan auditor:context changed_files
php artisan auditor:context review_scope
php artisan auditor:context --list
```

From PHP:

```php
use LaravelAuditor\Facades\LaravelAuditor;

LaravelAuditor::collect('models');
```

MCP is a convenience for agents that support it. It does not expose any functionality that the Artisan commands do not already provide.

## Read-only

All tools are read-only. They return structured facts about the application. They never mutate code, configuration, or database state.

## Laravel Boost integration

When Laravel Boost is installed, the service provider registers the same 13 context collectors as read-only tools inside Boost's `laravel-boost` MCP server through `boost.mcp.tools.include`. No extra setup is needed — the tools appear in Boost's `tools/list` and run through Boost's subprocess executor.


---

# Rules

> The evidence-first audit catalog and how applicability works.

Rules are metadata for the reasoning agent. They are not executable scanners.

A rule tells the agent what to investigate, what evidence is required, and what the typical severity and confidence are when a confirmed instance is found. The agent reads the rule, examines the application, and decides whether the rule actually applies.

```text
Rule
  ↓
Tells the agent what to investigate
  ↓
Specifies what evidence is required
  ↓
Agent investigates the application
  ↓
Agent decides whether the rule applies
  ↓
Agent produces a finding (or does not)
```

This is fundamentally different from a static analysis tool that flags code patterns automatically. Rules guide the agent's reasoning. The agent decides.

## List rules

```bash
php artisan auditor:rules
php artisan auditor:rules --applicable
php artisan auditor:rules --domain=security
php artisan auditor:rules --json
```

`--applicable` hides ecosystem packs whose packages are not installed. For example, Livewire rules are hidden when Livewire is not a dependency.

The authoritative definitions live in `resources/auditor/rules/*.php`. The human-readable catalog is `resources/auditor/rules/RULES.md`.

## Core domains

The current catalog has 87 rules across six core domains:

| Domain | What it looks for |
| --- | --- |
| Security | Authorization, mass assignment, secrets, redirects, file handling, CSRF, XSS, SQL injection, SSRF, command injection, webhook verification, CSP and inline scripts, compromised passwords, debug exposure |
| Performance | N+1, materialized aggregates, PHP-vs-database work, queries in loops, unbounded retrieval, repeated I/O, job payloads, rendering-path queries — always verified for semantic equivalence |
| Architecture | Boundaries, duplication, code smells, coupling, dead code — no cargo-cult repositories |
| Database | Relationship/schema mismatch, destructive migrations, missing FKs |
| Testing | Missing meaningful coverage, weak tests, missing authorization tests |
| Conventions | Version-inappropriate APIs, reinvented framework features |

### Signed links and validation

For `AUD-SEC-008`, compare the link as issued with the parameters the
handler trusts. Suppose an invitation signs the team path and invitation
ID. If `hasValidSignatureWhileIgnoring(['role'])` accepts an appended
`role=owner`, check whether the handler grants that role. A role from
the stored invitation or an independent permission check can prevent
the escalation.

Prefer deriving the role from the invitation. If it must travel in the
link, include it when signing, verify it without excluding it and read
it with `$request->query('role')`. Excluding a presentation-only `page`
or tracking value is harmless when it cannot affect access.

### Request forgery protection

For `AUD-SEC-011`, identify a state change that an untrusted origin
can trigger with the browser's credentials, or a login that can force
the browser into an unwanted session. Check cookie delivery,
the effective middleware stack, exclusions and independent defenses.

Laravel 12 normally checks the session token on a protected POST.
[Laravel 13](https://laravel.com/docs/13.x/csrf#origin-verification)
accepts `Sec-Fetch-Site: same-origin` first and otherwise falls back
to the token by default. With `originOnly`, failed origin checks stop
the request even with a valid token. With `allowSameSite`, check which
sibling origins can initiate requests. A missing token can cause a
rejected submission without exposing the action.

Laravel normally skips this middleware check in tests. A successful
feature test alone cannot establish what a browser can do in production.

## Ecosystem packs

Most ecosystem packs apply only when the matching package is installed. Those packs are included in `--applicable` only when the required package is detected. Queue rules have no package constraint and always apply:

| Pack | Package required | Rule prefix |
| --- | --- | --- |
| Livewire | `livewire/livewire` | `AUD-LW-*` |
| Filament | `filament/filament` | `AUD-FIL-*` |
| Inertia | `inertiajs/inertia-laravel` | `AUD-IN-*` |
| Sanctum | `laravel/sanctum` | `AUD-API-*` |
| Pest | `pestphp/pest` | `AUD-PEST-*` |
| Queues | — | `AUD-QUE-*` |

DSA organizing-model rules (`AUD-DSA-*`) support the [DSA audit](dsa.md) skill.

## Severity and confidence

Each rule defines a typical severity and confidence:

- **Severity**: `critical`, `high`, `medium`, `low`, `info` — the impact of a confirmed instance.
- **Confidence**: how certain a properly-evidenced finding is for this rule.

A rule with high severity and high confidence means confirmed instances are typically serious. A rule with high severity and medium confidence means the pattern can be serious but evidence requirements are stricter.

## Evidence-first principle

Every rule specifies what evidence is required to support a finding. The agent must produce that evidence. A finding without evidence does not enter the report.

This is the core design constraint. Few high-quality rules beat a noisy catalog. Every shipped rule must meet the evidence-first standard. The package does not execute rules; the agent does.

## Authorization decisions

For `AUD-SEC-001`, trace what happens when the caller lacks permission. This handler returns the report even if the gate denies access.

```php
Gate::allows('view', $report);

return $report;
```

Use `Gate::authorize('view', $report)` to throw on denial, or explicitly stop the request when access is denied. Check the route middleware, form request and service layer first. Report the discarded decision only if the caller can still obtain the protected report. An unused result alone is insufficient evidence.

### AI SDK and MCP tool record access

Apply `AUD-SEC-001` to tool handlers as well as HTTP controllers. An
authenticated agent may supply a valid ID for a record owned by someone
else. Tool argument validation, an authenticated MCP server and a
read-only tool annotation do not prove that the caller may read that
record.

For example, an MCP handler can use a validated record ID but must
derive the principal from the server-side authenticated request. For an
owner-only resource, constrain the query to that principal's records
or enforce the relevant policy on the exact record before returning it.
For AI SDK tools, propagate the trusted principal when the application
constructs the tool; never let model-supplied user or tenant IDs grant
access. Re-establish access in queued jobs using verified context.

Use a disposable fixture with two owners, the same model-supplied ID,
and an independently verified expected policy. Compare a handler that
only validates the ID with one that enforces the record scope. A
denied request must not return the protected data or perform the
operation. Missing authentication must not widen the scope. No model
call is necessary. Do not report public resources or unresolved
authorization paths as vulnerabilities.

See [Laravel AI SDK database tool guidance](https://laravel.com/blog/laravel-ai-sdk-building-production-safe-database-tools-for-agents)
and [Laravel MCP authorization](https://laravel.com/docs/13.x/mcp#authorization).

## Performance auditing

Performance rules are **context-gated**: a suspicious shape alone is not a finding. The agent must walk the pipeline

```text
Signal → Context → Behavior → Verification → Impact → Finding
```

before reporting. For example, `User::get()->count()` is flagged (`AUD-PER-008`) only when the collection has no other consumer:

```php
// Finding: the collection exists only to be counted.
$total = User::where('active', true)->get()->count();

// NOT a finding: the collection is rendered by the view,
// so deriving the count from loaded data is the cheapest correct option.
$users = User::where('active', true)->get();
$count = $users->count();
```

Every optimization recommendation must be verified as semantically equivalent for this exact usage — collection reuse, accessors and casts, comparison strictness, custom collection classes, and model requirements all gate the rewrite. Findings describe impact by mechanism ("avoids transferring every matching row into PHP"), never with invented multipliers.

The `laravel-audit-performance` skill carries the full methodology, severity guidance, and checklist; `guidelines/performance.md` defines the finding contract.

## Mass assignment and builder updates

For `AUD-SEC-002`, identify the receiver before relying on model guards.
An instance update uses `fill()`. An Eloquent builder writes the supplied
columns directly, even when the query targets one record. For example,
if only the display name is editable, use a validated form request to
limit the update after authorizing access to the profile.

```php
Profile::query()->whereKey($profile->getKey())
    ->update($request->safe()->only(['display_name']));
```

A row filter limits which profiles change. Check the column map separately.
Report a risk only when untrusted input can change a protected field.

## Writing custom rules

Each rule needs a stable ID, domain, severity, confidence, description, why it matters, recommendation, evidence requirements, and false-positive considerations. Rules are PHP files in a directory — add your custom directory to the `rules` config key.

Do not add a rule unless it can stay evidence-first.


---

# Findings and reports

> Finding schema, example payloads, and how reports are rendered.

Application-code findings come from the agent; the package stores, validates, and renders them. The optional `auditor:dependency-findings` command also produces findings directly from Composer advisory data.

This separation is deliberate. The agent reasons about the code and produces structured findings. Laravel Auditor validates those findings against its schema and renders them as reports. Composer findings confirm an affected dependency version against an advisory, not whether that vulnerability is exploitable in the application.

## Composer dependency findings

Run `php artisan auditor:dependency-findings --output=storage/dependency-findings.json` to export advisory matches without an AI agent, then pass that file to the existing report or CI commands. The export fails when the audit is unavailable or incomplete. It does not merge existing files or modify dependencies.

`AUD-DEP-001` findings use stable IDs derived from package, advisory identity, and affected versions. Recognized Composer severities are retained; missing or unrecognized severity falls back to medium with an explicit verification note. Confirmed confidence applies to the dependency match, not application exploitability.

Add `--include-abandoned` for low-severity `AUD-DEP-002` conventions findings about maintenance risk. Suggested replacements are informational and are never installed automatically. Ignored advisories, filter and cooldown entries, and npm context are not exported by this command. See [Usage](usage.md#dependency-security-checks) for configuration, production-only scope, and limitations.
## Finding lifecycle

```text
AI agent
   ↓
reads code, applies rules, gathers evidence
   ↓
creates finding (JSON)
   ↓
Auditor loads and validates the finding
   ↓
Auditor renders reports or emits GitHub Actions annotations
```

## Finding schema

See `resources/auditor/schema/finding.schema.json` and `resources/auditor/examples/findings.json`.

Required fields:

| Field | Purpose |
| --- | --- |
| `id` | Unique finding instance ID (e.g. `F-2026-0001`) |
| `title` | Short, specific description |
| `domain` | Audit domain (`security`, `performance`, `architecture`, `database`, `testing`, `conventions`) |
| `severity` | Impact level |
| `confidence` | How certain the finding is given available evidence |
| `summary` | What is wrong |
| `why_it_matters` | Why it matters for this application |

Optional fields:

| Field | Purpose |
| --- | --- |
| `rule_id` | Stable rule ID when one matches (e.g. `AUD-SEC-001`). Omit it when no catalog rule applies; unmapped findings render with an `unmapped` rule label |

Include whenever possible:

| Field | Purpose |
| --- | --- |
| `evidence` | Concrete references (file paths, lines, routes, symbols, config keys) |
| `affected_resources` | Files, routes, config keys involved |
| `symbol` | Class, method, or route reference |
| `recommendation` | What to do about it |
| `remediation` | Optional step-by-step fix guidance |
| `verification_notes` | How the finding was verified, or why it could not be |

Optional `metadata`:

- `subsystem` — inventory ID from `auditor:context subsystems`
- `priority` — `p0`, `p1`, `p2`, or `p3`

## Severity and confidence

These are separate dimensions.

**Severity** describes impact: how much damage a confirmed instance could cause.

**Confidence** describes certainty: how well the evidence supports the claim.

A potentially critical issue with thin evidence should carry low confidence. A confirmed issue with verified evidence carries `confirmed` confidence. This distinction prevents the agent from inflating findings without proof.

- **Severity**: `critical`, `high`, `medium`, `low`, `info`
- **Confidence**: `confirmed`, `high`, `medium`, `low`

## Priority tiers

Reports assign each finding a priority tier (P0-P3). If `metadata.priority` is not set, Auditor derives it:

| Tier | Meaning | Auto-assigned when |
| --- | --- | --- |
| P0 | Correctness, security, or data-loss risk | Critical severity, or high severity in security/database |
| P1 | Concrete correctness or high-leverage work | High severity, or medium severity in security |
| P2 | Material invariant improvements | Medium severity |
| P3 | Telemetry, diagnostics, maintainability | Low or info severity |

Every promoted ID appears exactly once in the priority synthesis.

## Example finding

```json
{
  "id": "F-2026-0001",
  "rule_id": "AUD-SEC-001",
  "title": "Missing authorization boundary",
  "domain": "security",
  "severity": "high",
  "confidence": "confirmed",
  "status": "open",
  "summary": "Any authenticated user can delete another user's post.",
  "why_it_matters": "The destroy action never authorizes the Post policy.",
  "evidence": [
    {
      "type": "file",
      "reference": "app/Http/Controllers/PostController.php",
      "line": 42,
      "end_line": 48
    }
  ],
  "affected_resources": ["app/Http/Controllers/PostController.php"],
  "symbol": "App\\Http\\Controllers\\PostController@destroy",
  "recommendation": "Authorize the deletion with a PostPolicy or route middleware."
}
```

## Reports

Preview a report using bundled sample findings (not findings from your project):

```bash
php artisan auditor:report --example
```

Render a report from your own findings. The agent writes findings as JSON; Auditor renders them:

```bash
php artisan auditor:report --findings=storage/auditor-findings.json --format=markdown
php artisan auditor:report --findings=storage/auditor-findings.json --format=json
php artisan auditor:report --findings=storage/auditor-findings.json --format=text
php artisan auditor:report --findings=storage/auditor-findings.json --format=sarif
```

The `github` format emits [GitHub Actions annotations](github-annotations.md) instead of a full report. Without `--findings` or `--example`, no findings are loaded; this is not a completed audit.

Reports include project facts, severity and domain counts, a priority synthesis, key risks, and all findings with evidence and recommendations.

## CI gating

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high --format=sarif --output=auditor.sarif
```

CI fails when an open finding meets or exceeds the `--fail-on` threshold.

## Findings baselines

Keep a finding's `id` stable when it represents the same issue across runs. Create a versioned, deterministic baseline from a complete findings file:

```bash
php artisan auditor:baseline --findings=storage/auditor-findings.json --output=storage/auditor-baseline.json
php artisan auditor:report --findings=storage/auditor-findings.json --baseline=storage/auditor-baseline.json
php artisan auditor:ci --findings=storage/auditor-findings.json --baseline=storage/auditor-baseline.json --fail-on=high
```

By default, baseline CI fails only for new open findings at or above the threshold. Existing findings remain in reports. Compare runs with the same full audit scope; `--baseline` cannot be combined with `--base` or `--dirty`. An ID absent from the current findings file is not proof that the underlying issue was fixed. Baselines contain IDs and display metadata, without evidence or summaries. See `resources/auditor/schema/findings-baseline.schema.json`.

### Opt-in regression-aware CI

Version 1 remains the default baseline format. Create a version 2 baseline from a trusted, complete audit to retain the finding lifecycle status:

```bash
php artisan auditor:baseline --findings=storage/auditor-findings.json --output=storage/auditor-baseline.json --with-status
php artisan auditor:ci --findings=storage/auditor-findings.json --baseline=storage/auditor-baseline.json --fail-on=high --fail-on-regression
```

The opt-in gate checks new findings and persistent findings whose severity increased or whose status changed from non-open to open. Only currently open candidates meeting the severity threshold block CI; a finding meeting both regression criteria is counted once. The flag requires a version 2 baseline rather than silently treating missing version 1 status as open. Without the flag, existing CI behavior is unchanged. Both formats remain readable; version 2 adds status without copying evidence or summaries. JSON comparisons include regression details, comparison states, and whether historical status is available. A version 1 comparison can detect severity increases but cannot determine reopening.

Use equivalent full audit scopes, preserve stable IDs, and retain the baseline from before the change. Recreating a baseline from current findings would hide the very changes being reviewed. Status and severity are producer-supplied, not independent proof of exploitation or remediation.

## Scoping to a branch or to uncommitted work

`--base` keeps findings that reference a file in the committed diff since a ref. That is the CI gate: a clean checkout still has the pull request's commits. `--dirty` keeps findings that reference an uncommitted file, which is useful locally and matches nothing on a clean checkout.

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --base=origin/main --fail-on=high
php artisan auditor:report --findings=storage/auditor-findings.json --base=origin/main
php artisan auditor:report --findings=storage/auditor-findings.json --dirty
php artisan auditor:ci --findings=storage/auditor-findings.json --dirty --fail-on=high
```

Typed evidence decides what counts as a file. `file`, `migration`, and `test` references are treated as paths; `route`, `config`, `symbol`, `query`, `dependency`, and `log` references never are. An unrecognized type falls back to matching on the file extension, so `type: file` with the reference `app/Services/UserService` still scopes correctly, and a route or config key is never mistaken for a file.

A finding with no file reference at all is always kept, because it cannot be proven unrelated to the change. See [Usage](usage.md).


---

# DSA audit

> Bounded, read-only subsystem audit for data structures, state, algorithms, and ownership.

A DSA (Data Structures, State, Algorithms) audit is still run by your AI agent, using the `laravel-audit-dsa` skill. It is a different kind of review from a security pass: it examines how data is structured, how state is represented, where behavior is owned, and whether the code could be materially simplified. The package only inventories subsystems and renders the agent's findings.

This is **audit only**. Do not edit files, implement fixes, commit, or push.

## What DSA looks for

- Scattered booleans or nullable fields that permit invalid combinations and should be a state machine
- Repeated assumptions about object shape that need a shared typed model
- Duplicated branching that a small registry would remove
- Unclear ownership of state or behavior
- Repeated scans, transformations, or lookups where a more appropriate collection or index would simplify
- Lifecycle or async states whose representation permits stale or contradictory state

The goal is not cosmetic consistency. It is material simplification — finding places where a small, boring structural change would remove complexity.

## What a subsystem is

A subsystem is an ownership boundary within the application. The `subsystems` context tool inventories them automatically: HTTP controllers, Eloquent models, authorization, database/migrations, tests, configuration, and dependencies.

Each subsystem gets a stable ID, a descriptive name, an exact boundary (which files belong to it), and relevant collectors. The audit reviews one subsystem at a time.

## How it works

The `laravel-audit-dsa` skill uses a coordinator pattern:

### 1. Establish the coverage contract

Inventory every subsystem. Start from `php artisan auditor:context subsystems`, then add any leftover `app/` areas. Each subsystem gets a status: `queued`, `in review`, `recommend`, or `skip`.

### 2. Run bounded reviews

One worker per subsystem. Each worker looks for at most two materially useful simplifications within its boundary. Workers are bounded — they do not expand into other subsystems.

Boundedness matters because unbounded agents tend to recommend cross-cutting refactors that relocate complexity rather than removing it. Bounded workers stay focused.

### 3. Validate and synthesize

The coordinator independently verifies every finding against the repository. Vague, duplicate, or complexity-relocating recommendations are rejected. Accepted findings are deduplicated and assigned to one authoritative subsystem.

### 4. Audit the audit

Before finishing, the coordinator checks for coverage gaps, duplication, over-abstraction, and schema completeness. Then ranks findings by impact, confidence, effort, blast radius, and prerequisites.

## Ranking

Findings are ranked into four tiers:

| Tier | Meaning |
| --- | --- |
| P0 | Reachable wrong-record, lost-update, authorization, durable-state, or incomplete-operation risk |
| P1 | Concrete boundary / high-leverage ownership fixes |
| P2 | Useful invariants, narrower impact or sensitive migration |
| P3 | Telemetry / diagnostics / maintainability — keep this small |

Every promoted ID appears exactly once.

## Running a DSA audit

```bash
php artisan auditor:context subsystems
php artisan auditor:report --findings=storage/auditor-findings.json
```

Ask your agent:

> Use the laravel-audit-dsa skill. Inventory subsystems, review them in bounded read-only lanes, then rank P0–P3.

The full workflow and worker brief are defined in the `laravel-audit-dsa` skill at `.ai/skills/laravel-audit-dsa/SKILL.md`.


---

# Context snapshots

> Capture and compare reproducible Laravel route, authorization and optional database schema state.

# Context snapshots

Capture source-only queue job evidence with `php artisan auditor:snapshot --queue-jobs --output=before.json`. Auditor walks regular PHP files under the configured application directory’s `Jobs` subtree, provided the directory is contained inside the project. It skips linked or redirected paths and bounds inspection to 1,024 filesystem entries, 12 nested directories, 256 KiB per file and 4 MiB of source.

The inventory includes unconditional, namespace-level named concrete classes that directly declare Laravel’s `ShouldQueue` or `ShouldQueueAfterCommit`. It records class names and approved direct queue interfaces and `Queueable` traits. Ordinary class imports, aliases and imported prefixes apply from their declaration onward. Declarations inside method bodies are outside the inspection scope. Grouped class imports, bracketed or multiple namespace blocks, executable file scope, conditional declarations and malformed source make evidence partial. An unresolved parent or interface on an otherwise unclassified concrete class also makes evidence partial.

An inspected empty Jobs directory or a Jobs entry confirmed absent by inspecting its application parent yields an observed empty inventory. An inaccessible, uncertain, linked or non-directory root yields unavailable evidence. The collector checks paths and reads bounded files from the current working tree. Capture against a stable tree because these checks and reads do not form an atomic filesystem snapshot.

Collection reads source as text without loading job classes or running job code. The output includes declaration identifiers only and excludes paths, source text and operational queue values. The inventory cannot establish dispatch, inherited behavior, uniqueness or broker activity.

For `AUD-QUE-002`, the snapshot cannot establish what a queue stores.
`SerializesModels` normally replaces a direct model property with an
identifier, while a separate token property can survive serialization.
Check the actual driver and reader permissions. Verify command encryption
with synthetic data in isolation. Even when `ShouldBeEncrypted` is effective,
review any separate metadata independently. Keep raw payloads out of reports.

Capture before and after application metadata:

~~~bash
php artisan auditor:snapshot --output=before.json
# Make code changes, then:
php artisan auditor:snapshot --output=after.json
php artisan auditor:compare before.json after.json
~~~

Snapshots include route metadata, registered gates, policy mappings, policy filenames, and middleware aliases, without environment variables or application source.

Use `php artisan auditor:snapshot --registered-events --output=before.json` and capture the second snapshot with the same option. This reads only the dispatcher's raw listener registry, recording supported string and class-method identities in registration order, including duplicates. Laravel stores wildcard registrations separately from `getRawListeners()`, so they are outside this scope. Anonymous callbacks and unsupported representations make the inspected registry partial. Unavailable or failed reads are reported explicitly. Differences are withheld unless both registries were observed completely. Older snapshots omit this evidence. Collection never invokes listeners or dispatches events. Metadata does not establish listener behavior or delivery.

In a trusted application, use `php artisan auditor:snapshot --scheduler --resolve-scheduler --output=before.json` to allow Laravel to resolve and register its schedule. Auditor records metadata only when it directly observes registration complete. `--scheduler` alone never resolves a schedule and can reuse only an earlier registration verified by Auditor in the same process. A cached instance first resolved outside Auditor is unavailable because its registration might not have completed; Auditor does not retry it. Registration code is application code and may have side effects. The opt-in does not run scheduled tasks; failures are reported as unavailable without raw diagnostics. The opt-in section reads only supported numeric five-field cron expressions, explicitly recorded timezones and the configured overlap-prevention flag. It does not read commands, descriptions, payloads, filters or callbacks, and never runs a scheduled task. The ordered list preserves duplicates but does not identify individual tasks or prove actual locking behavior. A partial or unavailable side suppresses the scheduler diff; older snapshots can omit it.

Authorization evidence records a status for each collection. A complete empty registry is distinct from unavailable or failed collection. Comparisons withhold differences for a component unless both snapshots have complete evidence. Older snapshots remain readable but lack this verification, so their authorization differences are withheld. Other components can still be compared. Middleware aliases describe registered names, and route snapshots separately capture resolved middleware. Policy files do not establish policy registration or behavior. Collection never executes gates, policies or middleware. Structural metadata cannot establish whether a user is allowed or denied an action.

Configuration compatibility metadata is separately opt-in with `--configuration`:

~~~bash
php artisan auditor:snapshot --configuration --output=before.json
php artisan auditor:snapshot --configuration --output=after.json
php artisan auditor:compare before.json after.json
~~~

This records only a fixed set of normalized categories: app environment, debug mode, and database, cache, queue and session drivers. Unknown custom values are omitted; missing and unsupported values are marked without recording their contents. Connection/store names, application names, raw values, URLs, credentials, arbitrary environment strings and secret hashes are never serialized. This is compatibility evidence, not a full configuration dump or a claim that two environments are equivalent. A comparison is `complete` only when all categories have comparable evidence, `partial` when one or more categories are omitted, unavailable or unsupported, and `omitted` when either snapshot lacks the optional section. Partial results still report changes for categories that could be compared.

Composer dependency evidence is also opt-in with `--dependencies`:

~~~bash
php artisan auditor:snapshot --dependencies --output=before.json
php artisan auditor:snapshot --dependencies --output=after.json
php artisan auditor:compare before.json after.json
~~~

This reads `composer.json` and `composer.lock` as files. It does not run Composer, install or update dependencies, access the network, or inspect `vendor/`. The snapshot includes only package name, locked version, production/development scope, and direct/transitive relationship. It never includes version constraints, repository definitions or URLs, source/dist URLs or references, credentials, or other package metadata. Package names and branch
versions can still identify private projects; review the report before sharing it. Scope comes only from lockfile
membership. Directness requires a compatible, unambiguous match to a root requirement; unresolved substitutes and
root-package replacements are treated as incomplete evidence. Locked dependency links are checked for missing or incompatible packages, without re-resolving versions. Missing or malformed files are unavailable. A stale or
unverifiable Composer content hash, missing development data, or a manifest/lock mismatch is partial. Comparisons
withhold package differences unless both sides are observed. The content hash is a freshness check, not an integrity
check: unchanged versions do not prove unchanged source revisions or dependency security.

To include **live database schema shape**, explicitly enable the read-only schema collector on both sides:

~~~bash
php artisan auditor:snapshot --schema --output=before.json
# Apply migrations to a throwaway test database after backing it up
php artisan auditor:snapshot --schema --output=after.json
php artisan auditor:compare before.json after.json
~~~

This option never runs migrations. It stores table, column, index and foreign-key shapes (including PostgreSQL schema names to distinguish same-named tables), omitting database names, data and default values. If the schema is unavailable, snapshot creation fails. Comparing one snapshot with a schema and one without fails rather than indicating a clean result.

SQLite schema snapshots require ordinary ascending index keys with BINARY collation. A descending key or a different collation (such as NOCASE, which can change uniqueness) makes the shape incomplete, as do expression indexes, partial indexes and generated or hidden columns. The live collector can still return partial evidence with `snapshot_complete: false`. Capture with `--schema` refuses it. Earlier snapshots cannot establish key direction or collation.

MySQL and MariaDB foreign keys within the current database omit the database qualifier. Cross-database foreign keys fail snapshot creation because preserving their target identity would expose database names.

The comparison is **structural evidence only**. It cannot establish production deployment safety, prove that a migration executed, or prove an authorization bypass. Follow up by inspecting the affected code and deployment sequence.

Route registration order is preserved independently of the sorted route list. A reorder is reported as a structural difference, not a verified vulnerability.

Keep snapshots private if route names or policy classes reveal internal application structure.

Routes include both declared middleware and the resolved route middleware stack, including group expansion and exclusions. Global HTTP middleware and changes inside middleware, gate, or policy implementations are outside this metadata snapshot. Policy mappings include explicitly registered mappings; automatic policy discovery is not enumerated.

Capture both snapshots with the same route-cache state. Cached routes represent the cached application configuration; rebuild the route cache after changing routes. Laravel can generate names for unnamed routes during caching, so cached and uncached snapshots may differ even without a source change.

## Optional capture provenance

Use `--with-provenance` to attach observed Git commit and dirty state, route-cache state, and PHP/Laravel versions:

~~~bash
php artisan auditor:snapshot --with-provenance --output=before.json
~~~

The existing format and default capture stay compatible. Git metadata is null when unavailable; no repository paths, environment variables, database credentials, or Git remotes are stored. Dirty state includes tracked and untracked non-ignored files. Keep artifacts outside the working tree or ignored if you need clean capture metadata. Capture conditions are checked before and after collection, but this does not prove that files, runtime configuration, or database state remained identical.

Comparisons reject known route-cache mismatches and report version differences or unknown metadata. They do not authenticate artifacts, prove that a commit produced the observed state, or guarantee environment equivalence. Trust the capture process and store artifacts privately.

## Migration risk indicators

Run `php artisan auditor:migration-risk before.json after.json` to review potential schema-change risks when both snapshots include `--schema`. See [Migration risk indicators](migration-risk.md) for coverage and limitations. This does not execute or analyze migration PHP and does not determine deployment safety.


---

# GitHub Actions annotations

> Surface structured audit findings in GitHub Actions without a hosted review bot.

# GitHub Actions annotations

Laravel Auditor can emit GitHub Actions workflow commands from **existing structured findings**, alongside Markdown, JSON, text, and SARIF output.

~~~bash
php artisan auditor:report --findings=storage/auditor-findings.json --format=github
php artisan auditor:ci --findings=storage/auditor-findings.json --format=github --fail-on=high
~~~

When run inside GitHub Actions, annotations appear in the check output. The new format escapes special characters, omits unsafe file paths, and skips findings whose status is not `open`. It does **not** call GitHub APIs or generate findings itself.

Use the existing base/dirty options to scope findings to changed files before emitting annotations. The reporter does not independently verify findings or their severity.

## Review trusted before/after artifacts in CI

The package includes [change-review.yml](https://github.com/mrpunyapal/laravel-auditor/blob/main/resources/auditor/examples/change-review.yml), a manual workflow example for the Git-aware review and regression-aware finding policy. It uses the existing `auditor:review`, `auditor:ci`, and optional annotation renderer rather than implementing another scanner.

1. Install the package version supporting these commands in the application and commit its lockfile. Configure a disposable testing environment that can boot the application. Adapt PHP and extension requirements as needed; the example assumes PHP 8.4.
2. In separate **trusted** capture runs at the exact merge base and head commit, capture comparable snapshots using `auditor:snapshot --with-provenance`. Include `--schema` on both sides only when you have equivalent disposable database environments. Capture from a clean working tree, writing artifacts outside it.
3. Produce complete findings files with stable IDs and equivalent audit scope. At the merge base, create the baseline using `auditor:baseline --with-status` if the regression gate is enabled. Do not create the baseline from the current findings.
4. Upload an artifact named `laravel-auditor-before` containing `snapshot.json` and `baseline.json` at its root, and one named `laravel-auditor-after` containing `snapshot.json` and `findings.json` at its root. Record the two successful workflow run IDs in the same repository.
5. Copy the example into the application's default branch and manually dispatch it on the **trusted** head revision with the base ref and both run IDs.

The example verifies the capture runs' recorded repository, commit and successful conclusion before downloading artifacts using a read-only token. This checks association, not authenticity or correctness: independently trust the producer workflows, capture environments and stored artifacts. The workflow deliberately does not use an automatic untrusted PR trigger, check out historical code, run migrations, or generate findings. Composer installation and Artisan still execute the selected application's trusted code. Never use production credentials or attach production data.

The evidence review is a separate step from the finding gate. The latter defaults to new, severity-increased and reopened open findings at high severity or above, using a version 2 baseline. Turn off the regression option to use the backward-compatible new-only policy. Neither policy treats structural indicators as confirmed vulnerabilities; a failed or unavailable evidence step does not become a passing gate.

The job summary contains counts and fixed labels. Full reports and command diagnostics remain in the runner's temporary directory. Enable annotations only after reviewing the confidentiality of finding summaries, file paths and recommendations. Use `auditor:ci --format=sarif --output=...` to create SARIF for private local or restricted artifact use.

See GitHub's [artifact download documentation](https://docs.github.com/en/actions/how-tos/manage-workflow-runs/download-workflow-artifacts) and [workflow permissions](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax#permissions) when adapting the example.


---

# Scheduled dependency security checks

> Check Composer lockfiles for new vulnerability disclosures even when application code has not changed.

Laravel Auditor collects dependency audit context on demand. A vulnerability can be disclosed after an application is deployed without any code or lockfile changes. A scheduled lockfile check detects that kind of drift.

## GitHub Actions example

Copy [the example workflow](https://github.com/MrPunyapal/laravel-auditor/blob/main/resources/auditor/examples/composer-security-audit.yml) to `.github/workflows/composer-security-audit.yml` in **your Laravel application repository**. The application must commit `composer.lock`.

The workflow runs daily and on manual dispatch. It uses `composer audit --locked` with Composer 2 to check exact locked versions, including transitive dependencies. It does not need `vendor/`, run Composer plugins, install packages, or change files. GitHub Actions shows a failed job when Composer returns an audit failure; inspect the job logs and advisory links to triage it.

The example runs daily at 05:23 UTC. Scheduled workflows run on the default branch and may start late. Repository Actions settings, plan limits, inactivity, and notification preferences determine whether a run takes place and who is notified.

For production dependencies only, add `--no-dev` to the audit command. Keep development dependencies in scope for the widest supply-chain coverage. Do not add `--direct` unless intentionally excluding transitive packages.

## Limitations

- This is a copyable example. Installing Laravel Auditor does **not** add a GitHub workflow to your application.
- Composer audits dependency policies and vulnerability advisories. It does not prove whether a vulnerable function is reachable in your application.
- A network or advisory-source failure must be investigated; do not report it as a clean result.
- Keep the workflow isolated from deployments. It deliberately has read-only repository permissions and does not run `composer update` or `composer audit fix`.
- An application that uses npm, pnpm, or Yarn needs a separate lockfile-specific check for its JavaScript dependencies.

See the [Composer audit reference](https://getcomposer.org/doc/03-cli.md#audit) and [GitHub Actions schedule documentation](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows).


---

# Migration risk indicators

> Review structural migration risk indicators using complete before-and-after database schema snapshots.

# Migration risk indicators

Laravel Auditor can identify **potential** migration risks from two complete database schema snapshots. This is a read-only review of differences already present in the captured schemas, not execution or prediction of migration PHP.

## Capture and compare

~~~bash
# Capture the starting state of a disposable or representative database
php artisan auditor:snapshot --schema --output=before.json

# Apply and test your proposed migration on that disposable database
# (Laravel Auditor never runs migrations itself)

php artisan auditor:snapshot --schema --output=after.json
php artisan auditor:migration-risk before.json after.json
~~~

Export the results to a file with `--output=risks.json`. Both snapshots **must** include the schema section, be complete, and use the same database driver. The command fails when evidence is missing or malformed.

## Structural indicators

The result identifies:

- Removed tables and columns: potential data loss or references that must be migrated elsewhere
- Added NOT NULL columns or tightened nullability: existing-row/backfill questions
- Column type changes: conversion, truncation or table rewrite questions
- Added, removed and modified indexes: query-plan, uniqueness and index-build questions
- Added and removed foreign keys: data-integrity, orphan-row and constraint-validation questions

Each indicator includes a code, review level, schema/table/column location, explanation and recommended verification. The `coverage` field is `snapshot_structure_only` and `deployment_safety_verified` is always `false`.

**No indicators does not mean safe.** This feature cannot determine whether a migration file ran, whether it is reversible, whether production has compatible data, whether traffic will be blocked, or how long DDL will take. It does not pair renamed objects: because a new table alone produces no risk indicator, a table rename appears as a removal indicator for the old table only. Check the snapshot comparison and migration source to identify the corresponding addition. Before/after snapshots do not capture column defaults or data.

## Database-specific cautions

- **MySQL / MariaDB:** DDL performance depends on server version, storage engine and `ALGORITHM`/`LOCK` support. A metadata-only change may still encounter metadata-lock waits.
- **PostgreSQL:** Many `ALTER TABLE` operations require strong locks. Index creation without `CONCURRENTLY` may block writes; concurrent index creation has its own restrictions.
- **SQLite:** Some schema changes rebuild tables. The snapshot collector rejects incomplete SQLite schema metadata, including advanced expression/partial indexes and generated columns.

Treat indicators as **review prompts**, not verified vulnerability findings and not automatic CI deployment gates. Review the actual migration source, plan/backfill and deployment sequence, and test on a realistic disposable database.

## References

- [Laravel migrations](https://laravel.com/docs/13.x/migrations)
- [MySQL 8.4 online DDL](https://dev.mysql.com/doc/refman/8.4/en/innodb-online-ddl-operations.html)
- [MariaDB ALTER TABLE](https://mariadb.com/docs/server/reference/sql-statements/data-definition/alter/alter-table)
- [PostgreSQL ALTER TABLE](https://www.postgresql.org/docs/current/sql-altertable.html)
- [PostgreSQL CREATE INDEX](https://www.postgresql.org/docs/current/sql-createindex.html)
- [SQLite ALTER TABLE](https://sqlite.org/lang_altertable.html)

## Optional migration source and database-driver review

The structural comparison cannot tell which migration ran. To inspect recognized PHP calls in **explicitly selected** migration files, add one or more `--migration` options.

The `migrations` collector and `--migration` also recognize a regular `.php` file registered individually with Laravel's migrator inside the application base. This registration admits only that file. Missing files, symlink entries and single files outside the base are omitted. The inventory cannot establish which migrations ran or which paths a deployment selected.

~~~bash
php artisan auditor:migration-risk before.json after.json \
  --migration=database/migrations/2026_11_17_000000_change_users.php \
  --driver-guidance \
  --output=migration-review.json
~~~

The scanner tokenizes migration PHP in `up()` without `require`, `include`, or executing the code. It recognizes common `Schema::drop`, `Schema::rename`, `Schema::table` blueprint changes, and direct `DB::statement` / `DB::unprepared` calls. It flags unresolved callbacks for manual review. It does **not** interpret conditions, aliases, custom helpers, macros, computed targets, arbitrary SQL, `down()`, or the full application call graph. It reports source occurrences, not executed operations.

The option is restricted to registered migration PHP files (at most 50 files, each at most 1 MiB). An invalid/unreadable migration or missing `up()` fails the command rather than returning a misleading empty report. Source code and SQL strings are not copied into the report.

`--driver-guidance` adds conditional review questions for MySQL, MariaDB, PostgreSQL and SQLite using the driver captured in the snapshots. It makes **no** claims about actual server version, lock duration, concurrent traffic, table sizes, rebuild cost, or deployment safety. Unsupported database drivers receive no inferred driver-specific advice.

All new flags are opt-in. Without them, the existing snapshot-risk JSON output remains unchanged.

### Reviewing actual deployment risk

A complete production review still needs migration source, data checks, schema constraints, transaction and locking policy, deployment/rollback plan, and realistic workload tests. In particular:

- **MySQL:** `INSTANT`, `INPLACE` and `COPY` eligibility varies by operation and storage engine; metadata locks can wait for active transactions.
- **MariaDB:** `ALGORITHM` and `LOCK` behavior is version-dependent; support for online table copies varies.
- **PostgreSQL:** many `ALTER TABLE` subcommands require strong locks; ordinary index builds may block writes, while `CONCURRENTLY` has additional restrictions. Constraint validation can sometimes be separated.
- **SQLite:** dropping a column rewrites data and may fail when triggers, indexes, views or constraints reference the column.

No indicators means **only** that this limited analysis found no recognized indicator. It is not a declaration that migrations or a deployment are safe.


---

# Change review

> Combine saved Laravel snapshots, migration indicators, and optional audit finding baselines.

# Change review

Capture both snapshots with `--queue-jobs` to compare additions, removals and changes to direct queue job declarations. Partial or unavailable evidence suppresses queue differences and makes the overall comparison incomplete. If just one snapshot has queue evidence, the queue comparison is omitted. Other observed changes remain available.

Capture both snapshots with `--registered-events` to compare raw registered listener lists, including ordering and duplicates. Incomplete or omitted evidence withholds differences. The raw registry excludes separately stored wildcard listeners and does not establish delivery or listener behavior.

When both snapshots include observed scheduler metadata, the review compares the ordered structural sequence, not task identities. Incomplete scheduler evidence withholds scheduler differences without suppressing other results. Passive mode does not load a lazy schedule. Use both `--scheduler --resolve-scheduler` only when you intend to allow the trusted app's registration code. See [Context snapshots](snapshots.md) for the data and privacy boundaries.

The snapshot comparison's `complete` flag is false when authorization, registered events, scheduler metadata or queue job declarations have an incomplete comparison. An omitted optional section has no effect on the flag. Check configuration and dependency coverage through their own section statuses.

Use the **read-only** `auditor:review` command to combine saved evidence in one report:

~~~bash
php artisan auditor:review before.json after.json --output=review.json
~~~

JSON remains the default output. For a human-readable review, select Markdown or terminal text:

~~~bash
php artisan auditor:review before.json after.json --format=markdown --output=review.md
php artisan auditor:review before.json after.json --format=text
~~~

These views include coverage, route and authorization changes, schema changes, migration indicators, supplied findings, and baseline comparisons. Baseline details show severity increases and reopens when the historical status is known. Omitted evidence is marked as unavailable. JSON includes the full evidence and follows the version 1 schema in `resources/auditor/schema/change-review.schema.json`.

The two inputs are snapshots previously created with `auditor:snapshot` in comparable application environments. The command does **not** switch Git revisions, execute migrations, run an AI coding agent, or collect live state. Review snapshots with the same route-cache state.

The report includes route and authorization changes from the existing snapshot comparator. When **both** snapshots include complete optional database schema sections, it also includes structural migration risk indicators. If neither snapshot includes a schema, the report explicitly marks schema review as not covered. A mismatch or incomplete snapshot fails rather than producing a clean result.

When both snapshots were captured with `--configuration`, the review also compares the fixed, privacy-preserving configuration categories documented in [Context snapshots](snapshots.md). Configuration comparison coverage is explicitly `complete` or `partial`; a missing section in either snapshot is `omitted`, not unchanged. Partial comparisons retain changes supported by observed evidence and identify categories without comparable evidence. Configuration values outside the reviewed allowlists are never included.

When both snapshots include complete `--dependencies` evidence, the review lists Composer package additions, removals, version changes, production/development scope changes, and direct/transitive relationship changes. Missing or partial lockfile evidence is shown as omitted or incomplete and does not produce inferred package differences. See [Context snapshots](snapshots.md) for the fields collected and privacy limits.

To include a complete current audit's findings and compare them with a historical baseline:

~~~bash
php artisan auditor:review before.json after.json \
  --findings=storage/auditor-findings.json \
  --baseline=storage/auditor-baseline.json \
  --output=storage/change-review.json
~~~

`--findings` accepts the same structured JSON file used by `auditor:report`. `--baseline` requires `--findings`, and baseline interpretation requires equivalent full audit scope across runs. Findings and confidence remain those supplied by the agent or other finding producer. The command does not verify them independently. It protects existing input snapshots, findings, and baseline files from `--output` overwrite.

**Do not interpret an empty comparison as safe.** Structural differences are not automatically vulnerabilities; no indicators do not establish deployment safety. Migration PHP is never executed. With complete schema snapshots on both sides, opt in to the existing token-based source inspector and conditional driver guidance:

~~~bash
php artisan auditor:review before.json after.json --migration=database/migrations/example.php --driver-guidance
~~~

Select actual registered migration paths (repeatable, at most 50). The report keeps structural indicators distinct from source indicators and driver questions. The structural indicator count does not include source occurrences. These flags require complete schema-enabled snapshots; no migration execution, measured lock duration, or deployment-safety guarantee is implied.

## Git-aware review

With Git installed, capture snapshots with `--with-provenance` at the merge base and the head commit in separate trusted, comparable environments. Store the artifacts outside the working tree or in ignored storage. From the clean head checkout:

~~~bash
php artisan auditor:review before.json after.json --base=origin/main --format=markdown
~~~

The command validates the recorded clean revisions against a unique local merge base and HEAD, rejects missing/truncated Git scope or dirty captures, and includes the changed-file list. It never checks out, installs, or boots a historical revision. The required snapshot files remain explicit; a Git ref cannot recreate runtime state. Matching unsigned metadata is not proof of authenticity. Existing full-scope findings/baselines remain unfiltered. See [Context snapshots](snapshots.md), [Migration risk indicators](migration-risk.md), and [Findings and reports](findings.md).

## GitHub Actions

Copy the [manual change-review workflow](https://github.com/mrpunyapal/laravel-auditor/blob/main/resources/auditor/examples/change-review.yml) into your application's `.github/workflows/` directory. Use a package version that includes Git-aware review and status-aware baselines. Follow the trusted capture and privacy requirements in [GitHub Actions annotations](github-annotations.md).

---

# rust

# Laravel Auditor for Rust

> Development-only Laravel Rust evidence collection and agent-assisted review.

Laravel Auditor captures structural evidence from a booted Laravel Rust application and supports audits performed by developers and existing coding agents. [Auditor 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0 and Rust 1.99 or later. For Laravel Rust 0.5.x, keep [Auditor 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1). For Laravel Rust 0.4.x, use [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, use Auditor 0.2.1. Verify a single framework and database component version, 0.7.0, with `cargo tree --features auditor -i laravel-rust` and `cargo tree --features auditor -i laravel-rust-database` when database features are enabled. The provider registers console commands only.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.


---

# Installation and production builds

> Install Laravel Auditor for Rust and keep its provider out of production builds.

## Install with Cargo

[`laravel-auditor` 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0 and Rust 1.99 or later. For Laravel Rust 0.5.x, keep [Auditor 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1). For Laravel Rust 0.4.x, keep [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, keep Auditor 0.2.1. Auditor 0.1.0 remains available for applications pinned to Laravel Rust 0.1.5.

Add the crate as an optional dependency and enable the SQLite collector when needed. Choose `database-postgres` or `database-mysql` for those drivers, or omit database features for route, source and Cargo evidence only:

```toml
[dependencies]
laravel-auditor = { version = "=0.5.0", optional = true, features = ["database-sqlite"] }
```

With SQLite enabled, verify `cargo tree --features auditor -i laravel-rust` and `cargo tree --features auditor -i laravel-rust-database` each resolve a single 0.7.0 version. The [public registry consumer proof](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) verifies an official Laravel Rust 0.7.0 application without a local replacement.

For monorepo development, use this path dependency in place of the crates.io version requirement:

```toml
[dependencies]
laravel-auditor = { path = "../laravel-auditor/packages/rust", optional = true, features = ["database-sqlite"] }
```

Keep the application feature so production builds can exclude Auditor:

```toml
[features]
auditor = ["dep:laravel-auditor"]
```

In the official application's `src/app.rs`, register the provider on its existing builder.

```rust
let builder = laravel::Application::configure();
#[cfg(feature = "auditor")]
let builder = builder.with_providers(|providers| {
    providers.add(laravel_auditor::AuditorServiceProvider);
});
// Continue the application's existing builder chain with `builder`.
```

Keep the application feature out of default and production build configurations. A dependency in `Cargo.lock` can be inactive. Check the resolved production tree with `cargo tree --edges normal,build` and check the application's `list` output with its production build flags. `--all-features` includes Auditor when the application declares it. A portable-only library consumer can use `default-features = false` without Laravel.

After registration, verify commands with `cargo run --quiet --features auditor -- list`, then [capture a first observation](context.md).


---

# Configuration, context and snapshots

> Select Rust evidence scopes and compare saved portable observations.

## Capture and compare

```sh
cargo run --quiet --features auditor -- auditor:context --routes --source-root . --manifest-path Cargo.toml > before.json
cargo run --quiet --features auditor -- auditor:snapshot --routes --source-root . --manifest-path Cargo.toml > after.json
cargo run --quiet --features auditor -- auditor:compare before.json after.json
cargo run --quiet --features auditor -- auditor:compare before.json after.json --section route_order
cargo run --quiet --features auditor -- auditor:context --connection reporting
```

`auditor:context` and `auditor:snapshot` are aliases. Routes, source, dependencies and database reads are explicitly selected. A database-enabled build also reads compiled migration registrations. Use a stable lowercase connection alias for `--connection`.

Compare observations from the same application and intended environment. Single-section comparison emits the portable result. All-section comparison returns a map of the six results. Exit 0 means the operation completed. Check section states for `observed`, `partial`, `failed`, `unsupported` or `not_requested`, and comparison states for `compared`, `incomplete`, `incomparable` or `not_requested`. Invalid input or a command-level error exits 1 with a sanitized diagnostic. Partial sections retain safe records for inspection. Portable comparison requires both sides to be observed.

| Section | Scope and limits |
| --- | --- |
| Routes and order | `route-table.display` reflects the displayed native table, including retained fallback entries. It lists grouped and route-level middleware type names where representable. The framework adds a GET/HEAD API fallback. Auditor does not capture fallback flags or constraints from `RouteInfo`, and GET can include framework-provided HEAD. ANY keeps its display token. Nonempty route metadata is partial. Safe, unique display identities can still yield observed order. Order describes the displayed table, with retained fallbacks at the end. Global middleware, health checks, asset serving and dispatch precedence are outside this scope. |
| Schema | `schema.<driver>.<alias>.base-tables` describes Laravel's configured reader. SQLite reads the main schema, PostgreSQL reads base tables on the active search path, and MySQL/MariaDB read the account-visible metadata in the selected database. MySQL and MariaDB always report partial coverage because `INFORMATION_SCHEMA` can hide tables and columns. Capture works with a restricted account. The catalog includes tables, columns, native types, nullability, generated/hidden flags, ordered index keys and paired foreign keys. PostgreSQL namespaces are retained. SQLite foreign keys get a structural identity derived from their ordered source and target columns and target table. If a native SQLite index is named `primary` and a synthetic rowid primary index projects to that name, both are omitted and coverage is partial. Unsupported index forms, untyped or literal-bearing types, implicit foreign key target columns, cross-database references and redactions also make coverage partial. Compare stable catalogs on the same connection and PostgreSQL search path. |
| Cargo dependencies | `cargo.locked.workspace.manifest-dir.default.all-targets` covers resolved workspace dependency edges from `cargo metadata --format-version 1 --frozen`. An explicit `--target x86_64-unknown-linux-gnu` gives a target-specific scope. Cargo runs in the selected manifest's canonical parent directory. A workspace manifest uses the root's configuration. A member manifest also picks up that member's configuration. Cargo applies its normal ancestor and Cargo home configuration. Use the same manifest and invocation context when comparing. Prepare a current lockfile and local Cargo cache before capture. `direct` means an incoming edge from a workspace member. `scopes` includes incoming dependency kinds and `optional` for an activated edge backed by an optional declaration. Features are Cargo's unified default-feature resolution for this invocation. Inactive optional declarations and unreferenced workspace roots are outside the resolved package list. Source aliases digest workspace-relative manifest paths or sanitized remote identities, including the immutable Git revision. Effective patched packages retain their resolved identities. Registry or Git declarations make replacement coverage partial because metadata alone cannot establish the underlying source or vendor substitution. In that case `replacement: null` leaves replacement evidence unknown. |
| Authorization | `rust.syntax.src` scans ordinary Rust syntax under `src/` for policy attributes, ability declarations and authorization call-site candidates. The supplied application root needs `Cargo.toml` and readable Rust source under `src/`. A missing or empty source tree fails capture. Malformed files, recognized authorization aliases and opaque `include!` calls make coverage partial. In `#[policy]` blocks, methods of any visibility count as ability candidates except the `before` hook. A bare `authenticated` in `#[validate(...)]` on a struct with named fields counts as one `call_site` candidate. `anyone` and field rules do not count as authentication checks. References use relative paths and per-file ordinals that can shift across Auditor versions. Compare snapshots captured with the same version. Macro expansion, semantic name resolution, runtime registration and authorization outcomes are outside this scope. |
| Migrations | Source scope inspects conventional Rust files under `database/migrations/`. That directory can be absent for a verified source tree. Laravel Rust 0.7.0 declares migrations with the module-level `laravel::db::migrations!` macro and passes its generated function to the builder; Auditor uses the database component’s internal enumeration trait to read registered names. Source capture recognizes `laravel::session::table!()` independently. `--connection` reads applied names from the configured reader's migrations ledger. Proven absent ledgers contribute no applied records. Unreadable or ambiguous ledger lookups make coverage partial and preserve registered and source evidence. Duplicate applied names are omitted. Source, registered and applied records have distinct kinds and can legitimately disagree. |

Use a development application and a read-only database account or a disposable database fixture. The framework can run application-defined boot or connection initialization code when it opens the configured connection. Auditor itself issues catalog reads and, when selected, reads migration names. It does not query application rows or emit defaults, comments, expressions, credentials, raw source, absolute paths or raw driver errors. Route literals, identifier names, feature names and repository-relative references are application-controlled. Review those fields before sharing an observation. The portable reader validates structure and coverage, and callers remain responsible for the sensitivity of imported data.

Continue to [agent setup and review](change-review.md).


---

# Agents, findings and change review

> Install Rust skills, review migration indicators and produce findings reports.

## Source review, reports and agent skills

```sh
cargo run --quiet --features auditor -- auditor:migration-risk --source-root .
cargo run --quiet --features auditor -- auditor:baseline --findings findings.json --with-status > baseline.json
cargo run --quiet --features auditor -- auditor:report --findings findings.json --baseline baseline.json --domain database > report.json
cargo run --quiet --features auditor -- auditor:review before.json after.json --findings findings.json --baseline baseline.json --migration-risk migration-risk.json > review.json
cargo run --quiet --features auditor -- auditor:ci --findings findings.json --fail-on high
cargo run --quiet --features auditor -- auditor:ci --findings findings.json --baseline baseline.json --fail-on-regression
cargo run --quiet --features auditor -- auditor:install --agent codex --dry-run
cargo run --quiet --features auditor -- auditor:install --agent codex
```

Migration signals identify selected syntactic operations, including drops, changes and raw SQL calls. Inspect the referenced source and confirm driver behavior before assigning consequences. Portable changes and migration signals are distinct from findings. `auditor:review` combines comparisons of two saved portable observations with optional validated findings, baseline and Rust migration-risk artifacts. By default it reads only the supplied files. It does not capture new evidence, run migrations or assess deployment safety. Review the output and supplied findings before sharing them.

## Optional Git provenance

Run the review from the checkout whose Git state you want to describe. These examples use the application's `auditor` feature described in the installation guide.

```sh
cargo run --quiet --features auditor -- auditor:review before.json after.json --git-base main --git-head HEAD > review.json
cargo run --quiet --features auditor -- auditor:review before.json after.json --git-base main --git-head HEAD --format text
```

Both revisions are required when requesting provenance. The optional `git_provenance` field records their resolved full commit IDs, the current checkout ID, its attached or detached mode, shallow status and the working-tree state. A dirty checkout includes tracked or untracked changes reported by Git. It does not represent an exact copy of the checkout commit. Ignored files are outside the working-tree check. Git index settings such as assume-unchanged and sparse checkout can limit what status reports.

Missing revisions remain null. Shallow history, failed inspection and unresolved identities are reported in `reasons` with incomplete or unavailable status. A failed working-tree check stays unknown. The reader uses local, read-only Git commands and does not fetch, switch revisions or execute historical application code. It excludes paths, remote URLs, credentials, commit messages, identities and file contents.

Complete provenance requires all three commit IDs, known checkout and working-tree states, non-shallow history and no reasons. Incomplete provenance lists the reasons corresponding to missing or limited evidence. Unavailable provenance has null IDs and unknown states. `not_repository` requires Git's explicit absence diagnostic. `not_worktree` identifies a location outside a worktree, and `repository_inspection_failed` covers ambiguous or failed inspection without exposing Git diagnostics.

Git metadata describes the checkout when the review runs. It cannot authenticate the supplied observations or establish which commit produced them. The requested head can differ from the checkout. The optional field belongs to the Rust review envelope and older strict readers may need updating to accept it. Reviews without Git options retain their existing JSON shape.

`auditor:ci` fails on open findings at or above `--fail-on` (default `high`). With `--baseline`, only new open findings are considered. `--fail-on-regression` also fails on severity increases or reopened open findings and requires a version 2 baseline created with `auditor:baseline --with-status`. Version 1 baselines support new-finding checks only. Exit 0 means the selected policy passed; exit 1 means blocking findings or invalid input; exit 2 means command argument parsing failed. The command does not infer audit scope or inspect Git changes.

## Feature parity with the PHP package

| PHP capability | Rust coverage |
| --- | --- |
| Context and snapshot workflows | Native provider, capture and comparison for all six portable sections. Route capture is opt-in and display-level. PHP snapshot and diff artifacts use their own schemas. |
| Migration review | Registered, declared and applied evidence with structural operation candidates. Arbitrary Rust, helper calls, macros and transaction or locking behavior require source review and driver verification. |
| Findings, baseline and review workflows | Shared JSON findings reports and baseline v1/v2 comparisons, a native versioned Rust change-review envelope with optional local Git provenance, and an opt-in `auditor:ci` severity/new/regression gate. Rust does not generate PHP snapshot or PHP change-review artifacts, or provide SARIF, GitHub annotations, Git diff scope, or dependency advisory ingestion. |
| Ecosystem context and agent tools | Cargo metadata and project-local Codex and Claude skills. Composer advisory checks, Eloquent and PHP-specific rules, Laravel Boost adapters and the PHP MCP server are PHP integrations. |

`auditor:report` accepts a shared JSON findings array or an object containing one. Supply `--domain` for each domain actually audited. Optional baseline input uses the shared v1 or v2 format. Version 2 records lifecycle status and enables reopened detection. Both versions can detect severity increases. An absent finding ID only indicates absence from the current input. The Rust library exposes schema validation for findings, reports, baselines, the PHP change-review artifact and the native Rust change-review artifact. Reports and change reviews serialize the supplied findings, so review sensitive details in those inputs before export.

`auditor:install` copies embedded skills into `.agents/skills/` for `codex` or `.claude/skills/` for `claude`. It supports a project `--root` and a no-write `--dry-run`. Repeating an installation preserves identical files. A conflicting file stops installation and preserves its content.

## Moving or renaming a queued job

Portable observations omit queued job names. In the earlier Laravel Rust 0.5.0 implementation (verify the corresponding behavior in the framework version your app runs),
[`Job::NAME`](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/queue/src/queue/job.rs#L22-L29)
defaults to the type path. The [worker resolves the stored name](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/queue/src/queue/payload.rs#L166-L184)
before restoring the job. A module move can therefore strand earlier
jobs even if `handle` stays the same.

Compare the old producer's name with the names registered by each worker
that can receive its jobs. Check the reverse direction during a rolling
deployment. If the old name was `app::jobs::SendReceipt`, preserve that
exact value with `#[job(name = "app::jobs::SendReceipt")]` on the renamed
type's `impl`. Keep names unique within the worker build.

Verify with synthetic prior-version data in isolation. Check both name
resolution and decoding. Keep one missing-name case as a negative control.
A rename alone cannot establish failed work. Check for a retained handler,
separate queues or a verified drain before reporting deployment risk.

## First audit

Install the Codex or Claude skill using the commands above, capture relevant evidence in a trusted application (see [context and snapshots](context.md)), then ask your coding agent to apply the installed audit workflow, verify evidence in source, and write shared-schema findings. Use `auditor:review` to combine saved observations and any findings or artifacts that apply. Do not interpret a successful comparison as a clean audit.


---

# Packaging and troubleshooting

> Verify the Rust package and check production exclusion and evidence prerequisites.

## Validation and packaging

Run the following from the repository root. The packaged-crate test installs the extracted crate into the pinned official Laravel Rust v0.7.0 application skeleton. The framework dependency is exactly pinned to 0.7.0; the normal and scheduled/manual compatibility lanes assert the exact resolved framework and database packages through `cargo metadata`. The [published 0.5.0 consumer proof](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) separately verifies the public registry archive and exact dependencies without a local replacement. SQLite runs locally by default. CI adds PostgreSQL 16, MySQL 8.4 and MariaDB 11.8 fixtures, including restricted views of catalog metadata and migration ledgers.

```sh
python3 packages/sync-native-resources.py --package rust --check
cargo +1.99.0 fmt --manifest-path packages/rust/Cargo.toml --check
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --all-features
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --no-default-features
cargo +1.99.0 clippy --manifest-path packages/rust/Cargo.toml --all-targets --all-features -- -D warnings
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.5.0.crate --framework-version 0.7.0 --expected-framework-version 0.7.0
```

Repository integration tests read canonical fixtures directly. The archive embeds the shared contracts and methodology plus Rust-specific skills. Python is only used by repository validation. The scheduled lane reports newer upstream minor releases for human review but never widens the dependency range or updates the manifest automatically. The crate manifest permits crates.io publication only; packaging and verification do not publish. See the [release preparation guide](../overview/releasing.md).

## Troubleshooting

- Missing commands: confirm the application feature and provider registration.
- Cargo evidence unavailable: prepare the lockfile and cache and use a consistent manifest invocation context.
- Partial evidence: inspect scope and section state; do not treat it as unchanged.

---

# go

# Laravel Auditor for Go

> Development-only Laravel Go evidence collection and agent-assisted review.

[Laravel Auditor for Go v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) targets Laravel Go v0.5.0 as its baseline and Go 1.27 or later, including the framework's context-aware authorization APIs. The unchanged published v0.4.1 module is also [verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920). Use Auditor v0.3.0 for Laravel Go v0.4.0. The earlier Auditor v0.1.0 targets Laravel Go v0.1.1. Keep Auditor v0.2.1 for Laravel Go v0.2.0.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.


---

# Installation and production builds

> Install the nested Go module and register it only under the auditor build tag.

Install [Auditor v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) from your application module.

```sh
go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1
```

Auditor Go v0.4.1 targets Laravel Go v0.5.0 as its baseline and Go 1.27 or later. The unchanged published module is also [verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920) in the official application; no new Go release is needed. For Laravel Go v0.4.0, keep Auditor v0.3.0. For Laravel Go v0.2.0, keep Auditor v0.2.1. Use the local replacement below to test a development checkout.

Register Auditor before running `go mod tidy`. Adapt the [consumer example](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/go/examples/consumer) to the application.

`auditor_enabled.go`:

```go
//go:build auditor

package main

import (
    auditor "github.com/MrPunyapal/laravel-auditor/packages/go"
    laravel "go.laravel.com"
)

func auditorPackages() []laravel.Package {
    return []laravel.Package{auditor.New()}
}
```

`auditor_disabled.go`:

```go
//go:build !auditor

package main

import laravel "go.laravel.com"

func auditorPackages() []laravel.Package {
    return nil
}
```

Append `auditorPackages()...` to the application's existing `laravel.Options.Packages` before boot. After the tagged import exists, run:

```sh
go mod tidy
go mod verify
go list -m go.laravel.com
go run -tags auditor . list
go run . list
```

The default command list should omit Auditor commands. Check production dependencies with `go list -deps .`; do not use the `auditor` tag in production. Go can retain module requirements and checksums even when the production binary excludes Auditor.

Before capture, [configure explicit evidence scopes](context.md). Laravel boots trusted application code; Auditor itself registers console commands and a registration-only router callback when routes are requested.

For monorepo development, use a local replacement only temporarily:

```sh
go mod edit -replace=github.com/MrPunyapal/laravel-auditor/packages/go=/path/to/laravel-auditor/packages/go
go mod tidy
```
Remove the replacement before verifying the published version.


---

# Configuration, context and snapshots

> Configure disclosure policies, select Go evidence and compare saved observations.

## Configure evidence

Collectors are opt-in. Configure them before app boot. Choose stable non-sensitive scope labels for the selected environment, boundary and approval policy. Change the label when the boundary changes. The callbacks approve eligible identifiers for serialization, so use application-specific allowlists.

```go
pkg := auditor.New()
pkg.RouteScope = "public-web"
pkg.RouteDisclosure = func(route web.Route) bool {
    return route.Domain == "" && route.Name == "users.index"
}
pkg.RouteSymbolPrefixes = []string{"example.com/myapp/"}

pkg.Schema = &auditor.SchemaScope{
    Alias: "app",
    Scope: "app-catalog",
    AllowTable: func(schema, table string) bool {
        return (schema == "" || schema == "public") && table == "users"
    },
}
pkg.DependencyGraph = &auditor.DependencyGraph{
    Directory: ".",
    Scope: "app-dependencies",
    AllowModule: func(path string) bool {
        return path == "go.laravel.com"
    },
}
pkg.Source = &auditor.SourceScope{
    Root: ".",
    Scope: "auth-and-migrations",
    Files: []string{"app/policies/users.go", "database/migrations/users.go"},
}
options.Packages = append(options.Packages, pkg)
```

Import `go.laravel.com/web` for the route policy. The example intentionally approves a small set of records, so expect partial coverage if other records exist.

| Section | Evidence and scope |
| --- | --- |
| Routes | `router-table-answered-methods` plus the optional `RouteScope`. Includes approved catch-all patterns such as `/storage/{path...}` and GET/HEAD fallbacks. Captures approved identities, names, handlers and route-resolved middleware in execution order. Global middleware and health endpoints outside the router are outside this boundary. Laravel's table leaves explicit versus implicit HEAD, fallback and parameter constraints unknown, so nonempty route evidence is partial. |
| Route order | The router's sequence of registered routes followed by fallbacks. This is an inventory sequence. Matching precedence can differ. Redacted or duplicate identities yield partial coverage. |
| Database schema | `go-writer-catalog:<alias>:<scope>`. Reads catalogs on the configured connection's writer, using `Connection` to select a named Laravel connection and leaving it empty for the default. PostgreSQL uses visible schemas on the search path, SQLite uses `main`, and MySQL and MariaDB use their current database. Captures tables, columns, indexes and named foreign keys. SQLite's unnamed foreign keys and indexes whose expression or partial semantics cannot be preserved yield partial coverage. MySQL and MariaDB catalogs are conservatively partial: privileges can filter table and column metadata, and MySQL settings can hide generated invisible primary keys. Successful catalog queries alone do not establish completeness. Physical MySQL database names, data, defaults and SQL expressions stay out of the observation. |
| Dependencies | `go-resolved-build-list:module:<scope>` or `go-resolved-build-list:workspace:<scope>`. Resolves versioned dependencies with the installed Go tool and local cache. In a workspace, direct means at least one active main module declares a non-indirect requirement for the selected path. Active main modules are outside the versioned dependency inventory. Registry identities represent module path and selected version. Source URLs, checksums and filesystem paths stay out of the artifact. A `LocalAlias` can identify an approved local replacement by an opaque revision-specific label. Without an alias that record is partial. Resolution needs cached dependencies. Workspace checksum updates and Go tool telemetry settings are confined to a disposable directory. |
| Authorization | `go-source:<scope>`. Reads explicit repository-relative Go files and records recognizable Laravel ability declarations, request `Authorize` method declarations and call sites. Direct `a.Allowed(ctx)` calls count when `a` is a parameter or variable explicitly typed as `auth.Ability[T]` or `auth.GuestAbility[T]` in the same file. Inferred types, field selections and uncalled method values are excluded. Syntax evidence is partial across build variants, aliases and indirect calls. Laravel Go uses typed policies, so this collector has no application-wide policy registry to enumerate. |
| Migrations | Source scope captures `db.Migration` declarations. Set `pkg.Migrations` to a `MigrationScope` with a safe `Scope` and an `AllowName` policy to read applied identifiers from the migration ledger. Pass the host's `Registered` list to also capture registration. It can come from the same options used for boot or from `laravel.Migrations(options)` when package registrations are needed. The framework helper reruns package registration. Leave `Registered` nil when it is unavailable. The ledger can use a named `Connection`. Source declarations, registrations and applied identifiers are distinct records. |

Schema inspection uses individual catalog reads. Capture against steady schema state when a consistent baseline matters. The package never invokes migrations as part of collection or risk review. Duplicate migration names in the ledger are omitted from applied evidence and mark coverage partial; invalid batch values also prevent complete coverage. Registered evidence is kept separately.

A comparison evaluates only observed sections with matching scope and producer language/framework. Compare artifacts from the same application and intended environment. Incomplete or redacted coverage cannot establish an absence of changes. The comparator validates portable JSON and shared contract semantics. Share only artifacts whose contents you have approved.

## Capture and compare

```sh
go run -tags auditor . auditor:snapshot > before.json
go run -tags auditor . auditor:snapshot > after.json
go run -tags auditor . auditor:compare before.json after.json
```

Use a trusted development application configured for auditing. Inspect scope and coverage in the saved artifacts before [reviewing changes](change-review.md).


---

# Agents, findings and change review

> Install Go agent resources and combine portable observations with supplied findings.

## Review changes and install agent resources

Commands print JSON to standard output except for the installer and CI policy gate. The installer prints its installed relative directory; `auditor:ci` writes a concise status to standard error and uses its exit status for the gate result.

| Command | Purpose |
| --- | --- |
| `auditor:migration-risk [driver]` | Inspect selected migration source for direct `schema` calls, `db.From(ctx).Schema()` chains, inline blueprint operations and explicit non-transactional migrations. Calls through stored builders and indirect helpers remain outside this scan. Optional driver values are `sqlite`, `pgsql`, `mysql` and `mariadb`. Indicators need verification against the actual driver and deployment conditions. |
| `auditor:report FINDINGS` | Validate a JSON findings array, an object with a `findings` array, or a report; summarize counts by severity and domain. |
| `auditor:baseline FINDINGS` | Write a deterministic version 2 finding-identity baseline to standard output. |
| `auditor:baseline:compare BASELINE FINDINGS` | Accept version 1 and 2 baselines and report new, persistent and absent identities, as well as severity increases and reopenings. An absent finding does not establish remediation. |
| `auditor:ci FINDINGS [--fail-on LEVEL] [--baseline FILE] [--fail-on-regression]` | Fail with exit status 1 when open findings meet the threshold (default `high`). A baseline checks only new open findings; regression mode also checks severity increases and reopened findings and requires a version 2 status-aware baseline. Invalid input fails closed; usage errors exit 2. This checks only the supplied findings and scope and does not infer Git changes. |
| `auditor:review [--migration-risk FILE] BEFORE AFTER [FINDINGS [BASELINE]]` | Combine a portable comparison and explicitly supplied artifacts. Optional evidence remains null when omitted. The Go review envelope references the shared finding schema and has its own schema for portable comparisons. |
| `auditor:install AGENT` | Install the Go skill, methodology and workflow schemas from the module into the current project. Supported agent names are `codex`, `claude_code` and `copilot`. Repeating the same install is safe. Conflicting files cause an error. |

Review supported findings against [the embedded methodology](https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/go/resources/methodology.md). The package reports structural facts and composes supplied evidence. Application-specific correctness, authorization outcomes and deployment safety require independent verification.

## Moving or renaming a queued job

Portable observations omit queued job names. In Laravel Go 0.5.0,
[the default name](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/queue/job.go#L394-L403)
includes the package path and type. The [worker looks up that stored name](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/queue/worker.go#L430-L435)
before running the handler. Moving a type between packages can therefore
affect already queued work even if `Handle` stays the same.

Compare the old producer's name with the names registered by each worker
that can receive its jobs. Include package registrations and check the
reverse direction during a rolling deployment. For example, if the old
name was `app/jobs.SendReceipt`, the renamed type can keep it with a
[`JobName` method](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/queue/job.go#L264-L272)
on the value actually registered.

```go
func (EmailReceipt) JobName() string { return "app/jobs.SendReceipt" }
```

Verify with synthetic prior-version data in isolation. Check both name
resolution and decoding. Keep one missing-name case as a negative control.
A rename alone cannot establish failed work. Check for a retained handler,
separate queues or a verified drain before reporting deployment risk.

## First audit

```sh
go run -tags auditor . auditor:install codex
go run -tags auditor . auditor:snapshot > before.json
```

Configure the [evidence scopes](context.md) before capture. Ask the coding agent to use the installed Go audit skill, verify observations against source, and produce shared-schema findings. Use `auditor:report` and `auditor:baseline` on the supplied findings. `auditor:ci` is an opt-in policy gate for that explicit findings file; it does not inspect the source or infer audit scope. The native review command combines explicit inputs; it does not run an autonomous source audit.

### Optional Git provenance

Run `auditor:review --git-base BASE --git-head HEAD BEFORE AFTER` to include local Git provenance. Supply both flags together. Existing reviews omit the provenance field and remain valid.

The result records resolved base and head commits, the independent checkout commit, worktree state, checkout mode, shallow history, reasons and `evidence_authenticated`, which is always false. Complete metadata requires resolved commits, known states and non-shallow history. A dirty checkout cannot reproduce a committed revision exactly. Incomplete results identify unresolved revisions or uncertain states. Unavailable results distinguish missing Git, no repository, no working tree and failed inspection.

Collection uses local read-only Git commands with optional writes and lazy fetching disabled. Output excludes paths, remotes, credentials, identities, commit messages and file contents. Git provenance does not authenticate saved observations or establish which commit produced them.


---

# Packaging and troubleshooting

> Verify the Go module and diagnose setup and evidence limitations.

## Verify and package

From the repository root, run `python3 packages/sync-native-resources.py --package go --check` to check copies of the shared contract, schemas, license and methodology. Run the command without `--check` to refresh them. The script also supports the Rust resource mapping once its package is present.

```sh
cd packages/go
go mod tidy -diff
go mod verify
go test ./...
go vet ./...
go test -race ./...
```

SQLite runs in memory by default. To run the server driver tests, set `AUDITOR_TEST_POSTGRES`, `AUDITOR_TEST_MYSQL` or `AUDITOR_TEST_MARIADB` to a connection URL for an **empty disposable database**. The integration test creates fixture tables there. CI uses PostgreSQL 18, MySQL 8.4 and MariaDB 11.8 and exercises Go 1.27.0 and the current Go 1.27 patch on Linux and Windows.

Native consumers use embedded resources. The Go workflow creates a disposable local tag to verify the real module archive and install it in an independent app. The release preflight installs the proposed module version into the pinned official v0.5.0 skeleton. It verifies a single framework version in both binaries, unchanged native routes, the separate sessions migration and default-build exclusion. See the [release preparation guide](../overview/releasing.md). Major versions v2 and above also require the major version in the module path.

The [public Go v0.4.1 consumer proof](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920) verified the unchanged distributed module against Laravel Go v0.7.0 in the official application, with and without Auditor. The declared v0.5.0 baseline is unchanged.

The experimental framework-forward-compatibility workflow runs weekly and on demand against the latest published `go.laravel.com` module. It is an early compatibility signal only: a passing run does not expand the supported Laravel Go range or change the declared minimum in `go.mod`. The normal compatibility matrix defines the supported floor.

## Troubleshooting

- Missing commands: confirm the build tag and registration.
- If the requirement disappears, add the tagged import before tidying.
- If resolution is incomplete, prepare the local cache and inspect workspace or local-replacement scope.
- Check disclosure rules and catalog visibility before interpreting partial results.
