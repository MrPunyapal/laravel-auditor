package auditor

import (
	"context"
	"regexp"
	"time"

	"go.laravel.com/config"
	"go.laravel.com/db"
)

const evidenceTimeout = 15 * time.Second

var labelPattern = regexp.MustCompile(`^[a-z0-9][a-z0-9._-]{0,79}$`)

func safeLabel(label string) bool { return labelPattern.MatchString(label) }

func (s *evidenceSection) markPartial(reason string) {
	s.Status = "partial"
	if s.Reason == nil || s.Reason == "incomplete_metadata" || reason == "ambiguous_identity" {
		s.Reason = reason
	}
}

func observed(scope string) evidenceSection {
	return evidenceSection{Status: "observed", Scope: scope, Records: []record{}}
}

func auditConnection(ctx context.Context, name string) *db.DB {
	cfg := config.From(ctx).Database
	if name == "" || name == cfg.Default {
		return db.From(ctx)
	}
	if _, exists := cfg.Connections[name]; !exists {
		return nil
	}
	return db.From(db.Connection(ctx, name))
}
