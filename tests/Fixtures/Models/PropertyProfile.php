<?php

declare(strict_types=1);

namespace LaravelAuditor\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PropertyProfile extends Model
{
    public static int $calls = 0;

    protected $fillable = ['nickname'];

    public function __construct()
    {
        self::$calls++;

        throw new LogicException('Model constructors must not run.');
    }

    protected static function booted(): void
    {
        self::$calls++;

        throw new LogicException('Boot hooks must not run.');
    }

    public function owner(): BelongsTo
    {
        self::$calls++;

        throw new LogicException('Relationship methods must not run.');
    }
}
