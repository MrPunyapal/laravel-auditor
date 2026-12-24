---
title: Configuration, context and snapshots
description: Configure disclosure policies, select Go evidence and compare saved observations.
order: 3
slug: context
---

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
