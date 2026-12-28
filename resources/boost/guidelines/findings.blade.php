## Laravel Auditor findings

Follow `resources/auditor/schema/finding.schema.json` in the package. Keep each issue's `id` stable and use the matching `rule_id`. Give severity and confidence separately, with evidence, verification notes and a recommendation. Use `auditor:report` for an authorized findings file. Keep related files in the report. Use `--base` for committed PR scope and `--dirty` only for uncommitted paths. Compare baselines only at the same full scope.
