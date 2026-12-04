---
title: Methodology and evidence contracts
description: Shared audit workflow, confidence, disclosure and portable evidence boundaries.
order: 3
slug: methodology
---

## Workflow

1. Discover deterministic evidence about the application and its available collectors.
2. Scope the relevant audit domains; explicitly record unavailable or excluded evidence.
3. Investigate source and collected facts. Trace the actual application behavior, not assumed framework defaults.
4. Verify suspected consequences using independent evidence where possible.
5. Report structured findings with evidence, severity, confidence and a recommendation.

## Severity and confidence

Severity expresses the consequence of a finding; confidence expresses how strongly available evidence supports it. Do not inflate severity to compensate for uncertainty. A structural change, migration signal or missing observation is not sufficient to establish an exploitable defect.

## Artifact contracts

The repository owns canonical [portable observation contracts](https://github.com/MrPunyapal/laravel-auditor/tree/main/contracts) and [finding/report/baseline schemas](https://github.com/MrPunyapal/laravel-auditor/tree/main/resources/auditor/schema). PHP snapshots and PHP change-review artifacts are separate from native portable observation v1. Native review envelopes also differ; see [PHP findings](../php/findings.md), [Rust review](../rust/change-review.md), and [Go review](../go/change-review.md).

Portable comparisons require matching producer language/framework, scope and observed sections. Use the same application and intended environment. Partial, failed, unsupported and not-requested sections cannot establish absence of changes. A comparison is not a clean audit, and an absent finding ID is not proof of remediation.

## Privacy and disclosure

Audit only trusted development applications. Boot may execute application code. Prefer read-only accounts or disposable fixtures where supported. Do not export credentials, application rows, raw source or raw driver errors. Application-controlled identifiers, route literals, dependency identities and caller-supplied findings can still be sensitive. Review artifacts and configured disclosure policies before sharing them.

See [architecture and compatibility](architecture.md) for ownership and implementation-specific evidence boundaries.
