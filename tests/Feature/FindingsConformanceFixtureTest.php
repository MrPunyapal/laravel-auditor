<?php

declare(strict_types=1);

use LaravelAuditor\Audit\Findings\Finding;
use LaravelAuditor\Audit\Findings\FindingBaseline;
use LaravelAuditor\Audit\Findings\FindingCollection;
use LaravelAuditor\Audit\Findings\FindingLoader;

function findingsConformanceFixture(): array
{
    $contents = file_get_contents(dirname(__DIR__, 2).'/conformance/findings-v1.json');

    if (! is_string($contents)) {
        throw new RuntimeException('Could not read findings conformance fixture.');
    }

    return json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
}

it('matches shared finding lifecycle expectations for baseline versions one and two', function () {
    $fixture = findingsConformanceFixture();
    $current = new FindingCollection(...array_map(
        static fn (array $finding): Finding => Finding::fromArray($finding),
        $fixture['lifecycle']['current'],
    ));
    $expected = $fixture['lifecycle']['expected'];

    foreach (['v1' => false, 'v2' => true] as $version => $withStatus) {
        $comparison = FindingBaseline::fromArray($fixture['lifecycle']['baseline_'.$version])
            ->compare($current)
            ->toArray();

        expect($comparison['summary'])->toBe($expected['summary'])
            ->and(array_column($comparison['new'], 'id'))->toBe($expected['new_ids'])
            ->and(array_column($comparison['persistent'], 'id'))->toBe($expected['persistent_ids'])
            ->and(array_column($comparison['absent'], 'id'))->toBe($expected['absent_ids'])
            ->and(array_column($comparison['regressions'], 'id'))->toBe($expected[$version.'_regression_ids'])
            ->and($comparison['status_history_available'])->toBe($expected[$version.'_status_history_available']);

        $reopened = array_values(array_column(array_filter(
            $comparison['regressions'],
            static fn (array $regression): bool => $regression['reopened'],
        ), 'id'));

        expect($reopened)->toBe($withStatus ? $expected['v2_reopened_ids'] : []);
    }
});

it('preserves findings input compatibility and baseline identity behavior from the shared fixture', function () {
    $fixture = findingsConformanceFixture();
    $loader = new FindingLoader;
    $load = static function (array $payload) use ($loader): FindingCollection {
        $path = tempnam(sys_get_temp_dir(), 'auditor-findings-fixture-');

        if ($path === false) {
            throw new RuntimeException('Could not create findings fixture file.');
        }

        try {
            file_put_contents($path, json_encode($payload, JSON_THROW_ON_ERROR));

            return $loader->load($path);
        } finally {
            unlink($path);
        }
    };

    foreach ([
        [$fixture['lifecycle']['current'], 3],
        [$fixture['compatibility']['valid_report'], 1],
        [$fixture['compatibility']['findings_only_wrapper'], 1],
    ] as [$input, $expectedCount]) {
        expect($load($input))->toHaveCount($expectedCount);
    }

    expect(fn () => $load($fixture['compatibility']['invalid_wrapper']))
        ->toThrow(RuntimeException::class);

    $padded = Finding::fromArray($fixture['identity']['padded']);
    $baseline = FindingBaseline::fromFindings(new FindingCollection($padded));

    expect($baseline->toArray()['findings'][0]['id'])->toBe(' padded ');

    foreach (['blank', 'duplicate'] as $invalid) {
        $records = $invalid === 'duplicate'
            ? [$fixture['identity']['duplicate'], $fixture['identity']['duplicate']]
            : [$fixture['identity']['blank']];
        $findings = new FindingCollection(...array_map(
            static fn (array $finding): Finding => Finding::fromArray($finding),
            $records,
        ));

        expect(fn () => FindingBaseline::fromFindings($findings))->toThrow(RuntimeException::class);
    }
});
