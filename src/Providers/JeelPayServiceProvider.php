<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Providers;

use DigitalTunnel\JeelPay\Auth\AccessTokenManager;
use DigitalTunnel\JeelPay\Http\Controllers\WebhookController;
use DigitalTunnel\JeelPay\Http\Middleware\VerifyWebhookSignature;
use DigitalTunnel\JeelPay\JeelPay;
use DigitalTunnel\JeelPay\JeelPayClient;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class JeelPayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/jeelpay.php', 'jeelpay');

        $this->app->singleton(AccessTokenManager::class, function ($app) {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('jeelpay', []);

            $store = $config['cache']['store'] ?? null;
            /** @var CacheRepository $cache */
            $cache = $store
                ? $app->make(CacheFactory::class)->store($store)
                : $app->make(CacheRepository::class);

            return new AccessTokenManager($config, $cache);
        });

        $this->app->singleton(JeelPayClient::class, function ($app) {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('jeelpay', []);

            return new JeelPayClient($config, $app->make(AccessTokenManager::class));
        });

        $this->app->singleton(JeelPay::class, function ($app) {
            return new JeelPay($app->make(JeelPayClient::class));
        });
    }

    public function boot(): void
    {
        $this->registerMiddlewareAlias();
        $this->registerWebhookRoute();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/jeelpay.php' => config_path('jeelpay.php'),
            ], 'jeelpay-config');

            $this->publishesMigrations([
                __DIR__.'/../../database/migrations' => database_path('migrations'),
            ], 'jeelpay-migrations');
        }
    }

    protected function registerMiddlewareAlias(): void
    {
        /** @var Router $router */
        $router = $this->app->make('router');
        $router->aliasMiddleware('jeelpay.verify-signature', VerifyWebhookSignature::class);
    }

    protected function registerWebhookRoute(): void
    {
        $config = $this->app['config']->get('jeelpay.webhook', []);

        if (! ($config['enabled'] ?? true)) {
            return;
        }

        $path = (string) ($config['path'] ?? 'webhooks/jeelpay');
        $name = (string) ($config['name'] ?? 'jeelpay.webhook');

        // Outside the `web` group → CSRF, sessions, and cookies do not apply.
        // The signature middleware is the only gate.
        Route::post($path, WebhookController::class)
            ->middleware([VerifyWebhookSignature::class])
            ->name($name);
    }
}
