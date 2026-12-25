<?php

declare(strict_types=1);

namespace LaravelAuditor\Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Auth\User;
use Illuminate\Queue\SerializesModels;

class QueuePayloadJob implements ShouldQueue
{
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $token,
    ) {}
}
