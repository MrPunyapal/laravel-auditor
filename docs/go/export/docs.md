# Laravel Auditor for Go

> Development-only Laravel Go evidence collection and agent-assisted review.

[Laravel Auditor for Go v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) targets Laravel Go v0.5.0 as its baseline and Go 1.27 or later, including the framework's context-aware authorization APIs. The unchanged published v0.4.1 module is also [verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920). Use Auditor v0.3.0 for Laravel Go v0.4.0. The earlier Auditor v0.1.0 targets Laravel Go v0.1.1. Keep Auditor v0.2.1 for Laravel Go v0.2.0.

## Start here

- [Installation and production exclusion](installation.md)
- [Configuration, context and snapshots](context.md)
- [Agent setup, findings and change review](change-review.md)
- [Packaging and troubleshooting](validation.md)

See [shared methodology](../overview/methodology.md) for evidence boundaries. PHP-specific integrations are not native features.


---

# Installation and production builds

> Install the nested Go module and register it only under the auditor build tag.

Install [Auditor v0.4.1](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) from your application module.

```sh
go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1
```

Auditor Go v0.4.1 targets Laravel Go v0.5.0 as its baseline and Go 1.27 or later. The unchanged published module is also [verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920) in the official application; no new Go release is needed. For Laravel Go v0.4.0, keep Auditor v0.3.0. For Laravel Go v0.2.0, keep Auditor v0.2.1. Use the local replacement below to test a development checkout.

