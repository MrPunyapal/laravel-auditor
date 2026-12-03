# Shared evidence-first methodology

- Gather deterministic facts in requested scope; respect incomplete and unavailable evidence.
- Use concrete verifiable references. Distinguish observation, structural change, risk hypothesis and verified consequence.
- Verify installed framework/dependency behavior; never infer exploitability, performance gains or deployment safety solely from patterns.
- Use existing severity (critical, high, medium, low, info) and confidence (confirmed, high, medium, low) independently. Confirmed requires sufficient verified evidence. Style preferences are low/info or omitted.
- Explain consequence, evidence, recommendation and verification. Keep finding IDs stable. Absent baseline findings do not prove remediation.
- Audit read-only by default. Limit source and data collection; never collect secrets or row data for portable observations. Preserve scope and uncertainty.
- Prefer fewer meaningful findings; verify behavioral equivalence before optimization and references before dead-code/duplication claims.

This language-independent contributor policy derives from existing PHP guidelines, not a drop-in replacement for PHP skills or an agent integration. PHP resources remain canonical for released PHP behavior. Native skill authors consume this policy and existing shared finding schemas while writing framework-specific guidance.
