<?php

declare(strict_types=1);

namespace Paymos\StatamicPaymos;

use Statamic\Providers\AddonServiceProvider;

/**
 * Official Statamic Addon Service Provider for Paymos Stablecoin Payments.
 */
class ServiceProvider extends AddonServiceProvider
{
    public function bootAddon(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/paymos.php', 'paymos');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/paymos.php' => config_path('paymos.php'),
            ], 'paymos-config');
        }
    }
}
