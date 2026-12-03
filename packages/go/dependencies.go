package auditor

import (
	"context"
	"encoding/json"
	"errors"
	"io"
	"os"
	"os/exec"
	"path/filepath"
	"regexp"
	"strings"

	"golang.org/x/mod/modfile"
)

// DependencyGraph describes an explicitly scoped, cached Go build list. Scope
// should change when the workspace or the disclosure boundary changes.
type DependencyGraph struct {
	Directory string
	Scope     string
	// AllowModule approves import paths, including versioned replacement paths.
	AllowModule func(path string) bool
	// LocalAlias can approve an opaque revision-specific identity for a local
	// replacement. The callback receives the original module path.
	LocalAlias func(path string) string
}

type listedModule struct {
	Path     string
	Version  string
	GoMod    string
	Main     bool
	Indirect bool
	Replace  *listedModule
	Error    *struct{}
}

var modulePath = regexp.MustCompile(`^[A-Za-z0-9_.~-]+(/[A-Za-z0-9_.~-]+)+$`)
var moduleVersion = regexp.MustCompile(`^v[0-9]+\.[0-9]+\.[0-9]+[-+A-Za-z0-9.]*$`)

func (g DependencyGraph) collect(ctx context.Context) evidenceSection {
	scope := "go-resolved-build-list:" + g.Scope
	failed := unavailable(scope, "failed", "collection_failed")
	if g.Directory == "" || !safeLabel(g.Scope) || g.AllowModule == nil {
		return unavailable("go-resolved-build-list", "failed", "collection_failed")
	}
	ctx, cancel := context.WithTimeout(ctx, evidenceTimeout)
	defer cancel()
	goTool, err := exec.LookPath("go")
	if err != nil || !filepath.IsAbs(goTool) {
		return failed
	}
	scratch, err := os.MkdirTemp("", "laravel-auditor-modules-")
	if err != nil {
		return failed
	}
	defer os.RemoveAll(scratch)
	// Go 1.27 reads its telemetry mode from disk. Use a private directory
	// instead of modifying the user's Go telemetry settings.
	if err := os.WriteFile(filepath.Join(scratch, "mode"), []byte("off"), 0o600); err != nil {
		return failed
	}
	env := append(os.Environ(), "GOFLAGS=", "GOPROXY=off", "GONOPROXY=none",
		"GOSUMDB=off", "GOTOOLCHAIN=local", "GOVCS=*:off", "TEST_TELEMETRY_DIR="+scratch)
	findWorkspace := exec.CommandContext(ctx, goTool, "env", "GOWORK")
	findWorkspace.Dir, findWorkspace.Env = g.Directory, env
	workPath, err := findWorkspace.Output()
	if err != nil {
		return failed
	}
	workspace := strings.TrimSpace(string(workPath))
	if workspace != "" && workspace != "off" {
		scope = "go-resolved-build-list:workspace:" + g.Scope
		workspace, err = copyWorkspace(workspace, scratch)
		if err != nil {
			return failed
		}
	} else {
		workspace = "off"
		scope = "go-resolved-build-list:module:" + g.Scope
	}
	// Resolve the app's selected module/workspace without updating manifests or
	// accessing a proxy, VCS server, checksum service or toolchain downloader.
	cmd := exec.CommandContext(ctx, goTool, "list", "-m", "-json", "-mod=readonly", "all")
	cmd.Dir = g.Directory
	cmd.Env = append(env, "GOWORK="+workspace)
	out, err := cmd.StdoutPipe()
	if err != nil || cmd.Start() != nil {
		return failed
	}
	limited := &io.LimitedReader{R: out, N: maxObservationBytes}
	decoder := json.NewDecoder(limited)
	var modules []listedModule
	for {
		var m listedModule
		err = decoder.Decode(&m)
		if err == io.EOF {
			break
		}
		if err != nil || m.Error != nil || len(modules) >= 50000 {
			_ = cmd.Process.Kill()
			_ = cmd.Wait()
			return failed
		}
		modules = append(modules, m)
	}
	if cmd.Wait() != nil || limited.N == 0 {
		return failed
	}
	return g.buildList(scope, modules, workspace != "off")
}

