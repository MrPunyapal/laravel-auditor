# Release Notes

## [Unreleased](https://github.com/mrpunyapal/laravel-auditor/compare/v0.11.1...HEAD)

### Added

### Fixed

## [v0.11.1](https://github.com/mrpunyapal/laravel-auditor/compare/v0.11.0...v0.11.1) - 2026-12-29

Laravel Auditor for PHP v0.11.1

This release responds to real-world feedback from Laravel 13 and Livewire 4 users.

- Make optional generated agent-skill directory exclusions easier to configure for review_scope (changed_files.ignore); defaults are unchanged. A filtered-empty scope is not reported as a clean worktree.
- auditor:status now diagnoses Boost third-party package selection separately from generated skills and MCP readiness.
- Compact the managed Boost guidelines while retaining detailed audit skills. Missing-skill guidance and real Boost install/update regressions are included.
- Preserve both paths for staged renames, recognize individually registered migration files, and improve CSRF and route binding evidence. Route context may include optional binding_scope metadata.
- Incomplete non-default SQLite index metadata now refuses a clean schema snapshot rather than presenting misleading completeness.

Verified on Laravel 12 and 13, with a real Laravel 13 + Boost test showing all nine skills available and about 2.6 KB of managed CLAUDE.md content. This is the PHP edition only.

Changes: #129, #130, #131, #132, #118, #120, #115, #117, #119.

## [v0.11.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.10.0...v0.11.0) - 2026-12-26

### Added

