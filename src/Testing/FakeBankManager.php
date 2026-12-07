<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Testing;

use Closure;
use SloukaPetr\Bank\BankManager;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Payments\PaymentBatch;

/**
 * Handle returned by {@see BankManager::fake()}. Calls go to the same manager the facade uses.
 */
final class FakeBankManager
{
    public function __construct(private readonly BankManager $bank) {}

    /**
     * @param  (Closure(AccountRef): bool)|null  $filter
     */
    public function assertFetched(string $name, ?Closure $filter = null): void
    {
        $this->bank->assertFetched($name, $filter);
    }

    /**
     * @param  (Closure(AccountRef): bool)|null  $filter
     */
    public function assertVerified(string $name, ?Closure $filter = null): void
    {
        $this->bank->assertVerified($name, $filter);
    }

    /**
     * @param  (Closure(PaymentBatch): bool)|null  $filter
     */
    public function assertPaymentsSubmitted(string $name, ?Closure $filter = null): void
    {
        $this->bank->assertPaymentsSubmitted($name, $filter);
    }

    public function assertNoPaymentsSubmitted(): void
    {
        $this->bank->assertNoPaymentsSubmitted();
    }

    public function assertNothingFetched(): void
    {
        $this->bank->assertNothingFetched();
    }

    /**
     * @internal
     */
    public function recordedLog(): FakeBankLog
    {
        return $this->bank->recordedLog();
    }

    /**
     * @param  list<mixed>  $arguments
     */
    public function __call(string $name, array $arguments): mixed
    {
        return $this->bank->{$name}(...$arguments);
    }
}