// In workspace mode the Go tool can update go.work.sum even with
// -mod=readonly. Resolve relative workspace paths before using a private copy.
func copyWorkspace(original, scratch string) (string, error) {
	name := filepath.Base(original)
	dir := filepath.Dir(original)
	root := os.DirFS(dir)
	raw, err := readRegular(root, name, maxObservationBytes)
	if err != nil {
		return "", err
	}
	work, err := modfile.ParseWork(name, raw, nil)
	if err != nil {
		return "", err
	}
	seen := map[string]bool{}
	for _, use := range work.Use {
		absolute := use.Path
		if !filepath.IsAbs(use.Path) {
			absolute = filepath.Join(dir, use.Path)
		}
		absolute = filepath.ToSlash(filepath.Clean(absolute))
		if seen[absolute] {
			return "", errors.New("duplicate workspace module directory")
		}
		seen[absolute] = true
		if absolute != use.Path {
			module := use.ModulePath
			if err := work.DropUse(use.Path); err != nil {
				return "", err
			}
			if err := work.AddUse(absolute, module); err != nil {
				return "", err
			}
		}
	}
	for _, replacement := range work.Replace {
		if replacement.New.Version == "" && !filepath.IsAbs(replacement.New.Path) {
			if err := work.AddReplace(replacement.Old.Path, replacement.Old.Version,
				filepath.ToSlash(filepath.Join(dir, replacement.New.Path)), ""); err != nil {
				return "", err
			}
		}
	}
	work.Cleanup()
	copyPath := filepath.Join(scratch, "go.work")
	if err := os.WriteFile(copyPath, modfile.Format(work.Syntax), 0o600); err != nil {
		return "", err
	}
	if _, err := os.Stat(original + ".sum"); err == nil {
		sum, err := readRegular(root, name+".sum", maxObservationBytes)
		if err != nil {
			return "", err
		}
		if err := os.WriteFile(copyPath+".sum", sum, 0o600); err != nil {
			return "", err
		}
	} else if !os.IsNotExist(err) {
		return "", err
	}
	return copyPath, nil
}

func (g DependencyGraph) buildList(scope string, modules []listedModule, workspace bool) evidenceSection {
	section := observed(scope)
	var workspaceDirect map[string]bool
	if workspace {
		workspaceDirect = workspaceRequirements(modules)
	}
	seen := map[[2]string]int{}
	for _, m := range modules {
		if !m.Main {
			seen[[2]string{m.Path, m.Version}]++
		}
	}
	for _, m := range modules {
		if m.Main {
			continue
		}
		if seen[[2]string{m.Path, m.Version}] != 1 {
			section.markPartial("ambiguous_identity")
			continue
		}
		if !g.approved(m.Path) || !moduleVersion.MatchString(m.Version) {
			section.markPartial("redacted")
			continue
		}
		var direct any = !m.Indirect
		if workspace {
			if workspaceDirect == nil {
				direct = nil
				section.markPartial("incomplete_metadata")
			} else {
				direct = workspaceDirect[m.Path]
			}
		}
		var replacement any
		if r := m.Replace; r != nil {
			if r.Version == "" {
				var alias any
				if g.LocalAlias != nil {
					if value := g.LocalAlias(m.Path); safeLabel(value) {
						alias = value
					}
				}
				if alias == nil {
					section.markPartial("incomplete_metadata")
				}
				replacement = record{"package": m.Path, "version": nil, "source": record{"kind": "local", "alias": alias}}
			} else if g.approved(r.Path) && moduleVersion.MatchString(r.Version) {
				replacement = record{"package": r.Path, "version": r.Version, "source": registryModuleSource()}
			} else {
				section.markPartial("redacted")
			}
		}
		section.Records = append(section.Records, record{
			"ecosystem": "go", "package": m.Path, "version": m.Version,
			"source": registryModuleSource(), "scopes": []string{"build"},
			"direct": direct, "features": nil, "workspace": false, "replacement": replacement,
		})
	}
	return section
}

// The workspace build list can select a version different from a particular
// main's require directive. A selected path is direct if any active main has
// a non-indirect requirement for that path.
func workspaceRequirements(modules []listedModule) map[string]bool {
	direct := map[string]bool{}
	for _, m := range modules {
		if !m.Main {
			continue
		}
		if !filepath.IsAbs(m.GoMod) {
			return nil
		}
		raw, err := readRegular(os.DirFS(filepath.Dir(m.GoMod)), filepath.Base(m.GoMod), 1<<20)
		if err != nil {
			return nil
		}
		manifest, err := modfile.ParseLax("go.mod", raw, nil)
		if err != nil {
			return nil
		}
		for _, req := range manifest.Require {
			if !req.Indirect {
				direct[req.Mod.Path] = true
			}
		}
	}
	return direct
}

func (g DependencyGraph) approved(path string) bool {
	return len(path) <= 512 && !strings.Contains(path, "..") && modulePath.MatchString(path) && g.AllowModule(path)
}

func registryModuleSource() record {
	return record{"kind": "registry", "alias": nil}
}
