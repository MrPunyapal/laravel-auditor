package auditor

import (
	"context"
	"embed"
	"encoding/json"
	"errors"
	"flag"
	"io/fs"
	"os"
	"path/filepath"
	"slices"
	"strings"

	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/observation"
	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/schemas"
	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/strictjson"
	laravel "go.laravel.com"
	"go.laravel.com/console"
)

//go:embed resources/schema/*.json resources/methodology.md resources/skills/laravel-auditor-go/SKILL.md
var resources embed.FS

const schemaBase = "https://github.com/mrpunyapal/laravel-auditor/schema/"
const baselineFormat = "laravel-auditor.findings-baseline"

var artifactSchemas = func() map[string][]byte {
	result := map[string][]byte{}
	for _, name := range []string{"finding", "findings-baseline", "report", "go-migration-risk", "go-change-review"} {
		file := name + ".schema.json"
		raw, err := resources.ReadFile("resources/schema/" + file)
		if err != nil {
			panic("missing embedded artifact schema")
		}
		result[schemaBase+file] = raw
	}
	return result
}()

var compiledArtifacts = schemas.Compile(artifactSchemas)

func validArtifact(value any, schema string) bool {
	return compiledArtifacts[schemaBase+schema+".schema.json"].Validate(value) == nil
}

type jsonCommand struct {
	name, description string
	args              []laravel.Argument
	run               func(context.Context, []string) (any, error)
}

func (c jsonCommand) Name() string                  { return c.name }
func (c jsonCommand) Description() string           { return c.description }
func (c jsonCommand) Arguments() []laravel.Argument { return c.args }
func (c jsonCommand) Run(ctx context.Context, con *console.Console) error {
	result, err := c.run(ctx, con.Args)
	if err != nil {
		return err
	}
	if err := ctx.Err(); err != nil {
		return err
	}
	encoder := json.NewEncoder(con.Stdout())
	encoder.SetEscapeHTML(false)
	return encoder.Encode(result)
}

func workflowCommands(source *SourceScope) []laravel.Command {
	findings := laravel.Argument{Name: "findings", Description: "Findings array, findings wrapper, or report JSON file", Required: true}
	baseline := laravel.Argument{Name: "baseline", Description: "Findings baseline JSON file", Required: true}
	return []laravel.Command{
		jsonCommand{"auditor:report", "Summarize explicitly supplied findings", []laravel.Argument{findings}, findingsReport},
		jsonCommand{"auditor:baseline", "Generate a deterministic findings baseline", []laravel.Argument{findings}, baselineSnapshot},
		jsonCommand{"auditor:baseline:compare", "Review finding changes against a baseline", []laravel.Argument{baseline, findings}, baselineComparison},
		&ciCommand{},
		&reviewCommand{},
		jsonCommand{"auditor:migration-risk", "Inspect selected Go migration source for structural review indicators",
			[]laravel.Argument{{Name: "driver", Description: "Optional engine guidance: sqlite, pgsql, mysql, mariadb"}}, migrationRisk(source)},
		&installSkillCommand{},
	}
}

func readArtifact(ctx context.Context, path string) (any, error) {
	if err := ctx.Err(); err != nil {
		return nil, err
	}
	raw, err := readRegular(os.DirFS(filepath.Dir(path)), filepath.Base(path), maxObservationBytes)
	if err != nil {
		return nil, errors.New("cannot read finding artifact")
	}
	value, err := strictjson.Parse(raw, false)
	if err != nil {
		return nil, errors.New("invalid finding artifact JSON")
	}
	return value, ctx.Err()
}

func readFindings(ctx context.Context, path string) ([]record, error) {
	raw, err := readArtifact(ctx, path)
	if err != nil {
		return nil, err
	}
	if wrapper, ok := raw.(map[string]any); ok {
		if findings, ok := wrapper["findings"].([]any); ok {
			raw = findings
		}
	}
	list, ok := raw.([]any)
	if !ok {
		return nil, errors.New("findings must be a JSON array or an object with a findings array")
	}
	result := make([]record, 0, len(list))
	seen := map[string]bool{}
	for _, entry := range list {
		if !validArtifact(entry, "finding") {
			return nil, errors.New("invalid finding")
		}
		finding := entry.(map[string]any)
		id := finding["id"].(string)
		if strings.TrimSpace(id) == "" || seen[id] {
			return nil, errors.New("findings must have unique non-empty IDs")
		}
		seen[id] = true
		result = append(result, finding)
	}
	slices.SortFunc(result, func(a, b record) int { return strings.Compare(a["id"].(string), b["id"].(string)) })
	return result, nil
}

func findingsReport(ctx context.Context, args []string) (any, error) {
	findings, err := readFindings(ctx, args[0])
	if err != nil {
		return nil, err
	}
	severity, domains := map[string]int{}, map[string]int{}
	for _, finding := range findings {
		severity[finding["severity"].(string)]++
		domains[finding["domain"].(string)]++
	}
	// Supplied findings do not establish that an audit domain was run.
	return record{"project": record{"language": "go", "framework": "laravel"}, "domains_run": []string{},
		"summary":  record{"total_findings": len(findings), "counts_by_severity": severity, "counts_by_domain": domains},
		"findings": findings}, nil
}

