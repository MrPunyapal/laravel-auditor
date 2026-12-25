# Portable structural observation v1

Repository contract for planned native producers; not a released PHP command. The canonical [JSON Schema](observation-v1.schema.json) uses Draft 2020-12. Existing finding/report/baseline/change-review schemas in resources/auditor/schema remain canonical. PHP snapshot and snapshot-diff v1 are independent, unchanged formats.

## Coverage and comparison

All sections are explicit: routes, route_order, schema, dependencies, authorization, migrations. Scope is a stable, non-sensitive label for a documented boundary (registered routes, connection alias plus driver/schema selection, installed versus locked graph and feature/build scope, declarations versus runtime registration). A label must mean the same boundary in both observations; producers document scope vocabulary and never reuse labels for different filters. Callers additionally establish same project/application and intended environment. Framework and producer versions are required and may change between observations.

- observed: successfully collected in scope; [] is observed empty.
- partial: valid but incomplete evidence, with machine-readable reason.
- unsupported: capability unavailable; no records.
- not_requested: deliberately omitted; no records.
- failed: collection failed; no records. Never embed raw exceptions.
- Partial sections may contain only unambiguous valid records; omit collisions and mark partial with ambiguous_identity. Duplicate normalized identities are invalid even in partial sections.

Reject invalid JSON, unknown format/version, schema violations and duplicate normalized identities before comparison. Require known fields; null is explicit, not a missing key. Unknown ordinary fields are invalid. Optional top-level extensions accepts namespaced x-* boolean/integer/null values only; ignore for comparison. All numeric tokens in portable input use JSON integer syntax (no decimal point or exponent); schema integer semantics alone do not enforce this lexical requirement. Extension integers are limited to the exact portable range -9007199254740991 through 9007199254740991. No raw native payload. Future richer extensions require contract evolution. Producers must not emit sensitive values even in allowed fields.

Compare per section: if both not_requested return only status not_requested; otherwise any non-observed side returns only incomplete; observed inputs with different language/framework or scope return only incomparable; otherwise return status compared, added, removed, modified (arrays of identity tuples), order_changed (boolean, false outside route_order). No global clean/safe verdict. A compared empty result means unchanged in scope only. Structural changes are not findings, verified vulnerabilities or deployment safety conclusions.

Identity tuples (JSON arrays, not concatenated strings):
- routes/route_order: [domain, uri, methods]; methods are sorted, unique uppercase token sets.
- schema: [kind, connection, driver, schema, table] plus name for column/index/foreign_key.
- dependencies: [ecosystem, package, version, source.kind, source.alias]. Version/source identity changes are additions/removals, not speculative pairing; changed replacement target on same identity is modified.
- authorization/migrations: [kind, reference].

Compare normalized record values ignoring object key order. Sort methods, constraint_parameters, scopes and features as sets (duplicates invalid); preserve middleware and index/FK column order. Sort unordered records and output identities by UTF-8 byte order of compact JSON encoding of the tuple (non-ASCII unescaped, slash unescaped, standard JSON escapes for quote, backslash and controls, no Unicode normalization). Strings must contain Unicode scalar values; reject unpaired surrogate escapes so readers cannot disagree about UTF-8 encoding or ordering. Route order is a sequence: compare relative order of shared identities so additions/removals alone do not imply reorder. When routes and route_order are observed with equal scope they must enumerate identical identities. Producers serialize with sorted object keys, no incidental timestamps; comparison is semantic, not whitespace dependent. Native readers must reject duplicate JSON object keys at input boundaries.

## Native metadata boundaries

Routes preserve native URI patterns, domain, optional name/handler, declared or route-resolved middleware (scope distinguishes them), fallback, method semantics and constrained parameter names. Null domain/name means none in observed metadata; null handler means no safe stable identifier; null middleware/fallback/constraint_parameters or unknown method_semantics requires partial. Preserve literal * with wildcard (or unknown) semantics; do not expand ANY/wildcards or implicit HEAD without verified framework behavior. Constraint names do not encode regex behavior; mark partial if that matters to scope. Do not claim global/effective middleware completeness or matching equivalence. Never serialize sensitive middleware arguments.

Schema is flat structural metadata for logical connection aliases; no physical database names, defaults, row data, SQL expressions or credentials. PostgreSQL schema identity is required for observed records. Null schema elsewhere means no applicable namespace; unknown relevant metadata means partial. Preserve native types without coercion; redact types with sensitive literals and mark partial. Preserve index columns, unique/primary flags, FK column pairing, actions and target schema. Unknown nullability, generated/hidden state, index flags or referential actions require partial. FK arity must match. Partial/expression indexes, cross-database FKs, unsupported generated metadata and unrepresentable identities require partial; omit unrepresentable records. V1 does not represent all database semantics.

Dependencies are resolved package observations, not checksums or manifest guesses. Scopes are ecosystem-specific, not equivalent across ecosystems; null/unknown scope or unknown direct/source status requires partial. Features/workspace null means not applicable or not captured within documented scope; if requested and unknown, mark partial. Use opaque stable non-sensitive source aliases, not URLs or absolute paths. For Git sources the alias must distinguish the resolved immutable revision as well as the repository identity: the same declared version at a different commit is a different resolved dependency. Use a stable sanitized alias (or non-sensitive digest), and mark coverage partial when the resolved revision is unknown. Registry alias may be null if the default registry needs no separate identity. Git/local sources require a stable safe alias for observed coverage; unknown material source identity requires partial. Replacement null means no observed replacement in scope; unknown replacement coverage is partial. Cargo multiple versions and Go replacements remain distinct. Go checksums are not resolution metadata. Composer's current direct installed list does not prove transitive graph completeness.

Authorization and migrations start with minimal typed references, not universal registries. References are safe logical identifiers or repository-relative source references, not raw source. Separate ability/policy declarations, call sites and runtime registrations. Separate migration declarations, registered and applied migrations. Unknown state is not absence. Document scope and capability gaps; metadata never implies actual authorization decisions or deployment safety.

## Evolution

Package and contract versions are independent. Freeze v1 semantics once adopted; breaking field/identity/meaning changes require a new format version and fixtures. Reject unsupported versions. Do not loosen existing PHP formats. Unknown safe extension keys are ignored, not evidence. Shared changes require all affected native implementations to run their own conformance tests. [Fixtures](../conformance/README.md) are synthetic, not actual framework integration proof.

## Research

[Comparing supplied Laravel event listings](research/native-event-listings.md) proposes a separate companion artifact for Rust and Go. Portable observation v1 stays unchanged.
