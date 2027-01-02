---
name: laravel-audit-security
description: >
  Audit a Laravel application's security boundaries: authorization, mass
  assignment, sensitive data, file/URL handling, CSRF, XSS, injection,
  secrets, and security logging and alerting. Use when auditing security or
  when asked to review security of a Laravel app.
metadata:
  agent: any
---

# Laravel Security Audit

Audit the security boundaries of the Laravel application. **Do not invent vulnerabilities merely because a pattern is uncommon.** Require context and evidence.

List applicable rules first:

```bash
php artisan auditor:rules --domain=security --applicable
```

## What to look for

- For authorization gaps (AUD-SEC-001), trace whether denial stops the sensitive read or write. `Gate::allows()`, `Gate::denies()` and `Gate::check()` return booleans. `Gate::inspect()` returns a response. Before reporting an ignored result, verify that a denied caller can still reach the operation. Check branches, `Gate::authorize()`, middleware, form requests and services for the same ability and resource. Skip diagnostics alone and unresolved paths.
- For AI SDK and MCP tool authorization (AUD-SEC-001), trace a model-supplied record ID to the actual query or sensitive operation. Derive the principal from trusted server-side authentication or verified queued-job context, not tool arguments. Schema validation, tool registration and a read-only hint are not record authorization. Check same-record policies, principal-scoped queries or independently verified tenant boundaries. Demonstrate an unauthorized cross-owner read or write before reporting; skip public resources and resolved independent enforcement. Do not run a live model or destructive tool to gather evidence.
- Insecure resource access: missing ownership checks on update/delete/show.
- Missing policies/gates where the app has clear resource ownership.
- For mass assignment (AUD-SEC-002), identify the write receiver. Check effective guards on model instances. A direct Eloquent builder `update()` bypasses `$fillable` and `$guarded`. Trace a client-controlled field to a sensitive column the caller cannot set legitimately. Check allowlists and trusted server assignments. Withhold findings for unresolved mappings.
- Unsafe validation assumptions: trusting `required`/client-side checks, missing server-side validation on critical fields.
- Sensitive data exposure: secrets or personal data in responses, logs, exceptions, or dumps.
- Unsafe configuration usage: `APP_DEBUG` assumptions, hardcoded credentials, env values echoed.
- Dangerous file handling: unvalidated uploads, paths from user input, unsafe file reads.
- Unsafe URL/redirect handling: open redirects from user-controlled targets.
- SSRF (AUD-SEC-014): trace untrusted URLs into Http/Guzzle/cURL, including DNS resolution and redirects; verify the effective destination restrictions before reporting.
- Insecure authentication/authorization patterns: storing secrets in plaintext, weak session config, missing rate limits on auth.
- Compromised passwords (AUD-SEC-018): for each flow that sets a password chosen by a person (registration, change, reset, invitation, admin form), trace the effective validation to `uncompromised()` or an equivalent check, resolving `Password::defaults()` in the service providers. Skip login, `current_password`, and generated passwords. Recommend adding the check to the existing policy without reducing its length or other requirements; an equivalent local blocklist is valid, and the availability of the external service is a policy concern, not a finding.
- Security logging and alerting (AUD-SEC-019): pick the events that matter (repeated login failures, denied access, role or permission changes, impersonation, exports, payments), then follow each one from where it happens to its record and its alert. A `Log::warning()` call or an installed audit package proves nothing by itself: check that it covers the event, passes the production log level, and records actor, action, target, outcome, and origin. Laravel does not report 401/403 exceptions by default. Check who can alter the records, and that they hold no secrets (`$event->credentials` on `Failed` contains the password). List alerting, retention, or log shipping that the repository cannot show as unverified, not missing. Secrets exposed anywhere other than security and audit records belong to AUD-SEC-003; never report the same leak twice.
- Secrets accidentally committed or exposed where detectable (`.env` committed, keys in source).
- CSRF (AUD-SEC-011): trace a browser request from an untrusted origin through cookie delivery or session creation, effective middleware, exclusions and token checks to a state change. Laravel 13 checks `Sec-Fetch-Site` first. A same-origin request without a token or a passing test alone is insufficient. Check origin-only mode and which sibling origins are trusted.
- Webhook authenticity (AUD-SEC-016): a CSRF-exempt webhook is not inherently unsafe; follow provider signature, secret, or equivalent authentication checks through middleware before concluding that events can be forged.
- Unescaped output / XSS risk: Blade `{!! !!}`, `->get()`, `->toHtml()` rendering user-controlled or stored data.
- CSP and inline scripts (AUD-SEC-017): collect every enforced policy (middleware, CSP package, meta tag, server config) and resolve its effective script directive. Report only when all applicable enforced policies permit unprotected inline scripts; `unsafe-inline` is suppressed by a nonce, a hash, or `strict-dynamic` in the same source list. A script without a nonce under a strict policy is blocked, which is a functionality issue; use missing nonces only as remediation context for a demonstrated permissive policy. Nonces never cover `onclick`-style handlers or `javascript:` URLs.
- Raw SQL with user-controlled input: `DB::raw`, `whereRaw`, `selectRaw`, `orderByRaw`, or `statement` interpolating request input.
- Known vulnerable dependencies. Inspect `composer_audit.advisories`, `ignored_advisories`, `abandoned`, `filter` (which may include malware lists), and `cooldown` independently. A non-empty `unreachable_repositories` list means results are incomplete, even if no advisories were reported. `dependencies.composer_audit` is **on by default**. Use it for `AUD-DEP-001` when `available` is true. If `available` is false, read `reason` or run `composer audit --format=json` yourself — do not treat an empty payload as “no advisories”. Set `laravel-auditor.context.composer_audit` to `false` only when you need to skip the shell-out.
- Command injection (AUD-SEC-015): trace request/job/file data into shell invocation sinks and establish whether it enters a shell command or a safely separated argument array.
- Known vulnerable production npm dependencies when `context.npm_audit` is enabled. Use `dependencies.npm_audit` for `AUD-DEP-007`; an unavailable scan must not be reported as clean.
- For queue payloads (AUD-QUE-002), trace sensitive fields through serialization to a persisted, readable payload. `SerializesModels` normally converts a direct model property to an identifier. Check separate raw fields, custom serialization, effective `ShouldBeEncrypted` protection and access to the queue store. Withhold findings based on hidden model fields alone. Never include real values or raw payloads.

