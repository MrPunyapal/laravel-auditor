---
title: Change review
description: Combine saved Laravel snapshots, migration indicators, and optional audit finding baselines.
order: 14
slug: change-review
---

# Change review

Capture both snapshots with `--queue-jobs` to compare additions, removals and changes to direct queue job declarations. Partial or unavailable evidence suppresses queue differences and makes the overall comparison incomplete. If just one snapshot has queue evidence, the queue comparison is omitted. Other observed changes remain available.

Capture both snapshots with `--registered-events` to compare raw registered listener lists, including ordering and duplicates. Incomplete or omitted evidence withholds differences. The raw registry excludes separately stored wildcard listeners and does not establish delivery or listener behavior.

When both snapshots include observed scheduler metadata, the review compares the ordered structural sequence, not task identities. Incomplete scheduler evidence withholds scheduler differences without suppressing other results. Passive mode does not load a lazy schedule. Use both `--scheduler --resolve-scheduler` only when you intend to allow the trusted app's registration code. See [Context snapshots](snapshots.md) for the data and privacy boundaries.

The snapshot comparison's `complete` flag is false when authorization, registered events, scheduler metadata or queue job declarations have an incomplete comparison. An omitted optional section has no effect on the flag. Check configuration and dependency coverage through their own section statuses.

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

When both snapshots were captured with `--configuration`, the review also compares the fixed, privacy-preserving configuration categories documented in [Context snapshots](snapshots.md). Configuration comparison coverage is explicitly `complete` or `partial`; a missing section in either snapshot is `omitted`, not unchanged. Partial comparisons retain changes supported by observed evidence and identify categories without comparable evidence. Configuration values outside the reviewed allowlists are never included.

When both snapshots include complete `--dependencies` evidence, the review lists Composer package additions, removals, version changes, production/development scope changes, and direct/transitive relationship changes. Missing or partial lockfile evidence is shown as omitted or incomplete and does not produce inferred package differences. See [Context snapshots](snapshots.md) for the fields collected and privacy limits.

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
