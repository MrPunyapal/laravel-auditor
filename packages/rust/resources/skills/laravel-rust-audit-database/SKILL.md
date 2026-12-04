---
name: laravel-rust-audit-database
description: Review migrations, schema and database behavior in Laravel Rust using read-only evidence.
---

# Review database changes

- Capture catalog metadata with `auditor:context --connection NAME` against a disposable or read-only development connection. Record the driver, alias and PostgreSQL search path used for comparison.
- Compare declared migration files, native registered migrations and recorded applied names as distinct evidence. Inspect `auditor:migration-risk --source-root .` for structural review candidates and read the actual code at the returned references.
- Laravel Rust 0.2.0 declares migrations with `laravel::db::migrations!(fn migrations = "database/migrations");` at module scope. Confirm the generated function is passed to the application builder; Auditor's registered evidence comes from the framework registry, not from inferring macro expansion.
- Verify native types, nullability, generated fields, indexes and foreign-key pairing. Inspect missing or partial catalog metadata directly on a safe fixture before drawing conclusions. Avoid collecting row values, defaults, migration SQL or connection credentials into observations.
- Verify blocking, transaction behavior and data-change consequences against the actual backend and deployment conditions. A syntactic operation cannot establish locking duration, rollback safety or deployment readiness.
