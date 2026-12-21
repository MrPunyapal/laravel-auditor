package auditor

import (
	"bytes"
	"os"
	"os/exec"
	"strings"
)

type gitResult struct {
	code            int
	out, diagnostic string
	unavailable     bool
}

func gitInspection(directory string, args ...string) gitResult {
	fixed := []string{"--no-optional-locks", "-c", "core.fsmonitor=false", "-c", "core.untrackedCache=false"}
	cmd := exec.Command("git", append(fixed, args...)...)
	cmd.Dir = directory
	for _, entry := range os.Environ() {
		key, _, _ := strings.Cut(entry, "=")
		if !strings.HasPrefix(strings.ToUpper(key), "GIT_") && !strings.EqualFold(key, "LC_ALL") {
			cmd.Env = append(cmd.Env, entry)
		}
	}
	cmd.Env = append(cmd.Env, "GIT_OPTIONAL_LOCKS=0", "GIT_NO_LAZY_FETCH=1", "GIT_NO_REPLACE_OBJECTS=1", "GIT_ALLOW_PROTOCOL=", "GIT_TERMINAL_PROMPT=0", "GIT_CONFIG_NOSYSTEM=1", "GIT_CONFIG_GLOBAL="+os.DevNull, "LC_ALL=C")
	var out, diagnostic bytes.Buffer
	cmd.Stdout, cmd.Stderr = &out, &diagnostic
	err := cmd.Run()
	if err != nil {
		if exit, ok := err.(*exec.ExitError); ok {
			return gitResult{code: exit.ExitCode(), out: out.String(), diagnostic: diagnostic.String()}
		}
		return gitResult{code: -1, unavailable: true}
	}
	return gitResult{out: out.String(), diagnostic: diagnostic.String()}
}

func gitProvenance(base, head string, run func(...string) gitResult) record {
	result := record{"status": "unavailable", "base": nil, "head": nil, "checkout": nil, "worktree": "unknown", "checkout_mode": "unknown", "shallow": nil, "reasons": []string{}, "evidence_authenticated": false}
	unavailable := func(reason string) record { result["reasons"] = []string{reason}; return result }
	if r := run("--version"); r.code != 0 || r.unavailable {
		return unavailable("git_unavailable")
	}
	r := run("rev-parse", "--is-inside-work-tree")
	switch {
	case r.code == 0 && strings.TrimSpace(r.out) == "false":
		return unavailable("not_worktree")
	case r.code == 128 && r.out == "" && strings.TrimSpace(r.diagnostic) == "fatal: not a git repository (or any of the parent directories): .git":
		return unavailable("not_repository")
	case r.code != 0 || strings.TrimSpace(r.out) != "true":
		return unavailable("repository_inspection_failed")
	}
	reasons := []string{}
	r = run("rev-parse", "--is-shallow-repository")
	if r.code == 0 && strings.TrimSpace(r.out) == "true" {
		result["shallow"] = true
		reasons = append(reasons, "shallow_history")
	} else if r.code == 0 && strings.TrimSpace(r.out) == "false" {
		result["shallow"] = false
	} else {
		reasons = append(reasons, "history_unknown")
	}
	resolve := func(revision string) any {
		if revision == "" || len(revision) > 1024 || strings.TrimSpace(revision) != revision || strings.HasPrefix(revision, "-") || strings.IndexFunc(revision, func(r rune) bool { return r < 32 || r == 127 }) >= 0 {
			return nil
		}
		res := run("rev-parse", "--verify", "--end-of-options", revision+"^{commit}")
		value := strings.TrimSpace(res.out)
		if res.code != 0 || (len(value) != 40 && len(value) != 64) || strings.Trim(value, "0123456789abcdef") != "" {
			return nil
		}
		return value
	}
	for _, entry := range []struct{ key, revision, reason string }{{"base", base, "base_unresolved"}, {"head", head, "head_unresolved"}, {"checkout", "HEAD", "checkout_unresolved"}} {
		value := resolve(entry.revision)
		result[entry.key] = value
		if value == nil {
			reasons = append(reasons, entry.reason)
		}
	}
	r = run("symbolic-ref", "--quiet", "HEAD")
	mode := "unknown"
	if r.code == 0 {
		mode = "attached"
	} else if r.code == 1 && result["checkout"] != nil {
		mode = "detached"
	}
	result["checkout_mode"] = mode
	if mode == "unknown" {
		reasons = append(reasons, "checkout_mode_unknown")
	}
	r = run("status", "--porcelain=v1", "-z", "--untracked-files=normal", "--ignored=no", "--ignore-submodules=none")
	state := "unknown"
	if r.code == 0 {
		if r.out == "" {
			state = "clean"
		} else {
			state = "dirty"
		}
	}
	result["worktree"] = state
	if state == "unknown" {
		reasons = append(reasons, "worktree_unknown")
	}
	result["status"] = "complete"
	if len(reasons) > 0 {
		result["status"] = "incomplete"
	}
	result["reasons"] = reasons
	return result
}
