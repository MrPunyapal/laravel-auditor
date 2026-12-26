<?php

declare(strict_types=1);

namespace LaravelAuditor\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;

// A deliberately unevaluable declaration detects attempts to read arguments.
#[Fillable([new PropertyProfile])]
#[Unguarded]
final class CustomProfile extends MixedProfile
{
    public function getGuarded(): array
    {
        return ['custom'];
    }
}
