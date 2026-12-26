<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Contracts\Database\ModelIdentifier;
use Illuminate\Contracts\Encryption\Encrypter as EncrypterContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Auth\User;
use Illuminate\Queue\SyncQueue;
use Illuminate\Support\Facades\Artisan;
use LaravelAuditor\Tests\Fixtures\EncryptedQueuePayloadJob;
use LaravelAuditor\Tests\Fixtures\QueuePayloadJob;

it('requires evidence of readable persisted data for AUD-QUE-002', function () {
    $exit = Artisan::call('auditor:rules', ['--domain' => 'security', '--applicable' => true, '--json' => true]);
    $rules = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    $rule = array_column($rules, null, 'id')['AUD-QUE-002'];

    expect($exit)->toBe(0)
        ->and($rule['severity'])->toBe('medium')
        ->and($rule['confidence'])->toBe('medium')
        ->and(implode(' ', $rule['evidence']))->toContain('driver', 'serialization', 'encryption')
        ->and(implode(' ', $rule['false_positive_considerations']))->toContain('SerializesModels', 'identifier', 'unresolved');

    foreach (['auditor', 'boost'] as $pack) {
        $skill = dirname(__DIR__, 2)."/resources/{$pack}/skills/laravel-audit-security/SKILL.md";

        expect(file_get_contents($skill))->toContain('AUD-QUE-002', 'SerializesModels', 'ShouldBeEncrypted');
    }
});

it('serializes a direct model as an identifier but retains a separate token until the command is encrypted', function () {
    // Build the command in memory without pushing or executing a job.
    $queue = new class extends SyncQueue
    {
        public function command(ShouldQueue $job): string
        {
            return $this->createObjectPayload($job, 'fixture')['data']['command'];
        }
    };
    $container = new Container;
    $queue->setContainer($container);

    $user = new User;
    $user->setRawAttributes(['id' => 42, 'private_field' => 'synthetic-model-marker']);
    $user->setHidden(['private_field']);
    $token = 'synthetic-job-marker';

    $plain = $queue->command(new QueuePayloadJob($user, $token));
    expect($plain)->toContain(ModelIdentifier::class, $token)
        ->not->toContain('synthetic-model-marker');

    $job = new EncryptedQueuePayloadJob($user, $token);
    expect($queue->command($job))->toContain($token);

    $encrypter = new Encrypter(Encrypter::generateKey('aes-256-cbc'), 'aes-256-cbc');
    $container->instance(EncrypterContract::class, $encrypter);
    $encrypted = $queue->command($job);

    expect($encrypted)->not->toContain($token)
        ->and($encrypter->decrypt($encrypted))->toContain(ModelIdentifier::class, $token)
        ->and($queue->command(new QueuePayloadJob($user, $token)))->toContain($token);
});
