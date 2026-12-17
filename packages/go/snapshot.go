package auditor

import (
	"context"
	"encoding/json"
	"errors"
	"regexp"
	"runtime/debug"
	"slices"
	"strings"

	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/observation"
	laravel "go.laravel.com"
	"go.laravel.com/console"
	"go.laravel.com/routing"
	"go.laravel.com/web"
)

const routeScope = "router-table-answered-methods"

type snapshotCommand struct {
	router func() *routing.Router
	allow  func(web.Route) bool
	config Package
}

func (*snapshotCommand) Name() string { return "auditor:snapshot" }
func (*snapshotCommand) Description() string {
	return "Capture explicitly scoped application metadata as a portable observation"
}

type record = map[string]any

type evidenceSection struct {
	Status  string   `json:"status"`
	Scope   string   `json:"scope"`
	Reason  any      `json:"reason"`
	Records []record `json:"records"`
}

func unavailable(scope, status, reason string) evidenceSection {
	return evidenceSection{Status: status, Scope: scope, Reason: reason, Records: []record{}}
}

func (c *snapshotCommand) Run(ctx context.Context, console *console.Console) error {
	sections := map[string]evidenceSection{
		"routes":        unavailable(routeScope, "not_requested", "not_requested"),
		"route_order":   unavailable(routeScope, "not_requested", "not_requested"),
		"schema":        unavailable("default", "not_requested", "not_requested"),
		"dependencies":  unavailable("modules", "not_requested", "not_requested"),
		"authorization": unavailable("source", "not_requested", "not_requested"),
		"migrations":    unavailable("source", "not_requested", "not_requested"),
	}
	if c.config.DependencyGraph != nil {
		sections["dependencies"] = c.config.DependencyGraph.collect(ctx)
	}
	if c.config.Schema != nil {
		sections["schema"] = c.config.Schema.collect(ctx)
	}
	if c.config.Source != nil {
		sections["authorization"], sections["migrations"] = c.config.Source.collect(ctx)
	}
	if c.config.Migrations != nil {
		sections["migrations"] = c.config.Migrations.collect(ctx, sections["migrations"])
	}
	if c.allow != nil {
		if err := ctx.Err(); err != nil {
			return err
		}
		scope := routeScope
		if safeLabel(c.config.RouteScope) {
			scope += ":" + c.config.RouteScope
		}
		if router := c.router(); router != nil && (c.config.RouteScope == "" || safeLabel(c.config.RouteScope)) {
			routes, order, err := collectRoutes(ctx, router.Routes(), c.allow, scope, c.config.RouteSymbolPrefixes)
			if err != nil {
				return err
			}
			sections["routes"], sections["route_order"] = routes, order
		} else {
			sections["routes"] = unavailable(scope, "failed", "collection_failed")
			sections["route_order"] = unavailable(scope, "failed", "collection_failed")
		}
	}
	raw, err := json.Marshal(record{
		"format":  "laravel-auditor-observation",
		"version": 1,
		"producer": record{
			"language":          "go",
			"framework":         "laravel",
			"framework_version": moduleBuildVersion("go.laravel.com", laravel.Version),
			"version":           moduleBuildVersion("github.com/MrPunyapal/laravel-auditor/packages/go", "dev"),
		},
		"sections": sections,
	})
	if err != nil {
		return errors.New("cannot encode observation")
	}
	doc, err := observation.Parse(raw)
	if err != nil {
		return errors.New("collected observation failed portable validation")
	}
	normalized, err := doc.JSON()
	if err != nil {
		return err
	}
	if err := ctx.Err(); err != nil {
		return err
	}
	_, err = console.Stdout().Write(append(normalized, '\n'))
	return err
}

// The application must explicitly approve a route's metadata. These additional
// structural checks reject obvious unsafe values; they are not a secret scanner.
var (
	uriPattern = regexp.MustCompile("^/[a-zA-Z0-9_./{}:+*~-]*$")
	// Only a terminal Laravel catch-all may contain consecutive dots.
	catchAllPattern = regexp.MustCompile(`/\{[a-zA-Z_][a-zA-Z0-9_]*\.\.\.\}$`)
	domainPattern   = regexp.MustCompile("^[a-zA-Z0-9_.{}-]+$")
	namePattern     = regexp.MustCompile("^[a-zA-Z0-9_.-]+$")
	methodPattern   = regexp.MustCompile("^[A-Z][A-Z0-9_-]*$")
	symbolPattern   = regexp.MustCompile("^[a-zA-Z0-9_./.*()\\[\\],-]+$")
)

func safeSymbol(s string, extra []string) bool {
	if len(s) > 512 || !symbolPattern.MatchString(s) || strings.Contains(s, "..") || strings.HasPrefix(s, "/") {
		return false
	}
	for _, prefixes := range [][]string{{"go.laravel.com/", "go.laravel.com.", "app/", "app.", "main."}, extra} {
		for _, prefix := range prefixes {
			if (strings.HasSuffix(prefix, "/") || strings.HasSuffix(prefix, ".")) && len(prefix) > 1 && strings.HasPrefix(s, prefix) {
				return true
			}
		}
	}
	return false
}

