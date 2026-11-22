<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use SloukaPetr\Bank\BankServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            BankServiceProvider::class,
        ];
    }
}