Register Auditor before running `go mod tidy`. Adapt the [consumer example](https://github.com/MrPunyapal/laravel-auditor/tree/main/packages/go/examples/consumer) to the application.

`auditor_enabled.go`:

```go
//go:build auditor

package main

import (
    auditor "github.com/MrPunyapal/laravel-auditor/packages/go"
    laravel "go.laravel.com"
)

func auditorPackages() []laravel.Package {
    return []laravel.Package{auditor.New()}
}
```

`auditor_disabled.go`:

```go
//go:build !auditor

package main

import laravel "go.laravel.com"

func auditorPackages() []laravel.Package {
    return nil
}
```

Append `auditorPackages()...` to the application's existing `laravel.Options.Packages` before boot. After the tagged import exists, run:

```sh
go mod tidy
go mod verify
go list -m go.laravel.com
go run -tags auditor . list
go run . list
```

The default command list should omit Auditor commands. Check production dependencies with `go list -deps .`; do not use the `auditor` tag in production. Go can retain module requirements and checksums even when the production binary excludes Auditor.

Before capture, [configure explicit evidence scopes](context.md). Laravel boots trusted application code; Auditor itself registers console commands and a registration-only router callback when routes are requested.

For monorepo development, use a local replacement only temporarily:

```sh
go mod edit -replace=github.com/MrPunyapal/laravel-auditor/packages/go=/path/to/laravel-auditor/packages/go
go mod tidy
```
Remove the replacement before verifying the published version.


---

# Configuration, context and snapshots

> Configure disclosure policies, select Go evidence and compare saved observations.

## Configure evidence

Collectors are opt-in. Configure them before app boot. Choose stable non-sensitive scope labels for the selected environment, boundary and approval policy. Change the label when the boundary changes. The callbacks approve eligible identifiers for serialization, so use application-specific allowlists.

```go
pkg := auditor.New()
pkg.RouteScope = "public-web"
pkg.RouteDisclosure = func(route web.Route) bool {
    return route.Domain == "" && route.Name == "users.index"
}
pkg.RouteSymbolPrefixes = []string{"example.com/myapp/"}

pkg.Schema = &auditor.SchemaScope{
    Alias: "app",
    Scope: "app-catalog",
    AllowTable: func(schema, table string) bool {
        return (schema == "" || schema == "public") && table == "users"
    },
}
pkg.DependencyGraph = &auditor.DependencyGraph{
    Directory: ".",
    Scope: "app-dependencies",
    AllowModule: func(path string) bool {
        return path == "go.laravel.com"
    },
}
pkg.Source = &auditor.SourceScope{
    Root: ".",
    Scope: "auth-and-migrations",
    Files: []string{"app/policies/users.go", "database/migrations/users.go"},
}
options.Packages = append(options.Packages, pkg)
```

Import `go.laravel.com/web` for the route policy. The example intentionally approves a small set of records, so expect partial coverage if other records exist.

| Section | Evidence and scope |
| --- | --- |
| Routes | `router-table-answered-methods` plus the optional `RouteScope`. Includes approved catch-all patterns such as `/storage/{path...}` and GET/HEAD fallbacks. Captures approved identities, names, handlers and route-resolved middleware in execution order. Global middleware and health endpoints outside the router are outside this boundary. Laravel's table leaves explicit versus implicit HEAD, fallback and parameter constraints unknown, so nonempty route evidence is partial. |
| Route order | The router's sequence of registered routes followed by fallbacks. This is an inventory sequence. Matching precedence can differ. Redacted or duplicate identities yield partial coverage. |
| Database schema | `go-writer-catalog:<alias>:<scope>`. Reads catalogs on the configured connection's writer, using `Connection` to select a named Laravel connection and leaving it empty for the default. PostgreSQL uses visible schemas on the search path, SQLite uses `main`, and MySQL and MariaDB use their current database. Captures tables, columns, indexes and named foreign keys. SQLite's unnamed foreign keys and indexes whose expression or partial semantics cannot be preserved yield partial coverage. MySQL and MariaDB catalogs are conservatively partial: privileges can filter table and column metadata, and MySQL settings can hide generated invisible primary keys. Successful catalog queries alone do not establish completeness. Physical MySQL database names, data, defaults and SQL expressions stay out of the observation. |
| Dependencies | `go-resolved-build-list:module:<scope>` or `go-resolved-build-list:workspace:<scope>`. Resolves versioned dependencies with the installed Go tool and local cache. In a workspace, direct means at least one active main module declares a non-indirect requirement for the selected path. Active main modules are outside the versioned dependency inventory. Registry identities represent module path and selected version. Source URLs, checksums and filesystem paths stay out of the artifact. A `LocalAlias` can identify an approved local replacement by an opaque revision-specific label. Without an alias that record is partial. Resolution needs cached dependencies. Workspace checksum updates and Go tool telemetry settings are confined to a disposable directory. |
| Authorization | `go-source:<scope>`. Reads explicit repository-relative Go files and records recognizable Laravel ability declarations, request `Authorize` method declarations and call sites. Direct `a.Allowed(ctx)` calls count when `a` is a parameter or variable explicitly typed as `auth.Ability[T]` or `auth.GuestAbility[T]` in the same file. Inferred types, field selections and uncalled method values are excluded. Syntax evidence is partial across build variants, aliases and indirect calls. Laravel Go uses typed policies, so this collector has no application-wide policy registry to enumerate. |
| Migrations | Source scope captures `db.Migration` declarations. Set `pkg.Migrations` to a `MigrationScope` with a safe `Scope` and an `AllowName` policy to read applied identifiers from the migration ledger. Pass the host's `Registered` list to also capture registration. It can come from the same options used for boot or from `laravel.Migrations(options)` when package registrations are needed. The framework helper reruns package registration. Leave `Registered` nil when it is unavailable. The ledger can use a named `Connection`. Source declarations, registrations and applied identifiers are distinct records. |

Schema inspection uses individual catalog reads. Capture against steady schema state when a consistent baseline matters. The package never invokes migrations as part of collection or risk review. Duplicate migration names in the ledger are omitted from applied evidence and mark coverage partial; invalid batch values also prevent complete coverage. Registered evidence is kept separately.

A comparison evaluates only observed sections with matching scope and producer language/framework. Compare artifacts from the same application and intended environment. Incomplete or redacted coverage cannot establish an absence of changes. The comparator validates portable JSON and shared contract semantics. Share only artifacts whose contents you have approved.

## Capture and compare

```sh
go run -tags auditor . auditor:snapshot > before.json
go run -tags auditor . auditor:snapshot > after.json
go run -tags auditor . auditor:compare before.json after.json
```

Use a trusted development application configured for auditing. Inspect scope and coverage in the saved artifacts before [reviewing changes](change-review.md).


---

# Agents, findings and change review

> Install Go agent resources and combine portable observations with supplied findings.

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


---

# Packaging and troubleshooting

> Verify the Go module and diagnose setup and evidence limitations.

## Verify and package

From the repository root, run `python3 packages/sync-native-resources.py --package go --check` to check copies of the shared contract, schemas, license and methodology. Run the command without `--check` to refresh them. The script also supports the Rust resource mapping once its package is present.

```sh
cd packages/go
go mod tidy -diff
go mod verify
go test ./...
go vet ./...
go test -race ./...
```

SQLite runs in memory by default. To run the server driver tests, set `AUDITOR_TEST_POSTGRES`, `AUDITOR_TEST_MYSQL` or `AUDITOR_TEST_MARIADB` to a connection URL for an **empty disposable database**. The integration test creates fixture tables there. CI uses PostgreSQL 18, MySQL 8.4 and MariaDB 11.8 and exercises Go 1.27.0 and the current Go 1.27 patch on Linux and Windows.

Native consumers use embedded resources. The Go workflow creates a disposable local tag to verify the real module archive and install it in an independent app. The release preflight installs the proposed module version into the pinned official v0.5.0 skeleton. It verifies a single framework version in both binaries, unchanged native routes, the separate sessions migration and default-build exclusion. See the [release preparation guide](../overview/releasing.md). Major versions v2 and above also require the major version in the module path.

The [public Go v0.4.1 consumer proof](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920) verified the unchanged distributed module against Laravel Go v0.7.0 in the official application, with and without Auditor. The declared v0.5.0 baseline is unchanged.

The experimental framework-forward-compatibility workflow runs weekly and on demand against the latest published `go.laravel.com` module. It is an early compatibility signal only: a passing run does not expand the supported Laravel Go range or change the declared minimum in `go.mod`. The normal compatibility matrix defines the supported floor.

## Troubleshooting

- Missing commands: confirm the build tag and registration.
- If the requirement disappears, add the tagged import before tidying.
- If resolution is incomplete, prepare the local cache and inspect workspace or local-replacement scope.
- Check disclosure rules and catalog visibility before interpreting partial results.

