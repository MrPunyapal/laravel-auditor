"""Offline regression tests for the reviewed Rust upload. No GitHub or Cargo credentials."""
import os
from pathlib import Path
from shutil import which
from subprocess import run
import unittest
from unittest.mock import mock_open, patch

import rust_publish_gate as gate


CONTROL = "a" * 40
OWNER = {"id": 53343069, "login": "MrPunyapal"}
WORKFLOW = Path(__file__).resolve().parents[1] / "workflows/rust-publish.yml"


class PublishGateTests(unittest.TestCase):
    def setUp(self):
        self.review = {"type": "required_reviewers", "prevent_self_review": False,
                       "reviewers": [{"type": "User", "reviewer": OWNER}]}
        self.target = {"id": 42, "name": "rust-release"}
        self.environment = {**self.target, "can_admins_bypass": False,
                            "deployment_branch_policy": {"custom_branch_policies": True},
                            "protection_rules": [self.review]}
        self.branch = {"type": "branch", "name": "main"}
        self.approval = {"user": OWNER, "state": "approved", "environments": [self.target]}
        self.versions = [{"num": "0.4.1", "yanked": False}]
        self.owner = {"login": "MrPunyapal", "id": 451113}
        url = gate.API + "/environments/rust-release"
        self.responses = {
            gate.API + "/git/commits/" + gate.SOURCE: {"sha": gate.SOURCE, "tree": {"sha": gate.TREE}},
            url: self.environment,
            url + "/deployment-branch-policies": {"total_count": 1, "branch_policies": [self.branch]},
            gate.API + "/actions/runs/99/approvals": [self.approval],
            gate.CRATE + "/owners": {"users": [self.owner]},
            gate.CRATE: {"crate": {"id": "laravel-auditor", "max_version": "0.4.1"}, "versions": self.versions},
        }
        for number, name in gate.RUNS.items():
            self.responses[f"{gate.API}/actions/runs/{number}"] = {
                "id": number, "repository": {"id": 1332984685}, "head_sha": gate.SOURCE,
                "path": f".github/workflows/{name}.yml", "head_branch": "main",
                "event": "workflow_dispatch" if name == "release-preflight" else "push",
                "run_attempt": 1, "status": "completed", "conclusion": "success",
            }
        self.refs = CONTROL + "\trefs/heads/main"
        self.checkout = {("rev-parse", "HEAD"): gate.SOURCE, ("rev-parse", "HEAD^{tree}"): gate.TREE,
                         ("status", "--porcelain"): ""}
        self.enterContext(patch.dict(os.environ, {"GITHUB_SHA": CONTROL, "GITHUB_RUN_ID": "99",
                                                  "EXPECTED_ENVIRONMENT_ID": "42"}, clear=True))
        self.enterContext(patch.object(gate.sys, "argv", ["gate", "publish"]))
        self.enterContext(patch.object(gate, "get", side_effect=self.responses.__getitem__))
        self.enterContext(patch.object(gate, "git", side_effect=self.git))
        self.manifest = self.enterContext(patch.object(Path, "read_text", return_value='''[package]
name = "laravel-auditor"
version = "0.5.0"
publish = ["crates-io"]
repository = "https://github.com/MrPunyapal/laravel-auditor"
'''))
        self.preflight = self.enterContext(patch.object(gate.subprocess, "run"))

    def git(self, *args):
        if args[0] == "ls-remote":
            self.assertEqual(args[-2:], ("refs/heads/main", "refs/tags/rust/v0.5.0"))
            return self.refs
        return self.checkout[args]

    def test_verify_records_environment_before_approval(self):
        gate.sys.argv[1] = "verify"
        os.environ["GITHUB_OUTPUT"] = "output"
        del self.responses[gate.API + "/actions/runs/99/approvals"]
        with patch("builtins.open", mock_open()) as output:
            gate.main()
        output.assert_called_once_with("output", "a")
        output().write.assert_any_call("environment_id=42")

    def test_approved_release(self):
        gate.main()
        self.preflight.assert_called_once_with(
            [gate.sys.executable, "-I", ".github/scripts/release_preflight.py"], check=True)

    def test_source_tree_and_clean_checkout(self):
        for key in self.checkout:
            with self.subTest(key=key), patch.dict(self.checkout, {key: "wrong"}):
                self.assertRaises(SystemExit, gate.main)

    def test_environment_and_approval(self):
        for obj, change in [
            (self.environment, {"name": "staging"}), (self.environment, {"can_admins_bypass": True}),
            (self.branch, {"type": "tag"}), (self.branch, {"name": "*"}),
            (self.review, {"reviewers": [{"type": "User", "reviewer": dict(OWNER, id=1)}]}),
            (self.approval, {"state": "rejected"}), (self.approval, {"user": dict(OWNER, login="other")}),
            (self.target, {"id": 43}), (os.environ, {"EXPECTED_ENVIRONMENT_ID": "43"}),
        ]:
            with self.subTest(change=change), patch.dict(obj, change):
                self.assertRaises(SystemExit, gate.main)

    def test_wrong_or_stale_evidence(self):
        for number in (52252786136, 52252964793):
            evidence = self.responses[f"{gate.API}/actions/runs/{number}"]
            for change in [{"head_sha": CONTROL}, {"run_attempt": 2}, {"path": "wrong.yml"},
                           {"head_branch": "other"}, {"conclusion": "failure"}, {"status": "queued"},
                           {"event": "pull_request"}, {"id": 1}, {"repository": {"id": 1}}]:
                with self.subTest(run=number, change=change), patch.dict(evidence, change):
                    self.assertRaises(SystemExit, gate.main)

    def test_registry_and_owner(self):
        for change in [{"id": 1}, {"login": "other"}]:
            with patch.dict(self.owner, change):
                self.assertRaises(SystemExit, gate.main)
        with patch.dict(self.versions[0], yanked=True):
            self.assertRaises(SystemExit, gate.main)
        for yanked in (False, True):
            self.versions[1:] = [{"num": "0.5.0", "yanked": yanked}]
            self.assertRaises(SystemExit, gate.main)

    def test_tag_collision_and_moved_main(self):
        self.refs += "\n" + gate.SOURCE + "\trefs/tags/rust/v0.5.0"
        self.assertRaises(SystemExit, gate.main)
        self.refs = gate.SOURCE + "\trefs/heads/main"
        self.assertRaises(SystemExit, gate.main)

    def test_wrong_manifest_version(self):
        self.manifest.return_value = self.manifest.return_value.replace("0.5.0", "0.4.1")
        self.assertRaises(SystemExit, gate.main)


