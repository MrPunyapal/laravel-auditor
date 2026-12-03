# Laravel Auditor for Go — development branch

**Unreleased and incomplete.** The official Laravel Go integration candidate is
`go.laravel.com v0.1.1` with Go 1.27. This branch currently provides portable
observation validation and comparison, native package registration and an
initial opt-in router-table snapshot. It does not yet implement the PHP feature set.

## Development registration

From an existing Laravel Go application, use an explicit local module
replacement during development (do not commit it into release metadata):

```sh
go mod edit -require=github.com/MrPunyapal/laravel-auditor/packages/go@v0.0.0
go mod edit -replace=github.com/MrPunyapal/laravel-auditor/packages/go=/path/to/laravel-auditor/packages/go
go mod tidy
```

Register `auditor.New()` through `laravel.Options.Packages`. See
[examples/consumer](examples/consumer) for an opt-in `auditor` build tag.
The default build excludes the Auditor import, not necessarily entries in
go.mod or go.sum.

```sh
go run -tags auditor ./examples/consumer auditor:compare before.json after.json
```

The command reads two explicit regular files (maximum 64 MiB each), validates
both against portable observation v1, and prints the six per-section comparison
results as JSON. Non-observed evidence does not imply unchanged structure.
Only compare observations from the same intended application/environment and
documented scopes. No security verdict is produced. Observation input itself
may contain sensitive metadata; the comparator is not a privacy sanitizer.
Application boot can have side effects from application code independently of
Auditor.

## Initial native route snapshot

Route capture is deliberately opt-in while privacy and coverage are reviewed.
Configure the package before boot:

```go
pkg := auditor.New()
pkg.RouteDisclosure = func(route web.Route) bool {
    // Approve ALL eligible fields of explicitly known non-sensitive routes.
    return route.Domain == "" && route.Name == "users.index"
}
options.Packages = append(options.Packages, pkg)
```

Import `go.laravel.com/web` for the policy. A nil policy yields
`not_requested` for routes and route_order.

```sh
go run -tags auditor . auditor:snapshot > before.json
go run -tags auditor . auditor:compare before.json after.json
```

The native router's answered methods are preserved (empty native method set
becomes wildcard `*`). GET/HEAD declarations cannot be distinguished through
this API; method semantics are unknown when GET appears. Fallback and regex
constraint metadata are not exposed by the table; route evidence is partial
when rows exist. Route order is registration order followed by fallbacks, not
dispatch precedence; it excludes health endpoints outside the router. The
route_order section is observed only when all identities in this boundary
are represented uniquely. Redacted or ambiguous identities yield partial.
No global middleware completeness is claimed. Unknown external symbol names
are omitted, and unapproved route identities never enter the output. The
application policy must approve only safe route metadata; structural string
checks are not a comprehensive secret scanner.

Database, module graph, authorization and migration capture are not requested
by this initial snapshot command.

## Development tests

From the repository checkout:

```sh
cd packages/go
go test -v ./...
go vet ./...
go test -race ./internal/observation
```

Shared conformance fixtures and the canonical schema are read directly by the
repository tests. Runtime comparison uses an embedded schema and no parent
paths. The native schema evaluator supports the fixed portable v1 vocabulary
only, not arbitrary JSON Schemas.

## Remaining work

Full route metadata coverage, database schema, dependencies, authorization,
migration collectors, context commands, migration risk, findings/report/baseline
workflows, agent resources and installation, full privacy and driver tests,
clean-room module packaging, documentation and release validation are not yet
implemented. The package is not ready to merge or publish.

Future nested module tags use `packages/go/v0.1.0` (illustrative only); v2+
requires the corresponding major-version module path. PHP remains independently
distributed and versioned.
