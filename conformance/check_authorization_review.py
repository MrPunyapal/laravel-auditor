"""Validate real PHP change reviews and malformed authorization evidence."""
import copy
import json
from pathlib import Path
import subprocess

from jsonschema import Draft202012Validator

root = Path(__file__).resolve().parents[1]
schema = json.loads((root / 'resources/auditor/schema/change-review.schema.json').read_text(encoding='utf-8'))
Draft202012Validator.check_schema(schema)
validator = Draft202012Validator(schema)
reports = json.loads(subprocess.check_output(['php', str(root / 'conformance/change-review-authorization.php')], cwd=root))
assert reports[0]['results']['snapshot_comparison']['complete'] is True
assert reports[1]['results']['snapshot_comparison']['complete'] is False
for report in reports:
    validator.validate(report)
for entry in [
    {'status': 'compared', 'before': 'failed', 'after': 'complete'},
    {'status': 'incomplete', 'before': 'complete', 'after': 'complete'},
    {'status': 'incomplete', 'before': 'secret', 'after': 'complete'},
    {'status': 'incomplete', 'before': 'legacy'},
]:
    malformed = copy.deepcopy(reports[1])
    malformed['results']['snapshot_comparison']['authorization_evidence']['gates'] = entry
    assert not validator.is_valid(malformed), entry
print('Validated complete and incomplete PHP reviews and four malformed evidence cases.')
