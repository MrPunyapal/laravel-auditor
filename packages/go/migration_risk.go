package auditor

import (
	"cmp"
	"context"
	"errors"
	"slices"
	"strings"
)

func migrationRisk(source *SourceScope) func(context.Context, []string) (any, error) {
	return func(ctx context.Context, args []string) (any, error) {
		var guidance any
		if len(args) == 1 {
			switch args[0] {
			case "sqlite":
				guidance = "Verify whether the change rebuilds a table and how long it holds the writer lock."
			case "pgsql":
				guidance = "Verify lock level, table rewrite behavior, and transaction requirements for the chosen operation."
			case "mysql", "mariadb":
				guidance = "Verify the DDL algorithm, metadata locks, and whether statements commit implicitly."
			default:
				return nil, errors.New("unsupported migration guidance driver")
			}
		}
		coverage := "not_requested"
		indicators := []migrationIndicator{}
		if source != nil {
			auth, migrations := observed("go-source"), observed("go-source")
			found, ok := source.scan(ctx, &auth, &migrations)
			if !ok {
				return nil, errors.New("cannot inspect selected migration source")
			}
			coverage = "partial"
			indicators = append(indicators, found...)
			slices.SortFunc(indicators, func(a, b migrationIndicator) int {
				return cmp.Or(strings.Compare(a.Reference, b.Reference), strings.Compare(a.Operation, b.Operation))
			})
			indicators = slices.Compact(indicators)
		}
		return record{"format": "laravel-auditor-go-migration-risk", "version": 1, "coverage": coverage,
			"indicators": indicators, "driver_guidance": guidance,
			"limitations": []string{"Indicators describe selected Go syntax. Verify execution and deployment impact separately."}}, nil
	}
}
