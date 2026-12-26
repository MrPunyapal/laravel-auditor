<?php

declare(strict_types=1);

return [
    [
        'id' => 'AUD-QUE-001',
        'name' => 'Job missing retry or timeout bounds',
        'domain' => 'conventions',
        'severity' => 'medium',
        'confidence' => 'medium',
        'description' => 'A queued job that performs external I/O has no $tries/$timeout (or middleware) and can retry forever or hang a worker.',
        'why_it_matters' => 'Unbounded jobs exhaust workers and can hammer a failing third-party API.',
        'recommendation' => 'Set $tries, $timeout, and backoff on jobs that leave the process boundary.',
        'evidence' => [
            'The job class and the missing retry/timeout configuration.',
        ],
        'false_positive_considerations' => [
            'Trivial in-process jobs may not need custom retry settings.',
        ],
        'references' => [
            'https://laravel.com/docs/queues#max-job-attempts-and-timeout',
        ],
        'applicability' => [],
    ],
    [
        'id' => 'AUD-QUE-002',
        'name' => 'Sensitive data exposed in a queue payload',
        'domain' => 'security',
        'severity' => 'medium',
        'confidence' => 'medium',
        'description' => 'A persisted queue payload contains sensitive data readable by someone who should not have access to it.',
        'why_it_matters' => 'A job can carry a raw token separately from an Eloquent model, exposing it to readers of the queue store.',
        'recommendation' => 'Pass a safe reference and retrieve secrets in the worker. If sensitive command data is necessary, verify that `ShouldBeEncrypted` takes effect and restrict access to the queue store.',
        'evidence' => [
            'The job, dispatch path, effective queue driver, storage location and who can read the payload.',
            'Trace the sensitive field through serialization and effective command encryption. Use synthetic markers in a disposable fixture. Never include secret values or raw payloads in a finding.',
        ],
        'false_positive_considerations' => [
            '`SerializesModels` normally replaces a direct Eloquent model property with an identifier. Hidden attributes and later model reloading alone do not prove exposure.',
            'Exclude fields removed by custom serialization or protected by effective encryption. Withhold a finding when persistence or readability is unresolved.',
        ],
        'references' => [
            'https://laravel.com/docs/queues#creating-jobs',
            'https://laravel.com/docs/queues#encrypted-jobs',
        ],
        'applicability' => [],
    ],
    [
        'id' => 'AUD-QUE-003',
        'name' => 'Sync queue driver in a non-local environment',
        'domain' => 'performance',
        'severity' => 'medium',
        'confidence' => 'high',
        'description' => 'QUEUE_CONNECTION=sync (or queue.default=sync) is used outside local/testing, so notified/mailed/queued work runs in the request.',
        'why_it_matters' => 'The sync driver defeats queues and makes every job a latency and failure problem on the web request.',
        'recommendation' => 'Use redis/database/sqs in staging and production. Keep sync for local/tests only.',
        'evidence' => [
            'The effective queue.default value and the environment.',
        ],
        'false_positive_considerations' => [
            'Local and automated tests are expected to use sync.',
        ],
        'references' => [
            'https://laravel.com/docs/queues#driver-prerequisites',
        ],
        'applicability' => [],
    ],
];
