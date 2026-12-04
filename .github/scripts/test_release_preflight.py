import io
import json
import unittest
import urllib.error
import urllib.parse

from release_preflight import EXPECTED_REPOSITORY, PreflightError, preflight


class MockResponse(io.BytesIO):
    def __enter__(self):
        return self

    def __exit__(self, *_args):
        self.close()


class ReleasePreflightTest(unittest.TestCase):
    def run_case(self, case):
        calls = 0

        def open_url(request, timeout=30):
            nonlocal calls
            calls += 1
            candidate = urllib.parse.urlparse(request.full_url).path.rsplit("/", 1)[-1]
            if case == "timeout":
                raise TimeoutError("synthetic timeout")
            if case == "unavailable":
                raise OSError("synthetic network unavailable")
            if case == "http_error":
                raise urllib.error.HTTPError(request.full_url, 503, "unavailable", {}, None)
            if case == "both_absent" or (case == "one_existing" and calls == 2):
                raise urllib.error.HTTPError(request.full_url, 404, "not found", {}, None)

            versions = [{"num": "0.0.1", "yanked": False}]
            crate = {
                "id": "laravel-auditor" if case == "alias_identity" and candidate == "laravel_auditor" else candidate,
                "repository": EXPECTED_REPOSITORY,
            }
            data = {"crate": crate, "versions": versions}
            if case in ("duplicate_published", "duplicate_yanked"):
                data["versions"] = [{"num": "0.1.0", "yanked": case == "duplicate_yanked"}]
            if case == "conflicting_repository":
                crate["repository"] = "https://example.invalid/other"
            if case == "missing_repository":
                crate.pop("repository")
            if case == "repository_number":
                crate["repository"] = 4
            if case == "missing_identity":
                crate.pop("id")
            if case == "conflicting_identity":
                crate["id"] = "another-crate"
            if case == "missing_versions":
                data.pop("versions")
            if case == "null_versions":
                data["versions"] = None
            if case == "object_versions":
                data["versions"] = {"0.1.0": {"num": "0.1.0", "yanked": False}}
            if case == "string_version_item":
                data["versions"] = ["0.0.1"]
            if case == "missing_version_number":
                data["versions"] = [{"yanked": False}]
            if case == "null_version_number":
                data["versions"] = [{"num": None, "yanked": False}]
            if case == "invalid_version_number":
                data["versions"] = [{"num": "not-a-version", "yanked": False}]
            if case == "empty_versions":
                data["versions"] = []
            if case == "malformed_crate":
                data["crate"] = "not-an-object"
            if case == "malformed_top":
                data = []
            if case == "invalid_json":
                return MockResponse(b"{ invalid json")
            if case == "duplicate_response_versions":
                data["versions"] = [
                    {"num": "0.0.1", "yanked": False},
                    {"num": "0.0.1", "yanked": True},
                ]
            if case == "missing_yanked_status":
                data["versions"] = [{"num": "0.0.1"}]
            return MockResponse(json.dumps(data).encode())

        if case in ("both_absent", "one_existing", "empty_versions", "alias_identity"):
            preflight("laravel-auditor", "0.1.0", open_url)
            return
        with self.assertRaises(PreflightError):
            preflight("laravel-auditor", "0.1.0", open_url)

    def test_registry_scenarios(self):
        expected_failures = {
            "duplicate_published", "duplicate_yanked", "conflicting_repository",
            "missing_repository", "repository_number", "http_error", "timeout",
            "unavailable", "invalid_json", "malformed_top", "malformed_crate",
            "missing_versions", "null_versions", "object_versions", "string_version_item",
            "missing_version_number", "null_version_number", "invalid_version_number",
            "missing_identity", "conflicting_identity", "duplicate_response_versions",
            "missing_yanked_status",
        }
        scenarios = {
            "both_absent", "one_existing", "empty_versions", "alias_identity", *expected_failures,
        }
        self.assertEqual(26, len(scenarios))
        for scenario in sorted(scenarios):
            with self.subTest(scenario=scenario):
                self.run_case(scenario)
        print(f"Validated {len(scenarios)} registry response scenarios")

    def test_unknown_crate_name_is_rejected_before_network_access(self):
        with self.assertRaises(PreflightError):
            preflight("unexpected-crate", "0.1.0", lambda *_args, **_kwargs: self.fail("network called"))


if __name__ == "__main__":
    unittest.main()
