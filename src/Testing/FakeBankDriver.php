<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Testing;

use InvalidArgumentException;
use LogicException;
use SloukaPetr\Bank\Contracts\AccountDirectory;
use SloukaPetr\Bank\Contracts\BalanceSource;
use SloukaPetr\Bank\Contracts\PaymentStatusSource;
use SloukaPetr\Bank\Contracts\PaymentSubmitter;
use SloukaPetr\Bank\Contracts\StatementSource;
use SloukaPetr\Bank\Contracts\TransactionSource;
use SloukaPetr\Bank\Data\AccountInfo;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Balance;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Data\Cursor;
use SloukaPetr\Bank\Data\Payments\PaymentBatch;
use SloukaPetr\Bank\Data\Payments\PaymentMessage;
use SloukaPetr\Bank\Data\Payments\PaymentSubmission;
use SloukaPetr\Bank\Data\Statement;
use SloukaPetr\Bank\Data\Transaction;
use SloukaPetr\Bank\Data\TransactionBatch;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Enums\PaymentStatus;
use SloukaPetr\Bank\Exceptions\BankException;
use SloukaPetr\Bank\Exceptions\PaymentRejected;
use SloukaPetr\Bank\Support\Capabilities;

/**
 * In-memory bank used by tests. It implements every capability and can hide the ones a test does not need.
 */
final class FakeBankDriver implements AccountDirectory, BalanceSource, PaymentStatusSource, PaymentSubmitter, StatementSource, TransactionSource
{
    private ?string $driverName = null;

    private ?FakeBankLog $callLog = null;

    /** @var list<Capability>|null */
    private ?array $only = null;

    /** @var list<Transaction> */
    private array $transactions = [];

    private ?AccountRef $verifiedAccount = null;

    /** @var list<AccountInfo> */
    private array $accountList = [];

    private ?Balance $bookedBalance = null;

    private ?Statement $bookedStatement = null;

    private ?Cursor $cursorAfter = null;

    private ?PaymentStatus $acceptedStatus = null;

    /** @var list<PaymentMessage>|null */
    private ?array $rejectionMessages = null;

    private ?BankException $failure = null;

    public static function make(): self
    {
        return new self;
    }

    /**
     * Restrict the driver to these capabilities. Without arguments, return the current list.
     *
     * The method cannot return `$this` because `BankDriver::capabilities()` returns the list.
     *
     * @return list<Capability>
     */
    public function capabilities(Capability ...$only): array
    {
        if ($only !== []) {
            $unique = [];

            foreach ($only as $capability) {
                if (! in_array($capability, $unique, true)) {
                    $unique[] = $capability;
                }
            }

            $this->only = $unique;
        }

        return $this->only ?? Capabilities::fromInterfaces($this);
    }

    public function supports(Capability $capability): bool
    {
        return in_array($capability, $this->capabilities(), true);
    }

    /**
     * @param  list<Transaction>  $transactions
     */
    public function withTransactions(array $transactions): self
    {
        $this->assertList($transactions, Transaction::class, 'transactions');
        $this->transactions = $transactions;

        return $this;
    }

    public function withAccount(AccountRef $verified): self
    {
        $this->verifiedAccount = $verified;

        return $this;
    }

    /**
     * @param  list<AccountInfo>  $accounts
     */
    public function withAccounts(array $accounts): self
    {
        $this->assertList($accounts, AccountInfo::class, 'accounts');
        $this->accountList = $accounts;

        return $this;
    }

    public function withBalance(Balance $balance): self
    {
        $this->bookedBalance = $balance;

        return $this;
    }

    public function withStatement(Statement $statement): self
    {
        $this->bookedStatement = $statement;

        return $this;
    }

    public function acceptPayments(PaymentStatus $status = PaymentStatus::AwaitingAuthorization): self
    {
        $this->acceptedStatus = $status;
        $this->rejectionMessages = null;

        return $this;
    }

