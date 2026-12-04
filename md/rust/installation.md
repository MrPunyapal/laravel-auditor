---
title: Installation and production builds
description: Install the released crate or test the unpublished 0.2.0 candidate, and register it only in development builds.
order: 2
slug: installation
---

## Install with Cargo

The published crate is `laravel-auditor` 0.1.0 and requires exactly Laravel Rust 0.1.5 (`=0.1.5`). The 0.2.0 candidate supports Laravel Rust 0.2.x and is not published to crates.io. Do not use the candidate registry version until a release is authorized and verified.

For the released 0.1.0 package, add it as an optional dependency:

```toml
[dependencies]
laravel-auditor = { version = "=0.1.0", optional = true }
```

To test the unpublished 0.2.0 candidate from a local Auditor checkout, use a path dependency. This example enables SQLite; choose `database-postgres` or `database-mysql` for those drivers, or omit database features for route, source and Cargo evidence only.

```toml
[dependencies]
laravel-auditor = { path = "../laravel-auditor/packages/rust", optional = true, features = ["database-sqlite"] }

[features]
auditor = ["dep:laravel-auditor"]
```

Keep the application feature shown above so production builds can exclude Auditor.

In the official application's `src/app.rs`, register the provider on its existing builder.

```rust
let builder = laravel::Application::configure();
#[cfg(feature = "auditor")]
let builder = builder.with_providers(|providers| {
    providers.add(laravel_auditor::AuditorServiceProvider);
});
// Continue the application's existing builder chain with `builder`.
```

Keep the application feature out of default and production build configurations. A dependency in `Cargo.lock` can be inactive. Check the resolved production tree with `cargo tree --edges normal,build` and check the application's `list` output with its production build flags. `--all-features` includes Auditor when the application declares it. A portable-only library consumer can use `default-features = false` without Laravel.

After registration, verify commands with `cargo run --quiet --features auditor -- list`, then [capture a first observation](context.md).
