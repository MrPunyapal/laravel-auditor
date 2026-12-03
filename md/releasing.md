---
title: Release preparation
description: Verify and independently publish Laravel Auditor packages after explicit maintainer authorization.
order: 17
slug: releasing
---

# Release preparation

This guide is a maintainer runbook. It does not authorize publication. The first native releases and next PHP release are proposed, not published.

| Distribution | Candidate | Tag | Notes |
| --- | --- | --- | --- |
| Composer | v0.8.0 | v0.8.0 | Existing PHP package name and public contracts; monorepo distribution transition, not completion of deeper PHP verification |
| Cargo | 0.1.0 | rust/v0.1.0 | laravel-auditor is provisional until registry availability and publishing rights are confirmed |
| Go modules | v0.1.0 | packages/go/v0.1.0 | github.com/MrPunyapal/laravel-auditor/packages/go |

Versions are independent from portable observation v1. The repository's historical root tags remain PHP versions. A Go subdirectory module must use its directory-prefixed version tag; v2+ also requires a corresponding module path suffix. See the [Go module reference](https://go.dev/ref/mod#vcs-version) and [Cargo publishing guide](https://doc.rust-lang.org/cargo/reference/publishing.html).

## Required preflight

1. Fetch main and confirm the exact candidate SHA and clean working tree. Review all release-readiness changes. Verify that none of the intended tags already exist remotely. Do not replace any published tag.
2. Require successful PHP, Go, Rust and conformance workflows for the candidate, including database integration, package archives, clean-room consumers and default production build exclusion. Verify documentation build and deployment on the merged tree.
3. Verify the shared copies with python3 packages/sync-native-resources.py --check. Review package contents for embedded resources, license and changelog, and confirm no repository-parent dependencies or secret/test credentials in distributions.
4. Run the non-publishing release preflight workflow. A registry lookup that fails, is blocked or has ambiguous results does not establish name availability. An unoccupied name is not a reservation; confirm it again immediately before publication. If the name exists, verify actual account ownership/permissions on crates.io and version availability before proceeding. The preflight fails if the proposed crate version already exists, including yanked versions. A successful lookup does not prove ownership.
5. Confirm that the candidate Rust version matches Cargo.toml, and that Go module identity matches go.mod. Test the intended versioned Go module in a disposable local clone using a temporary local tag, not a pushed tag. Existing clean-room CI demonstrates archive behavior, not public proxy/index propagation.
6. Review each independent changelog and exact release notes. Keep unpublished status visible until the corresponding registry version is verified.

## Revalidate packages without publishing

From a trusted checkout with the required toolchains and cached or approved dependencies, run the repository's existing PHP test and docs commands, native tests and package verification:

~~~sh
composer test
composer run docs:build
python3 packages/sync-native-resources.py --check
git archive HEAD | tar -tf -
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.1.0.crate
~~~

Run Go commands from packages/go:

~~~sh
go mod tidy -diff
go mod verify
go test ./...
go vet ./...
go test -race ./...
~~~

The Go workflow exercises a versioned nested module archive in a clean consumer, and the Rust workflow exercises the extracted crate. Follow package READMEs for disposable server database fixtures. Never run these integration tests against production data. The PHP conformance workflow inspects the root git archive. Composer source installs contain the complete repository; separately verify a real registry dist install after publication. No command above publishes a package.

## Release isolation and approval

The PHP changelog updater handles conventional root v-tags only and ignores namespaced native tags. Do not change that routing to make native tags fit the PHP updater. Keep native changelogs in their package directories; prepare a versioned entry before the authorized native release. Use package-specific release notes, not global auto-generated notes across unrelated tags. Keep native GitHub releases from replacing the PHP latest-release designation unless deliberately changing that convention.

Once explicitly authorized, tag only the exact reviewed commit, using the relevant package tag convention. Verify crate-name ownership or availability immediately before any Cargo upload; never publish to an unrelated registry. Publication is manual, with maintainer-controlled credentials and no publishing workflow or automatic credentials. Rust's manifest restricts publication to crates.io. A package tag is itself a public release for Go consumers, even without a GitHub Release, so it requires authorization.

For PHP, publish the authorized conventional GitHub release, verify Packagist synchronization and a clean Composer install. For Go, verify the authorized nested tag via a fresh module consumer without a local replacement or stale cache. For Rust, verify the actual registry crate and clean consuming build after authorized upload. Verify tag and registry version associations, not just a successful upload message.

After each successful publication, update the corresponding release-status documentation and native changelog (if not already finalized). Rebuild docs and verify live navigation. Never announce a registry installation as available until the real registry or module download is confirmed. If any package fails publication, leave its status pending; do not roll back or overwrite an already published version. No publication or tag creation is part of the release-readiness PR.

## Proposed release notes

- PHP: see the root Unreleased changelog; preserves existing PHP interfaces, verifies independent distribution and adds multi-language documentation. Does not claim new PHP collectors or native support through Composer.
- Rust: see packages/rust/CHANGELOG.md and its package guide.
- Go: see packages/go/CHANGELOG.md and its package guide.

Native coverage limitations remain documented. No guarantee of audit completeness, security, or deployment safety is implied.
