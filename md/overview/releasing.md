---
title: Release preparation
description: Verify and independently publish Laravel Auditor packages after explicit maintainer authorization.
order: 17
slug: releasing
---

# Release preparation

This guide is a maintainer runbook for independent package releases. Published versions are recorded below; future publications still require explicit maintainer authorization.

| Distribution | Published version | Tag | Notes |
| --- | --- | --- | --- |
| Composer | v0.11.1 | [v0.11.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/v0.11.1) | [Packagist](https://packagist.org/packages/mrpunyapal/laravel-auditor#v0.11.1); [fresh Composer dist install](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52605689739/job/162782703965) verified with Laravel 13.49.0 and Boost 2.11.2 |
| Cargo | 0.5.0 | [rust/v0.5.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.5.0) | [crates.io](https://crates.io/crates/laravel-auditor/0.5.0) · Laravel Rust exactly 0.7.0 and Rust 1.99+; Trusted Publishing, archive and [clean registry consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) verified |
| Go modules | v0.4.1 | [packages/go/v0.4.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.4.1) | [Go module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.1) · Laravel Go v0.5.0 baseline and Go 1.27+; public proxy and [clean Laravel Go 0.7.0 consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52285121896/job/161694590920) verified |

### Previous native releases

| Distribution | Version | Tag | Notes |
| --- | --- | --- | --- |
| Cargo | 0.4.1 | [rust/v0.4.1](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.4.1) | [crates.io](https://crates.io/crates/laravel-auditor/0.4.1) · Laravel Rust 0.5.x and Rust 1.99+ |
| Cargo | 0.4.0 | [rust/v0.4.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.4.0) | [crates.io](https://crates.io/crates/laravel-auditor/0.4.0) · Laravel Rust 0.5.x and Rust 1.99+ |
| Cargo | 0.3.0 | [rust/v0.3.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.3.0) | [crates.io](https://crates.io/crates/laravel-auditor/0.3.0) · Laravel Rust 0.4.x and Rust 1.99+ |
| Go modules | v0.4.0 | [packages/go/v0.4.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.4.0) | [Go module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.4.0) · Laravel Go v0.5.0 and Go 1.27+ |
| Go modules | v0.3.0 | [packages/go/v0.3.0](https://github.com/MrPunyapal/laravel-auditor/releases/tag/packages/go/v0.3.0) | [Go module](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0) · Laravel Go v0.4.0 and Go 1.27+ |
| Cargo | 0.2.1 | rust/v0.2.1 | Published on [crates.io](https://crates.io/crates/laravel-auditor/0.2.1); requires Laravel Rust `>=0.2.0, <0.3.0` and Rust 1.99+ |
| Go modules | v0.2.1 | packages/go/v0.2.1 | [Go module documentation](https://pkg.go.dev/github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1); targets Laravel Go v0.2.0 and Go 1.27+ |

Versions are independent from portable observation v1. The repository's historical root tags remain PHP versions. A Go subdirectory module must use its directory-prefixed version tag; v2+ also requires a corresponding module path suffix. See the [Go module reference](https://go.dev/ref/mod#vcs-version) and [Cargo publishing guide](https://doc.rust-lang.org/cargo/reference/publishing.html).

Rust 0.2.0 raises the framework minimum from Laravel Rust 0.1.5 to the 0.2.x line; Cargo treats these pre-1.0 framework lines as distinct crate types. Go v0.2.0 raises its minimum from Laravel Go v0.1.1 to v0.2.0. Neither of those native releases changed the PHP package version.

## Framework release alerts

[Native framework release alerts](https://github.com/MrPunyapal/laravel-auditor/actions/workflows/native-framework-alerts.yml) compares the crates.io index and public Go proxy with the checked-in native manifests daily. A default-branch manual run also creates issues. Pull requests only preview the results. Registry failures fail the job independently of the framework build.

Each newer stable minor or major line gets one maintenance issue per language. Keep its generated title when closing or deferring it so subsequent patch releases do not reopen the discussion. Review the upstream migration guide, update the official skeleton pin, check actual dependency resolution and rerun the package preflight before requesting approval. A notification never changes dependencies, creates tags or publishes a package.

## Required preflight

1. Fetch main and confirm the exact candidate SHA and clean working tree. Review all release-readiness changes. Verify that none of the intended tags already exist remotely. Do not replace any published tag.
2. Require successful PHP, Go, Rust and conformance workflows for the candidate, including database integration, package archives, clean-room consumers and default production build exclusion. Verify documentation build and deployment on the merged tree.
3. Before packaging, finalize each registry-facing README and changelog for the candidate version. Use that version's registry installation command as the primary example, with local source replacement only as secondary development guidance. Avoid publication-status claims in registry READMEs; keep actual availability in this runbook and the website. Build each package, inspect its real archive README, and run the archive README regression check before approving a tag.
4. Verify the shared copies with python3 packages/sync-native-resources.py --check. Review package contents for embedded resources, license and changelog, and confirm no repository-parent dependencies or secret/test credentials in distributions.
5. Run both non-publishing release preflight workflows on the exact candidate ref, supplying its full SHA as `candidate_sha`:
   - **Release preflight** checks crates.io version availability, rejects an existing `rust/v<version>` tag, inspects the actual crate archive README, and runs `cargo publish --dry-run` without uploading.
   - **Go release preflight** rejects an existing `packages/go/<version>` tag or a version already resolved by the public Go proxy, then installs the exact version from a disposable local tag and verifies the module archive and consumer builds. The local tag is confined to the temporary checkout.

   Both workflows use read-only repository permissions, do not persist checkout credentials, and do not publish or create remote tags. A registry or proxy lookup that fails, is blocked or has an ambiguous response does not establish availability. An unoccupied name is not a reservation; verify it again immediately before publication. If the crate name exists, confirm actual crates.io account ownership and publishing permissions before proceeding. The Rust preflight rejects an existing proposed crate version, including yanked versions. A successful lookup does not prove ownership.
6. Confirm that the candidate Rust version matches Cargo.toml, and that Go module identity matches go.mod. Test the intended versioned Go module in a disposable local clone using a temporary local tag, not a pushed tag. Existing clean-room CI demonstrates archive behavior, not public proxy/index propagation.
7. Review each independent changelog and exact release notes. Keep publication availability in website and release-status documentation; do not encode temporary publication state in registry README content.

## Revalidate packages without publishing

From a trusted checkout with the required toolchains and cached or approved dependencies, run the repository's existing PHP test and docs commands, native tests and package verification:

~~~sh
composer test
composer run docs:build
python3 packages/sync-native-resources.py --check
git archive HEAD | tar -tf -
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.5.0.crate --framework-version 0.7.0 --expected-framework-version 0.7.0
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

Once explicitly authorized, tag only the exact reviewed commit, using the relevant package tag convention. Verify crate-name ownership or availability immediately before any Cargo upload; never publish to an unrelated registry. Publication requires separate maintainer authorization; the optional Rust pilot below uses a protected OIDC workflow instead of a permanent token. Rust's manifest restricts publication to crates.io. A package tag is itself a public release for Go consumers, even without a GitHub Release, so it requires authorization.

For PHP, publish the authorized conventional GitHub release, verify Packagist synchronization and a clean Composer install. For Go, verify the authorized nested tag via a fresh module consumer without a local replacement or stale cache. For Rust, verify the actual registry crate and clean consuming build after authorized upload. Verify tag and registry version associations, not just a successful upload message.

After each successful publication, update the corresponding release-status documentation and native changelog (if not already finalized). Rebuild docs and verify live navigation. Never announce a registry installation as available until the real registry or module download is confirmed. If any package fails publication, leave its status pending; do not roll back or overwrite an already published version. Release-preparation checks never publish packages; each approved release is tied to its reviewed source commit.

## Rust 0.5.0 Trusted Publishing record (completed)

**Published and verified** — [0.5.0](https://crates.io/crates/laravel-auditor/0.5.0) requires exactly Laravel Rust 0.7.0. The owner-approved [protected publication](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52598502868) and [public registry consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52600360070/job/162764370158) succeeded, and the [Rust GitHub release](https://github.com/MrPunyapal/laravel-auditor/releases/tag/rust/v0.5.0) points to the exact source. Registry archive SHA-256: `816b2e3f8505ac771b64d34397c91796d2d59affff8c0a4e9d526c3234c584d3`. Retain [0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) for Laravel Rust 0.5.x. This section records a completed release; never re-dispatch its workflow.

The Rust 0.4.1 pilot completed successfully on December 25, 2026 ([protected publishing run](https://github.com/MrPunyapal/laravel-auditor/actions/runs/51760125274), [public registry consumer](https://github.com/MrPunyapal/laravel-auditor/actions/runs/51768840803)). The crate archive matched the exact reviewed source and a fresh consumer passed with and without framework support. Its [source commit](https://github.com/MrPunyapal/laravel-auditor/commit/45b92ece9d58110fb300edaab8f9159eaae5a4af) and publishing run are historical. Never dispatch that release again.

Before merging a change to the trusted workflow, the owner must confirm removal of the current trust mapping under the protected release procedure. Review the new control diff separately. Preparation, CI and a dry run grant no upload permission.

### Security controls for future releases (separate maintainer approval required)

1. In the repository's **Settings → Environments**, verify `rust-release`. Set MrPunyapal as the sole required reviewer, allow self-review for the sole maintainer, disable administrator bypass, and allow deployments only from the `main` branch. Add no secrets. This provides a second explicit human approval; it does not protect against compromise of the sole maintainer's account. If the required protections are unavailable, leave trust disabled.
2. In the existing `laravel-auditor` crate's [Trusted Publishing settings](https://crates.io/docs/trusted-publishing), configure the GitHub owner `MrPunyapal`, repository `laravel-auditor`, workflow filename `rust-publish.yml` and environment `rust-release`. Confirm the exact mapping; do not create a weaker mapping or store a long-lived API token.
3. Verify the [GitHub OIDC subject](https://docs.github.com/en/actions/reference/security/oidc). The public repository was created after July 15, 2026 and uses the default immutable subject format: expected `repo:MrPunyapal@53343069/laravel-auditor@1332984685:environment:rust-release`. The expected audience is `crates.io`, and workflow ref is `MrPunyapal/laravel-auditor/.github/workflows/rust-publish.yml@refs/heads/main`. These are documented expectations, not a live token proof. Never log a token.

### Historical owner-only release procedure (completed; do not repeat)

1. The [candidate source](https://github.com/MrPunyapal/laravel-auditor/commit/af3ec1f99d5e9eaa96c2928dd65a173bd13ec306) had tree `e0f4ba6e70901a1cf81e8852d1436c96b578869d`. The five pinned push workflows and the [manual preflight](https://github.com/MrPunyapal/laravel-auditor/actions/runs/52252964793) succeeded on that exact commit on attempt 1.
2. After the control PR merged, the owner separately approved the full reviewed control and source SHA, version and tag.
3. The owner personally dispatched **Publish reviewed Rust crate** from `main`. An earlier dispatch failed safely on the exact-input guard before publication; the corrected run succeeded on its first attempt.
4. After the verification job passed, the owner personally reviewed the deployment and approved `rust-release`. Never automate this approval. Future releases require a new candidate and fresh authorization for both SHAs, version and tag; if main advances, stop and review it.

| Input | Value |
| --- | --- |
| `workflow_sha` | `9f1c6a0c0b247199d288bd56f3fbb2196e7184a3` (historical control commit) |
| `candidate_sha` | `af3ec1f99d5e9eaa96c2928dd65a173bd13ec306` |
| `version` | `0.5.0` |
| `tag` | `rust/v0.5.0` (published from the source commit) |

The read-only verification job checks the reviewed source tree, exact successful CI and same-commit release preflight, registry identity and owner, shared resources, archive README and Cargo dry-run. The publish job remains blocked until the owner manually reviews and approves the `rust-release` deployment in GitHub. Never automate that approval. It then rechecks the exact source, same lockfile resolution, current main, environment protection, approval and unoccupied version/tag before exchanging OIDC for a short-lived publish token. The normal Cargo publication retains package verification. A failed, ambiguous or rate-limited gate blocks upload; do not bypass it or rerun blindly.

The 0.5.0 registry confirmation, fresh consumer, Rust tag and non-Latest GitHub release are complete. For future versions, remove the trust mapping before retiring or modifying the release workflow or environment, require a newly reviewed candidate gate, and keep PHP Latest.

## Package-specific release notes

- PHP: prepare notes from the root changelog entry for the selected v-tag; keep native implementation details separate. Do not claim new PHP collectors or native support through Composer.
- Rust: prepare notes from packages/rust/CHANGELOG.md and its package guide.
- Go: prepare notes from packages/go/CHANGELOG.md and its package guide.

For a future nested Go module version, create and push its directory-prefixed tag (never a root v-tag). The v0.3.0 release used the following commands. Substitute a new version and an approved commit for the next release.

~~~sh
git tag -a packages/go/v0.3.0 <approved-candidate-sha> -m "Laravel Auditor Go v0.3.0"
git push origin refs/tags/packages/go/v0.3.0
~~~

Verify the tagged module from a fresh consumer using `go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.3.0` without a local replacement. Go v0.4.1 resolves through the public proxy and passed the fresh Laravel Go 0.7.0 registry consumer check without changing its v0.5.0 baseline. Rust 0.4.1 and 0.5.0 are published from their respective reviewed source commits, with fresh registry consumers verified. For future releases, require explicit authorization, registry availability, owner permission checks and a successful Cargo dry run.

Native coverage limitations remain documented. No guarantee of audit completeness, security, or deployment safety is implied.
