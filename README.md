<div align="center">
    <h1>Laravel Auditor</h1>
</div>

<p align="center">
    <strong>PHP</strong><br>
    <a href="https://packagist.org/packages/mrpunyapal/laravel-auditor"><img src="https://img.shields.io/packagist/v/mrpunyapal/laravel-auditor.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/mrpunyapal/laravel-auditor"><img src="https://img.shields.io/packagist/php-v/mrpunyapal/laravel-auditor.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://github.com/mrpunyapal/laravel-auditor/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/mrpunyapal/laravel-auditor/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/mrpunyapal/laravel-auditor"><img src="https://img.shields.io/packagist/dt/mrpunyapal/laravel-auditor.svg?style=flat-square" alt="Total Downloads"></a>
    <a href="https://packagist.org/packages/mrpunyapal/laravel-auditor"><img src="https://badge.laravel.cloud/badge/mrpunyapal/laravel-auditor?style=flat-square" alt="Laravel Version Compatibility"></a>
    <a href="https://packagist.org/packages/mrpunyapal/laravel-auditor"><img src="https://badge.laravel.cloud/php-badge/mrpunyapal/laravel-auditor?style=flat-square" alt="PHP Version Compatibility"></a>
    <a href="https://laravel.com/docs/boost#third-party-package-skills"><img src="https://badge.laravel.cloud/boost-badge.svg?style=flat-square" alt="Laravel Boost Skill"></a>
</p>

<p align="center">
    <strong>Rust</strong><br>
    <a href="https://crates.io/crates/laravel-auditor"><img src="https://img.shields.io/crates/v/laravel-auditor?style=flat-square" alt="Crates.io version"></a>
    <a href="https://crates.io/crates/laravel-auditor"><img src="https://img.shields.io/crates/msrv/laravel-auditor?label=Rust%20MSRV&style=flat-square" alt="Minimum supported Rust version"></a>
    <a href="https://crates.io/crates/laravel-auditor"><img src="https://img.shields.io/crates/d/laravel-auditor?style=flat-square" alt="Crates.io total downloads"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/rust/Cargo.toml"><img src="https://img.shields.io/badge/Laravel%20Rust-0.7.0-FF2D20?style=flat-square" alt="Laravel Rust compatibility: 0.7.0"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/actions/workflows/rust.yml"><img src="https://img.shields.io/github/actions/workflow/status/MrPunyapal/laravel-auditor/rust.yml?branch=main&label=Rust%20CI&style=flat-square" alt="Rust CI (main)"></a>
</p>

<p align="center">
    <strong>Go</strong><br>
    <a href="https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1"><img src="https://img.shields.io/badge/Go%20module-v0.4.1-007D9C?style=flat-square" alt="Go module version v0.4.1"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/go/go.mod"><img src="https://img.shields.io/github/go-mod/go-version/MrPunyapal/laravel-auditor/main?filename=packages%2Fgo%2Fgo.mod&label=Go%20minimum&style=flat-square" alt="Minimum Go version"></a>
    <a href="https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go"><img src="https://pkg.go.dev/badge/github.com/MrPunyapal/laravel-auditor/packages/go.svg" alt="Go Reference"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/go/go.mod"><img src="https://img.shields.io/badge/Laravel%20Go%20baseline-v0.5.0-FF2D20?style=flat-square" alt="Laravel Go baseline: v0.5.0"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/actions/workflows/go.yml"><img src="https://img.shields.io/github/actions/workflow/status/MrPunyapal/laravel-auditor/go.yml?branch=main&label=Go%20CI&style=flat-square" alt="Go CI (main)"></a>
</p>

Laravel Auditor equips an existing AI coding agent with a specialized, evidence-based methodology and toolset for auditing Laravel applications.

