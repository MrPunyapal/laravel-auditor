---
title: Agents, findings and change review
description: Install Rust skills, review migration indicators and produce findings reports.
order: 4
slug: change-review
---

## Source review, reports and agent skills

```sh
cargo run --quiet --features auditor -- auditor:migration-risk --source-root .
cargo run --quiet --features auditor -- auditor:baseline --findings findings.json --with-status > baseline.json
cargo run --quiet --features auditor -- auditor:report --findings findings.json --baseline baseline.json --domain database > report.json
cargo run --quiet --features auditor -- auditor:review before.json after.json --findings findings.json --baseline baseline.json --migration-risk migration-risk.json > review.json
cargo run --quiet --features auditor -- auditor:ci --findings findings.json --fail-on high
cargo run --quiet --features auditor -- auditor:ci --findings findings.json --baseline baseline.json --fail-on-regression
cargo run --quiet --features auditor -- auditor:install --agent codex --dry-run
cargo run --quiet --features auditor -- auditor:install --agent codex
```

Migration signals identify selected syntactic operations, including drops, changes and raw SQL calls. Inspect the referenced source and confirm driver behavior before assigning consequences. Portable changes and migration signals are distinct from findings. `auditor:review` combines comparisons of two saved portable observations with optional validated findings, baseline and Rust migration-risk artifacts. By default it reads only the supplied files. It does not capture new evidence, run migrations or assess deployment safety. Review the output and supplied findings before sharing them.

## Optional Git provenance

Run the review from the checkout whose Git state you want to describe. These examples use the application's `auditor` feature described in the installation guide.

```sh
cargo run --quiet --features auditor -- auditor:review before.json after.json --git-base main --git-head HEAD > review.json
cargo run --quiet --features auditor -- auditor:review before.json after.json --git-base main --git-head HEAD --format text
```

Both revisions are required when requesting provenance. The optional `git_provenance` field records their resolved full commit IDs, the current checkout ID, its attached or detached mode, shallow status and the working-tree state. A dirty checkout includes tracked or untracked changes reported by Git. It does not represent an exact copy of the checkout commit. Ignored files are outside the working-tree check. Git index settings such as assume-unchanged and sparse checkout can limit what status reports.

Missing revisions remain null. Shallow history, failed inspection and unresolved identities are reported in `reasons` with incomplete or unavailable status. A failed working-tree check stays unknown. The reader uses local, read-only Git commands and does not fetch, switch revisions or execute historical application code. It excludes paths, remote URLs, credentials, commit messages, identities and file contents.

Complete provenance requires all three commit IDs, known checkout and working-tree states, non-shallow history and no reasons. Incomplete provenance lists the reasons corresponding to missing or limited evidence. Unavailable provenance has null IDs and unknown states. `not_repository` requires Git's explicit absence diagnostic. `not_worktree` identifies a location outside a worktree, and `repository_inspection_failed` covers ambiguous or failed inspection without exposing Git diagnostics.

Git metadata describes the checkout when the review runs. It cannot authenticate the supplied observations or establish which commit produced them. The requested head can differ from the checkout. The optional field belongs to the Rust review envelope and older strict readers may need updating to accept it. Reviews without Git options retain their existing JSON shape.

`auditor:ci` fails on open findings at or above `--fail-on` (default `high`). With `--baseline`, only new open findings are considered. `--fail-on-regression` also fails on severity increases or reopened open findings and requires a version 2 baseline created with `auditor:baseline --with-status`. Version 1 baselines support new-finding checks only. Exit 0 means the selected policy passed; exit 1 means blocking findings or invalid input; exit 2 means command argument parsing failed. The command does not infer audit scope or inspect Git changes.

## Feature parity with the PHP package

| PHP capability | Rust coverage |
| --- | --- |
| Context and snapshot workflows | Native provider, capture and comparison for all six portable sections. Route capture is opt-in and display-level. PHP snapshot and diff artifacts use their own schemas. |
| Migration review | Registered, declared and applied evidence with structural operation candidates. Arbitrary Rust, helper calls, macros and transaction or locking behavior require source review and driver verification. |
| Findings, baseline and review workflows | Shared JSON findings reports and baseline v1/v2 comparisons, a native versioned Rust change-review envelope with optional local Git provenance, and an opt-in `auditor:ci` severity/new/regression gate. Rust does not generate PHP snapshot or PHP change-review artifacts, or provide SARIF, GitHub annotations, Git diff scope, or dependency advisory ingestion. |
| Ecosystem context and agent tools | Cargo metadata and project-local Codex and Claude skills. Composer advisory checks, Eloquent and PHP-specific rules, Laravel Boost adapters and the PHP MCP server are PHP integrations. |

`auditor:report` accepts a shared JSON findings array or an object containing one. Supply `--domain` for each domain actually audited. Optional baseline input uses the shared v1 or v2 format. Version 2 records lifecycle status and enables reopened detection. Both versions can detect severity increases. An absent finding ID only indicates absence from the current input. The Rust library exposes schema validation for findings, reports, baselines, the PHP change-review artifact and the native Rust change-review artifact. Reports and change reviews serialize the supplied findings, so review sensitive details in those inputs before export.

`auditor:install` copies embedded skills into `.agents/skills/` for `codex` or `.claude/skills/` for `claude`. It supports a project `--root` and a no-write `--dry-run`. Repeating an installation preserves identical files. A conflicting file stops installation and preserves its content.

## Moving or renaming a queued job

Portable observations omit queued job names. In the earlier Laravel Rust 0.5.0 implementation (verify the corresponding behavior in the framework version your app runs),
[`Job::NAME`](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/queue/src/queue/job.rs#L22-L29)
defaults to the type path. The [worker resolves the stored name](https://github.com/laravel/rust-framework/blob/f4b1062234b5b20f3d4de43939b1aad4339fc5a7/crates/queue/src/queue/payload.rs#L166-L184)
before restoring the job. A module move can therefore strand earlier
jobs even if `handle` stays the same.

Compare the old producer's name with the names registered by each worker
that can receive its jobs. Check the reverse direction during a rolling
deployment. If the old name was `app::jobs::SendReceipt`, preserve that
exact value with `#[job(name = "app::jobs::SendReceipt")]` on the renamed
type's `impl`. Keep names unique within the worker build.

Verify with synthetic prior-version data in isolation. Check both name
resolution and decoding. Keep one missing-name case as a negative control.
A rename alone cannot establish failed work. Check for a retained handler,
separate queues or a verified drain before reporting deployment risk.

## First audit

Install the Codex or Claude skill using the commands above, capture relevant evidence in a trusted application (see [context and snapshots](context.md)), then ask your coding agent to apply the installed audit workflow, verify evidence in source, and write shared-schema findings. Use `auditor:review` to combine saved observations and any findings or artifacts that apply. Do not interpret a successful comparison as a clean audit.
