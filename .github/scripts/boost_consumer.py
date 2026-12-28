"""Exercise the real Boost CLI with saved selections, without starting an agent."""

import json
import os
import subprocess
import tempfile
from pathlib import Path

PACKAGE = 'mrpunyapal/laravel-auditor'
BOOST = 'df11f33496bb31fb6b452eb78550941c9208a3fc'
ROOT = Path(__file__).resolve().parents[2]


def run(cwd, *args):
    return subprocess.check_output(args, cwd=cwd, text=True, env={
        'PATH': os.environ['PATH'], 'HOME': str(ROOT_HOME),
        'APP_ENV': 'local', 'CACHE_STORE': 'array', 'SESSION_DRIVER': 'array',
    })


def managed(path):
    data = path.read_bytes()
    start, end = b'<laravel-boost-guidelines>', b'</laravel-boost-guidelines>'
    assert data.count(start) == data.count(end) == 1
    assert data.startswith(b'Keep this introduction.\n') and data.endswith(b'Keep this footer.\n')
    return data[data.index(start):data.index(end) + len(end)]


def lines(path):
    # Boost's MarkdownFormatter adjusts blank lines around headings.
    return [line for line in path.read_bytes().splitlines() if line.strip()]


def check(tmp):
    app, package = tmp / 'app', tmp / 'package'
    package.mkdir()
    # The matrix changes the checkout's dev requirements. Install the committed tree.
    print('Auditor checkout:', run(ROOT, 'git', 'rev-parse', 'HEAD').strip())
    run(ROOT, 'git', 'archive', '-o', tmp / 'package.tar', 'HEAD')
    run(package, 'tar', '-xf', tmp / 'package.tar')
    flags = ['--prefer-dist', '--no-interaction', '--no-plugins', '--no-scripts']
    run(tmp, 'composer', 'create-project', '--no-install', *flags, 'laravel/laravel', 'app', '13.11.0')
    manifest = app / 'composer.json'
    config = json.loads(manifest.read_text())
    config['repositories'] = [{
        'type': 'path', 'url': str(package),
        'options': {'symlink': False, 'versions': {PACKAGE: 'dev-qa'}},
    }]
    config['require-dev'].update({'laravel/boost': '2.11.2', PACKAGE: 'dev-qa'})
    manifest.write_text(json.dumps(config))
    run(app, 'composer', 'update', '--no-progress', *flags)
    lock = json.loads((app / 'composer.lock').read_text())
    resolved = {p['name']: p for p in lock['packages'] + lock['packages-dev']}
    assert resolved[PACKAGE]['dist']['type'] == 'path'
    assert resolved['laravel/boost']['source']['reference'] == BOOST
    assert resolved['laravel/framework']['version'].lstrip('v').startswith('13.')
    for name in ('laravel/framework', 'laravel/boost'):
        print(name, resolved[name]['version'], resolved[name]['source']['reference'])

    def artisan(*args):
        return run(app, 'php', 'artisan', *args, '--no-interaction', '--no-ansi')

    artisan('package:discover')
    claude = app / 'CLAUDE.md'
    claude.write_text('Keep this introduction.\n<laravel-boost-guidelines>\nold\n</laravel-boost-guidelines>\nKeep this footer.\n')
    settings = app / 'boost.json'
    settings.write_text(json.dumps({'agents': ['claude_code'], 'packages': [], 'cloud': False}))
    target = app / '.claude/skills'
    source = app / 'vendor' / PACKAGE / 'resources/boost'
    skills = sorted(source.glob('skills/*/SKILL.md'))
    assert len(skills) == 9
    assert 'not selected' in artisan('auditor:status')
    artisan('boost:install', '--guidelines', '--skills')
    before = managed(claude)
    assert b'## Laravel Auditor' not in before and not list(target.glob('laravel-audit*'))
    assert 'selection is unconfirmed' in artisan('auditor:status')

    selected = json.loads(settings.read_text())
    selected['packages'] = [PACKAGE]
    settings.write_text(json.dumps(selected))
    status = artisan('auditor:status')
    assert 'Package selection only' in status and 'unverified' in status
    assert not (target / 'laravel-audit').exists()
    artisan('boost:update')
    after = managed(claude)
    assert b'auditor:status' in after and b'Never install it yourself' in after
    templates = list(source.glob('guidelines/*.blade.php'))
    assert len(templates) == 4
    for template in templates:
        assert template.read_bytes().strip() in after
    print('CLAUDE.md managed bytes: unselected', len(before), 'selected', len(after),
          'delta', len(after) - len(before), 'template bytes', sum(p.stat().st_size for p in templates))

    assert 0 < len(after) - len(before) <= 3072
    generated = [target / p.parent.name / 'SKILL.md' for p in skills]
    for original, published in zip(skills, generated):
        assert lines(original) == lines(published), published.name
    snapshot = {p: p.read_bytes() for p in [claude, *generated]}
    artisan('boost:update')
    assert all(p.read_bytes() == data for p, data in snapshot.items())
    assert 'Package selection only' in artisan('auditor:status')
    assert not (app / '.mcp.json').exists()
    print('Verified unselected, selected before publication, nine complete skills and stable repeat update.')


if __name__ == '__main__':
    with tempfile.TemporaryDirectory() as directory:
        ROOT_HOME = Path(directory) / 'home'
        ROOT_HOME.mkdir()
        check(Path(directory))
