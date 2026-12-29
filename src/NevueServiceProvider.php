<?php

declare(strict_types=1);

namespace Nevue\Laravel;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Nevue\Laravel\Components\Event;
use Nevue\Laravel\Components\Script;

final class NevueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/nevue.php', 'nevue');
        $this->app->bind(Nevue::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'nevue');

        Blade::component(Script::class, 'nevue');
        Blade::component(Event::class, 'nevue-event');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/nevue.php' => config_path('nevue.php')], 'nevue-config');
        }
    }
}
