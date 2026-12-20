package auditor

import (
	"bytes"
	"encoding/json"
	"os"
	"os/exec"
	"path/filepath"
	"slices"
	"strings"
	"testing"
)

func TestGitProvenance(t *testing.T) {
	dir := t.TempDir()
	git := func(args ...string) {
		t.Helper()
		cmd := exec.Command("git", append([]string{"-c", "user.name=Synthetic", "-c", "user.email=synthetic@example.invalid", "-c", "core.hooksPath="}, args...)...)
		cmd.Dir = dir
		if b, e := cmd.CombinedOutput(); e != nil {
			t.Fatalf("git fixture: %v %s", e, b)
		}
	}
	git("init")
	git("commit", "--allow-empty", "-m", "fixture")
	run := func(args ...string) gitResult { return gitInspection(dir, args...) }
	validate := func(p record, status string) {
		t.Helper()
		if p["status"] != status {
			t.Fatalf("unexpected provenance: %#v", p)
		}
		review := record{"format": "laravel-auditor-go-change-review", "version": 1, "scope": "explicit_saved_observations",
			"comparison":     record{"routes": record{"status": "not_requested"}, "route_order": record{"status": "not_requested"}, "schema": record{"status": "not_requested"}, "dependencies": record{"status": "not_requested"}, "authorization": record{"status": "not_requested"}, "migrations": record{"status": "not_requested"}},
			"findings_count": nil, "findings": nil, "baseline": nil, "migration_risk": nil, "limitations": []string{}, "git_provenance": p}
		raw, _ := json.Marshal(review)
		var value any
		if err := json.Unmarshal(raw, &value); err != nil {
			t.Fatal(err)
		}
		if !validArtifact(value, "go-change-review") {
			t.Fatalf("schema rejected %s", raw)
		}
	}
	clean := gitProvenance("HEAD", "HEAD", run)
	validate(clean, "complete")
	if clean["worktree"] != "clean" || clean["base"] != clean["checkout"] {
		t.Fatal(clean)
	}
	if err := os.WriteFile(filepath.Join(dir, "untracked"), []byte("private"), 0600); err != nil {
		t.Fatal(err)
	}
	dirty := gitProvenance("HEAD", "HEAD", run)
	validate(dirty, "complete")
	if dirty["worktree"] != "dirty" {
		t.Fatal(dirty)
	}
	validate(gitProvenance("missing-revision", "HEAD", run), "incomplete")
	git("checkout", "--detach", "HEAD")
	detached := gitProvenance("HEAD", "HEAD", run)
	validate(detached, "complete")
	if detached["checkout_mode"] != "detached" {
		t.Fatal(detached)
	}
	validate(gitProvenance("HEAD", "HEAD", func(...string) gitResult { return gitResult{code: -1, unavailable: true} }), "unavailable")
	validate(gitProvenance("HEAD", "HEAD", func(args ...string) gitResult {
		if args[0] == "--version" {
			return gitResult{}
		}
		return gitResult{code: 128, diagnostic: "unexpected"}
	}), "unavailable")
	validate(gitProvenance("HEAD", "HEAD", func(args ...string) gitResult {
		if args[0] == "status" {
			return gitResult{code: 1}
		}
		return run(args...)
	}), "incomplete")
}

func TestGitProvenanceStates(t *testing.T) {
	dir := t.TempDir()
	runGit := func(args ...string) string {
		t.Helper()
		cmd := exec.Command("git", append([]string{"-c", "user.name=Synthetic", "-c", "user.email=synthetic@example.invalid", "-c", "core.hooksPath="}, args...)...)
		cmd.Dir = dir
		b, err := cmd.CombinedOutput()
		if err != nil {
			t.Fatalf("%v %s", err, b)
		}
		return string(b)
	}
	runGit("init")
	file := filepath.Join(dir, "tracked")
	if err := os.WriteFile(file, []byte("first"), 0600); err != nil {
		t.Fatal(err)
	}
	runGit("add", "tracked")
	runGit("commit", "-m", "first")
	first := strings.TrimSpace(runGit("rev-parse", "HEAD"))
	if err := os.WriteFile(file, []byte("second"), 0600); err != nil {
		t.Fatal(err)
	}
	runGit("add", "tracked")
	runGit("commit", "-m", "second")
	second := strings.TrimSpace(runGit("rev-parse", "HEAD"))
	if err := os.WriteFile(file, []byte("dirty"), 0600); err != nil {
		t.Fatal(err)
	}
	before := runGit("status", "--porcelain=v1")
	collect := func(base, head string) record {
		return gitProvenance(base, head, func(args ...string) gitResult { return gitInspection(dir, args...) })
	}
	p := collect(first, first)
	if p["base"] != first || p["head"] != first || p["checkout"] != second || p["worktree"] != "dirty" || p["status"] != "complete" {
		t.Fatal(p)
	}
	a, _ := json.Marshal(p)
	b, _ := json.Marshal(collect(first, first))
	if string(a) != string(b) || strings.Contains(string(a), dir) || strings.Contains(string(a), "Synthetic") {
		t.Fatal("unstable or private output")
	}
	if after := runGit("status", "--porcelain=v1"); before != after {
		t.Fatal("repository changed")
	}
	if p := gitProvenance("a", "b", func(args ...string) gitResult {
		if args[0] == "rev-parse" && args[1] == "--is-shallow-repository" {
			return gitResult{out: "true\n"}
		}
		return gitInspection(dir, args...)
	}); p["status"] != "incomplete" {
		t.Fatal(p)
	}
}

