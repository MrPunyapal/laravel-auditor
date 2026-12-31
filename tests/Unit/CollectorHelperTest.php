<?php

declare(strict_types=1);

use LaravelAuditor\Context\Collectors\DatabaseSchemaCollector;
use LaravelAuditor\Context\Collectors\DependenciesCollector;

it('scopes schema collection away from an empty listing', function () {
    expect(DatabaseSchemaCollector::hasSchemaScope(null))->toBeTrue();
    expect(DatabaseSchemaCollector::hasSchemaScope(['app']))->toBeTrue();
    expect(DatabaseSchemaCollector::hasSchemaScope([]))->toBeFalse();
});

it('keeps Composer failure categories and exit codes without exposing process output', function () {
    $private = 'https://example.invalid/private?token=synthetic-marker';

    expect(DependenciesCollector::composerAuditFailureReason(100, '', "curl error 7 while downloading {$private}"))
        ->toBe('composer audit failed (exit 100): download error');
    expect(DependenciesCollector::composerAuditFailureReason(1, '', "composer.json does not contain valid JSON\n{$private}"))
        ->toBe('composer audit failed (exit 1): invalid JSON input');
    expect(DependenciesCollector::composerAuditFailureReason(2, '{"broken":"synthetic-marker', ''))
        ->toBe('composer audit produced an invalid report (exit 2)');
    expect(DependenciesCollector::composerAuditFailureReason(null, '', ''))
        ->toBe('composer audit produced no parseable JSON output (exit -1)');
    expect(DependenciesCollector::composerAuditFailureReason(1, $private, "private-marker\xFF"))
        ->toBe('composer audit failed (exit 1)');
});

it('keeps npm audit exit codes without exposing registry diagnostics or log paths', function () {
    expect(DependenciesCollector::npmAuditFailureReason(1, "npm error code ENOLOCK\nLog: /private/marker"))
        ->toBe('npm audit failed (exit 1): lockfile unavailable');
    expect(DependenciesCollector::npmAuditFailureReason(2, 'npm warn audit private-marker'))
        ->toBe('npm audit produced no parseable vulnerability report (exit 2)');
    expect(DependenciesCollector::npmAuditFailureReason(null, ''))
        ->toBe('npm audit produced no parseable vulnerability report (exit -1)');
});

it('builds the Composer command for installed and locked audits', function () {
    expect(DependenciesCollector::composerAuditCommand())->toBe([
        'composer', 'audit', '--format=json', '--no-interaction', '--no-plugins',
    ]);

    expect(DependenciesCollector::composerAuditCommand(locked: true))->toBe([
        'composer', 'audit', '--locked', '--format=json', '--no-interaction', '--no-plugins',
    ]);

    expect(DependenciesCollector::composerAuditCommand(noDev: true))->toBe([
        'composer', 'audit', '--no-dev', '--format=json', '--no-interaction', '--no-plugins',
    ]);

    expect(DependenciesCollector::composerAuditCommand(locked: true, noDev: true))->toBe([
        'composer', 'audit', '--locked', '--no-dev', '--format=json', '--no-interaction', '--no-plugins',
    ]);
});
