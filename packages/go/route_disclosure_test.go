package auditor

import (
	"bytes"
	"encoding/json"
	"testing"

	laravel "go.laravel.com"
	"go.laravel.com/console"
	"go.laravel.com/routing"
	"go.laravel.com/web"
)

type countingMiddleware struct{ calls int }

func (m *countingMiddleware) ForRoute(web.Stack) web.Middleware {
	m.calls++
	return m
}

func (*countingMiddleware) Handle(*web.Request, web.Next) *web.Response {
	panic("route enumeration must not dispatch middleware")
}

func TestRouteDisclosureBoundary(t *testing.T) {
	// Use the router directly so app boot cannot contribute to the count.
	router := routing.New()
	probe := &countingMiddleware{}
	const uri = "/undisclosed-fixture"
	router.Get(uri, func(*web.Request) *web.Response {
		panic("route enumeration must not dispatch the handler")
	}).Middleware(probe)

	// Calibrate against one native listing, independently of Auditor.
	probe.calls = 0
	if routes := router.Routes(); len(routes) != 1 || routes[0].URI != uri {
		t.Fatal("expected one fixture route")
	}
	perListing := probe.calls
	switch laravel.Version {
	case "0.5.0":
		if perListing != 0 {
			t.Fatal("unexpected ForRoute call on the pinned framework")
		}
	case "0.6.0", "0.7.0":
		if perListing != 1 {
			t.Fatal("expected one ForRoute call during native listing")
		}
	}
	t.Logf("Laravel Go %s: %d ForRoute calls per fixture listing", laravel.Version, perListing)

	for _, tc := range []struct {
		name, status, reason string
		listings             int
	}{
		{"disabled", "not_requested", "not_requested", 0},
		{"deny-all", "partial", "redacted", 1},
	} {
		t.Run(tc.name, func(t *testing.T) {
			probe.calls = 0
			lookups, decisions := 0, 0
			cmd := snapshotCommand{router: func() *routing.Router {
				lookups++
				return router
			}}
			if tc.listings != 0 {
				cmd.allow = func(route web.Route) bool {
					decisions++
					if route.URI != uri || probe.calls != perListing {
						t.Fatal("expected policy to see the already listed route")
					}
					return false
				}
			}
			var out, stderr bytes.Buffer
			if err := cmd.Run(t.Context(), console.New(nil, &out, &stderr)); err != nil {
				t.Fatal(err)
			}
			if lookups != tc.listings || decisions != tc.listings || probe.calls != tc.listings*perListing {
				t.Fatalf("router lookups=%d, decisions=%d, ForRoute calls=%d", lookups, decisions, probe.calls)
			}
			if bytes.Contains(out.Bytes(), []byte(uri)) || stderr.Len() != 0 {
				t.Fatal("unexpected disclosure")
			}
			var doc struct {
				Sections map[string]evidenceSection
			}
			if err := json.Unmarshal(out.Bytes(), &doc); err != nil {
				t.Fatal(err)
			}
			for _, name := range []string{"routes", "route_order"} {
				section := doc.Sections[name]
				if section.Status != tc.status || section.Reason != tc.reason || section.Records == nil || len(section.Records) != 0 {
					t.Fatalf("unexpected %s section: %+v", name, section)
				}
			}
		})
	}
}
