---
title: Rules
description: The evidence-first audit catalog and how applicability works.
og_title: Laravel Auditor rules
og_description: The evidence-first audit catalog across security, performance, architecture, database, testing, and conventions.
order: 7
slug: rules
---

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

The current catalog has 88 rules across six core domains:

| Domain | What it looks for |
| --- | --- |
| Security | Authorization, mass assignment, secrets, redirects, file handling, CSRF, XSS, SQL injection, SSRF, command injection, webhook verification, CSP and inline scripts, compromised passwords, security logging and alerting, debug exposure |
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
