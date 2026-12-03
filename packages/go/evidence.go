package auditor

import (
	"regexp"
	"time"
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
