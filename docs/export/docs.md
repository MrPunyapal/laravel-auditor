# Laravel Auditor

> Evidence-based, agent-agnostic auditing tools and methodology for Laravel applications.

Laravel Auditor gives an existing AI coding agent the specialized knowledge, structured context, and repeatable methodology it needs to audit a Laravel application well.

It is an **early 0.x development tool**. It is **not** an autonomous scanner, a generic code-review prompt, or a replacement for Laravel Boost. You install it, open Claude / Codex / Cursor / Boost (or another agent), and ask it to audit. The agent remains the reasoning engine. Finding quality depends on that agent following the skill. Laravel Auditor provides the workflow, rules, finding schema, and read-only Laravel context tools.

PHP package requirements: **PHP 8.3+** and **Laravel 12 or 13**. Documented command, config, MCP, finding, and rule interfaces are maintained for backward compatibility across 0.x releases.

## Choose your framework

| Package | Status and setup |
| --- | --- |
| PHP | Released; [Composer installation](installation.md) for Laravel 12/13 |
| Rust | Implemented on main, unreleased; [native Rust setup](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/rust) |
| Go | Implemented on main, unreleased; [native Go setup](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/go) |

All three share evidence-first methodology. Native packages implement portable observation v1 and have independent distributions. See [multi-language architecture](multi-language.md) for evidence boundaries and capabilities. The following sections and existing PHP guides describe the Composer package unless stated otherwise.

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

**Report.** The agent produces structured findings with evidence. Laravel Auditor renders them as Markdown, JSON, text, or SARIF.

## What the package provides

Laravel Auditor contributes seven things to the audit:

| Component | Purpose |
| --- | --- |
| **Skills** | Step-by-step audit workflows the agent follows |
| **Guidelines** | Principles that govern every finding (evidence-first, read-only, no severity inflation) |
| **Rules** | 85 audit criteria across 6 core domains, describing what to look for and what evidence is required |
| **Context collectors** | 13 read-only collectors that provide deterministic Laravel facts (routes, models, schema, etc.) |
| **MCP server** | A bridge that lets a supported AI agent call the context tools directly |
| **Finding schema** | A structured format for findings with severity, confidence, evidence, and recommendations |
| **Report and CI tooling** | Commands that render findings as Markdown, JSON, text, or SARIF, and gate CI on severity, with optional GitHub Actions annotations |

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

This guide covers PHP. For official Laravel Rust or Go, use the [Rust guide](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/rust) or [Go guide](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/go). Rust and Go are published as independent packages and use their own registry installation and development-only integration; they are not installed through Composer or registered through Boost. See [multi-language architecture](multi-language.md).

Laravel Auditor is an **early 0.x** development dependency. It is an engineering tool used during auditing, not a runtime requirement and not a scanner that runs on its own.

```bash
composer require --dev mrpunyapal/laravel-auditor
```

Requirements: PHP 8.3+ and Laravel 12 or 13. After install, open your AI agent and ask it to use the `laravel-audit` skill. The agent does the reasoning; this package supplies the workflow and context.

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

This exposes Auditor's audit-specific skills and guidelines through Boost. The context tools are also registered inside Boost's MCP server automatically. No additional setup is needed.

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

## List rules

```bash
php artisan auditor:rules
php artisan auditor:rules --domain=security
php artisan auditor:rules --applicable
php artisan auditor:rules --json
```

`--applicable` hides ecosystem packs whose packages are not installed. For example, Livewire rules are hidden when Livewire is not a dependency.

## Render reports

```bash
php artisan auditor:report --example
php artisan auditor:report --findings=storage/auditor-findings.json
php artisan auditor:report --findings=storage/auditor-findings.json --format=json
php artisan auditor:report --findings=storage/auditor-findings.json --format=sarif
php artisan auditor:report --findings=storage/auditor-findings.json --output=storage/auditor-report.md
```

Formats: `markdown`, `json`, `text`, `sarif`.

