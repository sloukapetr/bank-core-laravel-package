<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Feature;

use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Orchestra\Testbench\TestCase;
use SloukaPetr\Bank\BankManager;
use SloukaPetr\Bank\BankServiceProvider;
use SloukaPetr\Bank\Facades\Bank;
use SloukaPetr\Bank\Tests\Fixtures\TransactionsOnlyDriver;

final class ProviderRegistrationTest extends TestCase
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            RegisteredBeforeBankProvider::class,
            BankServiceProvider::class,
            RegisteredAfterBankProvider::class,
        ];
    }

    public function test_drivers_register_from_providers_in_either_order(): void
    {
        $this->assertSame(
            ['from-register', 'from-later-register', 'from-boot'],
            Bank::names(),
        );
        $this->assertSame('from-register', Bank::source('from-register')->name());
        $this->assertSame('from-later-register', Bank::source('from-later-register')->name());
        $this->assertSame('from-boot', Bank::source('from-boot')->name());
    }
}

final class RegisteredBeforeBankProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving(BankManager::class, function (BankManager $bank): void {
            $bank->extend('from-register', fn (): TransactionsOnlyDriver => new TransactionsOnlyDriver('from-register'));
        });
    }

    public function boot(): void
    {
        Bank::extend('from-boot', fn (): TransactionsOnlyDriver => new TransactionsOnlyDriver('from-boot'));
    }
}

final class RegisteredAfterBankProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->callAfterResolving(BankManager::class, function (BankManager $bank): void {
            $bank->extend('from-later-register', fn (): TransactionsOnlyDriver => new TransactionsOnlyDriver('from-later-register'));
        });
    }
}