- Report optional `mass_assignment` partial evidence in the PHP model context when Laravel 13 guard attributes are detected without constructing a model (#112). Existing fields retain their values and types. Strict context decoders must accept the optional key; versioned snapshots and findings schemas remain unchanged.

### Fixed

- Refine authorization guidance to identify discarded Gate decisions only when a denied caller can still access the protected operation (AUD-SEC-001, #108).
- Distinguish direct Eloquent builder writes from instance mass assignment, requiring evidence of client control of a protected column (AUD-SEC-002, #109).
- Require evidence of sensitive persisted queue payload exposure, accounting for serialization, effective encryption and reader permissions (AUD-QUE-002, #110).
- Clarify signed URL exclusions when editable query parameters control a sensitive action without independent authorization (AUD-SEC-008, #111).

These are PHP context and review-guidance changes, not new automatic security detectors. Rust and Go releases are unchanged.

## [v0.10.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.9.0...v0.10.0) - 2026-12-25

### Added

- Review whether the effective Content Security Policy permits unprotected inline scripts (AUD-SEC-017, #99). Thanks to @COCOUVI.
- Review whether new passwords are checked against known breaches while retaining the application's existing password requirements (AUD-SEC-018, #100). Thanks to @COCOUVI.

### Fixed

- Read registered abilities and Laravel policy mappings through Gate metadata APIs so delegated registries no longer appear empty. Readable abilities remain available when policy inspection fails (#104).

## [v0.9.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.8.0...v0.9.0) - 2026-12-21

Laravel Auditor v0.9.0 expands PHP snapshot and change-review coverage for Laravel 12 and 13.

### Added
- Opt-in snapshots for allowlisted configuration metadata and Composer dependency changes ([#81](https://github.com/MrPunyapal/laravel-auditor/pull/81), [#83](https://github.com/MrPunyapal/laravel-auditor/pull/83)). Dependency capture reads local manifests and lockfiles without running Composer.
- Opt-in comparisons of supported registered event listeners, scheduler structure, and direct queue job declarations ([#93](https://github.com/MrPunyapal/laravel-auditor/pull/93), [#94](https://github.com/MrPunyapal/laravel-auditor/pull/94), [#95](https://github.com/MrPunyapal/laravel-auditor/pull/95)).

### Fixed
- Report when authorization evidence is incomplete and withhold differences that cannot be verified, including comparisons with older snapshots ([#90](https://github.com/MrPunyapal/laravel-auditor/pull/90)).

Snapshots do not invoke event listeners, run scheduled tasks, or dispatch jobs. Explicit scheduler resolution runs normal registration code in the trusted application and can have side effects. These are PHP package changes; Rust and Go versions do not change.

## [v0.8.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.7.0...v0.8.0) - 2026-12-03

Laravel Auditor v0.8.0 marks the PHP package distribution milestone alongside independent Rust and Go packages. Existing PHP commands and artifact contracts remain unchanged.

- Introduces the shared portable observation contract and independent Rust and Go implementations in the repository.
- Verifies PHP archive isolation and shared conformance in CI, with framework-specific documentation and independent release preparation.
- Excludes native implementations and repository-only contract fixtures from the PHP distribution archive while retaining required PHP resources.
- Keeps namespaced native release tags out of PHP changelog automation.

This release does not claim PHP feature parity from the native packages or complete security/deployment verification.

## [v0.7.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.6.0...v0.7.0) - 2026-11-25

### Added

- Opt-in regression-aware CI gates for increased severity and reopened findings, with backward-compatible status-aware baselines and explicit unknown historical status.
- Markdown and terminal output for change reviews, alongside the default JSON and its published schema.
- Optional snapshot provenance and comparison of recorded route cache and runtime versions.
- Explicit migration source inspection and conditional database driver guidance in unified reviews.
- Git-aware review of saved artifacts against a local merge base and current commit.
- A copyable GitHub Actions example that consumes trusted capture artifacts and applies a separate findings policy.

### Fixed

- Reject malformed findings and baseline containers instead of treating them as empty evidence.
- Keep migration source inside registered directories and preserve numeric filenames in Git scope output.

**Full Changelog** https://github.com/MrPunyapal/laravel-auditor/compare/v0.6.0...v0.7.0

## [v0.6.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.5.0...v0.6.0) - 2026-11-25

### Added

- Add the read-only `auditor:review` command to combine saved route and authorization snapshots, optional migration risks, and findings with a historical baseline.
- Verify PHP 8.6 compatibility with Laravel 13.

**Full Changelog**: https://github.com/MrPunyapal/laravel-auditor/compare/v0.5.0...v0.6.0

## [v0.5.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.4.0...v0.5.0) - 2026-11-21

### Added

- Structural migration safety indicators from schema snapshots, with opt-in static review of migration source and database-driver guidance.
- Deterministic findings baselines with baseline-aware reports and CI gates for new findings.

### Fixed

- Migration source review handles constrained foreign IDs and blueprint callbacks, fails closed on ambiguous `up()` methods, and protects selected migration files from output overwrites.

## [v0.4.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.3.1...v0.4.0) - 2026-11-16

### Added

- Deterministic route and authorization snapshots, snapshot comparison, and opt-in database schema snapshots.
- GitHub Actions annotations for audit findings.

### Fixed

- Snapshot comparisons now account for resolved middleware; cached route closures no longer expose serialized source.
- Incomplete schema metadata cannot produce clean snapshots, while ordinary SQLite schema context remains available.
- Schema snapshots omit database names, and GitHub annotations preserve finding text while rejecting unsafe file paths.

## [v0.3.1](https://github.com/mrpunyapal/laravel-auditor/compare/v0.3.0...v0.3.1) - 2026-11-12

Fix MCP tool schemas with no arguments by encoding empty properties as a JSON object, allowing MCP clients to load the complete tool list.

## [v0.3.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.2.0...v0.3.0) - 2026-10-28

### Added

- Opt-in lockfile and production-only Composer audits with explicit audit mode and scope. Existing installed-package and full-dependency defaults remain unchanged.
- Complete Composer audit context, including ignored advisories, abandoned packages, policy filters, cooldown results, and unreachable advisory repositories.
- `auditor:dependency-findings` exports deterministic Composer advisory findings for existing report and CI commands. Optional `--include-abandoned` exports low-severity maintenance findings. Dependency matches do not establish application exploitability.
- Optional production npm auditing for `package-lock.json` and `npm-shrinkwrap.json`, disabled by default. Audits never install, update, or fix dependencies.
- Evidence-first SSRF, command-injection, and webhook-authentication rules, bringing the catalog to 85 rules, with matching standalone and Laravel Boost skills.
- Copyable read-only scheduled Composer audit workflow and expanded dependency auditing documentation.

### Fixed

- Failed, incomplete, and malformed dependency audit results cannot silently appear clean, including malformed abandoned-package data and npm error payloads.
- Dependency findings retain compatibility with report rendering and CI severity thresholds.
- PHPStan compatibility for prefer-lowest dependencies and internal documentation links.

## [v0.2.0](https://github.com/mrpunyapal/laravel-auditor/compare/v0.1.7...v0.2.0) - 2026-10-03

### Added

- `review_scope` context collector. This is the default audit: `changed` is the dirty files, `related` is the view, test, or class those files directly use, and `scope` is the union to read. It does not follow every caller in the application. A whole-application audit runs when you ask for one. Available as `auditor:context review_scope`, as an MCP tool, and automatically through Laravel Boost.
- `--base` on `auditor:report` and `auditor:ci`. Scopes a run to findings that touch files changed since the merge base of a ref and `HEAD`, so a pull request gate works on a clean CI checkout. Example: `php artisan auditor:ci --findings=storage/auditor-findings.json --base=origin/main --fail-on=high`. The ref must exist locally (`fetch-depth: 0` in GitHub Actions). Rename entries keep both paths. Combining `--base` with `--dirty` also includes uncommitted files; `--base` alone does not. A missing ref fails the command. A change set larger than `changed_files.max_files` fails the command instead of gating on a partial list.
- `--dirty` on `auditor:report` and `auditor:ci`, scoping a run to findings that touch uncommitted files. Evidence types decide what a file is (`file`, `migration`, and `test` are paths; `route`, `config`, `symbol`, `query`, `dependency`, and `log` never are, with an extension fallback for unrecognized types); a finding with no file reference is kept rather than dropped. The scope resolves through the same `changed_files` configuration as the `changed_files` collector, reports how many files and findings were considered, and fails with a reason instead of silently reporting everything when git is unavailable.
- `FindingCollection::touching()` returns the findings that reference any of the given files.
- `changed_files` context collector (12th) listing uncommitted files — staged, unstaged, and untracked — so an agent can scope a review to the work in progress instead of re-reading the whole application. Available as `auditor:context changed_files`, as an MCP tool, and automatically through Laravel Boost.
- `Support\GitStatus`: a read-only, fail-soft git reader. Uses `git status --porcelain=v1 -z` so unusual filenames survive intact, consumes the extra field of rename/copy entries, rewrites repository-relative paths to application-relative ones, and rejects paths outside the application root instead of emitting `../` references. Missing git, a missing repository, or a failed call returns a reason rather than throwing.
- `changed_files` config block: `include_untracked` (on), `ignore` path prefixes (vendor, node_modules, storage, bootstrap/cache), and `max_files` (500). A truncated result is reported as `truncated: true` so nothing is silently hidden.

## [v0.1.7](https://github.com/mrpunyapal/laravel-auditor/compare/v0.1.6...v0.1.7) - 2026-09-27

### Added

- Architecture code-smell catalog: 6 new rules — `AUD-ARC-006` through `AUD-ARC-011` (oversized class or long method, primitive obsession/data clumps/long parameter lists, adding a variant requires editing core code, feature envy/message chains/inappropriate intimacy, dead code or speculative generality, inconsistent sibling contracts or silent extension defaults). Every rule carries evidence requirements, false-positive considerations, and a named refactoring technique. Documentation rule counts updated from 75 to 81.
- Architecture skill now teaches the full code-smell checklist with detection criteria, consequence-first evidence, refactoring names, and grep-proof requirements for dead-code claims.
- Shared internals with regression coverage: `ResourcesTarget`, `ReportRendererFactory`, `FilterValidator`, `InstallResult`, `ApplicationPaths::relativeToBase()`, `Evidence::location()`, and a Boost tool-map parity test so a new collector cannot silently miss its Boost tool.

### Fixed

- `auditor:report --format` now honors the `report.format` config when the option is omitted.
- Text reports no longer drop evidence end-lines; both renderers share one location formatter.
- `FindingLoader` wraps invalid findings with the file path and item index instead of leaking `ValueError`/`TypeError`.
- `routes`/`models` `collectFiltered([])` now returns the exact unfiltered payload, matching the `FilterableCollector` contract and the guarded siblings.
- `ModelsCollector` instantiates models without the container, so constructor side effects never run during a read-only audit.
- Boost and stdio MCP transports now agree on empty-filter handling through one shared policy.
- Idempotent MCP writes are reported as `Skipped` instead of `Up to date`.
- `counts_by_domain` pre-fills zero keys like `counts_by_severity`, so report payloads have a stable schema.
- `McpServer` emits a JSON-RPC Parse error for malformed frames instead of hanging silently.
- `configuration` derives nested roots from the relative path (`nested.file`, not `file`) and reads keys from the config repository instead of re-executing files.
- Removed the dead `BoostDetector::supportsThirdPartyResources()` wrapper and the speculative `DomainRegistry` custom map.

### Changed

- `auditor:report` rejects `--findings` combined with `--example` instead of silently preferring the example.
- `models[].timestamps` is now always present (previously omitted when false).
- Constructor injection replaces service-locator calls across the collectors; internal signatures (`McpConfigWriter`, `DatabaseSchemaCollector`, `ProjectContext`, installer) changed accordingly. No public command, config key, MCP tool name, finding field, or rule ID was removed.

## [v0.1.6](https://github.com/mrpunyapal/laravel-auditor/compare/v0.1.5...v0.1.6) - 2026-09-06

### Added

- `custom_agents` config for additional standalone installer targets. Describe any agent with a guidelines file, skills directory, optional JSON/TOML MCP path, and detection markers instead of waiting for a first-class built-in. Unknown `--agents` values warn and are skipped.
- `database_schema` now includes each table's foreign keys (`name`, `columns`, `foreign_schema`, `foreign_table`, `foreign_columns`, `on_update`, `on_delete`) so agents can verify constraints instead of inferring them from migrations.

### Fixed

- `database_schema` now scopes tables to the connection's current schema listing. On MySQL, Laravel's unscoped `getTables()` returns every visible database except system schemas; column and index lookups now use the schema-qualified table name.
- `dependencies.composer_audit` failure reasons now include the process exit code and a trimmed stderr snippet, so a network or Composer error is not reported as "no parseable JSON output".

## [v0.1.5](https://github.com/mrpunyapal/laravel-auditor/compare/v0.1.4...v0.1.5) - 2026-08-23

### Added

- Deep performance audit expansion: 14 new performance rules — `AUD-PER-008` through `AUD-PER-018` (materialized aggregates, PHP-vs-database filtering/sorting, relationship count/existence loading, queries inside loops, unbounded retrieval, over-selection of columns, repeated external HTTP calls, repeated/unbuffered filesystem work, unbounded job data and oversized payloads, rendering-path queries, avoidable intermediate collections) plus ecosystem-gated `AUD-LW-003` (Livewire render/update cost), `AUD-FIL-003` (Filament table/form database work), and `AUD-IN-003` (Inertia shared props). Every rule carries evidence requirements, false-positive considerations, and semantic-equivalence verification guidance.
- Rewritten `laravel-audit-performance` skill teaching the full investigation pipeline (signal → context → behavior → verification → impact → finding) with a worked example *and* its counter-example (`get()->count()` flagged only when the collection has no other consumer), severity-by-impact guidance, mechanism-based impact statements, and a 20-point performance checklist.
- New `guidelines/performance.md` (+ Boost mirror) defining the performance finding contract: mandatory semantic-equivalence verification, structured `metadata.impact` (`resource`/`mechanism`/`amplification`), no invented benchmarks, and a noise floor.
- Performance example finding (`F-2026-0002`) in the packaged examples demonstrating rule mapping, verification notes, and impact metadata; rendered by `auditor:report --example`.
- Dedicated performance audit prompt in the prompt examples docs.
- Tests covering the new catalog: schema completeness, evidence-first/noise guards, package gating for the ecosystem rules, command-level domain scoping, and example report rendering.
- Optional read-only filter arguments on the four highest-volume context tools: `routes` (`uri`, `name`, `action`, `method`), `models` (`class`, `table`), `database_schema` (`table`), and `dependencies` (`package`). Calling a tool without arguments returns the same payload as before; filtered responses keep every documented field and add `filtered` and `total_count`. Unknown filters are rejected instead of silently ignored, and the `dependencies` filter never narrows `composer audit` advisory data.

### Fixed

- Findings may now omit `rule_id` when no catalog rule matches, as the audit skill already teaches. `Finding::fromArray()` no longer fails on a missing key, `finding.schema.json` no longer lists `rule_id` as required, and the Markdown/Text/SARIF renderers handle unmapped findings (`unmapped` label or omitted SARIF `ruleId`).

### Changed

- MCP tool output is now compact JSON instead of pretty-printed JSON. No field was added, removed, or renamed — only indentation whitespace is gone.
- `AUD-PER-006` description now defers to the specific rules (`AUD-PER-008`, `AUD-PER-009`, `AUD-PER-012`) when they match. Severity and confidence are unchanged.
- Documentation rule counts updated from 61 to 75.

**Full changelog**: https://github.com/MrPunyapal/laravel-auditor/compare/v0.1.4...v0.1.5

## [v0.1.4](https://github.com/mrpunyapal/laravel-auditor/compare/v0.1.3...v0.1.4) - 2026-08-21

<!-- Release notes generated using configuration in .github/release.yml at main -->
### What's Changed

#### Dependencies

* Bump actions/configure-pages from 5 to 6 by @dependabot[bot] in https://github.com/MrPunyapal/laravel-auditor/pull/2
* Bump actions/upload-pages-artifact from 3 to 5 by @dependabot[bot] in https://github.com/MrPunyapal/laravel-auditor/pull/3
* Bump actions/setup-node from 4 to 7 by @dependabot[bot] in https://github.com/MrPunyapal/laravel-auditor/pull/4
* Bump actions/checkout from 4 to 7 by @dependabot[bot] in https://github.com/MrPunyapal/laravel-auditor/pull/5
* Bump actions/deploy-pages from 4 to 5 by @dependabot[bot] in https://github.com/MrPunyapal/laravel-auditor/pull/6

#### Other Changes

* MCP context: up to 93% smaller payloads, focused filters, honest findings by @MrPunyapal in https://github.com/MrPunyapal/laravel-auditor/pull/7

### New Contributors

* @MrPunyapal made their first contribution in https://github.com/MrPunyapal/laravel-auditor/pull/7
* @dependabot[bot] made their first contribution in https://github.com/MrPunyapal/laravel-auditor/pull/2

**Full Changelog**: https://github.com/MrPunyapal/laravel-auditor/compare/v0.1.3...v0.1.4

## [v0.1.3](https://github.com/mrpunyapal/laravel-auditor/releases/tag/v0.1.3) - 2026-08-19

### Changed

- `context.composer_audit` is now **on by default** so `AUD-DEP-001` can use advisory data. The collector still fails soft when Composer, the network, or `composer.lock` is missing. `composer audit` now runs with `--no-plugins`. Test-case listing remains off.
- Configuration and usage docs now note that the enabled `composer audit` call hits the network and waits up to 60 seconds per collection; set the flag to `false` to keep context collection fully offline or fast.

## [v0.1.2](https://github.com/mrpunyapal/laravel-auditor/releases/tag/v0.1.2) - 2026-08-19

Compatibility release. No public command, config key, MCP tool name, or rule ID was removed.

### Fixed

- Standalone and Boost security skills are now identical and cover CSRF, XSS, raw SQL, and dependency advisories
- Guidelines list all 11 context tools, including `subsystems`
- `laravel-audit` now writes findings JSON, ranks `metadata.priority`, and renders via `auditor:report` / `auditor:ci`
- Docs no longer imply `composer audit` ran when the collector is disabled
- Removed the `php artisan migrate` verification step from the audit skill
- OpenCode is detected from `opencode.json` / `opencode.jsonc` only, not a `.agents` directory
- `migrations` also reads workbench and migrator-registered paths
- `configuration` reports file and top-level keys instead of every nested alias/provider index
- `tests` lists test files only, not helpers, fixtures, or snapshots
- MCP and SARIF versions come from the installed Composer package instead of a hardcoded string
- `project_info` architecture signals and source layout follow application/workbench paths instead of only `app_path()`
- `tests` and `subsystems` discover test/migration directories next to the application root

### Added

- Boost guidelines for findings and DSA (`findings.blade.php`, `dsa.blade.php`)
- Standalone `laravel-auditor-development` skill
- Domain skills now load `auditor:rules --applicable` and mention ecosystem packs (Livewire, Filament, Inertia, Sanctum, Pest, queues)
- Compatibility policy: public commands, config keys, MCP tool names, finding fields, and rule IDs stay backward compatible; breaking changes are exceptional

## [v0.1.1](https://github.com/mrpunyapal/laravel-auditor/releases/tag/v0.1.1) - 2026-08-18

### Fixed

- `auditor:install` no longer wires every supported agent when none are configured or detected
- Copilot detection no longer treats a `.github` or `.vscode` directory as proof the agent is in use
- MCP config writes honor `--force` and no longer overwrite an existing `laravel-auditor` entry by default
- Codex TOML MCP registration no longer appends a duplicate block on every install
- `composer audit` and `pest --list-tests` are off by default so MCP and context collection stay local
- `project_info` now reports whether a package is a Composer dev dependency correctly
- `vendor:publish` and `auditor:status` honor `resources_target` instead of assuming `.ai`
- MCP server registrations pass `-q` so Artisan boot output cannot break stdio framing
- Docs "Edit this page" links now point at `md/` sources instead of missing repo-root files

## [v0.1.0](https://github.com/mrpunyapal/laravel-auditor/releases/tag/v0.1.0) - 2026-08-17

Initial release.

### Added

- Evidence-based audit domain model with 6 core domains (security, performance, architecture, database, testing, conventions)
- 61 evidence-first rules across core domains
- Ecosystem rule packs for Livewire, Filament, Inertia, Sanctum, Pest, and queues
- DSA coordinator skill, `subsystems` context tool, and P0–P3 report ranking
- 11 read-only context collectors: project info, routes, models, migrations, database schema, dependencies, configuration, authorization, jobs/events/schedules, tests, subsystems
- Read-only stdio MCP server exposing context collectors as tools
- Automatic registration of context tools inside Laravel Boost's MCP server (`boost.mcp.tools.include`)
- 8 agent skills: laravel-audit, laravel-audit-security, laravel-audit-performance, laravel-audit-architecture, laravel-audit-database, laravel-audit-testing, laravel-audit-conventions, laravel-audit-dsa
- 3 agent guidelines: core, findings, dsa
- Standalone installer (`auditor:install`) with `--dry-run`, `--force`, `--agents` options
- Agent adapters for OpenCode, Claude Code, Cursor, Copilot, Gemini, Codex, Junie, and Zed
- Artisan commands: `auditor:install`, `auditor:status`, `auditor:rules`, `auditor:report`, `auditor:context`, `auditor:ci`, `auditor:mcp`
- `LaravelAuditor` facade with `collect()`, `rules()`, `context()`, `project()` methods
- Finding schema with severity, confidence, evidence, and priority tiers (P0–P3)
- Report renderers: Markdown, JSON, CLI text, SARIF
- CI gating with `auditor:ci` and configurable severity threshold
- JSON schemas for findings and reports (`finding.schema.json`, `report.schema.json`)
- Example findings file for quick testing
- Docsmith documentation site with OG images, sitemap, and per-page metadata
- Configuration file (`config/laravel-auditor.php`) with domains, rules, agents, context options, and report defaults

### Fixed

- ModelsCollector now catches exceptions during model instantiation, preventing one broken model from crashing all collectors
- FindingCollection docblock corrected to accurately describe mutation semantics
