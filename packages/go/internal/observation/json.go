package observation

import (
	"bytes"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"strconv"
	"strings"
	"unicode/utf8"
)

var errJSON = errors.New("invalid portable JSON")

// parseJSON rejects information-losing input before decoding.
func parseJSON(raw []byte) (any, error) {
	if !utf8.Valid(raw) || !scalarEscapes(raw) {
		return nil, errJSON
	}
	d := json.NewDecoder(bytes.NewReader(raw))
	d.UseNumber()
	value, err := readValue(d, 0)
	if err != nil {
		return nil, errJSON
	}
	if _, err = d.Token(); err != io.EOF {
		return nil, errJSON
	}
	return value, nil
}

// encoding/json replaces unpaired surrogates. Inspect escaped UTF-16 before it
// does so. The decoder separately checks the complete JSON grammar.
func scalarEscapes(raw []byte) bool {
	inString := false
	for i := 0; i < len(raw); i++ {
		switch raw[i] {
		case '"':
			inString = !inString
		case '\\':
			if !inString {
				return false
			}
			i++
			if i >= len(raw) {
				return false
			}
			if raw[i] != 'u' {
				continue
			}
			if i+4 >= len(raw) {
				return false
			}
			n, err := strconv.ParseUint(string(raw[i+1:i+5]), 16, 16)
			if err != nil {
				return false
			}
			i += 4
			if n >= 0xdc00 && n <= 0xdfff {
				return false
			}
			if n >= 0xd800 && n <= 0xdbff {
				if i+6 >= len(raw) || raw[i+1] != '\\' || raw[i+2] != 'u' {
					return false
				}
				low, err := strconv.ParseUint(string(raw[i+3:i+7]), 16, 16)
				if err != nil || low < 0xdc00 || low > 0xdfff {
					return false
				}
				i += 6
			}
		}
	}
	return !inString
}

func readValue(d *json.Decoder, depth int) (any, error) {
	// Portable v1 has fixed, shallow structure.
	if depth > 256 {
		return nil, errJSON
	}
	t, err := d.Token()
	if err != nil {
		return nil, err
	}
	switch v := t.(type) {
	case json.Delim:
		switch v {
		case '{':
			m := map[string]any{}
			for d.More() {
				k, err := d.Token()
				if err != nil {
					return nil, err
				}
				key, ok := k.(string)
				if _, exists := m[key]; !ok || exists {
					return nil, errJSON
				}
				item, err := readValue(d, depth+1)
				if err != nil {
					return nil, err
				}
				m[key] = item
			}
			end, err := d.Token()
			if err != nil || end != json.Delim('}') {
				return nil, errJSON
			}
			return m, nil
		case '[':
			a := []any{}
			for d.More() {
				item, err := readValue(d, depth+1)
				if err != nil {
					return nil, err
				}
				a = append(a, item)
			}
			end, err := d.Token()
			if err != nil || end != json.Delim(']') {
				return nil, errJSON
			}
			return a, nil
		default:
			return nil, errJSON
		}
	case json.Number:
		if strings.ContainsAny(string(v), ".eE") {
			return nil, errJSON
		}
		return v, nil
	default:
		return v, nil
	}
}

// Identity tuples use compact JSON with scalar UTF-8, including U+2028 and
// U+2029, rather than encoding/json's JavaScript-specific escaping.
func tupleJSON(value any) string {
	var b strings.Builder
	appendTuple(&b, value)
	return b.String()
}

func appendTuple(b *strings.Builder, value any) {
	switch v := value.(type) {
	case nil:
		b.WriteString("null")
	case string:
		b.WriteByte('"')
		for _, r := range v {
			switch r {
			case '"', '\\':
				b.WriteByte('\\')
				b.WriteRune(r)
			case '\b':
				b.WriteString("\\b")
			case '\f':
				b.WriteString("\\f")
			case '\n':
				b.WriteString("\\n")
			case '\r':
				b.WriteString("\\r")
			case '\t':
				b.WriteString("\\t")
			default:
				if r < 0x20 {
					fmt.Fprintf(b, "\\u%04x", r)
				} else {
					b.WriteRune(r)
				}
			}
		}
		b.WriteByte('"')
	case []any:
		b.WriteByte('[')
		for i, item := range v {
			if i > 0 {
				b.WriteByte(',')
			}
			appendTuple(b, item)
		}
		b.WriteByte(']')
	default:
		panic("invalid internal identity tuple")
	}
}
