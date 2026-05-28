<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Tests;

use DigitalTunnel\JeelPay\Providers\JeelPayServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            JeelPayServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('jeelpay.environment', 'sandbox');
        $app['config']->set('jeelpay.client_id', 'test_client_id');
        $app['config']->set('jeelpay.client_secret', 'test_client_secret');
        $app['config']->set('jeelpay.cache.store', 'array');
        $app['config']->set('jeelpay.persistence.webhook_events.enabled', true);
        $app['config']->set('jeelpay.persistence.checkouts.enabled', true);
        $app['config']->set('jeelpay.persistence.refunds.enabled', true);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