**Docs:** [mrpunyapal.github.io/laravel-auditor](https://mrpunyapal.github.io/laravel-auditor)

This is an **early 0.x development tool**. Install it as a development dependency, wire it into Claude / Codex / Cursor / Boost (or another agent), and ask that agent to audit. It is **not** a one-click scanner or an autonomous product. Finding quality depends on the agent following the skill.

PHP package requirements: **PHP 8.3+**, **Laravel 12 or 13**. Documented command, config, MCP, finding, and rule interfaces are maintained for backward compatibility across 0.x releases.

## Choose your Laravel implementation

| Package | Compatibility | Setup |
| --- | --- | --- |
| PHP | CI-tested: PHP 8.3/8.4/8.5 with Laravel 12; PHP 8.4/8.5/8.6 with Laravel 13 | [Composer](https://packagist.org/packages/mrpunyapal/laravel-auditor) · [PHP setup](#installation) · [PHP docs](https://mrpunyapal.github.io/laravel-auditor/php/) |
| Rust | Auditor 0.5.0 requires exactly Laravel Rust 0.7.0 on Rust 1.99+. Auditor 0.4.1 supports Laravel Rust 0.5.x. Auditor 0.3.0 supports Laravel Rust 0.4.x. Auditor 0.2.1 supports Laravel Rust 0.2.x. Historical 0.1.0 requires exactly Laravel Rust `=0.1.5`. | [crates.io 0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) · [crates.io 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) · [crates.io 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0) · [crates.io 0.2.1](https://crates.io/crates/laravel-auditor/0.2.1) · [Rust docs](https://mrpunyapal.github.io/laravel-auditor/rust/) · [Package guide](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/rust) |
| Go | Auditor v0.4.1 targets Laravel Go v0.5.0 and Go 1.27+; the published module is also [verified on Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920). Auditor v0.3.0 targets Laravel Go v0.4.0. Auditor v0.2.1 targets Laravel Go v0.2.0. Historical v0.1.0 targets Laravel Go v0.1.1. | [Go module v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) · [Go module v0.3.0](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0) · [Go module v0.2.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1) · [Go docs](https://mrpunyapal.github.io/laravel-auditor/go/) · [Package guide](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/go) |

Rust and Go ship independently and share portable observation v1. See [multi-language architecture](md/overview/architecture.md) for evidence coverage, compatibility and historical releases.

The remainder of this README describes the **PHP package** (including Boost, Artisan and MCP). Native commands and capabilities differ.

## Why it exists

AI agents can already read a Laravel codebase. They still tend to:

- guess at framework behavior instead of collecting project facts
- report style opinions as high-severity issues
- invent vulnerabilities from uncommon patterns
- skip verification before reporting a serious finding

Laravel Auditor gives the agent a repeatable workflow and deterministic project context so it is less likely to guess. Findings are only as good as the agent that follows the skill.

## Supported agent workflow

The package is agent-agnostic. Audit knowledge lives once and is adapted thinly for:

- Codex
- Claude Code
- Gemini CLI
- other agents that consume project instructions, skills, guidelines, or MCP tools

When Laravel Boost is installed, Auditor integrates through Boost's third-party guidelines and skills. When Boost is absent, `php artisan auditor:install --agents=...` publishes standalone agent resources.

The first five minutes should look like this:

1. Install the package as a development dependency
2. Run `boost:install` or `auditor:install --agents=claude_code` (or your agent)
3. Open that AI agent
4. Ask it to use the `laravel-audit` skill
5. The agent produces structured findings; you can render them with `auditor:report`

## Installation

Install the package as a development dependency:

```bash
composer require --dev mrpunyapal/laravel-auditor
```

### With Laravel Boost

If the application already uses Laravel Boost, expose Auditor's guidelines and skills through Boost:

```bash
php artisan boost:install
```

Select skills and guidelines, then choose `mrpunyapal/laravel-auditor` at the third-party prompt. Run `php artisan auditor:status` to check the package selection in `boost.json`. Confirm the files in your agent's project directory separately.

After package updates:

```bash
php artisan boost:update
```

Do not run `auditor:install` just to duplicate Boost setup. Boost consumes `resources/boost/guidelines` and `resources/boost/skills` from this package directly.

### Standalone (no Boost)

```bash
php artisan auditor:install --agents=claude_code
```

Pass the agent you actually use (`opencode`, `claude_code`, `cursor`, `copilot`, `gemini`, `codex`, `junie`, `zed`, or a key from `custom_agents`). Interactive runs ask. Non-interactive runs with no `--agents`, no config, and no project markers wire nothing.

The installer is idempotent and safe. It:

- detects the Laravel application context
- detects whether Laravel Boost is installed
- publishes agent skills and guidelines to `.ai/`
- asks which AI agent(s) the project uses (non-interactive runs resolve from `--agents`, then `laravel-auditor.agents` config, then project detection)
- writes thin `AGENTS.md`, `CLAUDE.md`, `GEMINI.md`, Cursor, Copilot, Codex, Junie, and Zed adapters only when those files are missing
- copies the `laravel-audit` skill into the selected agent's native skills directory
- registers the `laravel-auditor` MCP server in the selected agent's config (except Gemini)
- publishes finding/report schemas and an example findings file
- publishes `config/laravel-auditor.php` when it is missing
- reports what it created or left unchanged

Useful options:

```bash
php artisan auditor:install --dry-run
php artisan auditor:install --force
php artisan auditor:install --agents=opencode,claude_code
```

`--agents` restricts wiring to the listed agent keys (`opencode`, `claude_code`, `cursor`, `copilot`, `gemini`, `codex`, `junie`, `zed`, or a `custom_agents` key). Non-interactive runs resolve agents from `--agents`, then `laravel-auditor.agents` config, then project detection. When none of those resolve, no agents are wired. Unknown names are skipped with a warning.

`--force` refreshes Auditor-owned resources. It does not overwrite unrelated user-owned files unless you explicitly ask it to refresh an existing adapter.

You can also publish resources with Artisan:

```bash
php artisan vendor:publish --tag="laravel-auditor"
php artisan vendor:publish --tag="laravel-auditor-config"
php artisan vendor:publish --tag="laravel-auditor-resources"
```

## What it audits

The PHP rule catalog focuses on six domains. The package does **not** execute these checks itself — the agent does:

| Domain | Looks for |
| --- | --- |
| Security | Authorization gaps, mass assignment, sensitive data, unsafe redirects, file handling, committed secrets, debug exposure |
| Performance | N+1 risks, materialized aggregates, PHP-vs-database work, queries in loops, unbounded retrieval, repeated HTTP/storage I/O, job payloads, rendering-path queries, Livewire/Filament/Inertia hot paths |
| Architecture | Boundary violations, duplicated logic, code smells, coupling, dead code — without cargo-cult repository/service advice |
| Database | Schema/relationship mismatches, destructive migrations, nullability risks |
| Testing | Missing meaningful coverage, weak tests, missing authorization tests |
| Laravel conventions | Version-inappropriate APIs, reinvented framework features, lifecycle misuse |

The package also detects ecosystem signals (Livewire, Filament, Inertia, Pest, PHPUnit, Tailwind, queues) so later rule packs can attach cleanly. A rule ships only when it can meet the evidence-first standard.

List the current rules:

```bash
php artisan auditor:rules
php artisan auditor:rules --domain=security
php artisan auditor:rules --json
```

The PHP package ships **88** evidence-first rules, including optional Livewire, Filament, Inertia, Sanctum, and Pest packs that only apply when those packages are installed. Queue and DSA rules always apply. The full catalog is in [`resources/auditor/rules/RULES.md`](resources/auditor/rules/RULES.md).


Performance rules verify before they report: `AUD-PER-008` (materialized aggregates) and every other optimization rule requires the agent to confirm semantic equivalence - for example, `User::query()->get()->count()` is only flagged when the materialized collection has no other consumer; a collection that is also rendered must not be rewritten into a second query. See the `laravel-audit-performance` skill for the methodology.

```bash
php artisan auditor:rules --applicable
```

## Example audit interaction

Ask the agent:

> Use the laravel-audit skill to audit this application. Call `review_scope` first and audit `scope`: the dirty files and the views, tests, and classes they directly use. Report only evidenced findings.

The agent should:

1. Call `review_scope`. That is the default boundary.
2. Read the files in `scope` and scope the domains that apply to them
3. Investigate with the source in that set, plus a filtered context tool only for a symbol found there
4. Verify high-severity claims before reporting them
5. Produce structured findings and a report

A whole-application audit is a separate request. Ask for it when every file should be reviewed.

Generated skills crowding the review? Append just their directories (for example `.claude/skills`) to `changed_files.ignore` in `config/laravel-auditor.php`. This also limits scoped reports and CI. [See the example and trade-offs](md/php/usage.md#excluding-generated-skills).

### Default example prompt

> Review my uncommitted work. Call `review_scope` first. Audit `scope`: the dirty files and the views, tests, and classes they directly use. Leave the rest of the application alone. If the scope is unavailable, explain why. Flag truncation. If the complete result has no changes, report no in-scope changes and stop.

### Whole-application prompt

> Audit the whole application, including files outside the dirty scope.
>
> 1. Use the laravel-audit skill. Follow its Discover → Scope → Verify → Report workflow.
> 2. Start by calling the context MCP tools to gather deterministic facts BEFORE reading code:
>    - `project_info` — PHP/Laravel versions, database, ecosystem signals
>    - `routes` — the full route surface
>    - `models` — all models with fillable/guarded, casts, relationships
>    - `migrations` — schema changes over time
>    - `database_schema` — actual tables/columns/indexes/foreign keys
>    - `dependencies` — installed packages and versions
>    - `configuration` — config keys in use
>    - `policies_authorization` — gates, policies, auth middleware
>    - `jobs_events_schedules` — queues, events, cron
>    - `tests` — test coverage layout
>    - `subsystems` — ownership-bounded inventory
> 3. Scope the relevant domains (e.g., security, database, architecture, testing). Do NOT audit everything superficially — pick the domains with the most risk signal and go deep.
> 4. For every potential finding, verify against actual files, routes, or schema. Never report a guess.
> 5. Report findings ranked P0–P3, each with: file/route/schema evidence, the rule violated, why it matters, and a concrete fix.
> 6. Be read-only. Do not modify any application code.

For a quick Discover-only pass:

> Start with a Discover phase only: run all 13 context tools, summarize what this app is (framework versions, database, route surface, model list, test coverage), and flag any immediate red flags in 3-5 bullets. Do not write findings yet.

For a data-structure / ownership pass:

> Use the laravel-audit-dsa skill. Inventory subsystems, review them in bounded read-only lanes, then rank P0–P3.

More ready-to-use prompts — domain-focused audits, filtered verification of a single suspicion, and re-audits after fixes — live in the [prompt examples](https://laravel-auditor.com/prompts/) page.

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

Severity: `critical`, `high`, `medium`, `low`, `info`.

Confidence: `confirmed`, `high`, `medium`, `low`.

## DSA / subsystem audit

For a read-only, orchestrated pass over **data structures, state, algorithms, and ownership**, use the `laravel-audit-dsa` skill. The coordinator inventories every subsystem, sends bounded read-only workers (at most two findings each), then validates, dedupes, and ranks **P0–P3**.

```bash
php artisan auditor:context subsystems
php artisan auditor:report --findings=storage/auditor-findings.json
```

Reports include a priority synthesis. Set `metadata.priority` to `p0`–`p3` when ranking explicitly.

## Collecting project facts

You do not need MCP to inspect the app. Dump any collector from Artisan:

```bash
php artisan auditor:context --list
php artisan auditor:context project_info
php artisan auditor:context routes --output=storage/auditor-routes.json
php artisan auditor:context changed_files
```

`changed_files` lists uncommitted paths so a review can be scoped to the work in progress instead of the whole application. It needs `git` on the host; when git or the repository is missing it returns `available: false` with a `reason` instead of failing.

Over MCP, the `routes`, `models`, `database_schema`, and `dependencies` tools also accept optional read-only filters (for example `routes {uri: "api"}`) so an agent can verify a focused slice instead of pulling the whole inventory. See [MCP tools](https://laravel-auditor.com/mcp/).

Or from PHP:

```php
use LaravelAuditor\Facades\LaravelAuditor;

LaravelAuditor::collect('models');
```

## MCP tools

Register the local stdio server with your agent:

```bash
php artisan auditor:mcp
```

Example Claude Code registration:

```bash
claude mcp add -s local -t stdio laravel-auditor php artisan auditor:mcp -q
```

When Laravel Boost is installed, the same context collectors are also registered automatically as read-only tools inside Boost's `laravel-boost` MCP server (via `boost.mcp.tools.include`), so no extra setup is needed there.

Tools:

| Tool | Returns |
| --- | --- |
| `project_info` | PHP/Laravel versions, database engine, ecosystem signals, source layout |
| `routes` | Methods, URIs, names, actions, middleware |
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
| `review_scope` | Dirty files plus the view, test, or class they directly use. `scope` is the audit boundary |

The `database_schema` inventory remains available when SQLite reports `snapshot_complete: false`. Causes include generated or hidden columns, partial or expression indexes, descending index keys and non-BINARY collations. Inspect the affected definitions directly. `auditor:snapshot --schema` refuses incomplete metadata.

These tools are read-only. They return structured facts, not unfiltered source dumps.

## Change review

Combine existing route and authorization snapshots, optional schema risk indicators, and supplied findings/baselines in one read-only report:

```bash
php artisan auditor:review before.json after.json --output=review.json
php artisan auditor:review before.json after.json --format=markdown
```

For Laravel 12 and 13, PHP v0.9.0 adds opt-in snapshots for selected configuration, Composer dependencies, registered event listeners, scheduler metadata, and direct queue job declarations. Change reviews withhold authorization differences when either snapshot lacks complete evidence. See [Context snapshots](https://mrpunyapal.github.io/laravel-auditor/php/snapshots/) for the capture flags and what each snapshot includes.

See [Change review](https://mrpunyapal.github.io/laravel-auditor/php/change-review/) for evidence requirements and limitations. This command does not execute migrations or run an AI audit.

Use `auditor:snapshot --with-provenance` to record Git and runtime metadata. With clean saved snapshots, `auditor:review --base=origin/main` checks the recorded revisions against the local merge base and HEAD. The [GitHub Actions example](resources/auditor/examples/change-review.yml) uses trusted capture artifacts and can gate regressions against a status-aware baseline.

## Reporting and diagnostics

Preview a report using bundled sample findings (not findings from your project):

```bash
php artisan auditor:report --example
```

For project context, supplied findings, and diagnostics:

```bash
php artisan auditor:status
php artisan auditor:report
php artisan auditor:report --format=json
php artisan auditor:report --format=text
php artisan auditor:report --findings=storage/auditor-findings.json --output=storage/auditor-report.md
php artisan auditor:report --findings=storage/auditor-findings.json --format=sarif
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high
php artisan auditor:baseline --findings=storage/auditor-findings.json --output=storage/auditor-baseline.json
php artisan auditor:ci --findings=storage/auditor-findings.json --baseline=storage/auditor-baseline.json --fail-on=high
```

Finding, report, and baseline JSON schemas live in `resources/auditor/schema`. See the [findings docs](https://mrpunyapal.github.io/laravel-auditor/findings/).

`auditor:report` does not invent findings. The agent produces findings; the command renders the supplied findings. Without `--findings` or `--example`, no findings are loaded; this is not a completed audit.

Report formats: `markdown`, `json`, `text`, `sarif`, `github` (GitHub Actions annotations, not a full report).

### Scoping a run to a branch or to uncommitted work

`--base` is the gate to use in CI. It keeps findings that touch files changed since the merge base of a ref and `HEAD`, so a pull request is judged on its own diff. A clean checkout still has that diff. `--dirty` is the local working tree only; on a clean CI checkout it matches nothing.

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --base=origin/main --fail-on=high
php artisan auditor:report --findings=storage/auditor-findings.json --base=origin/main
php artisan auditor:ci --findings=storage/auditor-findings.json --dirty --fail-on=high
```

The ref has to exist locally. In GitHub Actions, check out with `fetch-depth: 0` so `origin/main` is present. Pass `--dirty` together with `--base` when uncommitted edits should count as well. `--base` alone ignores them.

A finding is in scope when its `evidence` or `affected_resources` reference a changed file. A finding with no file reference is kept. The scope uses the same `changed_files` ignore list and file cap as the collector, and each run reports how many files and findings it considered. If git cannot resolve the scope, or the change set exceeds `changed_files.max_files`, the command fails with a reason instead of reporting everything or gating on a partial list.

There is no web dashboard.

## Architecture

```text
src/
  Audit/          rules, findings, evidence, domains, report renderers
  Context/        read-only Laravel collectors used by MCP and reports
  Console/        install, status, rules, report, mcp
  MCP/            stdio MCP server
  Support/        Boost detection
resources/
  auditor/        agent-agnostic skills, guidelines, and rules
  boost/          third-party Boost guidelines and skills
```

Audit knowledge stays agent-neutral. `AGENTS.md` / `CLAUDE.md` adapters only point at that source of truth.

## Configuration

Publish the config file to change the default domain list, extra rule directories, or standalone resource target:

```php
return [
    'domains' => [
        'security',
        'performance',
        'architecture',
        'database',
        'testing',
        'conventions',
    ],
    'rules' => [
        // base_path('auditor/rules'),
    ],
    'resources_target' => '.ai',
    'agents' => [],
    'custom_agents' => [
        // 'my_agent' => [
        //     'display_name' => 'My Agent',
        //     'guidelines_path' => 'AGENTS.md',
        //     'skills_path' => '.my-agent/skills',
        //     'mcp_config_path' => '.my-agent/mcp.json',
        //     'mcp_config_key' => 'mcpServers',
        //     'detect_paths' => ['.my-agent'],
        // ],
    ],
    'context' => [
        'composer_audit' => true,
        'composer_audit_locked' => false,
        'test_listing' => false,
    ],
    'changed_files' => [
        'include_untracked' => true,
        'ignore' => ['vendor', 'node_modules', 'storage', 'bootstrap/cache'],
        'max_files' => 500,
    ],
    'report' => [
        'format' => 'markdown',
    ],
];
```

### Lockfile dependency audits

By default, the `dependencies` collector runs `composer audit` against installed packages.
For CI checkouts without a `vendor` directory, enable `composer audit --locked`:

```php
// config/laravel-auditor.php
'context' => [
    'composer_audit' => true,
    'composer_audit_locked' => true,
],
```

The advisory response includes `mode` (`installed` or `locked`) when the audit runs successfully.

To scan only production dependencies, set `'composer_audit_no_dev' => true` under the same `context` config block. This uses `composer audit --no-dev` and preserves `require` transitive dependencies. The successful payload includes `scope` (`all` or `production`) to make exclusions explicit. The default remains a full dependency audit.
This does not install or update dependencies.
### Composer audit result categories

The `dependencies.composer_audit` result keeps the existing `available`, `count`, and `advisories` fields and also reports `complete`, `ignored_advisories`, `abandoned`, `filter`, `cooldown`, and `unreachable_repositories`. Composer may report policy-filter matches (including malware lists) separately from vulnerability advisories. These categories are preserved for the agent to investigate.

An unreachable advisory repository makes `complete` false. Neither an unavailable audit nor an incomplete zero-finding result is proof that dependencies are safe.
### Automatic findings from Composer advisories

For a dependency-only security scan that does not rely on an AI agent:

```bash
php artisan auditor:dependency-findings --output=storage/auditor-findings.json
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high
```

The new command emits ordinary `AUD-DEP-001` findings with stable IDs and advisory evidence. It fails when Composer audit is unavailable or incomplete; it does not report an unsuccessful scan as clean. It does not evaluate application-specific exploitability or run updates. Use a separate findings file for this command; it does not merge with agent-produced findings.

Use `--include-abandoned` to export Composer's abandoned-package notices as low-severity `AUD-DEP-002` findings as well. This is opt-in; the command fails rather than treating missing abandoned-package data as an empty report. A suggested replacement is not automatically installed.

### Optional npm security auditing

For applications with `package-lock.json` or `npm-shrinkwrap.json`, enable an npm production-dependency scan:

```php
// config/laravel-auditor.php
'context' => [
    'npm_audit' => true,
],
```

The `dependencies` collector returns `npm_audit.available`, `count`, and `vulnerabilities`, or a reason why the scan could not run. The scan uses `npm audit --json --omit=dev --ignore-scripts`; no dependencies are installed or updated. Yarn and pnpm are not supported by this collector.
### Scheduled dependency security checks

New advisories can appear without code changes. Copy [the read-only Composer security audit workflow](resources/auditor/examples/composer-security-audit.yml) into your Laravel application's `.github/workflows/` directory to check the committed `composer.lock` daily with `composer audit --locked`. It fails the GitHub Actions job on dependency policy failures; no install or update is performed. See [security monitoring](md/php/security-monitoring.md) for setup, scope, and limitations.

## Trustworthiness

The agent is instructed to:

- say when evidence is incomplete
- distinguish confirmed findings from hypotheses
- avoid inventing package or runtime behavior
- avoid claiming exploitability without evidence
- avoid recommending upgrades only because a package is old
- keep style preferences out of high-severity findings

A short, evidenced report is the intended product.

## Compatibility

Laravel Auditor is meant to sit in an application as a development tool for a long time. Releases stay backward compatible: command names, config keys, MCP tool names, finding fields, and rule IDs are not removed or renamed. Breaking changes are rare and would require a major version with an explicit changelog note.

## Roadmap

See the [development roadmap](md/overview/roadmap.md) for shipped milestones and proposed priorities for practical change review, deeper Laravel verification, optional security intelligence, and v1.0.0. Additional deferred ideas live in the [future scope](md/overview/future.md) docs. Proposed versions are not release commitments.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Laravel Auditor! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Punyapal Shah](https://github.com/mrpunyapal)
- [All Contributors](../../contributors)

## License

Laravel Auditor is open-sourced software licensed under the [MIT license](LICENSE.md).
