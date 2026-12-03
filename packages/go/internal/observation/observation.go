package observation

import (
	"bytes"
	"encoding/json"
	"errors"
	"reflect"
	"slices"
	"sort"
)

var sectionNames = []string{"routes", "route_order", "schema", "dependencies", "authorization", "migrations"}

// Document is a validated, normalized portable observation. Its contents are
// private so callers cannot mutate a validated document.
type Document struct {
	data     map[string]any
	sections map[string]section
}

type section struct {
	status  string
	scope   string
	records map[string]map[string]any
	order   []string
}

func Parse(raw []byte) (*Document, error) {
	v, err := parseJSON(raw)
	if err != nil {
		return nil, err
	}
	if schema.Validate(v) != nil {
		return nil, errors.New("invalid observation schema")
	}
	d := &Document{data: v.(map[string]any), sections: map[string]section{}}
	payloads := d.data["sections"].(map[string]any)
	for _, name := range sectionNames {
		payload := payloads[name].(map[string]any)
		s := section{
			status:  payload["status"].(string),
			scope:   payload["scope"].(string),
			records: map[string]map[string]any{},
		}
		for _, item := range payload["records"].([]any) {
			record := item.(map[string]any)
			if !validMetadata(name, s.status, record) {
				return nil, errors.New("invalid or incomplete observed metadata")
			}
			for _, field := range []string{"methods", "constraint_parameters", "scopes", "features"} {
				if list, ok := record[field].([]any); ok {
					sort.Slice(list, func(i, j int) bool {
						return list[i].(string) < list[j].(string)
					})
				}
			}
			key := tupleJSON(identity(name, record))
			if _, duplicate := s.records[key]; duplicate {
				return nil, errors.New("ambiguous normalized identity")
			}
			s.records[key] = record
			s.order = append(s.order, key)
		}
		if name != "route_order" {
			slices.Sort(s.order)
		}
		normalized := make([]any, 0, len(s.order))
		for _, key := range s.order {
			normalized = append(normalized, s.records[key])
		}
		payload["records"] = normalized
		d.sections[name] = s
	}
	routes, order := d.sections["routes"], d.sections["route_order"]
	if routes.status == "observed" && order.status == "observed" && routes.scope == order.scope {
		if len(routes.records) != len(order.records) {
			return nil, errors.New("route order does not enumerate observed routes")
		}
		for key := range routes.records {
			if _, ok := order.records[key]; !ok {
				return nil, errors.New("route order does not enumerate observed routes")
			}
		}
	}
	return d, nil
}

// JSON returns normalized JSON with sorted object keys and set fields.
func (d *Document) JSON() ([]byte, error) {
	if d == nil || d.data == nil {
		return nil, errors.New("missing validated observation")
	}
	var b bytes.Buffer
	encoder := json.NewEncoder(&b)
	encoder.SetEscapeHTML(false)
	if err := encoder.Encode(d.data); err != nil {
		return nil, err
	}
	return bytes.TrimSuffix(b.Bytes(), []byte("\n")), nil
}

func identity(name string, r map[string]any) []any {
	switch name {
	case "routes", "route_order":
		return []any{r["domain"], r["uri"], r["methods"]}
	case "schema":
		key := []any{r["kind"], r["connection"], r["driver"], r["schema"], r["table"]}
		if r["kind"] != "table" {
			key = append(key, r["name"])
		}
		return key
	case "dependencies":
		source := r["source"].(map[string]any)
		return []any{r["ecosystem"], r["package"], r["version"], source["kind"], source["alias"]}
	default:
		return []any{r["kind"], r["reference"]}
	}
}

func knownSource(source map[string]any) bool {
	return source["kind"] != "unknown" && (source["kind"] == "registry" || source["alias"] != nil)
}

func missing(r map[string]any, keys ...string) bool {
	for _, key := range keys {
		if r[key] == nil {
			return true
		}
	}
	return false
}

