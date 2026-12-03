package auditor

import (
	"context"
	"encoding/json"
	"errors"
	"regexp"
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
}

func (*snapshotCommand) Name() string { return "auditor:snapshot" }
func (*snapshotCommand) Description() string {
	return "Capture explicitly approved route metadata as a portable observation"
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
	if c.allow != nil {
		if err := ctx.Err(); err != nil {
			return err
		}
		if router := c.router(); router != nil {
			routes, order, err := collectRoutes(ctx, router.Routes(), c.allow)
			if err != nil {
				return err
			}
			sections["routes"], sections["route_order"] = routes, order
		} else {
			sections["routes"] = unavailable(routeScope, "failed", "collection_failed")
			sections["route_order"] = unavailable(routeScope, "failed", "collection_failed")
		}
	}
	raw, err := json.Marshal(record{
		"format":  "laravel-auditor-observation",
		"version": 1,
		"producer": record{
			"language":          "go",
			"framework":         "laravel",
			"framework_version": laravel.Version,
			"version":           "dev",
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
	uriPattern    = regexp.MustCompile("^/[a-zA-Z0-9_./{}:+*~-]*$")
	domainPattern = regexp.MustCompile("^[a-zA-Z0-9_.{}-]+$")
	namePattern   = regexp.MustCompile("^[a-zA-Z0-9_.-]+$")
	methodPattern = regexp.MustCompile("^[A-Z][A-Z0-9_-]*$")
	symbolPattern = regexp.MustCompile("^[a-zA-Z0-9_./.*()\\[\\],-]+$")
)

func safeSymbol(s string) bool {
	return len(s) <= 512 && symbolPattern.MatchString(s) &&
		!strings.Contains(s, "..") && !strings.HasPrefix(s, "/") &&
		(strings.HasPrefix(s, "go.laravel.com/") || strings.HasPrefix(s, "go.laravel.com.") ||
			strings.HasPrefix(s, "app/") || strings.HasPrefix(s, "app.") ||
			strings.HasPrefix(s, "main."))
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

func collectRoutes(ctx context.Context, native []web.Route, allow func(web.Route) bool) (evidenceSection, evidenceSection, error) {
	routes := unavailable(routeScope, "partial", "incomplete_metadata")
	order := evidenceSection{Status: "observed", Scope: routeScope, Records: []record{}}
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
		if len(methods) == 0 {
			methods = []string{"*"}
			semantics = "wildcard"
		} else if slices.Contains(methods, "GET") {
			// The native API exposes answered methods, not whether HEAD
			// was explicitly registered alongside GET.
			semantics = "unknown"
		}
		slices.Sort(methods)
		valid := len(route.URI) <= 512 && uriPattern.MatchString(route.URI) &&
			!strings.Contains(route.URI, "..") && !strings.Contains(route.URI, "//") &&
			(route.Domain == "" || (len(route.Domain) <= 253 && domainPattern.MatchString(route.Domain)))
		for i, method := range methods {
			if (method != "*" && !methodPattern.MatchString(method)) ||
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
		approved := allow(route)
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
			if safeSymbol(route.Handler) {
				full["handler"] = route.Handler
			} else {
				metadataRedacted = true
			}
		}
		middleware := make([]string, 0, len(route.Middleware))
		for _, name := range route.Middleware {
			if !safeSymbol(name) {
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
