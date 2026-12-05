#!/usr/bin/env python3
"""Regression tests for native registry README installation instructions."""

import unittest

from check_registry_archive_readme import validate_go_readme, validate_rust_readme


RUST = """## Install with Cargo
```toml
[dependencies]
laravel-auditor = { version = \"=0.2.1\", optional = true }
```
For monorepo development, use a path dependency in place of the version requirement.
"""
GO = """## Install the module
```sh
go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1
```
For development, use a local replacement.
"""
RUST_LOCAL_DEV = """For monorepo development, use a path dependency:
```toml
[dependencies]
laravel-auditor = { path = "../packages/rust" }
```
"""
GO_LOCAL_DEV = """For monorepo development, use a local replacement:
```sh
go mod edit -replace=github.com/MrPunyapal/laravel-auditor/packages/go=../packages/go
```
"""


class RegistryReadmeTest(unittest.TestCase):
    def test_correct_registry_installation_examples(self):
        validate_rust_readme(RUST, "0.2.1")
        validate_go_readme(GO, "0.2.1")

    def test_rejects_wrong_installation_versions(self):
        with self.assertRaisesRegex(ValueError, "registry version"):
            validate_rust_readme(RUST.replace("=0.2.1", "=0.2.0"), "0.2.1")
        with self.assertRaisesRegex(ValueError, "registry version"):
            validate_go_readme(GO.replace("@v0.2.1", "@v0.2.0"), "0.2.1")

    def test_go_install_must_be_in_the_first_shell_block(self):
        later_install = GO.replace(
            "go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1",
            "go mod tidy",
        ) + "\n```sh\ngo get github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1\n```\n"
        with self.assertRaisesRegex(ValueError, "registry version"):
            validate_go_readme(later_install, "0.2.1")

    def test_go_primary_install_requires_a_standalone_command(self):
        command = "go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1"
        wrong = command.replace("@v0.2.1", "@v0.2.0")
        examples = (
            f"# {command}",
            f'echo "{command}"',
            f"{wrong}\n# {command}",
            f'{wrong}\necho "{command}"',
            f"{wrong}\n{command}",
            f"{command}\n{wrong}",
            f"{command} && false",
            command.replace("go get", "go\nget"),
        )
        for example in examples:
            with self.subTest(example=example), self.assertRaisesRegex(ValueError, "registry version"):
                validate_go_readme(GO.replace(command, example), "0.2.1")

    def test_go_primary_install_allows_horizontal_whitespace(self):
        validate_go_readme(GO.replace("go get ", "  go\tget  "), "0.2.1")

    def test_rust_primary_dependency_must_name_the_auditor_crate(self):
        for package in ("unrelated-crate", ""):
            with self.subTest(package=package), self.assertRaisesRegex(ValueError, "package name"):
                validate_rust_readme(RUST.replace("optional = true", f'package = "{package}", optional = true'), "0.2.1")
        validate_rust_readme(RUST.replace("optional = true", 'package = "laravel-auditor", optional = true'), "0.2.1")

    def test_rust_primary_dependency_rejects_non_crates_io_sources(self):
        examples = (
            'version = "=0.2.1", path = "../packages/rust"',
            'version = "=0.2.1", git = "https://example.invalid/laravel-auditor"',
            'version = "=0.2.1", registry = "private-registry"',
            'version = "=0.2.1", registry-index = "https://example.invalid/index"',
        )
        for source in examples:
            with self.subTest(source=source), self.assertRaisesRegex(ValueError, "alternate source"):
                validate_rust_readme(
                    RUST.replace('version = "=0.2.1", optional = true', f"{source}, optional = true"),
                    "0.2.1",
                )

    def test_rejects_stale_publication_status(self):
        with self.assertRaisesRegex(ValueError, "publication status"):
            validate_rust_readme(RUST + "This release is not published yet.", "0.2.1")
        with self.assertRaisesRegex(ValueError, "publication status"):
            validate_rust_readme(RUST + "This release is not published to crates.io.", "0.2.1")
        with self.assertRaisesRegex(ValueError, "publication status"):
            validate_go_readme(GO + "This is an unpublished candidate.", "0.2.1")
        with self.assertRaisesRegex(ValueError, "publication status"):
            validate_go_readme(GO + "This release is not yet available.", "0.2.1")

    def test_rejects_local_only_primary_installation(self):
        local_rust = RUST.replace('version = "=0.2.1"', 'path = "../packages/rust"')
        with self.assertRaisesRegex(ValueError, "local or alternate source"):
            validate_rust_readme(local_rust, "0.2.1")
        local_go = GO.replace("go get github.com/MrPunyapal/laravel-auditor/packages/go@v0.2.1", "go mod edit -replace=github.com/MrPunyapal/laravel-auditor/packages/go=../packages/go")
        with self.assertRaisesRegex(ValueError, "local replacement"):
            validate_go_readme(local_go, "0.2.1")

    def test_secondary_local_development_instructions_remain_allowed(self):
        validate_rust_readme(RUST + RUST_LOCAL_DEV, "0.2.1")
        validate_go_readme(GO + GO_LOCAL_DEV, "0.2.1")


if __name__ == "__main__":
    unittest.main()
