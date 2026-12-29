---
title: Installation and production builds
description: Install the nested Go module and register it only under the auditor build tag.
order: 2
slug: installation
---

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
