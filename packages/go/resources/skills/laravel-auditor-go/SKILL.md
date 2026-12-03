---
name: laravel-auditor-go
description: Review changes in a Laravel Go application with native Auditor evidence. Use for route and middleware, authorization, schema and migrations, module dependencies, and findings review.
---

Run the application with its development-only Auditor build tag. See the package README for package registration and evidence scope configuration.

1. Capture selected evidence with `auditor:snapshot`. Compare saved observations from the same app and scope using `auditor:compare BEFORE AFTER`. Check coverage before drawing conclusions.
2. Inspect route grouping, middleware order and global middleware in registration code. Check authorization calls where data or actions are exposed. Verify guards and policy outcomes with the application's Go tests.
3. Review migration declarations, registered and applied names separately. Run `auditor:migration-risk DRIVER` for selected source. Verify locking, transaction behavior and data handling against a representative database fixture.
4. Read the resolved Go module list with its workspace and replacements in mind. Confirm the deployment build tags and package imports separately.
5. Write evidence-backed findings using `finding.schema.json`. Use `auditor:report`, `auditor:baseline` and `auditor:review` on complete, explicitly selected artifacts. Keep IDs stable and distinguish a missing finding from a verified fix.

See [methodology.md](methodology.md) for severity, confidence and verification. Limit collected data to approved structural metadata. Keep credentials, database values, SQL expressions, private paths and raw source out of shared artifacts.
