<?php

namespace RSE\LinkShortener\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use RSE\LinkShortener\LinkShortenerServiceProvider;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadLaravelMigrations();

        $this->artisan('migrate');
    }

    protected function getPackageProviders($app): array
    {
        return [
            LinkShortenerServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);

        // Set up package config
        $app['config']->set('link-shortener.table', 'short_links');
        $app['config']->set('link-shortener.token_length', 8);
        $app['config']->set('link-shortener.token_sequence', 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789');
    }
}
