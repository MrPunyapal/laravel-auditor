# Laravel Auditor for Go — development branch

**Unreleased and incomplete.** The official Laravel Go integration candidate is
`go.laravel.com v0.1.1` with Go 1.27. This branch currently provides portable
observation validation and comparison and a native package registration. It
does not yet capture application observations or implement the PHP feature set.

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

Native collectors (routes/order, database schema, dependencies, authorization,
migrations), context/snapshot commands, migration risk, findings/report/baseline
workflows, agent resources and installation, full privacy and driver tests,
clean-room module packaging, documentation and release validation are not yet
implemented. The package is not ready to merge or publish.

Future nested module tags use `packages/go/v0.1.0` (illustrative only); v2+
requires the corresponding major-version module path. PHP remains independently
distributed and versioned.
