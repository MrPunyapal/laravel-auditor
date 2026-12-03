package auditor

import (
	"context"
	"encoding/json"
	"io"
	"os"
	"os/exec"
	"regexp"
	"strings"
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
	// Resolve the app's selected module/workspace without updating manifests or
	// accessing a proxy, VCS server, checksum service or toolchain downloader.
	cmd := exec.CommandContext(ctx, "go", "list", "-m", "-json", "-mod=readonly", "all")
	cmd.Dir = g.Directory
	cmd.Env = append(os.Environ(), "GOFLAGS=", "GOPROXY=off", "GONOPROXY=none",
		"GOSUMDB=off", "GOTOOLCHAIN=local", "GOTELEMETRY=off", "GOVCS=*:off")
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
	return g.buildList(scope, modules)
}

func (g DependencyGraph) buildList(scope string, modules []listedModule) evidenceSection {
	section := unavailable(scope, "observed", "")
	section.Reason = nil
	mainCount := 0
	for _, m := range modules {
		if m.Main {
			mainCount++
		}
	}
	// Multiple main modules have no single direct-dependency perspective.
	// A workspace with one main module has that module's perspective.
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
		if mainCount != 1 {
			direct = nil
			section.markPartial("incomplete_metadata")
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

func (g DependencyGraph) approved(path string) bool {
	return len(path) <= 512 && !strings.Contains(path, "..") && modulePath.MatchString(path) && g.AllowModule(path)
}

func registryModuleSource() record {
	return record{"kind": "registry", "alias": nil}
}
