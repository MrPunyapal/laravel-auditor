//! Read-only, local Git metadata for the native review envelope.
use std::io::ErrorKind;
use std::path::Path;
use std::process::{Command, Stdio};

use serde_json::{Value, json};

type ResultCode = Result<(Option<i32>, Vec<u8>), ErrorKind>;

pub(super) fn collect(base: &str, head: &str) -> Value {
    collect_at(Path::new("."), base, head)
}

fn collect_at(directory: &Path, base: &str, head: &str) -> Value {
    collect_with(base, head, |args| {
        let mut command = Command::new("git");
        command
            .current_dir(directory)
            .args([
                "--no-optional-locks",
                "-c",
                "core.fsmonitor=false",
                "-c",
                "core.untrackedCache=false",
            ])
            .args(args)
            .env("GIT_OPTIONAL_LOCKS", "0")
            .env("GIT_NO_LAZY_FETCH", "1")
            .env("GIT_NO_REPLACE_OBJECTS", "1")
            .env("GIT_ALLOW_PROTOCOL", "")
            .env("GIT_TERMINAL_PROMPT", "0")
            .stdin(Stdio::null())
            .stderr(Stdio::null());
        for key in [
            "GIT_DIR",
            "GIT_WORK_TREE",
            "GIT_INDEX_FILE",
            "GIT_COMMON_DIR",
            "GIT_OBJECT_DIRECTORY",
            "GIT_ALTERNATE_OBJECT_DIRECTORIES",
        ] {
            command.env_remove(key);
        }
        command
            .output()
            .map(|output| (output.status.code(), output.stdout))
            .map_err(|error| error.kind())
    })
}

fn commit(bytes: &[u8]) -> Option<String> {
    let value = std::str::from_utf8(bytes).ok()?.trim();
    ((value.len() == 40 || value.len() == 64)
        && value
            .bytes()
            .all(|byte| byte.is_ascii_hexdigit() && !byte.is_ascii_uppercase()))
    .then(|| value.to_owned())
}

fn resolve(run: &mut impl FnMut(&[&str]) -> ResultCode, revision: &str) -> Option<String> {
    if revision.is_empty()
        || revision.len() > 1024
        || revision.trim() != revision
        || revision.starts_with('-')
        || revision.chars().any(char::is_control)
    {
        return None;
    }
    let expression = format!("{revision}^{{commit}}");
    let (code, output) = run(&["rev-parse", "--verify", "--end-of-options", &expression]).ok()?;
    (code == Some(0)).then(|| commit(&output)).flatten()
}

fn collect_with(base: &str, head: &str, mut run: impl FnMut(&[&str]) -> ResultCode) -> Value {
    let mut result = json!({
        "status": "unavailable", "base": null, "head": null, "checkout": null,
        "worktree": "unknown", "checkout_mode": "unknown", "shallow": null,
        "reasons": [], "evidence_authenticated": false
    });
    if !matches!(run(&["--version"]), Ok((Some(0), _))) {
        result["reasons"] = json!(["git_unavailable"]);
        return result;
    }
    if !matches!(run(&["rev-parse", "--is-inside-work-tree"]), Ok((Some(0), ref bytes)) if bytes == b"true\n" || bytes == b"true\r\n")
    {
        result["reasons"] = json!(["not_repository"]);
        return result;
    }
    let mut reasons = Vec::new();
    let shallow = match run(&["rev-parse", "--is-shallow-repository"]) {
        Ok((Some(0), bytes)) => match std::str::from_utf8(&bytes).unwrap_or("").trim() {
            "true" => Some(true),
            "false" => Some(false),
            _ => None,
        },
        _ => None,
    };
    if shallow == Some(true) {
        reasons.push("shallow_history");
    } else if shallow.is_none() {
        reasons.push("history_unknown");
    }
    let base = resolve(&mut run, base);
    let head = resolve(&mut run, head);
    let checkout = resolve(&mut run, "HEAD");
    if base.is_none() {
        reasons.push("base_unresolved");
    }
    if head.is_none() {
        reasons.push("head_unresolved");
    }
    if checkout.is_none() {
        reasons.push("checkout_unresolved");
    }
    let mode = match run(&["symbolic-ref", "--quiet", "HEAD"]) {
        Ok((Some(0), _)) => "attached",
        Ok((Some(1), _)) if checkout.is_some() => "detached",
        _ => "unknown",
    };
    if mode == "unknown" {
        reasons.push("checkout_mode_unknown");
    }
    let worktree = match run(&[
        "status",
        "--porcelain=v1",
        "-z",
        "--untracked-files=normal",
        "--ignored=no",
        "--ignore-submodules=none",
    ]) {
        Ok((Some(0), bytes)) if bytes.is_empty() => "clean",
        Ok((Some(0), _)) => "dirty",
        _ => "unknown",
    };
    if worktree == "unknown" {
        reasons.push("worktree_unknown");
    }
    result["status"] = json!(if reasons.is_empty() {
        "complete"
    } else {
        "incomplete"
    });
    result["base"] = json!(base);
    result["head"] = json!(head);
    result["checkout"] = json!(checkout);
    result["worktree"] = json!(worktree);
    result["checkout_mode"] = json!(mode);
    result["shallow"] = json!(shallow);
    result["reasons"] = json!(reasons);
    result
}

#[cfg(test)]
mod tests {
    use super::*;
    use std::fs;
    use std::sync::atomic::{AtomicUsize, Ordering};

    static NEXT: AtomicUsize = AtomicUsize::new(0);

    struct Fixture(std::path::PathBuf);