Reports include project facts, severity and domain counts, a **P0-P3 priority synthesis**, evidence, and recommendations. See [Findings and reports](findings.md).

## CI

```bash
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high
php artisan auditor:ci --findings=storage/auditor-findings.json --fail-on=high --format=sarif --output=auditor.sarif
```

CI output formats: `text`, `json`, `sarif`.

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
- A rename keeps both the old path and the new path, so a finding on either side stays in scope.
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
3. An empty changed list means a clean working tree. Report that and stop; do not fall back to a full audit unasked.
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
| `review_scope` | Dirty files plus the view, test, or class they directly use. `scope` is what an agent should read |

The `database_schema` response includes `snapshot_complete`. When it is `false`, the ordinary schema inventory remains available, but SQLite contains generated/hidden columns or partial/expression indexes that cannot be represented completely. Do not treat those details as absent; `auditor:snapshot --schema` fails closed for incomplete schema metadata.

## Optional filters

Four tools accept optional read-only filter arguments so an agent can verify a focused slice instead of pulling the whole inventory. Calling a tool without arguments returns the complete payload exactly as before.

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

The current catalog has 85 rules across six core domains:

| Domain | What it looks for |
| --- | --- |
| Security | Authorization, mass assignment, secrets, redirects, file handling, CSRF, XSS, SQL injection, SSRF, command injection, webhook verification, debug exposure |
| Performance | N+1, materialized aggregates, PHP-vs-database work, queries in loops, unbounded retrieval, repeated I/O, job payloads, rendering-path queries — always verified for semantic equivalence |
| Architecture | Boundaries, duplication, code smells, coupling, dead code — no cargo-cult repositories |
| Database | Relationship/schema mismatch, destructive migrations, missing FKs |
| Testing | Missing meaningful coverage, weak tests, missing authorization tests |
| Conventions | Version-inappropriate APIs, reinvented framework features |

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
Auditor renders it as Markdown, JSON, text, or SARIF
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

The agent writes findings as JSON. Auditor renders them:

```bash
php artisan auditor:report --findings=storage/auditor-findings.json --format=markdown
php artisan auditor:report --findings=storage/auditor-findings.json --format=json
php artisan auditor:report --findings=storage/auditor-findings.json --format=text
php artisan auditor:report --findings=storage/auditor-findings.json --format=sarif
php artisan auditor:report --example
```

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

# Context snapshots

> Capture and compare reproducible Laravel route, authorization and optional database schema state.

# Context snapshots

Capture before and after application metadata:

~~~bash
php artisan auditor:snapshot --output=before.json
# Make code changes, then:
php artisan auditor:snapshot --output=after.json
php artisan auditor:compare before.json after.json
~~~

Snapshots include route metadata, registered gates, policy mappings, policy filenames, and middleware aliases, without environment variables or application source.

To include **live database schema shape**, explicitly enable the read-only schema collector on both sides:

~~~bash
php artisan auditor:snapshot --schema --output=before.json
# Apply migrations to a throwaway test database after backing it up
php artisan auditor:snapshot --schema --output=after.json
php artisan auditor:compare before.json after.json
~~~

This option never runs migrations. It stores table, column, index and foreign-key shapes (including PostgreSQL schema names to distinguish same-named tables), omitting database names, data and default values. If the schema is unavailable, snapshot creation fails. Comparing one snapshot with a schema and one without fails rather than indicating a clean result.

SQLite expression indexes, partial indexes, and generated or hidden columns cannot be represented completely by this snapshot format. Collection fails explicitly when these are present instead of producing a potentially misleading comparison. Their SQL expressions are not stored in snapshots.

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

Run `php artisan auditor:migration-risk before.json after.json` to review potential schema-change risks when both snapshots include `--schema`. See [Migration risk indicators](/migration-risk) for coverage and limitations. This does not execute or analyze migration PHP and does not determine deployment safety.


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

