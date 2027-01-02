# Laravel Auditor Rule Reference

This reference documents the V1 audit rules. Each rule maps to a stable rule ID used in findings. The authoritative definitions live as PHP files in `resources/auditor/rules/`; `php artisan auditor:rules` lists them with full metadata.

The V1 rules intentionally favor a smaller, trustworthy set over volume. See the `RuleDefinition` model for the full schema.

## Security

`AUD-SEC-008` includes signed URLs when a request passes signature validation and an ignored query parameter controls a sensitive action without an independent permission check. An exclusion alone is insufficient evidence.

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-SEC-001 | Missing authorization boundary | high | high |
| AUD-SEC-002 | Mass assignment risk | high | medium |
| AUD-SEC-003 | Sensitive data exposure | high | medium |
| AUD-SEC-004 | Unsafe redirect to user-controlled URL | medium | high |
| AUD-SEC-005 | Dangerous file handling | high | medium |
| AUD-SEC-006 | Secrets committed or hardcoded | high | high |
| AUD-SEC-007 | Risky debug or error exposure | medium | high |
| AUD-SEC-008 | Unsafe validation assumptions | medium | medium |
| AUD-SEC-009 | Unsafe configuration usage | medium | high |
| AUD-SEC-010 | Insecure authentication pattern | high | medium |
| AUD-SEC-011 | Weak or missing CSRF protection | high | medium |
| AUD-SEC-012 | Unescaped output or XSS risk | high | medium |
| AUD-SEC-013 | Raw SQL with user-controlled input | high | medium |
| AUD-SEC-014 | Server-side request forgery via untrusted URL | high | medium |
| AUD-SEC-015 | Command execution using untrusted input | high | medium |
| AUD-SEC-016 | Unverified externally triggered webhook | high | medium |
| AUD-SEC-017 | CSP permits unprotected inline scripts | medium | medium |
| AUD-SEC-018 | New password not checked against known breaches | low | medium |
| AUD-SEC-019 | Security events not logged, traceable, or alerted on | medium | medium |
| AUD-DEP-001 | Known vulnerable dependency | high | high |
| AUD-DEP-007 | Known vulnerable npm dependency | high | high |

`AUD-SEC-001` covers a discarded Gate decision only when a denied caller can still reach the protected operation. Trace the result through the handler and any independent authorization before reporting. A policy registration alone cannot establish enforcement.

For AI SDK and MCP tools, `AUD-SEC-001` also covers model-supplied record IDs when they reach a protected read or write for a principal who lacks access. Trace the trusted server-side identity, actual lookup and same-record authorization. Valid input, tool registration or a read-only annotation alone cannot establish authorization. Public resources and independently enforced policy or tenant scopes are not findings.

`AUD-SEC-017` requires that every applicable enforced policy permits unprotected inline scripts. `unsafe-inline` limited to styles, or suppressed by a nonce, a hash, or `strict-dynamic` in the same source list, is not a finding. A script without a nonce under a strict policy is blocked, which is a functionality issue; a missing nonce is only remediation context for a demonstrated permissive policy. Nonces authorize `<script>` elements only, never event handler attributes or `javascript:` URLs.

`AUD-SEC-018` covers flows that set a password chosen by a person: registration, change, reset, and equivalents. Login and `current_password` checks are out of scope, and `Password::defaults()` must be resolved to its configured callback before concluding either way. The remediation adds the check to the existing password policy without weakening it. The rule is about missing effective validation, not the availability of the external breach service; an equivalent local blocklist is valid.

`AUD-SEC-002` also covers direct Eloquent builder updates. A restrictive `$fillable` protects instance mass assignment only. Identify a sensitive column the client can set without permission before reporting.

`AUD-SEC-011` requires a state change reachable from an untrusted origin using browser credentials or creating an unwanted session. Check Laravel 13 origin verification and token fallback before reporting a missing token.

`AUD-SEC-019` covers OWASP A09:2025. It follows a specific security event (repeated authentication failure, denied access, sensitive or administrative action) to its record and its alert, and checks that the record supports incident reconstruction, resists alteration, and contains no secrets. A `Log::warning()` call or an installed audit package is not proof of compliance, and controls configured outside the repository are listed as unverified rather than missing. It owns secrets written to security and audit records; every other exposure stays with `AUD-SEC-003`.

## Performance

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-PER-001 | N+1 query risk | medium | medium |
| AUD-PER-002 | Expensive work in the request lifecycle | low | medium |
| AUD-PER-003 | Missing index on a frequently-queried column | low | low |
| AUD-PER-004 | Repeated query without reuse | low | medium |
| AUD-PER-005 | Synchronous work that belongs on a queue | medium | medium |
| AUD-PER-006 | Inefficient collection or database usage | low | medium |
| AUD-PER-007 | Repeated expensive computation without cache | low | low |
| AUD-PER-008 | Aggregate or existence answer computed after materializing rows | medium | medium |
| AUD-PER-009 | Filtering, sorting, or slicing in PHP that the query can do | medium | medium |
| AUD-PER-010 | Relationship loaded only to answer count or existence | medium | medium |
| AUD-PER-011 | Query executed inside a loop | high | medium |
| AUD-PER-012 | Unbounded retrieval on a path that can grow | medium | medium |
| AUD-PER-013 | More columns retrieved than the code consumes | low | low |
| AUD-PER-014 | Repeated external HTTP requests without batching or reuse | medium | medium |
| AUD-PER-015 | Filesystem or storage work repeated or unbuffered | low | medium |
| AUD-PER-016 | Queue job processes unbounded data or carries oversized payloads | medium | medium |
| AUD-PER-017 | Rendering path performs queries or repeated expensive work | medium | medium |
| AUD-PER-018 | Chained collection transformations creating avoidable intermediates | low | low |

