<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Feature;

use LogicException;
use SloukaPetr\Bank\BankManager;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Exceptions\UnknownSource;
use SloukaPetr\Bank\Exceptions\UnsupportedCapability;
use SloukaPetr\Bank\Exceptions\UnsupportedStatementFormat;
use SloukaPetr\Bank\Facades\Bank;
use SloukaPetr\Bank\Tests\Fixtures\LyingDriver;
use SloukaPetr\Bank\Tests\Fixtures\PrefixParser;
use SloukaPetr\Bank\Tests\Fixtures\TransactionsOnlyDriver;
use SloukaPetr\Bank\Tests\TestCase;

final class BankManagerTest extends TestCase
{
    public function test_source_returns_the_same_driver_instance(): void
    {
        $created = 0;

        Bank::extend('x', function () use (&$created): TransactionsOnlyDriver {
            $created++;

            return new TransactionsOnlyDriver('x');
        });

        $first = Bank::source('x');
        $second = Bank::driver('x');

        $this->assertSame($first, $second);
        $this->assertSame(1, $created);
        $this->assertTrue(Bank::has('x'));
        $this->assertSame(['x'], Bank::names());
        $this->assertSame($this->app->make(BankManager::class), $this->app->make('bank'));
    }

    public function test_unknown_driver_is_rejected(): void
    {
        $this->expectException(UnknownSource::class);

        Bank::driver('missing');
    }

    public function test_payments_are_refused_when_the_driver_only_reads_transactions(): void
    {
        Bank::extend('x', fn (): TransactionsOnlyDriver => new TransactionsOnlyDriver('x'));

        $this->assertFalse(Bank::supports('x', Capability::Payments));
        $this->assertSame([
            'x' => [Capability::Transactions],
        ], Bank::capabilities());

        try {
            Bank::payments('x');
            $this->fail('Expected an unsupported capability.');
        } catch (UnsupportedCapability $exception) {
            $this->assertSame('x', $exception->driver);
            $this->assertSame(Capability::Payments, $exception->capability);
        }
    }

    public function test_driver_capabilities_must_match_the_interfaces(): void
    {
        Bank::extend('lying', fn (): LyingDriver => new LyingDriver);

        $this->expectException(LogicException::class);

        Bank::driver('lying');
    }

    public function test_parse_uses_the_first_matching_parser_and_hides_the_file(): void
    {
        Bank::parsers()->register(new PrefixParser('gpc', 'GPC:'));
        Bank::parsers()->register(new PrefixParser('camt.053', 'CAMT:'));
        Bank::parsers()->register(new PrefixParser('late', 'GPC:'));

        $this->assertSame('gpc', Bank::parse('GPC:statement')[0]->format);
        $this->assertSame('camt.053', Bank::parse('CAMT:statement')[0]->format);

        $content = "HEAD\n".str_repeat('X', 40).str_repeat('TAIL', 20);

        try {
            Bank::parse($content);
            $this->fail('Expected an unsupported statement format.');
        } catch (UnsupportedStatementFormat $exception) {
            $this->assertStringNotContainsString($content, $exception->getMessage());
            $this->assertStringNotContainsString('TAIL', $exception->getMessage());
            $this->assertStringNotContainsString("\n", $exception->getMessage());
            $this->assertStringContainsString((string) strlen($content), $exception->getMessage());
        }
    }
}
