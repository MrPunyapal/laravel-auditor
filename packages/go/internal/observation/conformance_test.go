package observation

import (
	"bytes"
	"encoding/json"
	"os"
	"path/filepath"
	"reflect"
	"testing"
)

func fixture(t *testing.T, path string) []byte {
	t.Helper()
	raw, err := os.ReadFile(filepath.Join("..", "..", "..", "..", path))
	if err != nil {
		t.Fatal(err)
	}
	return raw
}

func TestSharedSchema(t *testing.T) {
	if !bytes.Equal(schemaBytes, fixture(t, "contracts/observation-v1.schema.json")) {
		t.Fatal("embedded observation schema differs from canonical schema")
	}
}

func TestConformance(t *testing.T) {
	var cases []struct {
		ID       string
		Section  string
		Before   json.RawMessage
		After    json.RawMessage
		Expected json.RawMessage
	}
	if err := json.Unmarshal(fixture(t, "conformance/cases.json"), &cases); err != nil {
		t.Fatal(err)
	}
	if len(cases) == 0 {
		t.Fatal("no conformance cases")
	}
	for _, c := range cases {
		t.Run(c.ID, func(t *testing.T) {
			before, a := Parse(c.Before)
			after, b := Parse(c.After)
			var actual []byte
			if a != nil || b != nil {
				actual = []byte("{\"status\":\"invalid\"}")
			} else {
				result, err := Compare(before, after, c.Section)
				if err != nil {
					t.Fatal(err)
				}
				actual, err = json.Marshal(result)
				if err != nil {
					t.Fatal(err)
				}
				for _, doc := range []*Document{before, after} {
					first, err := doc.JSON()
					if err != nil {
						t.Fatal(err)
					}
					roundTrip, err := Parse(first)
					if err != nil {
						t.Fatal(err)
					}
					second, err := roundTrip.JSON()
					if err != nil || !bytes.Equal(first, second) {
						t.Fatal("non-idempotent normalized observation")
					}
				}
			}
			var got, want any
			if err := json.Unmarshal(actual, &got); err != nil {
				t.Fatal(err)
			}
			if err := json.Unmarshal(c.Expected, &want); err != nil {
				t.Fatal(err)
			}
			if !reflect.DeepEqual(got, want) {
				t.Fatalf("got %s, want %s", actual, c.Expected)
			}
		})
	}
	t.Logf("executed %d comparison fixtures", len(cases))
}

func TestRawConformance(t *testing.T) {
	var cases []struct {
		ID       string
		Input    string
		Expected string
	}
	if err := json.Unmarshal(fixture(t, "conformance/invalid-json.json"), &cases); err != nil {
		t.Fatal(err)
	}
	if len(cases) == 0 {
		t.Fatal("no raw conformance cases")
	}
	for _, c := range cases {
		t.Run(c.ID, func(t *testing.T) {
			_, err := parseJSON([]byte(c.Input))
			actual := "valid"
			if err != nil {
				actual = "invalid"
			}
			if actual != c.Expected {
				t.Fatalf("got %s, want %s", actual, c.Expected)
			}
		})
	}
	t.Logf("executed %d raw fixtures", len(cases))
}

func TestJSONBoundary(t *testing.T) {
	for _, raw := range []string{
		"{\"a\":1,\"\\u0061\":2}", "[1.0]", "[1e0]",
		"\"\\ud800\"", "\"\\udc00\"", "\"\\ud800\\u0041\"",
		"{} {}", "\"\xff\"",
	} {
		if _, err := parseJSON([]byte(raw)); err == nil {
			t.Errorf("accepted invalid input %q", raw)
		}
	}
	for _, raw := range []string{
		"\"\\ud83d\\ude00\"", "\"\\\\ud800\"", "\"�\"", "[-0]",
	} {
		if _, err := parseJSON([]byte(raw)); err != nil {
			t.Errorf("rejected valid input %q", raw)
		}
	}
}

func TestTupleEncoding(t *testing.T) {
	got := tupleJSON([]any{nil, "/<&>\u2028\u2029😀", []any{"\"\\\x00\n"}})
	want := "[null,\"/<&>\u2028\u2029😀\",[\"\\\"\\\\\\u0000\\n\"]]"
	if got != want {
		t.Fatalf("got %q, want %q", got, want)
	}
}

func FuzzJSONBoundary(f *testing.F) {
	for _, seed := range []string{"{}", "[]", "{\"a\":null}", "\"\\ud800\"", "[1.0]"} {
		f.Add(seed)
	}
	f.Fuzz(func(t *testing.T, raw string) {
		if len(raw) > 1<<20 {
			t.Skip()
		}
		v, err := parseJSON([]byte(raw))
		if err != nil {
			return
		}
		encoded, err := json.Marshal(v)
		if err != nil {
			t.Fatal(err)
		}
		if _, err = parseJSON(encoded); err != nil {
			t.Fatal("accepted JSON did not round trip")
		}
	})
}
