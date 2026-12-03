package observation

import (
	_ "embed"

	"github.com/MrPunyapal/laravel-auditor/packages/go/internal/schemas"
)

//go:embed observation-v1.schema.json
var schemaBytes []byte

const observationSchema = "https://github.com/mrpunyapal/laravel-auditor/contracts/observation-v1.schema.json"

var schema = schemas.Compile(map[string][]byte{observationSchema: schemaBytes})[observationSchema]
