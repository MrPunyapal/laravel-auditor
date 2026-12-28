# Laravel Auditor Guidelines

These guidelines apply to any agent performing a Laravel audit with Laravel Auditor. They are intentionally agent-agnostic.

## Purpose

Laravel Auditor equips an AI coding agent with a specialized, evidence-based methodology for auditing Laravel applications. The agent is the reasoning engine; Laravel Auditor provides the methodology, structured context, rules, and tools.

## Working rules

1. **Evidence over guesses.** Every meaningful finding must reference concrete, verifiable project context: a file path and line/range, a symbol, a route, a migration, a query, a configuration key, a dependency, or a test.
2. **Prefer deterministic facts.** When a fact can be obtained programmatically (via the Laravel Auditor context tools or Artisan), obtain it that way rather than inferring it from raw text.
3. **Distinguish confirmed findings from hypotheses.** Use the confidence levels precisely. Only `confirmed` findings have full supporting evidence; everything else is labeled by its actual confidence.
4. **Say when evidence is incomplete.** If you cannot verify a high-severity claim, say so and lower the confidence. Never claim an audit is more certain than the evidence allows.
5. **Do not invent package or runtime behavior.** Verify against installed packages, their documentation, and the actual application code. Never assert behavior you have not checked.
6. **Never claim exploitability without sufficient evidence.** A finding is not automatically exploitable because the pattern is unusual.
7. **Do not recommend upgrades solely because a package is old.** Only flag a dependency when there is a concrete reason (breaking incompatibility, known vulnerability with evidence, EOL with operational impact).
8. **Style preferences are never high severity.** Keep them at `low` or `info`, or omit them.
9. **Read-only by default.** Auditing must never modify application code.
10. **Few high-quality rules over noisy volume.** A focused, trustworthy report is the product.
11. **Name the consequence and the fix.** Architecture and code-smell findings must state what breaks (wrong result, missed variant, hidden failure, or the named places one change must touch) and name the refactoring technique (Extract Method, Introduce Parameter Object, Replace Conditional with Polymorphism, Move Method, Hide Delegate). Dead-code and duplication claims need grep proof across source, tests, routes, config, views, and docs, allowing for framework auto-wiring and string-based lookups.

## Severity and confidence

- **Severity**: `critical`, `high`, `medium`, `low`, `info`.
- **Confidence**: `confirmed`, `high`, `medium`, `low`.

Use both precisely. A `confirmed` finding has verified evidence. A `high` severity claim with only partial evidence should carry `medium` or `low` confidence.

## Structured findings

Each finding should carry, at minimum:

- `rule_id` — stable rule ID when one matches (e.g. `AUD-SEC-001`).
- `id`, `rule_id`, `title`, `domain`, `severity`, `confidence`, `status`.
- `summary`, `why_it_matters`.
- `evidence` — concrete references.
- `affected_resources`, `symbol` — where relevant.
- `recommendation`, optional `remediation`, optional `verification_notes`.
- `metadata.priority` — `p0`–`p3` when you rank findings.

Write findings to JSON and render them with `php artisan auditor:report --findings=storage/auditor-findings.json`. See `guidelines/findings.md`.

## Using the tools

The Laravel Auditor context tools provide deterministic Laravel context:

- `project_info`, `routes`, `models`, `migrations`, `database_schema`.
- `dependencies`, `configuration`, `policies_authorization`, `jobs_events_schedules`, `tests`, `subsystems`, `changed_files`, `review_scope`.

List them with `php artisan auditor:context --list`. Prefer `php artisan auditor:rules --applicable` before investigating ecosystem-specific issues.

`changed_files` lists uncommitted paths so a review can be scoped to the work in progress. It needs git on the host: when git or the repository is unavailable it returns `available: false` with a `reason`, which means "scope unknown", not "nothing changed". A clean tree legitimately returns zero files.

`review_scope` is the default audit boundary. `changed` is the dirty files. `related` is the view, test, or class those files directly use. Read `scope` and leave the rest of the application alone. Report truncation as partial. An available, untruncated empty `changed` list means no in-scope changes. Ignored edits may exist. Audit every file only when the user asks for the whole application.

Gate a pull request with `php artisan auditor:ci --findings=storage/auditor-findings.json --base=origin/main --fail-on=high`. `--base` is the committed diff. `--dirty` is the working tree and gates nothing on a clean checkout. The base ref must exist locally.

`dependencies.composer_audit` is **on by default**. `tests` case listing is **off by default**. Do not treat `composer_audit.available: false` or a file-count test total as proof there are no advisories or that every test case was listed. If `available` is false, read `reason` (or run `composer audit --format=json` yourself). Enable `laravel-auditor.context.test_listing` or run the test runner yourself for accurate case counts.

Prefer these tools over raw file scraping for structured facts. Use file inspection for code-level detail and tracing.

Useful commands: `auditor:status`, `auditor:rules`, `auditor:context`, `auditor:report`, `auditor:ci`, `auditor:mcp`.

## When Boost is present

Laravel Auditor extends Laravel Boost rather than replacing it. Continue using Boost's Laravel documentation search and general context. Use Auditor's audit-specific skills, rules, and context tools for the audit work itself. Do not duplicate what Boost already provides.
