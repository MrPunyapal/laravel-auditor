<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Artisan;
use Laravel\Mcp\Request as McpRequest;
use LaravelAuditor\Context\Collectors\RoutesCollector;
use LaravelAuditor\Context\Snapshots\SnapshotBuilder;
use LaravelAuditor\MCP\Boost\Tools\RoutesTool;
use LaravelAuditor\MCP\McpTool;

// Both records exist globally. The second is not a child of the first.
final class AuditorBindingNode extends Model
{
    public function resolveRouteBinding($value, $field = null): self
    {
        return new self;
    }

    public function resolveChildRouteBinding($childType, $value, $field): ?self
    {
        return null;
    }
}

it('distinguishes identical normalized routes whose implicit child lookup differs', function () {
    $router = app(Router::class);
    $route = $router->get('binding-audit/{parent}/{child:slug}', static fn (AuditorBindingNode $parent, AuditorBindingNode $child): string => 'ok');
    $filters = ['uri' => 'binding-audit'];
    $collector = app(RoutesCollector::class);
    $read = static fn (): array => $collector->collectFiltered($filters)['routes'][0];

    $default = $read();
    expect($default['uri'])->toBe('binding-audit/{parent}/{child}')
        ->and($default['binding_scope'])->toBe(['mode' => 'default', 'field_parameters' => ['child']]);

    $resolve = static function () use ($router, $route): void {
        $route->bind(Request::create('/binding-audit/one/other'));
        $router->substituteImplicitBindings($route);
    };

    expect($resolve)->toThrow(ModelNotFoundException::class);

    $route->withoutScopedBindings();
    $disabled = $read();
    expect($disabled)->toBe(array_replace($default, [
        'binding_scope' => ['mode' => 'prevented', 'field_parameters' => ['child']],
    ]));
    $resolve();
    expect($route->parameter('child'))->toBeInstanceOf(AuditorBindingNode::class);

    $route->setBindingFields([]);
    $route->scopeBindings();
    expect($read()['binding_scope'])->toBe(['mode' => 'enforced', 'field_parameters' => []])
        ->and($resolve)->toThrow(ModelNotFoundException::class);
});

it('retains null field keys without exporting values or changing snapshot v1', function () {
    $router = app(Router::class);
    $route = $router->get('binding-fields/{parent}/{child}', static fn (): string => 'ok');
    $filters = ['uri' => 'binding-fields'];
    $collector = app(RoutesCollector::class);
    expect($collector->collectFiltered($filters)['routes'][0])->not->toHaveKey('binding_scope');

    $route->setBindingFields(['child' => null, 'parent' => 'private_field', 'unrelated' => 'unused']);
    $expected = ['mode' => 'default', 'field_parameters' => ['parent', 'child']];
    $rows = $collector->collectFiltered($filters)['routes'];
    expect($rows[0]['binding_scope'])->toBe($expected);

    expect(Artisan::call('auditor:context', ['collector' => 'routes']))->toBe(0);
    $json = Artisan::output();
    $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    expect($json)->not->toContain('private_field')
        ->and(collect($payload['routes'])->firstWhere('uri', $route->uri()))->toBe($rows[0]);

    $tool = new McpTool('routes', 'Routes', $collector);
    $stdio = json_decode($tool->call($filters)['content'][0]['text'], true, flags: JSON_THROW_ON_ERROR);
    $boost = app(RoutesTool::class)->handle(new McpRequest($filters));
    expect($stdio['routes'])->toBe($rows)
        ->and(json_decode((string) $boost->content(), true, flags: JSON_THROW_ON_ERROR)['routes'])->toBe($rows);

    $snapshot = app(SnapshotBuilder::class)->capture();
    $record = collect($snapshot['sections']['routes'])->firstWhere('uri', $route->uri());
    expect($record['uri'])->toBe($route->uri())
        ->and($record)->not->toHaveKey('binding_scope');
});
