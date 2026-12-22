---
name: laravel-auditor-go
description: Review changes in a Laravel Go application with native Auditor evidence. Use for route and middleware, authorization, schema and migrations, module dependencies, and findings review.
---

Run the application with its development-only Auditor build tag. See the package README for package registration and evidence scope configuration.

1. Capture selected evidence with `auditor:snapshot`. Compare saved observations from the same app and scope using `auditor:compare BEFORE AFTER`. Check coverage before drawing conclusions.
2. Inspect route grouping, middleware order and global middleware in registration code. Check authorization calls where data or actions are exposed. Verify guards and policy outcomes with the application's Go tests.
3. Review migration declarations, registered and applied names separately. Run `auditor:migration-risk DRIVER` for selected source. Verify locking, transaction behavior and data handling against a representative database fixture.
4. Read the resolved Go module list with its workspace and replacements in mind. Confirm the deployment build tags and package imports separately.
5. Write evidence-backed findings using `finding.schema.json`. Use `auditor:report`, `auditor:baseline` and `auditor:review` on complete, explicitly selected artifacts. Keep IDs stable and distinguish a missing finding from a verified fix.
6. Use `auditor:ci FINDINGS` as an opt-in threshold gate (default `high`). Baseline mode checks new open findings; regression mode requires a version 2 status-aware baseline and also checks severity increases or reopenings. Invalid findings and baselines fail closed. A passing result applies only to the findings and scope you supplied; the command does not infer Git changes.

See [methodology.md](methodology.md) for severity, confidence and verification. Limit collected data to approved structural metadata. Keep credentials, database values, SQL expressions, private paths and raw source out of shared artifacts.

## Evidence and review workflow

Work in a trusted development checkout. Start with the changed packages, their callers, the registered routes, and the relevant tests. Inspect actual dependencies and the installed Laravel Go version; do not assume PHP Laravel APIs or behavior apply. Confirm that source files, build tags, workspace, connection and approval scope match the intended environment. Capture only approved metadata; never dump requests, environment variables, database rows, credentials, or raw migration SQL.

### Security and authorization

Trace each externally reachable handler from route registration through middleware, request validation, authorization and database access. Review the global middleware separately; inventory order is not dispatch precedence. Verify authentication and resource-level authorization for guests, other users and other tenants. Check request DTO binding, ownership filters and unsafe raw SQL or template escaping. Look for unsafe redirects, outbound request destinations, filesystem paths, and secrets in logs or errors. Confirm actual outcomes in representative integration tests before claiming a vulnerability.

For Laravel Go v0.5.x, verify the user implements `auth.Authenticatable`. Context-aware policy abilities receive `context.Context` before the typed user. Check that database and request-scoped work inside an ability uses that context; `auth.Allows` and `auth.AuthorizeFor` also take context first. Private and presence channel callbacks receive the authenticated typed user, with guests rejected before the callback. Use the request-based channel variants when the application intentionally authenticates without a typed user. Do not treat a callback declaration alone as proof that its authorization rule is correct.

### Go architecture and correctness

Trace dependencies across handlers, models, domain services and adapters. Prefer explicit contracts and narrow interfaces where they clarify behavior; flag cycles, hidden global state or duplicate rules only when they cause a concrete problem. Follow error paths, wrapping and sentinel/type checks (errors.Is and errors.As). Check that failure is not converted into success or ignored and that zero values, nil pointers, slices and maps are handled according to their intended contracts.

### Concurrency and resource lifetime

Identify shared mutable state, goroutine launch sites, cancellation ownership and shutdown paths. Verify synchronization and channel ownership, bounded queues and workers, select behavior on cancellation, and termination on error. Ensure context is propagated to DB, HTTP and background operations when appropriate, with deadlines and cancellation functions released. Inspect rows, files, response bodies, timers and transactions for cleanup on every exit, not only success. Use go test -race on relevant packages and targeted tests for interleavings; a passing race run does not prove absence of races or leaks.

### Database and migrations

Trace ORM/query-builder calls and transactions to check tenant predicates, parameterization, query counts, index usefulness and error/rollback handling. Verify catalog evidence with actual driver semantics; partial coverage does not imply absent indexes or constraints. Assess migration ordering, locks, rewrites, implicit commits, data backfills and rollback/recovery plans in a disposable representative database. Separate schema indicators from verified deployment impact.

Laravel Go makes reads sticky to the writer after writes by default when replicas are configured. In v0.5.0, lost connections cause one retry of reads and writes outside transactions and before rows have started returning. Review write idempotency and verify it with application tests. Confirm the collector is explicitly using the writer for schema and migration-ledger reads; do not infer primary/replica routing from a plain `SELECT` alone.

### Performance and dependencies

Check query and network fan-out, unbounded reads, allocation hot spots, unnecessary serialization and cancellation behavior in relevant request paths. Measure with representative benchmarks, profiles, traces or query plans before asserting improvements. Inspect resolved module paths, versions, workspace replacements and direct versus transitive requirements. Use trusted advisory sources or govulncheck in an explicitly approved environment; distinguish vulnerable dependency versions from reachable vulnerable code. Do not automatically change dependencies or run networked commands.

### Testing and conventions

Use focused unit tests, httptest or Laravel Go's test helpers, real driver fixtures, table-driven boundary tests and failure-path assertions. Run relevant go test, go vet and go test -race commands where the trusted environment permits. Use fuzzing for parsers and untrusted input boundaries where useful. Check gofmt, clear package boundaries and exported API documentation; avoid style-only findings without practical consequence. Verify production build tags and binary dependency exclusion when reviewing development-only packages.

### Record findings

Keep stable IDs and include the exact safe reference, observed evidence, consequence, severity and independent confidence, proposed correction and verification method. Distinguish structural change, risk hypothesis and demonstrated failure. Do not claim absent baseline IDs are remediated. Summarize untested areas and incomplete evidence separately.

References for verifying behavior: [Go diagnostics](https://go.dev/doc/diagnostics), [Go race detector](https://go.dev/doc/articles/race_detector), [context](https://pkg.go.dev/context), [database/sql](https://pkg.go.dev/database/sql), [Go modules](https://go.dev/ref/mod), [Go vulnerability management](https://go.dev/security/vuln/), and the [official Laravel Go framework source](https://github.com/laravel/go-framework). Use the version installed in the application.

### Optional Git provenance

Use `auditor:review --git-base BASE --git-head HEAD BEFORE AFTER` to record local Git metadata. Both revisions are required together. The result records resolved base and head commits independently of the current checkout, its attached or detached mode, working-tree cleanliness, shallow history, reasons and `evidence_authenticated` (always false).

Complete metadata requires resolved commits, known checkout and worktree states and non-shallow history. A dirty worktree can have complete metadata but cannot be treated as an exact reproduction of the commit. Incomplete and unavailable results explain missing revisions, unknown states, shallow history, unavailable Git or repository inspection failures. A repository without a working tree is reported separately.

Collection uses read-only local Git commands with optional writes and lazy fetching disabled. It excludes paths, remotes, identities, messages and file contents. Git provenance does not authenticate saved observations or establish which commit produced them.
