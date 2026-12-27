---
title: Context snapshots
description: Capture and compare reproducible Laravel route, authorization and optional database schema state.
order: 11
slug: snapshots
---

# Context snapshots

Capture source-only queue job evidence with `php artisan auditor:snapshot --queue-jobs --output=before.json`. Auditor walks regular PHP files under the configured application directory’s `Jobs` subtree, provided the directory is contained inside the project. It skips linked or redirected paths and bounds inspection to 1,024 filesystem entries, 12 nested directories, 256 KiB per file and 4 MiB of source.

The inventory includes unconditional, namespace-level named concrete classes that directly declare Laravel’s `ShouldQueue` or `ShouldQueueAfterCommit`. It records class names and approved direct queue interfaces and `Queueable` traits. Ordinary class imports, aliases and imported prefixes apply from their declaration onward. Declarations inside method bodies are outside the inspection scope. Grouped class imports, bracketed or multiple namespace blocks, executable file scope, conditional declarations and malformed source make evidence partial. An unresolved parent or interface on an otherwise unclassified concrete class also makes evidence partial.

An inspected empty Jobs directory or a Jobs entry confirmed absent by inspecting its application parent yields an observed empty inventory. An inaccessible, uncertain, linked or non-directory root yields unavailable evidence. The collector checks paths and reads bounded files from the current working tree. Capture against a stable tree because these checks and reads do not form an atomic filesystem snapshot.

Collection reads source as text without loading job classes or running job code. The output includes declaration identifiers only and excludes paths, source text and operational queue values. The inventory cannot establish dispatch, inherited behavior, uniqueness or broker activity.

For `AUD-QUE-002`, the snapshot cannot establish what a queue stores.
`SerializesModels` normally replaces a direct model property with an
identifier, while a separate token property can survive serialization.
Check the actual driver and reader permissions. Verify command encryption
with synthetic data in isolation. Even when `ShouldBeEncrypted` is effective,
review any separate metadata independently. Keep raw payloads out of reports.

Capture before and after application metadata:

~~~bash
php artisan auditor:snapshot --output=before.json
# Make code changes, then:
php artisan auditor:snapshot --output=after.json
php artisan auditor:compare before.json after.json
~~~

Snapshots include route metadata, registered gates, policy mappings, policy filenames, and middleware aliases, without environment variables or application source.

Use `php artisan auditor:snapshot --registered-events --output=before.json` and capture the second snapshot with the same option. This reads only the dispatcher's raw listener registry, recording supported string and class-method identities in registration order, including duplicates. Laravel stores wildcard registrations separately from `getRawListeners()`, so they are outside this scope. Anonymous callbacks and unsupported representations make the inspected registry partial. Unavailable or failed reads are reported explicitly. Differences are withheld unless both registries were observed completely. Older snapshots omit this evidence. Collection never invokes listeners or dispatches events. Metadata does not establish listener behavior or delivery.

In a trusted application, use `php artisan auditor:snapshot --scheduler --resolve-scheduler --output=before.json` to allow Laravel to resolve and register its schedule. Auditor records metadata only when it directly observes registration complete. `--scheduler` alone never resolves a schedule and can reuse only an earlier registration verified by Auditor in the same process. A cached instance first resolved outside Auditor is unavailable because its registration might not have completed; Auditor does not retry it. Registration code is application code and may have side effects. The opt-in does not run scheduled tasks; failures are reported as unavailable without raw diagnostics. The opt-in section reads only supported numeric five-field cron expressions, explicitly recorded timezones and the configured overlap-prevention flag. It does not read commands, descriptions, payloads, filters or callbacks, and never runs a scheduled task. The ordered list preserves duplicates but does not identify individual tasks or prove actual locking behavior. A partial or unavailable side suppresses the scheduler diff; older snapshots can omit it.

Authorization evidence records a status for each collection. A complete empty registry is distinct from unavailable or failed collection. Comparisons withhold differences for a component unless both snapshots have complete evidence. Older snapshots remain readable but lack this verification, so their authorization differences are withheld. Other components can still be compared. Middleware aliases describe registered names, and route snapshots separately capture resolved middleware. Policy files do not establish policy registration or behavior. Collection never executes gates, policies or middleware. Structural metadata cannot establish whether a user is allowed or denied an action.

Configuration compatibility metadata is separately opt-in with `--configuration`:

~~~bash
php artisan auditor:snapshot --configuration --output=before.json
php artisan auditor:snapshot --configuration --output=after.json
php artisan auditor:compare before.json after.json
~~~

This records only a fixed set of normalized categories: app environment, debug mode, and database, cache, queue and session drivers. Unknown custom values are omitted; missing and unsupported values are marked without recording their contents. Connection/store names, application names, raw values, URLs, credentials, arbitrary environment strings and secret hashes are never serialized. This is compatibility evidence, not a full configuration dump or a claim that two environments are equivalent. A comparison is `complete` only when all categories have comparable evidence, `partial` when one or more categories are omitted, unavailable or unsupported, and `omitted` when either snapshot lacks the optional section. Partial results still report changes for categories that could be compared.

Composer dependency evidence is also opt-in with `--dependencies`:

~~~bash
php artisan auditor:snapshot --dependencies --output=before.json
php artisan auditor:snapshot --dependencies --output=after.json
php artisan auditor:compare before.json after.json
~~~

This reads `composer.json` and `composer.lock` as files. It does not run Composer, install or update dependencies, access the network, or inspect `vendor/`. The snapshot includes only package name, locked version, production/development scope, and direct/transitive relationship. It never includes version constraints, repository definitions or URLs, source/dist URLs or references, credentials, or other package metadata. Package names and branch
versions can still identify private projects; review the report before sharing it. Scope comes only from lockfile
membership. Directness requires a compatible, unambiguous match to a root requirement; unresolved substitutes and
root-package replacements are treated as incomplete evidence. Locked dependency links are checked for missing or incompatible packages, without re-resolving versions. Missing or malformed files are unavailable. A stale or
unverifiable Composer content hash, missing development data, or a manifest/lock mismatch is partial. Comparisons
withhold package differences unless both sides are observed. The content hash is a freshness check, not an integrity
check: unchanged versions do not prove unchanged source revisions or dependency security.

To include **live database schema shape**, explicitly enable the read-only schema collector on both sides:

~~~bash
php artisan auditor:snapshot --schema --output=before.json
# Apply migrations to a throwaway test database after backing it up
php artisan auditor:snapshot --schema --output=after.json
php artisan auditor:compare before.json after.json
~~~

This option never runs migrations. It stores table, column, index and foreign-key shapes (including PostgreSQL schema names to distinguish same-named tables), omitting database names, data and default values. If the schema is unavailable, snapshot creation fails. Comparing one snapshot with a schema and one without fails rather than indicating a clean result.

SQLite schema snapshots require ordinary ascending index keys with BINARY collation. A descending key or a different collation (such as NOCASE, which can change uniqueness) makes the shape incomplete, as do expression indexes, partial indexes and generated or hidden columns. The live collector can still return partial evidence with `snapshot_complete: false`. Capture with `--schema` refuses it. Earlier snapshots cannot establish key direction or collation.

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

Run `php artisan auditor:migration-risk before.json after.json` to review potential schema-change risks when both snapshots include `--schema`. See [Migration risk indicators](migration-risk.md) for coverage and limitations. This does not execute or analyze migration PHP and does not determine deployment safety.