Markdown source lives in `md/`. The static site is generated into `docs/` with [Docsmith](https://github.com/MrPunyapal/docsmith).

```bash
composer docs:build
```

**Do not edit `docs/` directly.** Edit the Markdown source in `md/` and rebuild.

### Adding a page

1. Create `md/your-page.md` with frontmatter:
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
3. The page appears in the navigation based on its `order` value.

### Open Graph images

OG images are generated as a single site cover. They need Node.js, Playwright, and capturist installed once:

```bash
npm install
npx playwright install chromium
```

Set `DOCS_CAPTURE_OG=0` to skip capture (for example, in environments without Node.js).

Page-specific social titles and descriptions use `og_title` and `og_description` frontmatter. The `og_image` frontmatter key overrides the generated card image.

### Docsmith

If Docsmith is missing a feature this package needs, contribute it upstream in [mrpunyapal/docsmith](https://github.com/MrPunyapal/docsmith) rather than forking the builder.

## Shared multi-language foundation

See [multi-language architecture](multi-language.md) for native-package scope and ownership. Run the repository-only [conformance check](https://github.com/MrPunyapal/laravel-auditor/tree/main/conformance) when updating shared contracts or fixtures. PHP remains the only released package.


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

The structural comparison cannot tell which migration ran. To inspect recognized PHP calls in **explicitly selected** migration files, add one or more `--migration` options. Only files from Laravel's registered migration paths are accepted.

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

# Development roadmap

> Planned milestones for evidence-based Laravel change review, verification, and security intelligence.

# Development roadmap

Last reviewed: 2026-12-03. Latest published PHP release: [v0.7.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/v0.7.0).

Our goal is to help developers answer: **What changed in my Laravel application, what could break, and what evidence supports that conclusion?**

The milestones below are proposals, not release commitments or delivery dates. Version numbers may change based on compatibility, feedback, and implementation evidence. Existing coding agents remain responsible for application-code reasoning; Auditor provides deterministic evidence and a repeatable review workflow.

## Already shipped

- [x] v0.3.0: Composer advisory exports, optional lockfile and production-only auditing, npm audit context, and additional evidence-first security rules.
- [x] v0.4.0: Route and authorization snapshots, optional schema snapshots, structural comparisons, and GitHub Actions annotations.
- [x] v0.5.0: Migration risk indicators, opt-in migration source review, conditional database-driver guidance, and historical findings baselines.
- [x] v0.6.0: Read-only `auditor:review` combining saved snapshots, optional schema risks, and supplied findings/baselines in JSON. Verified PHP 8.6 compatibility with Laravel 13.

Current commands and limitations are documented in [Change review](change-review.md), [Findings and reports](findings.md), [Context snapshots](snapshots.md), and [Migration risk indicators](migration-risk.md).

## v0.7.0 — Practical pull request change review

These features were released in PHP v0.7.0.

- [x] **Regression-aware baselines.** Version 2 records lifecycle status. Opt in to CI checks for increases in severity and reopened findings, in addition to new findings. Existing baselines and the default policy remain supported.
- [x] **Human-readable reports.** Change review supports Markdown and terminal text alongside its versioned JSON report.
- [x] **Snapshot provenance.** Opt-in Git, route cache, and runtime metadata helps compare the conditions under which snapshots were captured. The metadata is unsigned.
- [x] **Unified migration review.** Explicitly select registered migration source and request database guidance when both snapshots include schema evidence.
- [x] **Git-aware artifact review.** Associate explicitly supplied clean snapshots with the local merge base and HEAD. Changed paths are reported separately from complete findings.
- [x] **GitHub Actions example.** Consume trusted artifacts and run separate structural review and findings policy steps. Annotations are optional.

See the [change review guide](change-review.md) for how to capture evidence, review differences, and configure the CI gate.

## Multi-language milestone — released

- [x] Shared portable observation v1, methodology and 72 conformance fixtures.
- [x] Native Go and Rust integrations, development-only registration and production exclusion.
- [x] Independent packaging and resource synchronization, preserving PHP public interfaces.
- [x] Final release readiness and PHP, Rust and Go publications.

PHP v0.8.0 marks the repository and distribution transition, not completion of the deeper PHP verification features below. Rust 0.1.0 and Go v0.1.0 are independently released. See [architecture](multi-language.md) and [release preparation](releasing.md).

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

# Multi-language architecture

> Independent PHP, Rust and Go packages with shared evidence contracts and explicit coverage boundaries.

# Multi-language architecture

PHP v0.8.0, Rust 0.1.0 and Go v0.1.0 are published. Install Rust from [crates.io](https://crates.io/crates/laravel-auditor) and Go from the [versioned module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.1.0). Each distribution is independently versioned and verified against its release source.

| Package | Framework and toolchain | Guide |
| --- | --- | --- |
| PHP | CI-tested: PHP 8.3/8.4/8.5 with Laravel 12; PHP 8.4/8.5/8.6 with Laravel 13. PHP 8.3/Laravel 13 is not in the current matrix. | [PHP installation](installation.md) |
| Rust | Official Laravel Rust 0.1.5; Rust 1.99+ (1.99.0 and 1.100.1 tested) | [crate 0.1.0](https://crates.io/crates/laravel-auditor) · [Rust package guide](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/rust) |
| Go | Official Laravel Go 0.1.1; Go 1.27 (1.27.0 and 1.27.4 tested) | [module v0.1.0](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.1.0) · [Go package guide](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/go) |

Laravel's published Laravel 13 support range currently ends at PHP 8.5; the PHP 8.6 job checks package compatibility beyond that range.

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
| Unified review | PHP review, provenance, Git scope and CI gate | Portable compare and separate source/risk reports | Native portable review combining supplied evidence |
| Agent setup | Boost, standalone skills and MCP | Native Codex and Claude skills | Native Codex, Claude Code and Copilot skills |

Full PHP workflow parity is not claimed. Native commands have different flags and artifact formats. Consult each native guide for exact commands, disclosure configuration and unsupported features. PHP snapshot v1 is not portable observation v1. Compare portable observations only when producer language/framework, section scope and intended application environment match; this is not cross-framework equivalence verification.

## Evidence boundaries

Native capture boots trusted application code. Explicitly enable audit integration only in development/test builds, using an optional application Cargo feature or a Go build tag. Default production builds exclude Auditor when the documented registration pattern is used. Optional dependencies can remain in manifests or lockfiles without being linked.

Route metadata cannot establish complete effective middleware, precedence or authorization. Source inspection is limited to selected recognizable declarations and calls, never execution of migration source. Catalogs can have restricted visibility, particularly MySQL/MariaDB; unsupported or redacted data must remain partial or unavailable. Dependencies require local resolution metadata; unknown replacement identities remain partial. Collectors exclude database rows, raw credentials and source dumps. Review disclosure policies and caller-supplied findings before sharing artifacts. A comparison of incomplete evidence is not a clean audit.

## Release and validation

Each package has its own release version. PHP root tags remain unchanged; Rust uses namespaced Git tags and Cargo versions, and Go uses module-directory tags. The [release preparation guide](releasing.md) defines candidate versions, registry checks, tag isolation, packaging verification and the manual approval boundary.

The implementation was validated through shared fixtures, the PHP compatibility matrix, native integration and database fixtures, production exclusion, privacy regressions and clean-room package installation. Review the [combined main workflows](https://github.com/MrPunyapal/laravel-auditor/actions) for the exact tested commit and toolchains. New releases require verification of their own candidate commit.


---

# Release preparation

> Verify and independently publish Laravel Auditor packages after explicit maintainer authorization.

# Release preparation

This guide is a maintainer runbook for independent package releases. Published versions are recorded below; future publications still require explicit maintainer authorization.

| Distribution | Published version | Tag | Notes |
| --- | --- | --- | --- |
| Composer | v0.8.0 | v0.8.0 | Published on [Packagist](https://packagist.org/packages/mrpunyapal/laravel-auditor) as v0.8.0; existing package name and public contracts remain unchanged |
| Cargo | 0.1.0 | rust/v0.1.0 | Published on [crates.io](https://crates.io/crates/laravel-auditor) as laravel-auditor 0.1.0 |
| Go modules | v0.1.0 | packages/go/v0.1.0 | [Go module documentation](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.1.0) |

Versions are independent from portable observation v1. The repository's historical root tags remain PHP versions. A Go subdirectory module must use its directory-prefixed version tag; v2+ also requires a corresponding module path suffix. See the [Go module reference](https://go.dev/ref/mod#vcs-version) and [Cargo publishing guide](https://doc.rust-lang.org/cargo/reference/publishing.html).

## Required preflight

1. Fetch main and confirm the exact candidate SHA and clean working tree. Review all release-readiness changes. Verify that none of the intended tags already exist remotely. Do not replace any published tag.
2. Require successful PHP, Go, Rust and conformance workflows for the candidate, including database integration, package archives, clean-room consumers and default production build exclusion. Verify documentation build and deployment on the merged tree.
3. Verify the shared copies with python3 packages/sync-native-resources.py --check. Review package contents for embedded resources, license and changelog, and confirm no repository-parent dependencies or secret/test credentials in distributions.
4. Run the non-publishing release preflight workflow. A registry lookup that fails, is blocked or has ambiguous results does not establish name availability. An unoccupied name is not a reservation; confirm it again immediately before publication. If the name exists, verify actual account ownership/permissions on crates.io and version availability before proceeding. The preflight fails if the proposed crate version already exists, including yanked versions. A successful lookup does not prove ownership.
5. Confirm that the candidate Rust version matches Cargo.toml, and that Go module identity matches go.mod. Test the intended versioned Go module in a disposable local clone using a temporary local tag, not a pushed tag. Existing clean-room CI demonstrates archive behavior, not public proxy/index propagation.
6. Review each independent changelog and exact release notes. Keep unpublished status visible until the corresponding registry version is verified.

## Revalidate packages without publishing

From a trusted checkout with the required toolchains and cached or approved dependencies, run the repository's existing PHP test and docs commands, native tests and package verification:

~~~sh
composer test
composer run docs:build
python3 packages/sync-native-resources.py --check
git archive HEAD | tar -tf -
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.1.0.crate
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

Once explicitly authorized, tag only the exact reviewed commit, using the relevant package tag convention. Verify crate-name ownership or availability immediately before any Cargo upload; never publish to an unrelated registry. Publication is manual, with maintainer-controlled credentials and no publishing workflow or automatic credentials. Rust's manifest restricts publication to crates.io. A package tag is itself a public release for Go consumers, even without a GitHub Release, so it requires authorization.

For PHP, publish the authorized conventional GitHub release, verify Packagist synchronization and a clean Composer install. For Go, verify the authorized nested tag via a fresh module consumer without a local replacement or stale cache. For Rust, verify the actual registry crate and clean consuming build after authorized upload. Verify tag and registry version associations, not just a successful upload message.

After each successful publication, update the corresponding release-status documentation and native changelog (if not already finalized). Rebuild docs and verify live navigation. Never announce a registry installation as available until the real registry or module download is confirmed. If any package fails publication, leave its status pending; do not roll back or overwrite an already published version. The release-readiness PR contains no publishing workflow; all three distributions were published manually from the approved commit.

## Package-specific release notes

- PHP: prepare notes from the root changelog entry for the selected v-tag; keep native implementation details separate. Do not claim new PHP collectors or native support through Composer.
- Rust: prepare notes from packages/rust/CHANGELOG.md and its package guide.
- Go: prepare notes from packages/go/CHANGELOG.md and its package guide.

Native coverage limitations remain documented. No guarantee of audit completeness, security, or deployment safety is implied.

