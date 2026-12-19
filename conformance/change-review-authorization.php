<?php

declare(strict_types=1);

use LaravelAuditor\Context\Migrations\MigrationRiskAnalyzer;
use LaravelAuditor\Context\Reviews\ChangeReviewBuilder;
use LaravelAuditor\Context\Snapshots\SnapshotComparator;

spl_autoload_register(static function (string $class): void {
    $prefix = 'LaravelAuditor\\';

    if (str_starts_with($class, $prefix)) {
        require dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
    }
});

$component = ['status' => 'complete', 'reason' => null];
$snapshot = [
    'format' => 'laravel-auditor-snapshot',
    'version' => 1,
    'sections' => [
        'routes' => [],
        'route_order' => [],
        'authorization' => [
            'gates' => [], 'policies' => [], 'policy_files' => [], 'middleware_aliases' => [],
            'evidence' => array_fill_keys(['gates', 'policies', 'policy_files', 'middleware_aliases'], $component),
        ],
    ],
];
$incomplete = $snapshot;
$incomplete['sections']['authorization']['evidence']['gates'] = ['status' => 'failed', 'reason' => 'collection_failed'];
$incomplete['sections']['authorization']['gates'] = ['unreliable'];
$comparator = new SnapshotComparator;
$builder = new ChangeReviewBuilder($comparator, new MigrationRiskAnalyzer($comparator));

echo json_encode([$builder->review($snapshot, $snapshot), $builder->review($snapshot, $incomplete)], JSON_THROW_ON_ERROR);
