---
name: laravel-rust-audit-dependencies
description: Review resolved Cargo dependencies, default production exclusion and verification scope in Laravel Rust.
---

# Review a Cargo dependency graph

- Capture `auditor:context --manifest-path Cargo.toml` from a project with a current lockfile and populated local Cargo cache. Use `--target` for a specific target triple and repeat with the same scope for comparison.
- Correlate package versions, dependency kinds, enabled features and workspace membership with the application's actual build. Cargo metadata's default-feature resolution and an enabled Auditor command can represent different build configurations.
- Check the ordinary application dependency tree and command list with its production build flags. An optional crate can remain in `Cargo.lock` even when no Auditor code is in the build.
- Verify an advisory against the resolved version and supported configuration before assigning severity. Dependency presence alone does not establish reachability or a verified consequence.
