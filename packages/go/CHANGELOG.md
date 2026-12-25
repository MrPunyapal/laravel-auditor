# Laravel Auditor for Go — Changelog

## [v0.4.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.4.1) — 2026-12-25

- Record direct `Allowed(ctx)` calls on parameters and variables explicitly typed as Laravel `Ability` or `GuestAbility` in the same file (#102).
- Recognize direct `db.From(ctx).Schema()` migration operations and inline blueprint changes, including table and column drops (#103).
- Both scans remain partial. Portable observation v1 is unchanged.

## [v0.4.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.4.0) — 2026-12-22

- Target Laravel Go v0.5.0 and Go 1.27+; retain Auditor v0.3.0 for Laravel Go v0.4.0.
- Verify the packaged module with and without the auditor build tag in the official v0.5.0 application.
- Include optional Git provenance in change reviews without embedding raw source or authenticating evidence.
- The portable observation v1 contract is unchanged.

## [v0.3.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.3.0) — 2026-12-18

- Require Laravel Go v0.4.0 and Go 1.27+. Keep Auditor v0.2.1 for Laravel Go v0.2.0.
- Capture approved terminal catch-all parameters including storage routes and GET/HEAD fallbacks. Keep fallback flags and implicit HEAD provenance unknown.
- Check the versioned module in the official application, including the separate sessions migration, framework resolution and default binary exclusion. Portable observation v1 is unchanged.

## [v0.2.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.2.1) — 2026-12-06

- Correct the module README to describe this package version and use its registry installation command.
- Add archive checks that reject stale publication notices and incorrect or local-only installation instructions.
- No runtime behavior, framework requirements or public APIs changed.

## [v0.2.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.2.0) — 2026-12-05

- Require Laravel Go v0.2.0, including context-aware authorization abilities and typed private/presence channel callbacks.
- Update source-evidence conformance for context-aware `auth.Can`, `auth.Allows`, `auth.Authorize` and `auth.AuthorizeFor` calls.
- Refresh the Go audit skill and compatibility guidance for Laravel Go v0.2.0 and writer-sticky database reads.
- Add an experimental scheduled check against the latest published Laravel Go module; passing it does not automatically expand the supported framework range.
- Document that broadcast channel callback authorization is inspected by the agent but is not collected as a portable Auditor authorization record.

The framework minimum increases from v0.1.1 to v0.2.0. This intentionally drops support for Laravel Go v0.1.1 and is a breaking compatibility change. Go 1.27+. Published through the Go module proxy on 2026-12-05 as v0.2.0.

## [0.1.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.1.0) — 2026-12-03

- Native development-only Laravel Go package registration and console commands, with build-tag-controlled application integration and verified production exclusion.
- Portable observation v1 validation, normalization and comparison, including shared conformance fixtures.
- Opt-in route/middleware evidence, database catalog inspection, selected Go module build-list metadata, authorization and migration source evidence, registered/applied migration evidence, and migration risk indicators.
- Shared findings reports and v1/v2 baseline comparison; native portable review combining explicitly supplied evidence.
- Embedded Codex, Claude Code and Copilot audit resources; independent nested-module distribution and versioned clean-room installation tests.

Targets Laravel Go 0.1.1 and Go 1.27. Catalog visibility, source analysis and dependency replacement information can be incomplete. Structural observations do not establish security or deployment safety. Full PHP workflow parity is not claimed. See README.md for scope and setup.

Published on the Go module proxy on 2026-12-03 as v0.1.0.