    impl Fixture {
        fn new() -> Self {
            let path = std::env::temp_dir().join(format!(
                "auditor-git-fixture-{}-{}",
                std::process::id(),
                NEXT.fetch_add(1, Ordering::Relaxed)
            ));
            fs::create_dir(&path).unwrap();
            Self(path)
        }

        fn git(&self, args: &[&str]) -> String {
            let output = Command::new("git")
                .current_dir(&self.0)
                .args([
                    "--no-optional-locks",
                    "-c",
                    "user.name=Synthetic",
                    "-c",
                    "user.email=synthetic@example.invalid",
                    "-c",
                    "core.hooksPath=",
                ])
                .args(args)
                .env("GIT_CONFIG_NOSYSTEM", "1")
                .env(
                    "GIT_CONFIG_GLOBAL",
                    if cfg!(windows) { "NUL" } else { "/dev/null" },
                )
                .output()
                .unwrap();
            assert!(output.status.success(), "fixture Git command failed");
            String::from_utf8(output.stdout).unwrap().trim().to_owned()
        }
    }

    impl Drop for Fixture {
        fn drop(&mut self) {
            let _ = fs::remove_dir_all(&self.0);
        }
    }

    #[test]
    fn resolves_local_revisions_and_observes_checkout_without_mutation() {
        let fixture = Fixture::new();
        fixture.git(&["init", "-b", "main"]);
        fs::write(fixture.0.join("tracked"), "first").unwrap();
        fixture.git(&["add", "tracked"]);
        fixture.git(&["commit", "-m", "first private message"]);
        let base = fixture.git(&["rev-parse", "HEAD"]);
        fs::write(fixture.0.join("tracked"), "second").unwrap();
        fixture.git(&["commit", "-am", "second private message"]);
        let head = fixture.git(&["rev-parse", "HEAD"]);
        let clean = collect_at(&fixture.0, "HEAD~1", "HEAD");
        assert_eq!(clean["status"], "complete");
        assert_eq!(clean["base"], base);
        assert_eq!(clean["head"], head);
        assert_eq!(clean["checkout"], head);
        assert_eq!(clean["worktree"], "clean");
        assert_eq!(clean["checkout_mode"], "attached");

        fs::write(fixture.0.join("tracked"), "modified").unwrap();
        let tracked = collect_at(&fixture.0, &base, &head);
        assert_eq!(tracked["worktree"], "dirty");
        fixture.git(&["restore", "tracked"]);
        fs::write(fixture.0.join("private-untracked-name"), "private content").unwrap();
        let untracked = collect_at(&fixture.0, &head, &base);
        assert_eq!(untracked["worktree"], "dirty");
        assert_eq!(untracked["head"], base);
        assert_eq!(untracked["checkout"], head);
        let index = fs::read(fixture.0.join(".git/index")).unwrap();
        let status = fixture.git(&["status", "--porcelain=v1", "-uall"]);
        assert_eq!(untracked, collect_at(&fixture.0, &head, &base));
        assert_eq!(index, fs::read(fixture.0.join(".git/index")).unwrap());
        assert_eq!(status, fixture.git(&["status", "--porcelain=v1", "-uall"]));
        let encoded = untracked.to_string();
        for secret in [
            "private-untracked-name",
            "private content",
            "synthetic@example.invalid",
            "private message",
            fixture.0.to_str().unwrap(),
        ] {
            assert!(!encoded.contains(secret));
        }
        fixture.git(&["checkout", "--detach", &base]);
        let detached = collect_at(&fixture.0, &base, &head);
        assert_eq!(detached["checkout_mode"], "detached");
        assert_eq!(detached["checkout"], base);
        assert_eq!(detached["head"], head);
        let missing = collect_at(&fixture.0, "missing-private-ref", "--help");
        assert_eq!(missing["status"], "incomplete");
        assert_eq!(missing["base"], Value::Null);
        assert_eq!(missing["head"], Value::Null);
        assert!(!missing.to_string().contains("missing-private-ref"));

        let clone = fixture.0.join("shallow-clone");
        fixture.git(&[
            "clone",
            "--depth",
            "1",
            "--no-local",
            ".",
            clone.to_str().unwrap(),
        ]);
        let shallow = collect_at(&clone, "HEAD~1", "HEAD");
        assert_eq!(shallow["status"], "incomplete");
        assert_eq!(shallow["shallow"], true);
        assert_eq!(shallow["base"], Value::Null);
        assert!(
            shallow["reasons"]
                .as_array()
                .unwrap()
                .contains(&json!("shallow_history"))
        );
    }

    #[test]
    fn failures_never_claim_clean_or_resolved() {
        let unavailable = collect_with("base", "head", |_| Err(ErrorKind::NotFound));
        assert_eq!(unavailable["status"], "unavailable");
        assert_eq!(unavailable["worktree"], "unknown");
        let outside = Fixture::new();
        assert_eq!(
            collect_at(&outside.0, "base", "head")["reasons"],
            json!(["not_repository"])
        );
        let failed = collect_with("base", "head", |args| match args[0] {
            "--version" => Ok((Some(0), b"git version".to_vec())),
            "rev-parse" if args[1] == "--is-inside-work-tree" => Ok((Some(0), b"true\n".to_vec())),
            "rev-parse" if args[1] == "--is-shallow-repository" => {
                Ok((Some(0), b"false\n".to_vec()))
            }
            _ => Ok((Some(1), Vec::new())),
        });
        assert_eq!(failed["status"], "incomplete");
        assert_eq!(failed["worktree"], "unknown");
        assert_eq!(failed["checkout"], Value::Null);
        assert!(
            failed["reasons"]
                .as_array()
                .unwrap()
                .contains(&json!("worktree_unknown"))
        );
    }
}
