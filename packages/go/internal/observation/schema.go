package observation

import (
	_ "embed"
	"encoding/json"
	"reflect"
	"regexp"
	"strings"
	"unicode/utf8"
)

//go:embed observation-v1.schema.json
var schemaBytes []byte

// This evaluator intentionally implements only the keywords used by the
// embedded v1 schema. It is not a general JSON Schema implementation.
var schema = func() map[string]any {
	v, err := parseJSON(schemaBytes)
	if err != nil {
		panic("invalid embedded observation schema")
	}
	return v.(map[string]any)
}()

func schemaValid(value any, rule map[string]any) bool {
	for key, arg := range rule {
		switch key {
		case "$schema", "$id", "$defs", "title", "description":
			// Metadata and definitions.
		case "$ref":
			ref, ok := strings.CutPrefix(arg.(string), "#/$defs/")
			if !ok {
				return false
			}
			target, ok := schema["$defs"].(map[string]any)[ref].(map[string]any)
			if !ok || !schemaValid(value, target) {
				return false
			}
		case "type":
			switch types := arg.(type) {
			case string:
				if !matchesType(value, types) {
					return false
				}
			case []any:
				match := false
				for _, t := range types {
					match = match || matchesType(value, t.(string))
				}
				if !match {
					return false
				}
			default:
				return false
			}
		case "const":
			if !reflect.DeepEqual(value, arg) {
				return false
			}
		case "enum":
			match := false
			for _, option := range arg.([]any) {
				match = match || reflect.DeepEqual(value, option)
			}
			if !match {
				return false
			}
		case "allOf", "anyOf", "oneOf":
			options := arg.([]any)
			matches := 0
			for _, option := range options {
				if schemaValid(value, option.(map[string]any)) {
					matches++
				}
			}
			if (key == "allOf" && matches != len(options)) ||
				(key == "anyOf" && matches == 0) ||
				(key == "oneOf" && matches != 1) {
				return false
			}
		case "not":
			if schemaValid(value, arg.(map[string]any)) {
				return false
			}
		case "if":
			if schemaValid(value, arg.(map[string]any)) {
				if then, ok := rule["then"].(map[string]any); ok && !schemaValid(value, then) {
					return false
				}
			} else if other, ok := rule["else"].(map[string]any); ok && !schemaValid(value, other) {
				return false
			}
		case "then", "else":
			// Evaluated by if.
		case "required":
			if m, ok := value.(map[string]any); ok {
				for _, name := range arg.([]any) {
					if _, exists := m[name.(string)]; !exists {
						return false
					}
				}
			}
		case "properties":
			if m, ok := value.(map[string]any); ok {
				for name, property := range arg.(map[string]any) {
					if item, exists := m[name]; exists && !schemaValid(item, property.(map[string]any)) {
						return false
					}
				}
			}
		case "additionalProperties":
			if m, ok := value.(map[string]any); ok {
				properties, _ := rule["properties"].(map[string]any)
				for name, item := range m {
					if _, known := properties[name]; known {
						continue
					}
					switch additional := arg.(type) {
					case bool:
						if !additional {
							return false
						}
					case map[string]any:
						if !schemaValid(item, additional) {
							return false
						}
					default:
						return false
					}
				}
			}
		case "propertyNames":
			if m, ok := value.(map[string]any); ok {
				for name := range m {
					if !schemaValid(name, arg.(map[string]any)) {
						return false
					}
				}
			}
		case "pattern":
			if s, ok := value.(string); ok {
				match, err := regexp.MatchString(arg.(string), s)
				if err != nil || !match {
					return false
				}
			}
		case "minLength":
			if s, ok := value.(string); ok && utf8.RuneCountInString(s) < number(arg) {
				return false
			}
		case "minItems", "maxItems":
			if a, ok := value.([]any); ok {
				if (key == "minItems" && len(a) < number(arg)) ||
					(key == "maxItems" && len(a) > number(arg)) {
					return false
				}
			}
		case "items":
			if a, ok := value.([]any); ok {
				for _, item := range a {
					if !schemaValid(item, arg.(map[string]any)) {
						return false
					}
				}
			}
		case "uniqueItems":
			if a, ok := value.([]any); ok && arg == true {
				// All v1 uniqueItems arrays contain strings.
				seen := map[string]bool{}
				for _, item := range a {
					s, ok := item.(string)
					if !ok || seen[s] {
						return false
					}
					seen[s] = true
				}
			}
		case "contains":
			if a, ok := value.([]any); ok {
				found := false
				for _, item := range a {
					if schemaValid(item, arg.(map[string]any)) {
						found = true
						break
					}
				}
				if !found {
					return false
				}
			}
		case "minimum", "maximum":
			if n, ok := value.(json.Number); ok {
				x, err := n.Int64()
				bound, boundErr := arg.(json.Number).Int64()
				if err != nil || boundErr != nil ||
					(key == "minimum" && x < bound) || (key == "maximum" && x > bound) {
					return false
				}
			}
		default:
			// Never accept an unknown validation keyword by ignoring it.
			return false
		}
	}
	return true
}

func number(v any) int {
	n, err := v.(json.Number).Int64()
	if err != nil {
		panic("invalid embedded schema bound")
	}
	return int(n)
}

func matchesType(v any, t string) bool {
	switch t {
	case "null":
		return v == nil
	case "object":
		_, ok := v.(map[string]any)
		return ok
	case "array":
		_, ok := v.([]any)
		return ok
	case "string":
		_, ok := v.(string)
		return ok
	case "integer":
		_, ok := v.(json.Number)
		return ok
	case "boolean":
		_, ok := v.(bool)
		return ok
	default:
		return false
	}
}
