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
assert reports[2]['results']['snapshot_comparison']['changes']['registered_events']['status'] == 'compared'
assert reports[3]['results']['snapshot_comparison']['changes']['registered_events']['status'] == 'incomplete'
assert reports[2]['results']['snapshot_comparison']['complete'] is True
assert reports[3]['results']['snapshot_comparison']['complete'] is False
assert reports[4]['results']['snapshot_comparison']['changes']['registered_events']['status'] == 'omitted'
assert reports[4]['results']['snapshot_comparison']['complete'] is True
assert 'registered_events' not in reports[0]['results']['snapshot_comparison']['changes']
for report in (reports[2], reports[3], reports[4]):
    contradictory = copy.deepcopy(report)
    comparison = contradictory['results']['snapshot_comparison']
    comparison['complete'] = not comparison['complete']
    assert not validator.is_valid(contradictory)
invalid_events = copy.deepcopy(reports[3])
invalid_events['results']['snapshot_comparison']['changes']['registered_events']['added'] = {'OrderPlaced': ['App\\First']}
assert not validator.is_valid(invalid_events)
for report, complete in [(reports[0], False), (reports[1], True)]:
    contradictory = copy.deepcopy(report)
    contradictory['results']['snapshot_comparison']['complete'] = complete
    assert not validator.is_valid(contradictory), complete
legacy = copy.deepcopy(reports[0])
del legacy['results']['snapshot_comparison']['authorization_evidence']
validator.validate(legacy)
legacy['results']['snapshot_comparison']['complete'] = False
assert not validator.is_valid(legacy)
for entry in [
    {'status': 'compared', 'before': 'failed', 'after': 'complete'},
    {'status': 'incomplete', 'before': 'complete', 'after': 'complete'},
    {'status': 'incomplete', 'before': 'secret', 'after': 'complete'},
    {'status': 'incomplete', 'before': 'legacy'},
]:
    malformed = copy.deepcopy(reports[1])
    malformed['results']['snapshot_comparison']['authorization_evidence']['gates'] = entry
    assert not validator.is_valid(malformed), entry
print('Validated PHP reviews, legacy completeness and contradictory or malformed evidence cases.')

for report, state, complete in [
    (reports[5], 'compared', True),
    (reports[6], 'incomplete', False),
    (reports[7], 'omitted', True),
    (reports[8], 'incomplete', False),
]:
    comparison = report['results']['snapshot_comparison']
    assert comparison['complete'] is complete
    assert comparison['changes']['scheduler'] == {
        'status': state, 'changed': False, 'before': [], 'after': [],
    }
    contradictory = copy.deepcopy(report)
    contradictory['results']['snapshot_comparison']['complete'] = not complete
    assert not validator.is_valid(contradictory)
    impossible = copy.deepcopy(report)
    impossible['results']['snapshot_comparison']['changes']['scheduler']['changed'] = True
    assert not validator.is_valid(impossible)
assert 'scheduler' not in reports[0]['results']['snapshot_comparison']['changes']
invalid_scheduler = copy.deepcopy(reports[6])
invalid_scheduler['results']['snapshot_comparison']['changes']['scheduler']['after'] = [
    {'expression': '0 1 * * *', 'timezone': None, 'without_overlapping': False},
]
assert not validator.is_valid(invalid_scheduler)

for report, state, complete in zip(reports[9:], ['compared', 'incomplete', 'omitted'], [True, False, True], strict=True):
    comparison = report['results']['snapshot_comparison']
    assert comparison['complete'] is complete
    assert comparison['changes']['queue_jobs']['status'] == state
    contradictory = copy.deepcopy(report)
    contradictory['results']['snapshot_comparison']['complete'] = not complete
    assert not validator.is_valid(contradictory)

assert 'queue_jobs' not in reports[0]['results']['snapshot_comparison']['changes']
queue_addition = reports[9]['results']['snapshot_comparison']['changes']['queue_jobs']['added'][0]
for report in reports[10:12]:
    impossible = copy.deepcopy(report)
    impossible['results']['snapshot_comparison']['changes']['queue_jobs']['added'].append(queue_addition)
    assert not validator.is_valid(impossible)
invalid_job = copy.deepcopy(reports[9])
invalid_job['results']['snapshot_comparison']['changes']['queue_jobs']['added'][0]['interfaces'] = ['fixture\\shouldqueue']
assert not validator.is_valid(invalid_job)
