# Contribution Guide

Thank you for considering contributing to Laravel Auditor! Please review the following guidelines before submitting a pull request.

For significant changes, please open an issue first so we can discuss the approach.

## Process

1. Fork the project
2. Create a new branch
3. Code, test, commit, and push
4. Open a pull request detailing your changes

## Guidelines

- Ensure the coding style passes by running `composer lint`.
- Send a coherent commit history, making sure each commit in your pull request is meaningful.
- You may need to [rebase](https://git-scm.com/book/en/v2/Git-Branching-Rebasing) to avoid merge conflicts.
- Please remember that we follow [SemVer](http://semver.org/).

## Setup

Clone your fork, then install the dev dependencies:

```bash
composer install
```

## Lint

Lint your code:

```bash
composer lint
```

## Tests

Run all tests:

```bash
composer test
```

## Documentation

Markdown source lives in the four independent hub directories under `md/`: `overview/`, `php/`, `rust/` and `go/`. Generate the static site with Docsmith:

```bash
composer docs:build
```

The docs build also generates per-page Open Graph cards within each hub. These need Node.js,
Playwright, and capturist installed once:

```bash
npm install
npx playwright install chromium
```

Set `DOCS_CAPTURE_OG=0` to skip Open Graph image capture (for example, in
environments without Node.js).

## Multi-language foundation

See [architecture and native handoff](../md/overview/architecture.md), [portable contract](../contracts/README.md) and [conformance](../conformance/README.md). Run the repository-only conformance check for shared changes. PHP v0.8.0, Rust 0.1.0 and Go v0.1.0 are independently published.
