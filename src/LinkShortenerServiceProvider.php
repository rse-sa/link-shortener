<?php

namespace RSE\LinkShortener;

use Illuminate\Support\ServiceProvider;

class LinkShortenerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/link-shortener.php', 'link-shortener');

        $this->app->scoped('link-shortener', function () {
            return new LinkShortener;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            // Publish config
            $this->publishes([
                __DIR__ . '/../config/link-shortener.php' => config_path('link-shortener.php'),
            ], 'link-shortener-config');

            // Publish migrations
            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'link-shortener-migrations');
        }

        // Load migrations for testing
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
