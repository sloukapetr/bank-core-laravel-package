<?php

declare(strict_types=1);

namespace SloukaPetr\Bank;

use Illuminate\Support\ServiceProvider;

final class BankServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bank.php', 'bank');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/bank.php' => config_path('bank.php'),
        ], 'bank-config');
    }
}
