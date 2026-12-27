---
title: Agents, findings and change review
description: Install Go agent resources and combine portable observations with supplied findings.
order: 4
slug: change-review
---

## Review changes and install agent resources

Commands print JSON to standard output except for the installer and CI policy gate. The installer prints its installed relative directory; `auditor:ci` writes a concise status to standard error and uses its exit status for the gate result.

| Command | Purpose |
| --- | --- |
| `auditor:migration-risk [driver]` | Inspect selected migration source for direct `schema` calls, `db.From(ctx).Schema()` chains, inline blueprint operations and explicit non-transactional migrations. Calls through stored builders and indirect helpers remain outside this scan. Optional driver values are `sqlite`, `pgsql`, `mysql` and `mariadb`. Indicators need verification against the actual driver and deployment conditions. |
| `auditor:report FINDINGS` | Validate a JSON findings array, an object with a `findings` array, or a report; summarize counts by severity and domain. |
| `auditor:baseline FINDINGS` | Write a deterministic version 2 finding-identity baseline to standard output. |
| `auditor:baseline:compare BASELINE FINDINGS` | Accept version 1 and 2 baselines and report new, persistent and absent identities, as well as severity increases and reopenings. An absent finding does not establish remediation. |
| `auditor:ci FINDINGS [--fail-on LEVEL] [--baseline FILE] [--fail-on-regression]` | Fail with exit status 1 when open findings meet the threshold (default `high`). A baseline checks only new open findings; regression mode also checks severity increases and reopened findings and requires a version 2 status-aware baseline. Invalid input fails closed; usage errors exit 2. This checks only the supplied findings and scope and does not infer Git changes. |
| `auditor:review [--migration-risk FILE] BEFORE AFTER [FINDINGS [BASELINE]]` | Combine a portable comparison and explicitly supplied artifacts. Optional evidence remains null when omitted. The Go review envelope references the shared finding schema and has its own schema for portable comparisons. |
| `auditor:install AGENT` | Install the Go skill, methodology and workflow schemas from the module into the current project. Supported agent names are `codex`, `claude_code` and `copilot`. Repeating the same install is safe. Conflicting files cause an error. |

Review supported findings against [the embedded methodology](https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/go/resources/methodology.md). The package reports structural facts and composes supplied evidence. Application-specific correctness, authorization outcomes and deployment safety require independent verification.

## Moving or renaming a queued job

Portable observations omit queued job names. In Laravel Go 0.5.0,
[the default name](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/queue/job.go#L394-L403)
includes the package path and type. The [worker looks up that stored name](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/queue/worker.go#L430-L435)
before running the handler. Moving a type between packages can therefore
affect already queued work even if `Handle` stays the same.

Compare the old producer's name with the names registered by each worker
that can receive its jobs. Include package registrations and check the
reverse direction during a rolling deployment. For example, if the old
name was `app/jobs.SendReceipt`, the renamed type can keep it with a
[`JobName` method](https://github.com/laravel/go-framework/blob/3d3bdf82ab65f12043e4e67ca4ea929e4edaf9aa/queue/job.go#L264-L272)
on the value actually registered.

```go
func (EmailReceipt) JobName() string { return "app/jobs.SendReceipt" }
```

Verify with synthetic prior-version data in isolation. Check both name
resolution and decoding. Keep one missing-name case as a negative control.
A rename alone cannot establish failed work. Check for a retained handler,
separate queues or a verified drain before reporting deployment risk.

## First audit

```sh
go run -tags auditor . auditor:install codex
go run -tags auditor . auditor:snapshot > before.json
```

Configure the [evidence scopes](context.md) before capture. Ask the coding agent to use the installed Go audit skill, verify observations against source, and produce shared-schema findings. Use `auditor:report` and `auditor:baseline` on the supplied findings. `auditor:ci` is an opt-in policy gate for that explicit findings file; it does not inspect the source or infer audit scope. The native review command combines explicit inputs; it does not run an autonomous source audit.

### Optional Git provenance

Run `auditor:review --git-base BASE --git-head HEAD BEFORE AFTER` to include local Git provenance. Supply both flags together. Existing reviews omit the provenance field and remain valid.

The result records resolved base and head commits, the independent checkout commit, worktree state, checkout mode, shallow history, reasons and `evidence_authenticated`, which is always false. Complete metadata requires resolved commits, known states and non-shallow history. A dirty checkout cannot reproduce a committed revision exactly. Incomplete results identify unresolved revisions or uncertain states. Unavailable results distinguish missing Git, no repository, no working tree and failed inspection.

Collection uses local read-only Git commands with optional writes and lazy fetching disabled. Output excludes paths, remotes, credentials, identities, commit messages and file contents. Git provenance does not authenticate saved observations or establish which commit produced them.
