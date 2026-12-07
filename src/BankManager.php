<?php

declare(strict_types=1);

namespace SloukaPetr\Bank;

use Closure;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Assert;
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
use SloukaPetr\Bank\Exceptions\UnknownSource;
use SloukaPetr\Bank\Exceptions\UnsupportedCapability;
use SloukaPetr\Bank\Support\Capabilities;
use SloukaPetr\Bank\Testing\FakeBankDriver;
use SloukaPetr\Bank\Testing\FakeBankLog;
use SloukaPetr\Bank\Testing\FakeBankManager;

final class BankManager
{
    /** @var array<string, Closure(Container): BankDriver> */
    private array $factories = [];

    /** @var array<string, BankDriver> */
    private array $drivers = [];

    private readonly ParserRegistry $parsers;

    private ?FakeBankLog $log = null;

    public function __construct(private readonly Container $container)
    {
        $this->parsers = new ParserRegistry;
    }

    /**
     * @param  Closure(Container): BankDriver  $factory
     */
    public function extend(string $name, Closure $factory): void
    {
        $this->factories[$name] = $factory;
        unset($this->drivers[$name]);
    }

    public function driver(string $name): BankDriver
    {
        if (isset($this->drivers[$name])) {
            return $this->drivers[$name];
        }

        if (! isset($this->factories[$name])) {
            throw new UnknownSource($name);
        }

        $driver = ($this->factories[$name])($this->container);

        if (! $driver instanceof BankDriver) {
            throw new LogicException('Bank driver ['.$name.'] factory must return a bank driver.');
        }

        $this->guardCapabilities($driver);

        return $this->drivers[$name] = $driver;
    }

    public function source(string $name): TransactionSource
    {
        return $this->as($name, Capability::Transactions, TransactionSource::class);
    }

    public function statements(string $name): StatementSource
    {
        return $this->as($name, Capability::Statements, StatementSource::class);
    }

    public function balances(string $name): BalanceSource
    {
        return $this->as($name, Capability::Balances, BalanceSource::class);
    }

    public function accounts(string $name): AccountDirectory
    {
        return $this->as($name, Capability::Accounts, AccountDirectory::class);
    }

    public function payments(string $name): PaymentSubmitter
    {
        return $this->as($name, Capability::Payments, PaymentSubmitter::class);
    }

    public function paymentStatus(string $name): PaymentStatusSource
    {
        return $this->as($name, Capability::PaymentStatus, PaymentStatusSource::class);
    }

    public function supports(string $name, Capability $capability): bool
    {
        return $this->driver($name)->supports($capability);
    }

