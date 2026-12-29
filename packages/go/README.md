# Laravel Auditor for Go

<p align="center">
    <a href="https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go"><img src="https://img.shields.io/badge/Go%20module-v0.4.1-007D9C?style=flat-square" alt="Go module version v0.4.1"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/go/go.mod"><img src="https://img.shields.io/github/go-mod/go-version/MrPunyapal/laravel-auditor/main?filename=packages%2Fgo%2Fgo.mod&label=Go%20minimum&style=flat-square" alt="Minimum Go version"></a>
    <a href="https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go"><img src="https://pkg.go.dev/badge/github.com/MrPunyapal/laravel-auditor/packages/go.svg" alt="Go Reference"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/blob/main/packages/go/go.mod"><img src="https://img.shields.io/badge/Laravel%20Go%20baseline-v0.5.0-FF2D20?style=flat-square" alt="Laravel Go baseline: v0.5.0"></a>
    <a href="https://github.com/MrPunyapal/laravel-auditor/actions/workflows/go.yml"><img src="https://img.shields.io/github/actions/workflow/status/MrPunyapal/laravel-auditor/go.yml?branch=main&label=Go%20CI&style=flat-square" alt="Go CI (main)"></a>
</p>

Laravel Auditor for Go v0.4.1 targets Laravel Go v0.5.0 as its baseline and Go 1.27 or later. The unchanged published module is also [verified with Laravel Go v0.7.0](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920). Use Auditor v0.3.0 for Laravel Go v0.4.0 and Auditor v0.2.1 for Laravel Go v0.2.0. The earlier Auditor v0.1.0 targets Laravel Go v0.1.1.

[Full Go documentation](https://mrpunyapal.github.io/laravel-auditor/go/).

## Install the module

From your application module, install this version:

```sh
go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1
```

Add the build-tagged import and registration described below before running `go mod tidy` and `go mod verify`.

For development from the monorepo source, use a local replacement instead of the registry version:

```sh
go mod edit -require=github.com/MrPunyapal/laravel-auditor/packages/go@v0.0.0
go mod edit -replace=github.com/MrPunyapal/laravel-auditor/packages/go=/path/to/laravel-auditor/packages/go
```

Remove the local replacement before verifying the registry version.

Register `auditor.New()` through `laravel.Options.Packages` in a file guarded by `//go:build auditor`. See [examples/consumer](examples/consumer) for the corresponding default build. With this build-tag pattern, the default binary excludes the Auditor module, code and commands. Go may retain the requirement and checksums in the source checkout.

After the tagged registration is in place, run:

```sh
go mod tidy
go mod verify
```

```sh
go run -tags auditor . auditor:snapshot > before.json
go run -tags auditor . auditor:snapshot > after.json
go run -tags auditor . auditor:compare before.json after.json
```

Run snapshot commands from a trusted development checkout with an application configured for auditing. Laravel boots as usual, and application code can perform work during boot. The Auditor package itself registers console commands and a registration-only router callback when routes are requested.

Leave `RouteDisclosure` nil before boot to skip Auditor’s route lookup. A function that always returns false still requests the full router table before filtering the output. In Laravel Go v0.6.0 and v0.7.0, listing routes can call `ForRoute` on middleware even for a route you decline to disclose. Disabling capture cannot prevent work done by Laravel during boot.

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
| Authorization | `go-source:<scope>`. Reads explicit repository-relative Go files and records recognizable Laravel ability declarations, request `Authorize` method declarations and call sites. Direct `a.Allowed(ctx)` calls count when `a` is a parameter or variable explicitly typed as `auth.Ability[T]` or `auth.GuestAbility[T]` in the same file. Inferred types, field selections and uncalled method values are excluded. Syntax evidence is partial across build variants, aliases and indirect calls. Broadcast channel callbacks are not collected; inspect channel registration and authorization logic directly. Laravel Go uses typed policies, so this collector has no application-wide policy registry to enumerate. |
| Migrations | Source scope captures `db.Migration` declarations. Set `pkg.Migrations` to a `MigrationScope` with a safe `Scope` and an `AllowName` policy to read applied identifiers from the migration ledger. Pass the host's `Registered` list to also capture registration. It can come from the same options used for boot or from `laravel.Migrations(options)` when package registrations are needed. The framework helper reruns package registration. Leave `Registered` nil when it is unavailable. The ledger can use a named `Connection`. Source declarations, registrations and applied identifiers are distinct records. |

Schema inspection uses individual catalog reads. Capture against steady schema state when a consistent baseline matters. The package never invokes migrations as part of collection or risk review. Duplicate migration names in the ledger are omitted from applied evidence and mark coverage partial; invalid batch values also prevent complete coverage. Registered evidence is kept separately.

A comparison evaluates only observed sections with matching scope and producer language/framework. Compare artifacts from the same application and intended environment. Incomplete or redacted coverage cannot establish an absence of changes. The comparator validates portable JSON and shared contract semantics. Share only artifacts whose contents you have approved.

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

Review supported findings against [the embedded methodology](resources/methodology.md). The package reports structural facts and composes supplied evidence. Application-specific correctness, authorization outcomes and deployment safety require independent verification.

Laravel Go v0.3.0 introduced the `auth.Authenticatable` user contract. The earlier v0.2.0 changed `auth.Ability` and `auth.GuestAbility` callbacks to accept `context.Context`, and added a context argument to `auth.Allows` and `auth.AuthorizeFor`. Its private and presence channel callbacks now receive an authenticated typed user and reject guests before callback invocation. Read-after-write behavior is sticky by default when read replicas are configured. The schema and migration-ledger collectors explicitly select the connection writer so they inspect primary metadata. Review the framework's [v0.5.0 upgrade guide](https://github.com/laravel/go-framework/blob/v0.5.0/docs/upgrade.md#v0-5-0) and test authorization behavior in the application. Laravel Go v0.5.0 retries reads and writes once after a lost database connection, except inside transactions or after rows have started returning; committed writes may be repeated. Its guest and login rate limits now aggregate IPv6 addresses by `/64`. These runtime behaviors require application-level verification, not just a structural Auditor snapshot.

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

Native consumers use embedded resources. The Go workflow creates a disposable local tag to verify the real module archive and install it in an independent app. See the [release preparation guide](https://github.com/MrPunyapal/laravel-auditor/blob/main/md/overview/releasing.md) for the nested module tag format. Major versions v2 and above also require the major version in the module path.