Performance rules are context-gated by design: `AUD-PER-008` and `AUD-PER-010` explicitly do not fire when the loaded data is reused elsewhere, and every rule requires semantic-equivalence verification before an optimization is recommended. The `laravel-audit-performance` skill carries the full methodology and checklist.

## Architecture

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-ARC-001 | Business logic in controllers | medium | medium |
| AUD-ARC-002 | Duplicated business logic | medium | high |
| AUD-ARC-003 | Unnecessary abstraction | low | medium |
| AUD-ARC-004 | Application boundary violation | medium | medium |
| AUD-ARC-005 | Inconsistent architectural convention | low | medium |
| AUD-ARC-006 | Oversized class or long method | medium | medium |
| AUD-ARC-007 | Primitive obsession, data clumps, or long parameter list | low | medium |
| AUD-ARC-008 | Adding a variant requires editing core code | medium | medium |
| AUD-ARC-009 | Feature envy, message chains, or inappropriate intimacy | medium | medium |
| AUD-ARC-010 | Dead code or speculative generality | low | medium |
| AUD-ARC-011 | Inconsistent sibling contracts or silent extension defaults | low | medium |

## Database

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-DB-001 | Relationship definition inconsistent with schema | medium | medium |
| AUD-DB-002 | Suspicious or destructive migration | high | medium |
| AUD-DB-003 | Nullable/non-nullable mismatch | low | medium |
| AUD-DB-004 | Missing foreign key | medium | medium |
| AUD-DB-005 | Duplicate data modeling | low | medium |
| AUD-DB-006 | Inefficient relationship usage | low | medium |

## Testing

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-TST-001 | Critical business flow without test coverage | medium | low |
| AUD-TST-002 | Tests that do not verify meaningful behavior | low | medium |
| AUD-TST-003 | Missing authorization tests | medium | low |
| AUD-TST-004 | Important edge cases left untested | low | low |
| AUD-TST-005 | Brittle or inconsistent test conventions | low | medium |

## Laravel conventions

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-CON-001 | Version-inappropriate API usage | medium | high |
| AUD-CON-002 | Reinventing framework functionality | medium | high |
| AUD-CON-003 | Misuse of framework lifecycle or features | low | medium |
| AUD-CON-004 | Framework anti-pattern | medium | medium |
| AUD-CON-005 | Incorrect framework assumption | medium | high |
| AUD-CON-006 | Validation or form-request convention gap | low | medium |
| AUD-DEP-002 | Abandoned dependency | low | high |
| AUD-DEP-003 | License risk in a commercial product | low | medium |

## Ecosystem packs

These rules only apply when the package is installed (`applicability.packages`). List them with `php artisan auditor:rules --applicable`.

### Livewire (`livewire/livewire`)

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-LW-001 | Livewire action missing authorization | high | high |
| AUD-LW-002 | Unvalidated Livewire public property | high | medium |
| AUD-LW-003 | Livewire render/update path re-queries or carries oversized state | medium | medium |

### Filament (`filament/filament`)

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-FIL-001 | Filament resource missing policy | high | medium |
| AUD-FIL-002 | Unrestricted Filament bulk action | high | medium |
| AUD-FIL-003 | Filament table or form performs unbounded or repeated database work | medium | medium |

### Inertia (`inertiajs/inertia-laravel`)

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-IN-001 | Inertia shared data leaks sensitive attributes | high | medium |
| AUD-IN-002 | Inertia endpoint missing authorization | high | high |
| AUD-IN-003 | Inertia shared props recomputed or oversized on every response | medium | medium |

### Queues

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-QUE-001 | Job missing retry or timeout bounds | medium | medium |
| AUD-QUE-002 | Sensitive data exposed in a queue payload | medium | medium |
| AUD-QUE-003 | Sync queue driver in a non-local environment | medium | high |

`AUD-QUE-002` requires evidence that an unauthorized reader can obtain sensitive data from a persisted payload. A direct model identifier, hidden attribute or worker-side reload alone is insufficient. Check separate job properties and effective encryption.

### API / Sanctum (`laravel/sanctum`)

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-API-001 | Mutating API route missing token auth | high | high |
| AUD-API-002 | Overly broad API token abilities | medium | medium |

### Pest (`pestphp/pest`)

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-PEST-001 | PHPUnit class tests in a Pest-first suite | low | low |

## DSA / organizing model

Used by the `laravel-audit-dsa` coordinator skill.

| ID | Name | Severity | Confidence |
| --- | --- | --- | --- |
| AUD-DSA-001 | Invalid state combinations | medium | high |
| AUD-DSA-002 | Unclear state or behavior ownership | medium | medium |
| AUD-DSA-003 | Duplicated branching that a registry would remove | low | medium |
| AUD-DSA-004 | Repeated scans that need an index | low | medium |
