---
title: Installation and production builds
description: Install Laravel Auditor for Rust and keep its provider out of production builds.
order: 2
slug: installation
---

## Install with Cargo

[`laravel-auditor` 0.4.1](https://crates.io/crates/laravel-auditor/0.4.1) supports Laravel Rust `>=0.5.0, <0.6.0` and Rust 1.99 or later. For Laravel Rust 0.4.x, keep [Auditor 0.3.0](https://crates.io/crates/laravel-auditor/0.3.0); for 0.2.x, keep Auditor 0.2.1. Auditor 0.1.0 remains available for applications pinned to Laravel Rust 0.1.5.

Add the crate as an optional dependency and enable the SQLite collector when needed. Choose `database-postgres` or `database-mysql` for those drivers, or omit database features for route, source and Cargo evidence only:

```toml
[dependencies]
laravel-auditor = { version = "=0.4.1", optional = true, features = ["database-sqlite"] }
```

For monorepo development, use this path dependency in place of the crates.io version requirement:

```toml
[dependencies]
laravel-auditor = { path = "../laravel-auditor/packages/rust", optional = true, features = ["database-sqlite"] }
```

Keep the application feature so production builds can exclude Auditor:

```toml
[features]
auditor = ["dep:laravel-auditor"]
```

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