    /**
     * @param  list<PaymentMessage>  $messages
     */
    public function rejectPayments(array $messages): self
    {
        $this->assertList($messages, PaymentMessage::class, 'payment messages');
        $this->rejectionMessages = $messages;
        $this->acceptedStatus = null;

        return $this;
    }

    public function failWith(BankException $exception): self
    {
        $this->failure = $exception;

        return $this;
    }

    public function cursorAfterFetch(Cursor $cursor): self
    {
        $this->cursorAfter = $cursor;

        return $this;
    }

    /**
     * Bind the driver to a fake manager. Called by {@see BankManager::fake()}.
     *
     * @internal
     */
    public function attach(string $name, FakeBankLog $log): void
    {
        $this->driverName = $name;
        $this->callLog = $log;
    }

    public function name(): string
    {
        return $this->driverName ?? 'fake';
    }

    public function verify(AccountRef $account): AccountRef
    {
        $this->throwIfFailed();
        $this->log()->addVerification($this->name(), $this->withoutCredentials($account));

        return $this->verifiedAccount ?? $account;
    }

    public function fetch(AccountRef $account, ?Cursor $cursor = null): TransactionBatch
    {
        $this->throwIfFailed();
        $this->log()->addFetch($this->name(), $this->withoutCredentials($account));

        return new TransactionBatch(
            $this->transactions,
            $this->cursorAfter ?? Cursor::empty(),
        );
    }

    public function statement(AccountRef $account, int $year, int $number): Statement
    {
        $this->throwIfFailed();

        if ($this->bookedStatement === null) {
            throw new LogicException('Fake driver ['.$this->name().'] has no statement.');
        }

        return $this->bookedStatement;
    }

    /**
     * @return array{year: int, number: int}|null
     */
    public function lastStatement(AccountRef $account): ?array
    {
        $this->throwIfFailed();

        return null;
    }

    public function balance(AccountRef $account): Balance
    {
        $this->throwIfFailed();

        if ($this->bookedBalance === null) {
            throw new LogicException('Fake driver ['.$this->name().'] has no balance.');
        }

        return $this->bookedBalance;
    }

    public function accounts(Credentials $credentials): array
    {
        $this->throwIfFailed();

        return $this->accountList;
    }

    public function submit(PaymentBatch $batch): PaymentSubmission
    {
        $this->throwIfFailed();
        $this->log()->addPayment($this->name(), $this->withoutPaymentCredentials($batch));

        if ($this->rejectionMessages !== null) {
            throw new PaymentRejected($this->rejectionMessages);
        }

        return new PaymentSubmission(
            bankReference: 'fake',
            status: $this->acceptedStatus ?? PaymentStatus::AwaitingAuthorization,
        );
    }

    public function paymentStatus(AccountRef $account, PaymentSubmission $submission): PaymentSubmission
    {
        $this->throwIfFailed();

        return $submission;
    }

    private function throwIfFailed(): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
    }

    private function log(): FakeBankLog
    {
        if ($this->callLog === null) {
            throw new LogicException('Fake bank driver is not registered.');
        }

        return $this->callLog;
    }

    private function withoutCredentials(AccountRef $account): AccountRef
    {
        return new AccountRef(
            accountNumber: $account->accountNumber,
            bankCode: $account->bankCode,
            iban: $account->iban,
            currency: $account->currency,
            credentials: Credentials::none(),
            meta: $account->meta,
        );
    }

    private function withoutPaymentCredentials(PaymentBatch $batch): PaymentBatch
    {
        return new PaymentBatch(
            $this->withoutCredentials($batch->from),
            $batch->orders,
            $batch->ownReference,
        );
    }

    /**
     * @param  list<mixed>  $items
     * @param  class-string  $class
     */
    private function assertList(array $items, string $class, string $name): void
    {
        if (! array_is_list($items)) {
            throw new InvalidArgumentException('Expected a list of '.$name.'.');
        }

        foreach ($items as $item) {
            if (! $item instanceof $class) {
                throw new InvalidArgumentException('Expected a list of '.$name.'.');
            }
        }
    }
}
