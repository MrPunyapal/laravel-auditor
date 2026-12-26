<?php

declare(strict_types=1);

namespace LaravelAuditor\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable('title')]
class MixedProfile extends PropertyProfile
{
    use GuardsRole;
}