class DispatchTests(unittest.TestCase):
    def test_exact_workflow_inputs(self):
        # Exercise only the four literal tests before checkout, with synthetic inputs.
        workflow = WORKFLOW.read_text()
        block = workflow.split("set -euo pipefail\n", 1)[1].split("      - uses:", 1)[0]
        checks = [line.strip() for line in block.splitlines()]
        self.assertEqual(checks, [
            'test "$CONTROL" = "$GITHUB_SHA"',
            f'test "$SOURCE" = {gate.SOURCE}',
            'test "$VERSION" = 0.5.0',
            'test "$TAG" = rust/v0.5.0',
        ])
        shell = str(Path(which("git")).parents[1] / "bin/bash.exe") if os.name == "nt" else "/bin/bash"
        inputs = dict(CONTROL=CONTROL, GITHUB_SHA=CONTROL, SOURCE=gate.SOURCE,
                      VERSION="0.5.0", TAG="rust/v0.5.0")
        for key in [None, "CONTROL", "SOURCE", "VERSION", "TAG"]:
            with self.subTest(wrong=key):
                env = inputs.copy()
                if key:
                    env[key] = "wrong"
                result = run([shell, "--noprofile", "--norc", "-euc", "\n".join(checks)], env=env)
                self.assertEqual(result.returncode, 0 if key is None else 1)
