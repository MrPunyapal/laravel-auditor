package schemas

import (
	"bytes"
	"errors"

	"github.com/santhosh-tekuri/jsonschema/v6"
)

type embeddedOnly struct{}

func (embeddedOnly) Load(string) (any, error) {
	return nil, errors.New("schema is not embedded")
}

// Compile registers only trusted, embedded schemas and disallows external loads.
func Compile(resources map[string][]byte) map[string]*jsonschema.Schema {
	c := jsonschema.NewCompiler()
	c.DefaultDraft(jsonschema.Draft2020)
	c.UseLoader(embeddedOnly{})
	for id, raw := range resources {
		doc, err := jsonschema.UnmarshalJSON(bytes.NewReader(raw))
		if err != nil || c.AddResource(id, doc) != nil {
			panic("invalid embedded schema")
		}
	}
	result := make(map[string]*jsonschema.Schema, len(resources))
	for id := range resources {
		result[id] = c.MustCompile(id)
	}
	return result
}
