<?php

declare(strict_types=1);

namespace LaravelAuditor\Context\Collectors;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\Router;
use LaravelAuditor\Context\ContextCollector;
use LaravelAuditor\Support\ApplicationPaths;
use ReflectionClass;
use RuntimeException;
use Throwable;

/**
 * Collects authorization context: registered gates and policy files.
 *
 * The gate is resolved lazily and defensively because the authorization
 * stack is not always available (e.g. minimal console contexts).
 */
final class AuthorizationCollector implements ContextCollector
{
    public function __construct(
        private readonly Filesystem $files,
        private readonly ApplicationPaths $paths,
        private readonly ?Gate $gate = null,
        private readonly ?Router $router = null,
    ) {}

    public function name(): string
    {
        return 'policies_authorization';
    }

    public function description(): string
    {
        return 'List registered gates, policy classes, and authorization-related files.';
    }

    /**
     * @return array<string, mixed>
     */
    public function collect(): array
    {
        $result = [];
        $evidence = [];

        foreach (['gates' => $this->gates(...), 'policies' => $this->policies(...), 'policy_files' => $this->policyFiles(...), 'middleware' => $this->authMiddleware(...)] as $field => $collect) {
            if ($this->gate === null && in_array($field, ['gates', 'policies'], true)) {
                $result[$field] = [];
                $evidence[$field] = ['status' => 'unavailable', 'reason' => 'gate_unavailable'];

                continue;
            }

            try {
                $result[$field] = $collect();
                $evidence[$field] = ['status' => 'complete', 'reason' => null];
            } catch (Throwable) {
                $result[$field] = [];
                $evidence[$field] = ['status' => 'failed', 'reason' => 'collection_failed'];
            }
        }

        return [...$result, 'evidence' => $evidence];
    }

    /**
     * @return list<string>
     */
    private function gates(): array
    {
        $gate = $this->resolveGate();

        if ($gate === null) {
            return [];
        }

        try {
            $reflection = new ReflectionClass($gate);

            $property = $reflection->getProperty('abilities');

            return array_map('strval', array_keys((array) $property->getValue($gate)));
        } catch (Throwable) {
            throw new RuntimeException('Gate metadata unavailable.');
        }
    }

    /**
     * @return array<string, string>
     */
    private function policies(): array
    {
        $gate = $this->resolveGate();

        if ($gate === null) {
            return [];
        }

        try {
            $reflection = new ReflectionClass($gate);

            $property = $reflection->getProperty('policies');

            $policies = (array) $property->getValue($gate);

            $result = [];

            foreach ($policies as $model => $policy) {
                if (is_string($model) && is_string($policy)) {
                    $result[$model] = $policy;
                } else {
                    throw new RuntimeException('Invalid policy metadata.');
                }
            }

            ksort($result);

            return $result;
        } catch (Throwable) {
            throw new RuntimeException('Policy metadata unavailable.');
        }
    }

    /**
     * @return list<string>
     */
    private function policyFiles(): array
    {
        $files = [];

        foreach ($this->paths->directories('Policies') as $directory) {
            foreach ($this->files->allFiles($directory) as $file) {
                $files[] = $file->getRelativePathname();
            }
        }

        sort($files);

        return array_values(array_unique($files));
    }

    /**
     * @return list<string>
     */
    private function authMiddleware(): array
    {
        try {
            $router = $this->router ?? app('router');
            $alias = $router->getMiddleware();

            return array_map('strval', array_keys((array) $alias));
        } catch (Throwable) {
            throw new RuntimeException('Middleware metadata unavailable.');
        }
    }

    private function resolveGate(): ?Gate
    {
        return $this->gate;
    }
}
