package auditor

import (
	"context"
	"encoding/json"
	"os"
	"path/filepath"
	"reflect"
	"testing"
)

func findingsFixture(t *testing.T) map[string]any {
	t.Helper()
	raw, err := os.ReadFile(filepath.Join("testdata", "findings-v1.json"))
	if err != nil {
		t.Fatal(err)
	}
	var fixture map[string]any
	if err := json.Unmarshal(raw, &fixture); err != nil {
		t.Fatal(err)
	}
	return fixture
}

func writeFindingFixture(t *testing.T, value any) string {
	t.Helper()
	raw, err := json.Marshal(value)
	if err != nil {
		t.Fatal(err)
	}
	path := filepath.Join(t.TempDir(), "findings.json")
	if err := os.WriteFile(path, raw, 0o600); err != nil {
		t.Fatal(err)
	}
	return path
}

func stringSlice(t *testing.T, value any) []string {
	t.Helper()
	items, ok := value.([]any)
	if !ok {
		t.Fatalf("expected JSON string array, got %T", value)
	}
	result := make([]string, 0, len(items))
	for _, item := range items {
		text, ok := item.(string)
		if !ok {
			t.Fatalf("expected string, got %T", item)
		}
		result = append(result, text)
	}
	return result
}

func TestFindingsConformanceFixtureLifecycle(t *testing.T) {
	fixture := findingsFixture(t)
	lifecycle := fixture["lifecycle"].(map[string]any)
	expected := lifecycle["expected"].(map[string]any)
	currentPath := writeFindingFixture(t, lifecycle["current"])
	current, err := readFindings(context.Background(), currentPath)
	if err != nil {
		t.Fatal("current findings:", err)
	}

	for _, version := range []string{"v1", "v2"} {
		t.Run(version, func(t *testing.T) {
			baselinePath := writeFindingFixture(t, lifecycle["baseline_"+version])
			previous, err := readBaseline(context.Background(), baselinePath)
			if err != nil {
				t.Fatal("baseline:", err)
			}
			comparison := compareFindings(previous, current)
			for key, field := range map[string]string{"new_ids": "new", "persistent_ids": "persistent", "absent_ids": "absent"} {
				if actual := comparison[field].([]string); !reflect.DeepEqual(actual, stringSlice(t, expected[key])) {
					t.Errorf("%s = %v; want %v", field, actual, expected[key])
				}
			}
			regressionIDs := []string{}
			reopenedIDs := []string{}
			for _, regression := range comparison["regressions"].([]record) {
				id := regression["id"].(string)
				regressionIDs = append(regressionIDs, id)
				if regression["reopened"] == true {
					reopenedIDs = append(reopenedIDs, id)
				}
			}
			if want := stringSlice(t, expected[version+"_regression_ids"]); !reflect.DeepEqual(regressionIDs, want) {
				t.Errorf("regressions = %v; want %v", regressionIDs, want)
			}
			wantReopened := []string{}
			if version == "v2" {
				wantReopened = stringSlice(t, expected["v2_reopened_ids"])
			}
			if !reflect.DeepEqual(reopenedIDs, wantReopened) {
				t.Errorf("reopened = %v; want %v", reopenedIDs, wantReopened)
			}
		})
	}
}

func TestFindingsConformanceFixtureInputCompatibility(t *testing.T) {
	fixture := findingsFixture(t)
	compatibility := fixture["compatibility"].(map[string]any)
	expected := compatibility["expected"].(map[string]any)
	lifecycle := fixture["lifecycle"].(map[string]any)
	shapes := map[string]any{
		"bare_array":            lifecycle["current"],
		"valid_report":          compatibility["valid_report"],
		"findings_only_wrapper": compatibility["findings_only_wrapper"],
		"invalid_wrapper":       compatibility["invalid_wrapper"],
	}
	for name, input := range shapes {
		_, err := readFindings(context.Background(), writeFindingFixture(t, input))
		shouldAccept := false
		for _, language := range stringSlice(t, expected[name]) {
			if language == "go" {
				shouldAccept = true
			}
		}
		if (err == nil) != shouldAccept {
			t.Errorf("%s acceptance = %v; fixture expects %v (error: %v)", name, err == nil, shouldAccept, err)
		}
	}

	identity := fixture["identity"].(map[string]any)
	for _, value := range []any{
		[]any{identity["blank"]},
		[]any{identity["duplicate"], identity["duplicate"]},
	} {
		if _, err := readFindings(context.Background(), writeFindingFixture(t, value)); err == nil {
			t.Fatal("Go accepted a blank or duplicate finding ID")
		}
	}

	if _, err := readFindings(context.Background(), writeFindingFixture(t, []any{identity["padded"]})); err != nil {
		t.Fatalf("Go rejected the schema-valid whitespace-padded finding ID: %v", err)
	}

	baseline := lifecycle["baseline_v1"].(map[string]any)
	baselineFinding := baseline["findings"].([]any)[0].(map[string]any)
	baselineFinding["id"] = identity["padded"].(map[string]any)["id"]
	if _, err := readBaseline(context.Background(), writeFindingFixture(t, baseline)); err != nil {
		t.Fatalf("Go rejected the schema-valid whitespace-padded baseline ID: %v", err)
	}
}
