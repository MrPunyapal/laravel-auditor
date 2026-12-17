---
title: Packaging and troubleshooting
description: Verify the Go module and diagnose setup and evidence limitations.
order: 5
slug: validation
---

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

Native consumers use embedded resources. The Go workflow creates a disposable local tag to verify the real module archive and install it in an independent app. The release preflight installs the proposed module version into the pinned official v0.4.0 skeleton. It verifies a single framework version in both binaries, unchanged native routes, the separate sessions migration and default-build exclusion. See the [release preparation guide](../overview/releasing.md). Major versions v2 and above also require the major version in the module path.

The experimental framework-forward-compatibility workflow runs weekly and on demand against the latest published `go.laravel.com` module. It is an early compatibility signal only: a passing run does not expand the supported Laravel Go range or change the declared minimum in `go.mod`. The normal compatibility matrix defines the supported floor.

## Troubleshooting

- Missing commands: confirm the build tag and registration.
- If the requirement disappears, add the tagged import before tidying.
- If resolution is incomplete, prepare the local cache and inspect workspace or local-replacement scope.
- Check disclosure rules and catalog visibility before interpreting partial results.
