import unittest

from go_release_preflight import first_version, is_release_candidate


class GoReleasePreflightTests(unittest.TestCase):
    def test_documentation_metadata_change_is_not_a_new_release(self):
        base = "## [v0.2.1]\n\n- Correct package README.\n"
        candidate = "## [v0.2.1](https://example.test/release) — 2026-12-06\n\n- Correct package README.\n"
        self.assertFalse(is_release_candidate(candidate, base))

    def test_version_bump_remains_a_release_candidate(self):
        base = "## [v0.2.0]\n"
        candidate = "## [v0.2.1] — 2026-12-06\n"
        self.assertTrue(is_release_candidate(candidate, base))

    def test_manual_preflight_without_base_remains_strict(self):
        self.assertTrue(is_release_candidate("## [v0.2.1]\n", None))

    def test_malformed_heading_is_rejected(self):
        with self.assertRaises(ValueError):
            first_version("## [Unreleased]\n")


if __name__ == "__main__":
    unittest.main()
