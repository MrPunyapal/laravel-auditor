# Comparing supplied Laravel event listings

Research proposal for [#74](https://github.com/MrPunyapal/laravel-auditor/issues/74). No importer ships with this note. Keep this companion independent of [portable observation v1](../README.md), PHP snapshots and findings.

## What the listing establishes

Laravel 0.5.0 [Rust](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/src/foundation/commands.rs#L132-L174) and [Go](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/builtin.go#L327-L356) expose the same four fields through `event:list --json`. Both support filtering by event. [Rust](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/events/src/event/mod.rs#L701-L717) and [Go](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/listen.go#L200-L211) group by event and preserve registration order within each group.

Compare only displayed registrations. Go [adds built-ins to its dispatcher](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/laravel.go#L499-L521) outside the [displayed list](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/laravel.go#L668). Neither listing establishes runtime completeness, execution, queue delivery or transaction outcomes. In Go, [`QueuedListener`](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/listen.go#L134-L180) applies connection and delay during dispatch (and a job can opt out through `ShouldQueue()`), but the listing contains only the event, job type and two flags. `queued: true` describes the registered listener; it does not prove a job was dispatched.

## Proposed companion v1

Accept explicitly supplied local bytes. Never boot an application or run a command. This example uses synthetic aliases and an illustrative importer version.

```json
{
  "format": "laravel-auditor-event-listing",
  "version": 1,
  "producer": {"language": "go", "framework": "laravel", "framework_version": "0.5.0", "importer_version": "0.1.0"},
  "application": "store",
  "scope": "test-default-build-full-policy1",
  "status": "observed",
  "reason": null,
  "rows": [{"event": "paid", "listener": "receipt", "at_dispatch": false, "queued": true}]
}
```

- Require exactly the shown keys and types with the stated status variants. Allow `rust` or `go` and exactly framework 0.5.0. Record the actual importer version as a nonempty release identifier. The application alias identifies one project. Scope binds environment, build features or tags, listing selection and disclosure mapping revision. Change scope when any boundary changes.
- Limit each input to 1 MiB and 10,000 rows. Require a single UTF-8 JSON array for raw input. Reject duplicate keys at any depth, invalid Unicode, trailing data, unknown fields, missing fields, non-boolean flags and empty or control-bearing names. Bound raw names to 512 UTF-8 bytes. Reject unknown companion versions and invalid status combinations. Return fixed error codes without input excerpts.
- Use an approved one-to-one mapping per name kind. Application, scope and output aliases must match `^[a-z][a-z0-9_-]{0,63}$`. Omit rows with unapproved names, unstable symbols or any colliding alias and mark the entire capture partial. Never store raw symbols, paths, command text or diagnostics.
- Canonicalize by stable ascending event alias in ASCII order. Preserve each event's row sequence, including identical duplicates. Validate saved companions again before comparison.

## Trust and comparison

Require independent caller confirmation tied to each supplied capture that the producer, application and scope are correct and the full unfiltered command succeeded. The file cannot authenticate itself. Only then permit `observed` with null reason, including a confirmed empty result. A bare `[]` proves nothing.

Use `partial` for valid incomplete evidence. Prefer `filtered` for a known selection, then `unverified` for missing confirmation, then `redacted` for omitted rows. Failed collection yields `failed` with `collection_failed` and no rows. Reject malformed input outright.

Follow the [PHP comparison gate](../../src/Context/Snapshots/RegisteredEventsSnapshot.php#L95-L126) and scope checks in [Go](../../packages/go/internal/observation/observation.go#L194-L213) and [Rust](../../packages/rust/src/portable.rs#L129-L144). Missing, untrusted or non-observed sides yield only `incomplete`. Different producer, application or scope yields only `incomparable`. Neither state supports absence or unchanged claims.

For `compared`, emit only changed displayed event groups in canonical order with ordered `before` and `after` rows. If none differ, label the result **No displayed registration changes**. This is not evidence that queue behavior or other unlisted configuration is unchanged. Use empty arrays for a missing group. Report added or removed listener counts by alias. For an alias occurring once on each side, report changed `queued` and `at_dispatch` flags. Report reorder when listener counts match but alias sequences differ. With repeated aliases, preserve both sequences and withhold ambiguous per-occurrence attribution.

## Shared acceptance fixtures

| Synthetic input | Required result |
| --- | --- |
| Swap whole event groups | No displayed registration changes |
| Change only a Go queued listener's connection or delay, keeping the displayed event, job type, `at_dispatch` and `queued` values identical | No displayed registration changes. Queue behavior may differ. |
| Same event, `[a,b,a]` → `[a,a,b]` | Reorder, all three retained |
| `[a,a]` → `[a,b]` | Remove one `a`, add one `b` |
| Unique listener flips each flag separately | Only the changed flag |
| Confirmed full list → confirmed empty | Listed removals only |
| Filtered, redacted, unverified empty or failed side | Incomplete, no diff |
| Changed app, language or scope | Incomparable, no diff |
| Duplicate key, truncated input, string boolean or oversized file | Reject without echoing markers |

Before adoption require identical results from both readers, unchanged v1 conformance, and disposable upstream fixtures confirming shape and order. Requalify any framework change to enumeration, identifiers, ordering or flag semantics. Hold comparison wherever capture provenance or symbol stability cannot be established.
