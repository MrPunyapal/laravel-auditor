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

