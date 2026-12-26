<?php

declare(strict_types=1);

namespace LaravelAuditor\Tests\Fixtures;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;

final class EncryptedQueuePayloadJob extends QueuePayloadJob implements ShouldBeEncrypted {}
