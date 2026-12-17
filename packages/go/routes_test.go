package auditor

import (
	"testing"

	"go.laravel.com/web"
)

func TestCatchAllRoutes(t *testing.T) {
	for _, uri := range []string{"/{fallback...}", "/storage/{path...}", "/../{path...}", "/{path...}/more", "/{...}", "/a..b"} {
		t.Run(uri, func(t *testing.T) {
			allowed := uri == "/{fallback...}" || uri == "/storage/{path...}"
			routes, order, err := collectRoutes(t.Context(), []web.Route{{URI: uri, Methods: []string{"GET", "HEAD"}}}, func(web.Route) bool { return true }, "test", nil)
			if err != nil || (len(routes.Records) == 1) != allowed || len(order.Records) != len(routes.Records) {
				t.Fatalf("unexpected catch-all coverage %v %v %v", routes, order, err)
			}
			if allowed && (routes.Records[0]["fallback"] != nil || routes.Records[0]["method_semantics"] != "unknown") {
				t.Fatal("inferred fallback or explicit HEAD from display metadata")
			}
		})
	}
}