func baselineSnapshot(ctx context.Context, args []string) (any, error) {
	findings, err := readFindings(ctx, args[0])
	if err != nil {
		return nil, err
	}
	entries := make([]record, 0, len(findings))
	for _, finding := range findings {
		rule, _ := finding["rule_id"].(string)
		entries = append(entries, record{"id": finding["id"], "rule_id": rule,
			"title": finding["title"], "domain": finding["domain"], "severity": finding["severity"],
			"status": findingStatus(finding)})
	}
	return record{"format": baselineFormat, "version": 2, "findings": entries}, nil
}

func findingStatus(finding record) string {
	if status, ok := finding["status"].(string); ok {
		return status
	}
	return "open"
}

func readBaseline(ctx context.Context, path string) (map[string]record, error) {
	result, _, err := readBaselineDocument(ctx, path)
	return result, err
}

func readBaselineDocument(ctx context.Context, path string) (map[string]record, json.Number, error) {
	raw, err := readArtifact(ctx, path)
	if err != nil {
		return nil, "", err
	}
	if !validArtifact(raw, "findings-baseline") {
		return nil, "", errors.New("invalid findings baseline")
	}
	document := raw.(map[string]any)
	result := map[string]record{}
	for _, entry := range document["findings"].([]any) {
		finding := entry.(map[string]any)
		id := finding["id"].(string)
		if strings.TrimSpace(id) == "" || result[id] != nil {
			return nil, "", errors.New("baseline findings must have unique non-empty IDs")
		}
		result[id] = finding
	}
	return result, document["version"].(json.Number), nil
}

func baselineComparison(ctx context.Context, args []string) (any, error) {
	previous, err := readBaseline(ctx, args[0])
	if err != nil {
		return nil, err
	}
	current, err := readFindings(ctx, args[1])
	if err != nil {
		return nil, err
	}
	return compareFindings(previous, current), nil
}

var severityOrder = []string{"info", "low", "medium", "high", "critical"}

func compareFindings(previous map[string]record, current []record) record {
	added, persistent, absent := []string{}, []string{}, []string{}
	regressions := []record{}
	currentIDs := map[string]bool{}
	for _, finding := range current {
		id := finding["id"].(string)
		currentIDs[id] = true
		old, exists := previous[id]
		if !exists {
			added = append(added, id)
			continue
		}
		persistent = append(persistent, id)
		oldStatus, currentStatus := old["status"], findingStatus(finding)
		raised := slices.Index(severityOrder, finding["severity"].(string)) > slices.Index(severityOrder, old["severity"].(string))
		reopened := currentStatus == "open" && (oldStatus == "fixed" || oldStatus == "dismissed" || oldStatus == "accepted")
		if raised || reopened {
			regressions = append(regressions, record{"id": id, "previous_severity": old["severity"],
				"current_severity": finding["severity"], "previous_status": oldStatus, "current_status": currentStatus,
				"severity_increased": raised, "reopened": reopened})
		}
	}
	for id := range previous {
		if !currentIDs[id] {
			absent = append(absent, id)
		}
	}
	slices.Sort(absent)
	return record{"new": added, "persistent": persistent, "absent": absent, "regressions": regressions}
}

type stringOption struct {
	value string
	set   bool
}

func (o *stringOption) String() string { return o.value }
func (o *stringOption) Set(value string) error {
	o.value, o.set = value, true
	return nil
}

type ciCommand struct {
	failOn           string
	baseline         stringOption
	failOnRegression bool
}

func (*ciCommand) Name() string { return "auditor:ci" }
func (*ciCommand) Description() string {
	return "Fail CI when supplied findings meet a severity policy"
}
func (*ciCommand) Arguments() []laravel.Argument {
	return []laravel.Argument{{Name: "findings", Description: "Findings array, findings wrapper, or report JSON file", Required: true}}
}
func (c *ciCommand) Flags(flags *flag.FlagSet) {
	flags.StringVar(&c.failOn, "fail-on", "high", "Minimum severity that fails CI: critical, high, medium, low, or info")
	flags.Var(&c.baseline, "baseline", "Optional same-scope findings baseline JSON file")
	flags.BoolVar(&c.failOnRegression, "fail-on-regression", false, "Also fail on severity increases or reopened findings; requires a version 2 baseline")
}

