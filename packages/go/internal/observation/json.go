package observation

import (
	"fmt"
	"strings"

	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/strictjson"
)

func parseJSON(raw []byte) (any, error) { return strictjson.Parse(raw, true) }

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
