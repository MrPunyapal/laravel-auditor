## Laravel Auditor

For Laravel audits and reviews, invoke `laravel-audit` first, then the relevant domain skill. Use Boost for framework context. Stay read-only. Never edit application code, run mutating commands or apply fixes during an audit.

Call `review_scope` first. Read only `scope` (changed and related files). Filter context tools to symbols found there. Audit the whole application only on explicit request.
- `available: false` means unknown scope. Report the reason.
- `truncated: true` means partial coverage. Disclose the limit.
- An available, untruncated empty result means no in-scope changes. Ignored edits may exist. Stop the scoped review.

Before reporting, check the rule's evidence and false-positive criteria. Cite concrete files, lines, routes or config and explain the consequence. Verify high-severity claims. Separate hypotheses from confirmed behavior. Never infer exploitability or a clean security result from missing or incomplete evidence, including an unavailable Composer audit.