    public function has(string $name): bool
    {
        return isset($this->factories[$name]);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->factories);
    }

    /**
     * @return array<string, list<Capability>>
     */
    public function capabilities(): array
    {
        $capabilities = [];

        foreach ($this->names() as $name) {
            $capabilities[$name] = $this->driver($name)->capabilities();
        }

        return $capabilities;
    }

    public function parsers(): ParserRegistry
    {
        return $this->parsers;
    }

    /**
     * @return list<Statement>
     */
    public function parse(string $content): array
    {
        return $this->parsers()->detect($content)->parse($content);
    }

    /**
     * Replace registered drivers with fakes. Statement parsers stay registered.
     *
     * @param  array<string, FakeBankDriver|list<Transaction>>  $drivers
     */
    public function fake(array $drivers = []): FakeBankManager
    {
        $this->factories = [];
        $this->drivers = [];
        $this->log = new FakeBankLog;

        foreach ($drivers as $name => $definition) {
            if (! is_string($name) || $name === '') {
                throw new InvalidArgumentException('Fake bank drivers must be named.');
            }

            $driver = $this->fakeDriver($definition);
            $driver->attach($name, $this->log);
            $this->extend($name, static fn (): FakeBankDriver => $driver);
        }

        return new FakeBankManager($this);
    }

    /**
     * @param  (Closure(AccountRef): bool)|null  $filter
     */
    public function assertFetched(string $name, ?Closure $filter = null): void
    {
        $this->assertRecorded($this->recordedLog()->fetches, $name, $filter, 'account', 'fetch');
    }

    /**
     * @param  (Closure(AccountRef): bool)|null  $filter
     */
    public function assertVerified(string $name, ?Closure $filter = null): void
    {
        $this->assertRecorded($this->recordedLog()->verifications, $name, $filter, 'account', 'verification');
    }

    /**
     * @param  (Closure(PaymentBatch): bool)|null  $filter
     */
    public function assertPaymentsSubmitted(string $name, ?Closure $filter = null): void
    {
        $this->assertRecorded($this->recordedLog()->payments, $name, $filter, 'batch', 'payment batch');
    }

    public function assertNoPaymentsSubmitted(): void
    {
        Assert::assertSame([], $this->recordedLog()->payments, 'A payment batch was recorded.');
    }

    public function assertNothingFetched(): void
    {
        $log = $this->recordedLog();
        $drivers = array_map(fn (array $call): string => $call['driver'], $log->fetches);

        Assert::assertSame(
            [],
            $log->fetches,
            $drivers === []
                ? 'A bank fetch was recorded.'
                : 'A bank fetch was recorded for ['.implode(', ', $drivers).'].',
        );
    }

    /**
     * @internal
     */
    public function recordedLog(): FakeBankLog
    {
        if ($this->log === null) {
            throw new LogicException('Call Bank::fake() before asserting bank calls.');
        }

        return $this->log;
    }

    /**
     * @template T of BankDriver
     *
     * @param  class-string<T>  $contract
     * @return T
     */
    private function as(string $name, Capability $capability, string $contract): BankDriver
    {
        $driver = $this->driver($name);

        if (! $driver->supports($capability) || ! $driver instanceof $contract) {
            throw new UnsupportedCapability($name, $capability);
        }

        return $driver;
    }

    private function guardCapabilities(BankDriver $driver): void
    {
        $declared = $this->values($driver->capabilities());
        $implemented = $this->values(Capabilities::fromInterfaces($driver));
        sort($declared);
        sort($implemented);

        if ($driver instanceof FakeBankDriver) {
            if (array_diff($declared, $implemented) !== []) {
                throw new LogicException('Driver ['.$driver->name().'] declares a capability it does not implement.');
            }

            return;
        }

        if ($declared !== $implemented) {
            throw new LogicException('Driver ['.$driver->name().'] capabilities do not match the interfaces it implements.');
        }
    }

    /**
     * @param  FakeBankDriver|list<Transaction>  $definition
     */
    private function fakeDriver(mixed $definition): FakeBankDriver
    {
        if ($definition instanceof FakeBankDriver) {
            return $definition;
        }

        if (! is_array($definition) || ! array_is_list($definition)) {
            throw new InvalidArgumentException('Bank::fake() expects a fake driver or a list of transactions.');
        }

        foreach ($definition as $transaction) {
            if (! $transaction instanceof Transaction) {
                throw new InvalidArgumentException('Bank::fake() expects a fake driver or a list of transactions.');
            }
        }

        return FakeBankDriver::make()->withTransactions($definition);
    }

    /**
     * @param  list<array{driver: string, account?: AccountRef, batch?: PaymentBatch}>  $calls
     * @param  (Closure(AccountRef|PaymentBatch): bool)|null  $filter
     */
    private function assertRecorded(array $calls, string $name, ?Closure $filter, string $argument, string $label): void
    {
        $matched = array_values(array_filter(
            $calls,
            function (array $call) use ($name, $filter, $argument): bool {
                if ($call['driver'] !== $name) {
                    return false;
                }

                if ($filter === null) {
                    return true;
                }

                return (bool) $filter($call[$argument]);
            },
        ));

        Assert::assertNotEmpty($matched, 'No matching '.$label.' was recorded for ['.$name.'].');
    }

    /**
     * @param  list<mixed>  $capabilities
     * @return list<string>
     */
    private function values(array $capabilities): array
    {
        $values = [];

        foreach ($capabilities as $capability) {
            if (! $capability instanceof Capability) {
                throw new LogicException('Driver capabilities must be a list of '.Capability::class.' values.');
            }

            $values[] = $capability->value;
        }

        return $values;
    }
}
