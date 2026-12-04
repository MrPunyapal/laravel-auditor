# Documentation hub validation

The documentation CI resolves Docsmith v0.5.3 under the existing `^0.5.1` constraint. Comparing v0.5.1 to v0.5.3 confirms that `Builder` and `SiteBuilder`, the sources relevant to the hub integration, are unchanged. The resolved hub builder emits entry-specific pages and search indexes, but its root redirect does not honor a project base path, its switcher duplicates the base prefix, and its edit, Open Graph, sitemap, and LLM metadata omit the hub slug. The Auditor finalizer adapts those outputs. Recheck these workarounds when an upstream release changes the relevant code.

The migration build starts over the existing generated site, then validates all 31 canonical pages and 19 compatibility redirects. Two clean builds are SHA-256 compared, and neither build's generated HTML is edited by hand. Root sitemaps and AI-readable exports aggregate the four entries; search remains entry-local. JavaScript compatibility redirects preserve queries and fragments, including old homepage anchors and paths requested with or without a trailing slash. The non-JavaScript meta-refresh/link fallback reaches the new page but cannot preserve arbitrary query strings or fragments on static hosting. Former root Open Graph files remain for old external references; newly captured images use the existing `scope: all` configuration and produce one cover per hub.

The PR-only `docs-hub-check` workflow runs independently of the PHP test matrix: both base paths, existing-output migration, two builds, static checks and Playwright screenshots; the project case also captures OG images. It uploads evidence for inspection. It does not deploy or commit generated output.

## Required gates before merging

- Run `DOCS_CAPTURE_OG=0 composer docs:build` twice and compare all generated files. Run `python3 resources/docs/validate-hub.py` after each build. Verify a clean build as well as migration from the existing tracked site. Test both the default project subpath and root deployment.
- Serve the generated output at the configured base path. Use desktop and mobile browsers to verify root redirect, every hub switcher option, active navigation, search, previous/next, light/dark mode, copy buttons and internal links/anchors. Test old URL query strings and fragments. Inspect edit links, canonical URLs, sitemap and AI exports.
- Run a capture-enabled build and verify per-entry OG images. Capture-disabled builds do not advertise missing images.
- Review all native commands and examples against the published packages and verified consumer experiments. Run relevant archive/isolation tests. Compare claims to actual implementation, and keep native registry READMEs self-contained.
- Check CI and independently review the complete candidate before merge. Do not publish tags or packages.

Source ownership: existing PHP guides were moved, not rewritten wholesale; shared architecture, roadmap and contribution/release guidance belong to Overview. Native website guides are derived from package READMEs, which intentionally remain detailed until the website is verified; consolidate duplicated narrative only after successful migration. Embedded resources and schemas remain canonical and untouched.
