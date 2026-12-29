<?php

declare(strict_types=1);

namespace Nevue\Laravel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static void track(string $name, array<string, string|int|float|bool> $properties = [], string|int|null $order = null, string|int|float|null $revenue = null, ?string $currency = null, ?string $url = null, bool $visitor = true)
 *
 * @see \Nevue\Laravel\Nevue
 */
final class Nevue extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Nevue\Laravel\Nevue::class;
    }
}