func nullableString(s string) any {
	if s == "" {
		return nil
	}
	return s
}

type routeCandidate struct {
	identity string
	full     record
	order    record
	allowed  bool
	redacted bool
}

func collectRoutes(ctx context.Context, native []web.Route, allow func(web.Route) bool, scope string, prefixes []string) (evidenceSection, evidenceSection, error) {
	routes := unavailable(scope, "partial", "incomplete_metadata")
	order := observed(scope)
	candidates := make([]routeCandidate, 0, len(native))
	counts := map[string]int{}
	redacted := false
	ambiguous := false
	for _, route := range native {
		if err := ctx.Err(); err != nil {
			return routes, order, err
		}
		methods := slices.Clone(route.Methods)
		semantics := "explicit"
		if len(methods) == 0 || (len(methods) == 1 && methods[0] == "*") {
			methods = []string{"*"}
			semantics = "wildcard"
		} else if slices.Contains(methods, "GET") {
			// The native API exposes answered methods, not whether HEAD
			// was explicitly registered alongside GET.
			semantics = "unknown"
		}
		slices.Sort(methods)
		valid := len(route.URI) <= 512 && uriPattern.MatchString(route.URI) &&
			!strings.Contains(catchAllPattern.ReplaceAllString(route.URI, ""), "..") && !strings.Contains(route.URI, "//") &&
			(route.Domain == "" || (len(route.Domain) <= 253 && domainPattern.MatchString(route.Domain)))
		for i, method := range methods {
			if (method == "*" && len(methods) != 1) || (method != "*" && !methodPattern.MatchString(method)) ||
				(i > 0 && methods[i-1] == method) {
				valid = false
			}
		}
		if !valid {
			redacted = true
			continue
		}
		identity := record{"domain": nullableString(route.Domain), "uri": route.URI, "methods": methods}
		key, err := json.Marshal([]any{identity["domain"], route.URI, methods})
		if err != nil {
			return routes, order, errors.New("cannot encode route identity")
		}
		counts[string(key)]++
		// The policy is local application code. It approves all fields
		// eligible for emission, not just the URI.
		policyRoute := route
		policyRoute.Methods = slices.Clone(route.Methods)
		policyRoute.Middleware = slices.Clone(route.Middleware)
		approved := allow(policyRoute)
		if !approved {
			redacted = true
			candidates = append(candidates, routeCandidate{identity: string(key)})
			continue
		}
		full := record{
			"domain":                identity["domain"],
			"uri":                   route.URI,
			"methods":               methods,
			"name":                  nil,
			"handler":               nil,
			"middleware":            nil,
			"fallback":              nil,
			"method_semantics":      semantics,
			"constraint_parameters": nil,
		}
		// The native table does not expose fallback or constraint metadata.
		// Never infer them from the URI or model-binding fields.
		metadataRedacted := false
		if route.Name != "" {
			if len(route.Name) <= 256 && namePattern.MatchString(route.Name) {
				full["name"] = route.Name
			} else {
				metadataRedacted = true
			}
		}
		if route.Handler != "" {
			if safeSymbol(route.Handler, prefixes) {
				full["handler"] = route.Handler
			} else {
				metadataRedacted = true
			}
		}
		middleware := make([]string, 0, len(route.Middleware))
		for _, name := range route.Middleware {
			if !safeSymbol(name, prefixes) {
				middleware = nil
				metadataRedacted = true
				break
			}
			middleware = append(middleware, name)
		}
		if middleware != nil {
			full["middleware"] = middleware
		}
		candidates = append(candidates, routeCandidate{
			identity: string(key),
			full:     full, order: identity, allowed: true, redacted: metadataRedacted,
		})
	}
	for _, candidate := range candidates {
		if counts[candidate.identity] > 1 {
			ambiguous = true
			continue
		}
		if !candidate.allowed {
			continue
		}
		routes.Records = append(routes.Records, candidate.full)
		order.Records = append(order.Records, candidate.order)
		if candidate.redacted {
			routes.Reason = "redacted"
		}
	}
	if redacted {
		routes.Reason = "redacted"
		order.Status, order.Reason = "partial", "redacted"
	}
	if ambiguous {
		routes.Reason = "ambiguous_identity"
		order.Status, order.Reason = "partial", "ambiguous_identity"
	}
	// Even an empty observed table has no route-level unknown fields.
	if len(native) == 0 {
		routes.Status, routes.Reason = "observed", nil
	}
	return routes, order, nil
}

func moduleBuildVersion(path, fallback string) string {
	if info, ok := debug.ReadBuildInfo(); ok {
		for _, module := range info.Deps {
			if module.Path != path {
				continue
			}
			if module.Replace != nil {
				if moduleVersion.MatchString(module.Replace.Version) {
					return module.Replace.Version
				}
				return "local"
			}
			if moduleVersion.MatchString(module.Version) {
				return module.Version
			}
		}
	}
	return fallback
}
