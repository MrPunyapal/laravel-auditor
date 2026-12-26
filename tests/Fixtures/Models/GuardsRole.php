<?php

declare(strict_types=1);

namespace LaravelAuditor\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;

#[Guarded(['role'])]
trait GuardsRole {}
