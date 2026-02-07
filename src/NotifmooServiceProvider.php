<?php

namespace Pimphand\Notifmoo;

use Illuminate\Support\ServiceProvider;

class NotifmooServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/notifmoo.php', 'notifmoo');

        $this->app->singleton(NotifMooService::class, function ($app) {
            return new NotifMooService(
                rtrim(config('notifmoo.url', 'http://127.0.0.1:3000'), '/')
            );
        });

        $this->app->alias(NotifMooService::class, 'notifmoo');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/notifmoo.php' => config_path('notifmoo.php'),
            ], 'notifmoo-config');

            $this->publishes([
                __DIR__ . '/../resources/js/notifmoo.js' => public_path('vendor/notifmoo/notifmoo.js'),
                __DIR__ . '/../resources/js/sw-notifmoo.js' => public_path('vendor/notifmoo/sw-notifmoo.js'),
                __DIR__ . '/../resources/images/icon-default.png' => public_path('vendor/notifmoo/icon-default.png'),
            ], 'notifmoo-assets');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/notifmoo'),
            ], 'notifmoo-views');
        }

        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'notifmoo');
    }
}