func validMetadata(name, status string, r map[string]any) bool {
	if name == "schema" && r["kind"] == "foreign_key" &&
		len(r["columns"].([]any)) != len(r["target_columns"].([]any)) {
		return false
	}
	if status != "observed" {
		return true
	}
	switch name {
	case "routes":
		return !missing(r, "middleware", "fallback", "constraint_parameters") && r["method_semantics"] != "unknown"
	case "schema":
		if r["driver"] == "pgsql" && (r["schema"] == nil ||
			(r["kind"] == "foreign_key" && r["target_schema"] == nil)) {
			return false
		}
		switch r["kind"] {
		case "column":
			return !missing(r, "nullable", "generated", "hidden")
		case "index":
			return !missing(r, "unique", "primary")
		case "foreign_key":
			return !missing(r, "on_update", "on_delete")
		}
	case "dependencies":
		if missing(r, "scopes", "direct") || !knownSource(r["source"].(map[string]any)) {
			return false
		}
		for _, scope := range r["scopes"].([]any) {
			if scope == "unknown" {
				return false
			}
		}
		if replacement, ok := r["replacement"].(map[string]any); ok {
			return knownSource(replacement["source"].(map[string]any))
		}
	}
	return true
}

// Result contains structural changes only. Non-compared sections contain only
// status. A compared section always includes arrays and order_changed.
type Result struct {
	Status       string
	Added        []json.RawMessage
	Removed      []json.RawMessage
	Modified     []json.RawMessage
	OrderChanged bool
}

func (r Result) MarshalJSON() ([]byte, error) {
	m := map[string]any{"status": r.Status}
	if r.Status == "compared" {
		m["added"] = r.Added
		m["removed"] = r.Removed
		m["modified"] = r.Modified
		m["order_changed"] = r.OrderChanged
	}
	return json.Marshal(m)
}

func Compare(before, after *Document, name string) (Result, error) {
	if before == nil || after == nil || before.data == nil || after.data == nil {
		return Result{}, errors.New("missing validated observation")
	}
	a, ok := before.sections[name]
	b, ok2 := after.sections[name]
	if !ok || !ok2 {
		return Result{}, errors.New("unknown observation section")
	}
	if a.status == "not_requested" && b.status == "not_requested" {
		return Result{Status: "not_requested"}, nil
	}
	if a.status != "observed" || b.status != "observed" {
		return Result{Status: "incomplete"}, nil
	}
	p, q := before.data["producer"].(map[string]any), after.data["producer"].(map[string]any)
	if a.scope != b.scope || p["language"] != q["language"] || p["framework"] != q["framework"] {
		return Result{Status: "incomparable"}, nil
	}
	result := Result{
		Status:   "compared",
		Added:    []json.RawMessage{},
		Removed:  []json.RawMessage{},
		Modified: []json.RawMessage{},
	}
	for key, record := range a.records {
		other, found := b.records[key]
		if !found {
			result.Removed = append(result.Removed, json.RawMessage(key))
		} else if !reflect.DeepEqual(record, other) {
			result.Modified = append(result.Modified, json.RawMessage(key))
		}
	}
	for key := range b.records {
		if _, found := a.records[key]; !found {
			result.Added = append(result.Added, json.RawMessage(key))
		}
	}
	for _, keys := range [][]json.RawMessage{result.Added, result.Removed, result.Modified} {
		sort.Slice(keys, func(i, j int) bool { return bytes.Compare(keys[i], keys[j]) < 0 })
	}
	if name == "route_order" {
		result.OrderChanged = !slices.Equal(sharedOrder(a, b), sharedOrder(b, a))
	}
	return result, nil
}

func sharedOrder(a, b section) []string {
	var shared []string
	for _, key := range a.order {
		if _, exists := b.records[key]; exists {
			shared = append(shared, key)
		}
	}
	return shared
}

func CompareAll(before, after *Document) (map[string]Result, error) {
	out := map[string]Result{}
	for _, name := range sectionNames {
		result, err := Compare(before, after, name)
		if err != nil {
			return nil, err
		}
		out[name] = result
	}
	return out, nil
}
