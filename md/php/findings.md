---
title: Findings and reports
description: Finding schema, example payloads, and how reports are rendered.
og_title: Findings and reports
og_description: The finding schema, severity and confidence model, P0–P3 ranking, and how reports are rendered.
order: 8
slug: findings
---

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
