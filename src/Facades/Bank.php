<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Facades;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Facade;
use SloukaPetr\Bank\BankManager;
use SloukaPetr\Bank\Contracts\AccountDirectory;
use SloukaPetr\Bank\Contracts\BalanceSource;
use SloukaPetr\Bank\Contracts\BankDriver;
use SloukaPetr\Bank\Contracts\PaymentStatusSource;
use SloukaPetr\Bank\Contracts\PaymentSubmitter;
use SloukaPetr\Bank\Contracts\StatementSource;
use SloukaPetr\Bank\Contracts\TransactionSource;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Payments\PaymentBatch;
use SloukaPetr\Bank\Data\Statement;
use SloukaPetr\Bank\Data\Transaction;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\ParserRegistry;
use SloukaPetr\Bank\Testing\FakeBankDriver;
use SloukaPetr\Bank\Testing\FakeBankLog;
use SloukaPetr\Bank\Testing\FakeBankManager;

/**
 * @method static void extend(string $name, Closure(Container): BankDriver $factory)
 * @method static BankDriver driver(string $name)
 * @method static TransactionSource source(string $name)
 * @method static StatementSource statements(string $name)
 * @method static BalanceSource balances(string $name)
 * @method static AccountDirectory accounts(string $name)
 * @method static PaymentSubmitter payments(string $name)
 * @method static PaymentStatusSource paymentStatus(string $name)
 * @method static bool supports(string $name, Capability $capability)
 * @method static bool has(string $name)
 * @method static list<string> names()
 * @method static array<string, list<Capability>> capabilities()
 * @method static ParserRegistry parsers()
 * @method static list<Statement> parse(string $content)
 * @method static FakeBankManager fake(array<string, FakeBankDriver|list<Transaction>> $drivers = [])
 * @method static void assertFetched(string $name, (Closure(AccountRef): bool)|null $filter = null)
 * @method static void assertVerified(string $name, (Closure(AccountRef): bool)|null $filter = null)
 * @method static void assertPaymentsSubmitted(string $name, (Closure(PaymentBatch): bool)|null $filter = null)
 * @method static void assertNoPaymentsSubmitted()
 * @method static void assertNothingFetched()
 * @method static FakeBankLog recordedLog()
 */
final class Bank extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BankManager::class;
    }
}