func (c *ciCommand) Run(ctx context.Context, con *console.Console) error {
	if len(con.Args) != 1 {
		return console.Usagef("pass one findings JSON file")
	}
	if slices.Index(severityOrder, c.failOn) < 0 {
		return console.Usagef("`--fail-on` must be `critical`, `high`, `medium`, `low`, or `info`")
	}
	if c.baseline.set && c.baseline.value == "" {
		return console.Usagef("`--baseline` requires a non-empty file path")
	}
	if c.failOnRegression && !c.baseline.set {
		return console.Usagef("`--fail-on-regression` requires `--baseline`")
	}

	findings, err := readFindings(ctx, con.Args[0])
	if err != nil {
		if ctx.Err() != nil {
			return ctx.Err()
		}
		return errors.New("could not read or validate findings")
	}
	candidates := map[string]bool{}
	policy := "open findings"
	if c.baseline.set {
		previous, version, err := readBaselineDocument(ctx, c.baseline.value)
		if err != nil {
			if ctx.Err() != nil {
				return ctx.Err()
			}
			return errors.New("could not read or validate baseline")
		}
		if c.failOnRegression && version != "2" {
			return errors.New("`--fail-on-regression` requires a version 2 status-aware baseline")
		}
		comparison := compareFindings(previous, findings)
		for _, id := range comparison["new"].([]string) {
			candidates[id] = true
		}
		policy = "new open findings"
		if c.failOnRegression {
			for _, regression := range comparison["regressions"].([]record) {
				candidates[regression["id"].(string)] = true
			}
			policy = "new or regressed open findings"
		}
	} else {
		for _, finding := range findings {
			candidates[finding["id"].(string)] = true
		}
	}

	threshold := slices.Index(severityOrder, c.failOn)
	blocking := 0
	for _, finding := range findings {
		if !candidates[finding["id"].(string)] || findingStatus(finding) != "open" {
			continue
		}
		if slices.Index(severityOrder, finding["severity"].(string)) >= threshold {
			blocking++
		}
	}
	if blocking == 0 {
		con.Successf("CI passed: no %s at or above %s.", policy, c.failOn)
		return nil
	}
	label := strings.TrimSuffix(policy, "s")
	if blocking != 1 {
		label += "s"
	}
	con.Errorf("CI failed: %d %s at or above %s.", blocking, label, c.failOn)
	return console.Exit(1)
}

type reviewCommand struct{ migrationRiskFile, gitBase, gitHead string }

func (*reviewCommand) Name() string { return "auditor:review" }
func (*reviewCommand) Description() string {
	return "Review saved observations and optional findings, baseline and migration risk artifacts"
}
func (*reviewCommand) Arguments() []laravel.Argument {
	return []laravel.Argument{
		{Name: "before", Description: "Previous observation JSON file", Required: true},
		{Name: "after", Description: "Current observation JSON file", Required: true},
		{Name: "findings", Description: "Findings array, findings wrapper, or report JSON file"},
		{Name: "baseline", Description: "Findings baseline JSON file"},
	}
}
func (c *reviewCommand) Flags(flags *flag.FlagSet) {
	flags.StringVar(&c.migrationRiskFile, "migration-risk", "", "Saved Go migration risk JSON file")
	flags.StringVar(&c.gitBase, "git-base", "", "Git base revision for local provenance")
	flags.StringVar(&c.gitHead, "git-head", "", "Git head revision for local provenance")
}
func (c *reviewCommand) Run(ctx context.Context, con *console.Console) error {
	return (jsonCommand{run: c.review}).Run(ctx, con)
}

func (c *reviewCommand) review(ctx context.Context, args []string) (any, error) {
	if (c.gitBase == "") != (c.gitHead == "") {
		return nil, errors.New("--git-base and --git-head must be supplied together")
	}
	before, err := readObservation(ctx, args[0])
	if err != nil {
		return nil, errors.New("cannot read or validate before observation")
	}
	after, err := readObservation(ctx, args[1])
	if err != nil {
		return nil, errors.New("cannot read or validate after observation")
	}
	comparison, err := observation.CompareAll(before, after)
	if err != nil {
		return nil, err
	}
	var risk any
	if c.migrationRiskFile != "" {
		risk, err = readArtifact(ctx, c.migrationRiskFile)
		if err != nil || !validMigrationRisk(risk) {
			return nil, errors.New("invalid Go migration risk artifact")
		}
	}
	var report, findingCount, baseline any
	if len(args) >= 3 {
		findings, err := readFindings(ctx, args[2])
		if err != nil {
			return nil, err
		}
		findingCount = len(findings)
		report = findings
		if len(args) == 4 {
			previous, err := readBaseline(ctx, args[3])
			if err != nil {
				return nil, err
			}
			baseline = compareFindings(previous, findings)
		}
	}
	result := record{"format": "laravel-auditor-go-change-review", "version": 1, "scope": "explicit_saved_observations",
		"comparison": comparison, "findings_count": findingCount, "findings": report, "baseline": baseline,
		"migration_risk": risk,
		"limitations": []string{"Compare observations from the same application and intended scope.",
			"Structural changes require human verification. An absent baseline finding is not proof of remediation."}}
	if c.gitBase != "" {
		result["git_provenance"] = gitProvenance(c.gitBase, c.gitHead, func(args ...string) gitResult { return gitInspection(".", args...) })
	}
	return result, nil
}

func validMigrationRisk(value any) bool {
	if !validArtifact(value, "go-migration-risk") {
		return false
	}
	for _, indicator := range value.(map[string]any)["indicators"].([]any) {
		ref := indicator.(map[string]any)["reference"].(string)
		name, _, ok := strings.Cut(ref, ":")
		if !ok || !fs.ValidPath(name) || !sourcePath.MatchString(name) {
			return false
		}
	}
	return true
}