func TestGitProvenanceSchemaConsistency(t *testing.T) {
	p := record{"status": "complete", "base": strings.Repeat("a", 40), "head": strings.Repeat("b", 40), "checkout": strings.Repeat("c", 40), "worktree": "clean", "checkout_mode": "attached", "shallow": false, "reasons": []string{}, "evidence_authenticated": false}
	valid := func() bool {
		review := record{"format": "laravel-auditor-go-change-review", "version": 1, "scope": "explicit_saved_observations", "comparison": record{"routes": record{"status": "not_requested"}, "route_order": record{"status": "not_requested"}, "schema": record{"status": "not_requested"}, "dependencies": record{"status": "not_requested"}, "authorization": record{"status": "not_requested"}, "migrations": record{"status": "not_requested"}}, "findings_count": nil, "findings": nil, "baseline": nil, "migration_risk": nil, "limitations": []string{}, "git_provenance": p}
		raw, _ := json.Marshal(review)
		var value any
		_ = json.Unmarshal(raw, &value)
		return validArtifact(value, "go-change-review")
	}
	if !valid() {
		t.Fatal("complete rejected")
	}
	p["base"] = nil
	if valid() {
		t.Fatal("unresolved complete accepted")
	}
	p["status"] = "incomplete"
	p["reasons"] = []string{"head_unresolved"}
	if valid() {
		t.Fatal("mismatched reasons accepted")
	}
	p["reasons"] = []string{"base_unresolved"}
	if !valid() {
		t.Fatal("incomplete rejected")
	}
	p["status"] = "unavailable"
	p["reasons"] = []string{"git_unavailable"}
	if valid() {
		t.Fatal("observed unavailable accepted")
	}
	p["head"] = nil
	p["checkout"] = nil
	p["worktree"] = "unknown"
	p["checkout_mode"] = "unknown"
	p["shallow"] = nil
	if !valid() {
		t.Fatal("unavailable rejected")
	}
	p["evidence_authenticated"] = true
	if valid() {
		t.Fatal("authenticated evidence accepted")
	}
}

func TestGitUnavailableRepositoryStates(t *testing.T) {
	dir := t.TempDir()
	inspect := func(directory string) record {
		return gitProvenance("HEAD", "HEAD", func(args ...string) gitResult { return gitInspection(directory, args...) })
	}
	if p := inspect(dir); p["status"] != "unavailable" || p["reasons"].([]string)[0] != "not_repository" {
		t.Fatal(p)
	}
	cmd := exec.Command("git", "init", "--bare", dir)
	if b, err := cmd.CombinedOutput(); err != nil {
		t.Fatalf("%v %s", err, b)
	}
	if p := inspect(dir); p["status"] != "unavailable" || p["reasons"].([]string)[0] != "not_worktree" {
		t.Fatal(p)
	}
}

func TestGitShallowAndIndexPreservation(t *testing.T) {
	root := t.TempDir()
	source := filepath.Join(root, "source")
	clone := filepath.Join(root, "clone")
	run := func(dir string, args ...string) {
		t.Helper()
		cmd := exec.Command("git", append([]string{"-c", "user.name=Synthetic", "-c", "user.email=synthetic@example.invalid", "-c", "core.hooksPath="}, args...)...)
		cmd.Dir = dir
		if b, err := cmd.CombinedOutput(); err != nil {
			t.Fatalf("%v %s", err, b)
		}
	}
	run(root, "init", source)
	if err := os.WriteFile(filepath.Join(source, "tracked"), []byte("fixture"), 0600); err != nil {
		t.Fatal(err)
	}
	run(source, "add", "tracked")
	run(source, "commit", "-m", "fixture")
	run(source, "commit", "--allow-empty", "-m", "second")
	run(root, "clone", "--no-local", "--depth", "1", source, clone)
	index := filepath.Join(clone, ".git", "index")
	before, err := os.ReadFile(index)
	if err != nil {
		t.Fatal(err)
	}
	p := gitProvenance("HEAD", "HEAD", func(args ...string) gitResult { return gitInspection(clone, args...) })
	if p["status"] != "incomplete" || p["shallow"] != true || !slices.Contains(p["reasons"].([]string), "shallow_history") {
		t.Fatal(p)
	}
	after, err := os.ReadFile(index)
	if err != nil || !bytes.Equal(before, after) {
		t.Fatal("index changed", err)
	}
}
