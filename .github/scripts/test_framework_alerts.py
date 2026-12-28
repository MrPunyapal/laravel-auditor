import unittest
from unittest.mock import patch

from framework_alerts import newer_lines, notify, supported


class FrameworkAlertTests(unittest.TestCase):
    @patch("framework_alerts.Path.read_text", return_value='[dependencies.laravel-rust]\nversion = "=0.7.0"')
    def test_rust_exact_pin(self, read_text):
        self.assertEqual(supported("rust"), (0, 7))

    def test_go_ignores_patches_and_prereleases_and_orders_numerically(self):
        data = "v0.4.9\nv0.10.2\nv0.10.12\nv0.5.0\nv0.11.0-rc.1\nv1.0.0"
        self.assertEqual(newer_lines("go", data, (0, 4)), {(0, 5): 0, (0, 10): 12, (1, 0): 0})

    def test_rust_skips_yanked_and_preview_releases(self):
        data = """{"vers":"0.4.1","yanked":false}
{"vers":"0.5.0","yanked":true}
{"vers":"0.6.0-beta.1","yanked":false}"""
        self.assertEqual(newer_lines("rust", data, (0, 4)), {})

    def test_empty_registry_is_an_error(self):
        with self.assertRaises(ValueError):
            newer_lines("go", "", (0, 4))

    @patch("framework_alerts.subprocess.run")
    def test_preview_deduplication_and_creation(self, run):
        args = ("go", (0, 4), {(0, 5): 2}, "owner/repo")
        notify(*args, [], False)
        notify(*args, ["Review Laravel Go 0.5.x compatibility"], True)
        run.assert_not_called()
        notify(*args, [], True)
        run.assert_called_once()
        self.assertIn("Review Laravel Go 0.5.x compatibility", run.call_args.args[0])
        self.assertIn("v0.5.2", run.call_args.args[0][-1])


if __name__ == "__main__":
    unittest.main()
