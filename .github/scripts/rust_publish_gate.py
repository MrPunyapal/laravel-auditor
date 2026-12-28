"""Fail closed for the single reviewed laravel-auditor 0.5.0 upload."""

import json
import os
import subprocess
import sys
import tomllib
import urllib.request
from pathlib import Path

REPO = "MrPunyapal/laravel-auditor"
API = f"https://api.github.com/repos/{REPO}"
CRATE = "https://crates.io/api/v1/crates/laravel-auditor"
SOURCE = "af3ec1f99d5e9eaa96c2928dd65a173bd13ec306"
TREE = "e0f4ba6e70901a1cf81e8852d1436c96b578869d"
RUNS = {
    52252786267: "tests",
    52252786263: "conformance",
    52252786136: "rust",
    52252786186: "go",
    52252786156: "build-docs",
    52252964793: "release-preflight",
}
ENV = "rust-release"


def require(ok, message):
    if not ok:
        raise SystemExit(message)


def get(url):
    # Public endpoints only. Unavailable evidence blocks the upload.
    request = urllib.request.Request(url, headers={"User-Agent": "laravel-auditor-release"})
    with urllib.request.urlopen(request, timeout=20) as response:
        require(response.status == 200 and response.url == url, "Unexpected API response")
        return json.load(response)


def git(*args):
    return subprocess.check_output(["git", *args], text=True).strip()


def is_owner(user):
    return user["id"] == 53343069 and user["login"] == "MrPunyapal"


def check_environment(publishing):
    url = f"{API}/environments/{ENV}"
    env = get(url)
    require(env["can_admins_bypass"] is False and env["name"] == ENV, "Unsafe environment")
    require(env["deployment_branch_policy"]["custom_branch_policies"] is True, "Missing ref rules")
    rules = get(url + "/deployment-branch-policies")
    require(rules["total_count"] == 1 and
            [(p["type"], p["name"]) for p in rules["branch_policies"]] == [("branch", "main")],
            "Only the main branch may deploy")
    review, = [r for r in env["protection_rules"] if r["type"] == "required_reviewers"]
    reviewer, = review["reviewers"]
    require(review["prevent_self_review"] is False and reviewer["type"] == "User"
            and is_owner(reviewer["reviewer"]), "Require MrPunyapal as sole reviewer")
    if publishing:
        approval, = get(f"{API}/actions/runs/{os.environ['GITHUB_RUN_ID']}/approvals")
        target, = approval["environments"]
        require(approval["state"] == "approved" and is_owner(approval["user"])
                and target["id"] == env["id"] and target["name"] == ENV,
                "Missing owner approval for this run and environment")
    return env["id"]


def check_ci():
    commit = get(f"{API}/git/commits/{SOURCE}")
    require(commit["sha"] == SOURCE and commit["tree"]["sha"] == TREE, "Source tree mismatch")
    for run_id, workflow in RUNS.items():
        run = get(f"{API}/actions/runs/{run_id}")
        manual = workflow == "release-preflight"
        require(run["id"] == run_id and run["repository"]["id"] == 1332984685
                and run["head_branch"] == "main" and run["path"] == f".github/workflows/{workflow}.yml"
                and run["head_sha"] == SOURCE
                and run["event"] == ("workflow_dispatch" if manual else "push")
                and run["run_attempt"] == 1 and run["status"] == "completed"
                and run["conclusion"] == "success", f"Review CI evidence again: {run_id}")


def main():
    mode, = sys.argv[1:]
    require(mode in {"verify", "publish"}, "Invalid mode")
    require(git("rev-parse", "HEAD") == SOURCE and git("rev-parse", "HEAD^{tree}") == TREE
            and not git("status", "--porcelain"), "Unexpected release checkout")
    package = tomllib.loads(Path("packages/rust/Cargo.toml").read_text())["package"]
    require(package["name"] == "laravel-auditor" and package["version"] == "0.5.0"
            and package["publish"] == ["crates-io"] and package["repository"] == f"https://github.com/{REPO}",
            "Unexpected crate identity or registry")
    check_ci()
    environment_id = check_environment(mode == "publish")
    if mode == "verify":
        with open(os.environ["GITHUB_OUTPUT"], "a") as output:
            print(f"environment_id={environment_id}", file=output)
    else:
        require(os.environ["EXPECTED_ENVIRONMENT_ID"] == str(environment_id), "Environment changed")
    require(any(u["login"] == "MrPunyapal" and u["id"] == 451113 for u in get(CRATE + "/owners")["users"]),
            "Expected crate owner missing")
    data = get(CRATE)
    require(data["crate"]["id"] == package["name"] and data["crate"]["max_version"] == "0.4.1"
            and any(v["num"] == "0.4.1" and v["yanked"] is False for v in data["versions"])
            and all(v["num"] != package["version"] for v in data["versions"]), "Review registry state")
    subprocess.run([sys.executable, "-I", ".github/scripts/release_preflight.py"], check=True)
    refs = git("ls-remote", "--refs", f"https://github.com/{REPO}.git",
               "refs/heads/main", "refs/tags/rust/v0.5.0")
    require(refs.split() == [os.environ["GITHUB_SHA"], "refs/heads/main"], "Main moved or tag exists")


if __name__ == "__main__":
    main()
