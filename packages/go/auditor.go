// Package auditor registers read-only auditing commands with Laravel Go.
package auditor

import (
	"context"
	"encoding/json"
	"errors"
	"io"
	"os"

	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/observation"
	laravel "go.laravel.com"
	"go.laravel.com/config"
	"go.laravel.com/console"
	"go.laravel.com/routing"
	"go.laravel.com/web"
)

type Package struct {
	// RouteDisclosure explicitly approves route metadata for portable output.
	// Nil leaves route capture not_requested. Configure before application boot.
	RouteDisclosure func(web.Route) bool
	// RouteScope is a stable, non-sensitive label for the disclosure policy.
	RouteScope string
	// RouteSymbolPrefixes approves additional qualified handler and middleware
	// prefixes, such as "example.com/app/".
	RouteSymbolPrefixes []string
	// DependencyGraph opts into an offline resolution of an application module or workspace.
	DependencyGraph *DependencyGraph
	// Schema opts into read-only catalog inspection on the command's application database.
	Schema *SchemaScope
	// Source opts into syntax-only inspection of explicitly selected Go files.
	Source *SourceScope
	// Migrations opts into read-only inspection of the application migration ledger.
	Migrations *MigrationScope
}

var _ laravel.Package = (*Package)(nil)

// New constructs an explicitly registered development package.
func New() *Package { return &Package{} }

func (p *Package) Register(app *laravel.Registrar) error {
	var router *routing.Router
	allow := p.RouteDisclosure
	if allow != nil {
		// Retain the framework's native table, without registering any route.
		app.Bare(func(r *routing.Router, _ *config.Config) { router = r })
	}
	app.Commands(&compareCommand{}, &snapshotCommand{
		router: func() *routing.Router { return router },
		allow:  allow,
		config: *p,
	})
	app.Commands(workflowCommands(p.Source)...)
	return nil
}

type compareCommand struct{}

var _ laravel.Command = (*compareCommand)(nil)

func (*compareCommand) Name() string { return "auditor:compare" }
func (*compareCommand) Description() string {
	return "Compare two validated portable structural observations"
}
func (*compareCommand) Arguments() []laravel.Argument {
	return []laravel.Argument{
		{Name: "before", Description: "Previous observation JSON file", Required: true},
		{Name: "after", Description: "Current observation JSON file", Required: true},
	}
}

func (*compareCommand) Run(ctx context.Context, c *console.Console) error {
	if len(c.Args) != 2 {
		return errors.New("two observation files are required")
	}
	before, err := readObservation(ctx, c.Args[0])
	if err != nil {
		return errors.New("cannot read or validate before observation")
	}
	after, err := readObservation(ctx, c.Args[1])
	if err != nil {
		return errors.New("cannot read or validate after observation")
	}
	if err := ctx.Err(); err != nil {
		return err
	}
	result, err := observation.CompareAll(before, after)
	if err != nil {
		return err
	}
	encoder := json.NewEncoder(c.Stdout())
	encoder.SetEscapeHTML(false)
	return encoder.Encode(result)
}

// Bound explicit snapshot input; do not leak filenames or raw exceptions.
const maxObservationBytes = 64 << 20

func readObservation(ctx context.Context, path string) (*observation.Document, error) {
	if err := ctx.Err(); err != nil {
		return nil, err
	}
	info, err := os.Stat(path)
	if err != nil || !info.Mode().IsRegular() || info.Size() > maxObservationBytes {
		return nil, errors.New("observation must be a regular file within the size limit")
	}
	file, err := os.Open(path)
	if err != nil {
		return nil, errors.New("cannot open observation")
	}
	defer file.Close()
	info, err = file.Stat()
	if err != nil || !info.Mode().IsRegular() {
		return nil, errors.New("observation must be a regular file")
	}
	raw, err := io.ReadAll(io.LimitReader(file, maxObservationBytes+1))
	if err != nil || len(raw) > maxObservationBytes {
		return nil, errors.New("cannot read observation within size limit")
	}
	if err := ctx.Err(); err != nil {
		return nil, err
	}
	return observation.Parse(raw)
}
