<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Context\Collectors\ModelsCollector;
use LaravelAuditor\MCP\McpToolRegistry;
use LaravelAuditor\Tests\Fixtures\Models\CustomProfile;
use LaravelAuditor\Tests\Fixtures\Models\MixedProfile;
use LaravelAuditor\Tests\Fixtures\Models\PropertyProfile;
use Workbench\App\Models\Post;

it('flags the missing native fillable initialization in CLI and filtered MCP model context', function () {
    expect(Artisan::call('auditor:context', ['collector' => 'models']))->toBe(0);
    $context = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $post = array_column($context['models'], null, 'class')[Post::class];

    $tool = collect(app(McpToolRegistry::class)->all())->firstWhere('name', 'models');
    $result = $tool->call(['class' => Post::class]);
    $filtered = json_decode($result['content'][0]['text'], true, flags: JSON_THROW_ON_ERROR);

    expect($filtered['filtered'])->toBeTrue()
        ->and($filtered['models'])->toBe([$post])
        ->and($post['fillable'])->toBe([]);

    if (! method_exists(Model::class, 'initializeGuardsAttributes')) {
        expect($post)->not->toHaveKey('mass_assignment');

        return;
    }

    // Only the known Workbench fixture gets the native initializer as a control.
    $control = (new ReflectionClass(Post::class))->newInstanceWithoutConstructor();
    $control->initializeGuardsAttributes();

    expect($control->getFillable())->toBe(['user_id', 'title', 'body'])
        ->and($post['mass_assignment'])->toBe(['status' => 'partial', 'attributes' => ['Fillable']]);
});

it('preserves property and custom getter values without executing guard declarations or model hooks', function () {
    // Resolve the Workbench namespace while the path still matches Composer.
    app()->getNamespace();
    app()->useAppPath(dirname(__DIR__).'/Fixtures');
    PropertyProfile::$calls = 0;

    $result = app(ModelsCollector::class)->collectFiltered(['class' => 'Profile']);
    $models = array_column($result['models'], null, 'class');
    $plain = $models[PropertyProfile::class];
    $mixed = $models[MixedProfile::class];
    $custom = $models[CustomProfile::class];

    expect(PropertyProfile::$calls)->toBe(0)
        ->and($plain['fillable'])->toBe(['nickname'])
        ->and($plain['relationships']['owner'])->toBe('belongsTo')
        ->and($plain)->not->toHaveKey('mass_assignment')
        ->and($mixed['fillable'])->toBe(['nickname'])
        ->and($custom['guarded'])->toBe(['custom']);

    if (! method_exists(Model::class, 'initializeGuardsAttributes')) {
        expect($mixed)->not->toHaveKey('mass_assignment')
            ->and($custom)->not->toHaveKey('mass_assignment');

        return;
    }

    expect($mixed['mass_assignment'])->toBe(['status' => 'partial', 'attributes' => ['Fillable', 'Guarded']])
        ->and($custom['mass_assignment'])->toBe(['status' => 'partial', 'attributes' => ['Fillable', 'Guarded', 'Unguarded']]);
});
