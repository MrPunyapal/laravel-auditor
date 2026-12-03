# Laravel Auditor for Rust (work in progress)

Unpublished, incomplete development branch. The portable observation reader and
comparison engine are the first implementation slice. No Laravel integration,
collector, or release is claimed. Do not publish.

The reader validates the canonical schema and semantic rules. It is not a
privacy sanitizer; callers must establish the same application and environment.

Run from the repository root:

```sh
python3 packages/sync-native-resources.py --check
cargo fmt --manifest-path packages/rust/Cargo.toml --check
cargo test --manifest-path packages/rust/Cargo.toml
cargo clippy --manifest-path packages/rust/Cargo.toml --all-targets -- -D warnings
```

Repository integration tests read the shared fixtures directly; they are not
included in the package archive, so packaged library unit tests do not require
a parent repository. The package contains
byte-preserving copies of canonical resources. No runtime Python or network
retrieval is intended. Tests and compilation require a real Rust toolchain and
are not yet verified. Framework integration, collection, commands, database
matrix, production exclusion, packaging and agent resources remain to be done.
