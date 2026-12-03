<?php

namespace App\Facades;

use App\Flags\Evaluation;
use App\Flags\FlagManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool active(string $key, mixed $subject = null, array $attributes = [])
 * @method static Evaluation evaluate(string $key, mixed $subject = null, array $attributes = [])
 * @method static array all(mixed $subject = null, array $attributes = [], ?array $keys = null)
 * @method static void flush()
 *
 * @see FlagManager
 */
class Flags extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FlagManager::class;
    }
}