When these packages are installed, also apply their packs (`auditor:rules --applicable`): Livewire (`AUD-LW-*`), Filament (`AUD-FIL-*`), Inertia (`AUD-IN-*`), Sanctum (`AUD-API-*`).

## Dependency-only export

For Composer advisory findings without an AI agent, run `php artisan auditor:dependency-findings --output=storage/dependency-findings.json`, then use that file with `auditor:report` or `auditor:ci`. Add `--include-abandoned` for low-severity maintenance findings. Keep this output separate from agent-produced findings; the command replaces the output file and fails on unavailable or incomplete audits. Confirmed dependency matches do not prove application exploitability. Ignored advisories, filters, cooldown entries, and npm results still require separate investigation.

Set `context.composer_audit_locked` for exact lockfile auditing and `context.composer_audit_no_dev` for production-only scope; both default to false. Optional `context.npm_audit` also defaults to false and requires npm 7+ with an npm lockfile. Never run an install, update, or audit fix as part of gathering audit evidence.
## Evidence requirements

Every security finding needs at least:

- The specific route/controller/model or AI/MCP tool handler file and line/range.
- The relevant middleware/policy/gate (or the absence of one).
- What the attacker-controlled input is, when applicable.
- For signed URLs (AUD-SEC-008), compare the signed path and query with middleware exclusions or `hasValidSignatureWhileIgnoring`. Trace an editable ignored key to a sensitive decision without independent authorization. Skip benign pagination, tracking and rejected signatures.

## False positives

- Do not claim exploitability without sufficient evidence.
- A missing policy is only a finding when the resource is user-accessible or sensitive.
- Uncommon patterns are not automatically vulnerabilities.
- An empty `composer_audit` payload is not evidence that there are no advisories unless the check actually ran.

## Severity guidance

- `critical`: directly exploitable, e.g. unauthenticated access to sensitive data or arbitrary code execution.
- `high`: requires a real but plausible precondition (e.g. any authenticated user).
- `medium`/`low`: defense-in-depth issues, configuration concerns, or low-exploitability risks.
- `info`: observations worth documenting without immediate risk.
