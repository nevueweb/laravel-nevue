<?php

declare(strict_types=1);

namespace Nevue\Laravel\Tests;

use Nevue\Laravel\NevueServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected const SITE = 'nv_abc123def456gh';

    protected function getPackageProviders($app): array
    {
        return [NevueServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.url', 'https://shop.test');
        $app['config']->set('nevue.site', self::SITE);
        $app['config']->set('nevue.key', 'nvk_test');
    }
}
