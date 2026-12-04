---
title: Packaging and troubleshooting
description: Verify the Rust package and check production exclusion and evidence prerequisites.
order: 5
slug: validation
---

## Validation and packaging

Run the following from the repository root. The packaged-crate test clones pinned official applications for Laravel Rust 0.1.5 and 0.2.0 and installs the extracted crate from outside the repository. Its SQLite fixture runs locally by default. CI adds PostgreSQL 16, MySQL 8.4 and MariaDB 11.8 fixtures, including restricted views of catalog metadata and migration ledgers.

```sh
python3 packages/sync-native-resources.py --package rust --check
cargo +1.99.0 fmt --manifest-path packages/rust/Cargo.toml --check
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --all-features
cargo +1.99.0 test --manifest-path packages/rust/Cargo.toml --no-default-features
cargo +1.99.0 clippy --manifest-path packages/rust/Cargo.toml --all-targets --all-features -- -D warnings
cargo +1.99.0 package --manifest-path packages/rust/Cargo.toml
python3 packages/rust/tests/consumer.py packages/rust/target/package/laravel-auditor-0.2.0.crate --framework-version 0.2.0
```

Repository integration tests read canonical fixtures directly. The archive embeds the shared contracts and methodology plus Rust-specific skills. Python is only used by repository validation. The crate manifest permits crates.io publication only; packaging and verification do not publish. See the [release preparation guide](../overview/releasing.md).

## Troubleshooting

- Missing commands: confirm the application feature and provider registration.
- Cargo evidence unavailable: prepare the lockfile and cache and use a consistent manifest invocation context.
- Partial evidence: inspect scope and section state; do not treat it as unchanged.
