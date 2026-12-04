# Documentation hub validation

The Docsmith v0.5.1 source was reviewed before migration. Its hub builder emits entry-specific pages and search indexes, but its root redirect does not honor a project base path, its switcher doubles the base prefix, and edit/OG/sitemap/LLM metadata omit the hub slug. The Auditor finalizer addresses those integration issues without modifying Docsmith. Verify these workarounds against the actual resolved dependency; remove them when upstream behavior is experimentally verified.

The build retains the existing generated site until the documentation workflow regenerates it. Do not hand-edit generated HTML. Root sitemap and AI-readable exports aggregate the four entries; search UI remains entry-local. Old routes are deterministic relative redirects preserving query strings and fragments with JavaScript; the no-JS fallback does not preserve them. Former root OG files are retained for old external references; newly captured images are one cover per hub (the existing `scope: all` configuration).

The PR-only `docs-hub-check` workflow runs independently of the PHP test matrix: both base paths, existing-output migration, two builds, static checks and Playwright screenshots; the project case also captures OG images. It uploads evidence for inspection. It does not deploy or commit generated output.

## Required gates before merging

- Run `DOCS_CAPTURE_OG=0 composer docs:build` twice and compare all generated files. Run `python3 resources/docs/validate-hub.py` after each build. Verify a clean build as well as migration from the existing tracked site. Test both the default project subpath and root deployment.
- Serve the generated output at the configured base path. Use desktop and mobile browsers to verify root redirect, every hub switcher option, active navigation, search, previous/next, light/dark mode, copy buttons and internal links/anchors. Test old URL query strings and fragments. Inspect edit links, canonical URLs, sitemap and AI exports.
- Run a capture-enabled build and verify per-entry OG images. Capture-disabled builds do not advertise missing images.
- Review all native commands and examples against the published packages and verified consumer experiments. Run relevant archive/isolation tests. Compare claims to actual implementation, and keep native registry READMEs self-contained.
- Check CI and independently review the complete candidate before merge. Do not publish tags or packages.

Source ownership: existing PHP guides were moved, not rewritten wholesale; shared architecture, roadmap and contribution/release guidance belong to Overview. Native website guides are derived from package READMEs, which intentionally remain detailed until the website is verified; consolidate duplicated narrative only after successful migration. Embedded resources and schemas remain canonical and untouched.
