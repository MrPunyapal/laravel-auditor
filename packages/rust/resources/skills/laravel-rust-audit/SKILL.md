---
name: laravel-rust-audit
description: Review a Laravel Rust application using booted structural context and verified source evidence.
---

# Audit a Laravel Rust application

- Establish the application, framework version, environment and requested domains. Use the application's optional `auditor` feature in a development environment.
- The supported framework range is `>=0.5.0, <0.6.0`. Laravel Rust 0.5.0 uses `laravel::db::migrations!` as a module-level declaration. Use the app's existing generated migration function and registry when tracing applied behavior.
- Request only the necessary evidence from `auditor:context`. Use `--routes` when route patterns are needed and `--source-root .` for authorization declaration and call-site candidates. Compare only observations with matching scope and project context.
- Trace routes through registration, route and global middleware, request validation, policy calls and data access. A named middleware type or syntactic policy call alone does not establish how a request is handled. Verify framework behavior and use focused native tests where consequences depend on runtime behavior.
- Authorization records are syntax candidates only. The 0.5.0 policy and `authorize` APIs retain the same forms, but collected calls do not establish ability dispatch, policy registration or a runtime decision. Treat partial, failed and unsupported sections as gaps. A missing route or declaration in those sections is not negative evidence.
- Keep one stable finding ID per verified concern. Record severity and confidence independently, cite compact repository-relative references, and explain the impact, recommendation and verification. Keep credentials, payloads and personal data out of evidence.
- Use `auditor:report` for the shared JSON format and `auditor:baseline` for same-scope comparisons. Create a version 2 baseline with `--with-status` when lifecycle history matters.
- Use `auditor:review before.json after.json` to compare saved portable observations in one native review envelope. Add `--findings`, and optionally `--baseline` and `--migration-risk`, only for matching artifacts. Treat incomplete or incomparable sections as evidence gaps and never interpret an absent baseline finding as proof of remediation.
- To describe local Git conditions, add `--git-base <revision> --git-head <revision>` to the review. Inspect the separate checkout ID, working-tree state and reasons for incomplete provenance. Dirty or shallow checkouts require care. Git metadata does not authenticate the supplied observations. Use `--format text` for a readable review.
- Use `auditor:ci --findings findings.json` as an opt-in threshold gate. Baseline mode checks new open findings; regression mode requires a version 2 status-aware baseline. Invalid findings or baselines must remain failures, and a successful gate only reflects the supplied findings and scope.
