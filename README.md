# bank-core-laravel-package

Shared banking core for Laravel: DTOs, contracts, normalization and deduplication of bank transactions.

An application talks to every bank through this package and picks one driver. Bank-specific HTTP clients stay in their own packages. This package does not decide who may use which capability.

## Installation

```bash
composer require sloukapetr/bank-core-laravel-package
```

Laravel discovers `SloukaPetr\Bank\BankServiceProvider` and the `Bank` facade alias.

Publish the configuration:

```bash
php artisan vendor:publish --tag=bank-config
```

This creates `config/bank.php`.

## Configuration

```php
return [
    'throttle' => [
        'store' => env('BANK_THROTTLE_STORE'),
        'max_wait' => 35,
    ],
];
```

`BANK_THROTTLE_STORE` selects the cache store for the token throttle. Leave it empty to use the application's default store. `max_wait` is the longest wait, in seconds, before the throttle stops waiting.

## Data

Amounts are integers in minor units. `MinorAmount` parses decimal text (`"-1 234,50"`, `"1234.5"`) and never uses float math. More than two decimal places throws `InvalidAmount`.

`AccountNumber` parses a Czech account (`19-2000145399/0800`), checks the mod-11 checksum with `isValid()`, and builds an IBAN with `toIban()`. `Iban` checks mod 97 and converts a Czech IBAN back with `toCzech()`. `Symbols` keeps up to ten digits and drops leading zeros.

`AccountRef` identifies an account by its normalized number and bank code, or by IBAN. `toArray()` omits `Credentials`. `Credentials` holds driver secrets: `fingerprint()` is a sha256 of the values, and the values are left out of JSON, `var_export`, `print_r`, `var_dump`, and serialization.

`Transaction` is one movement. A credit must not be negative and a debit must not be positive. Variable, constant, and specific symbols are normalized in the constructor. Dates are calendar days in `Europe/Prague`. `Cursor` is opaque driver state (`from` is `Y-m-d`). `TransactionBatch` returns movements, the next cursor, and `SkippedTransaction` rows. `Statement` is one official statement and can check its balances.

## Deduplication

`Transaction::fingerprint()` is the identity of one movement. The `v1` format does not change after 1.0.0, because applications store the hash.

A movement with a bank id is hashed as `v1|id|{account}|{externalId}`. The amount, date, `raw`, `type`, and counter-account name are not part of that hash. A movement without an id is hashed from the account, booking date, signed amount, counter-account number and bank code, variable symbol, normalized message, and `occurrence`. The message is trimmed and each run of whitespace becomes one space; letter case stays as it is.

`Fingerprint::assignOccurrences()` numbers identical rows that have no id (`1`, `2`, `3`, …) in list order. `TransactionBatch` and `Statement` do this in the constructor. A row that has an id keeps occurrence `1`.

`matchKey()` hashes the account, booking date, amount, and variable symbol. It is the same for an API row and a statement row that describe one payment but carry different ids. Use it only to warn that a movement probably already exists. Do not drop a row because the keys match.

`Statement::isBalanced()` checks `opening + credits − debits = closing`. `transactionsMatchTotals()` checks that the credited movements add up to `creditsMinor` and the debited movements add up to `debitsMinor`. The statement account is stored without credentials.

## Balances, accounts and payments

`AccountInfo` is one account visible to a token. `Balance` is the booked balance, with an optional available balance, at a Prague instant. Both store the account without credentials.

`PaymentOrder` is one order: `domestic`, `sepa`, or `foreign`. The amount is a positive number of minor units. A domestic order needs an account number and a bank code. A SEPA order needs an IBAN and the currency `EUR`. A foreign order needs the recipient's name, and either an IBAN or an account number plus a BIC. Symbols are normalized. `ownReference` is at most 35 characters. A broken order throws `InvalidPaymentOrder`; its `paymentMessage` names the field. Length limits and currencies of a particular bank are left to that bank's driver.

`PaymentBatch` pays every order from one `from` account. The object keeps that account's credentials so the driver can submit the batch. `toArray()` leaves the credentials out. `PaymentSubmission` is the bank's response: a batch id, a `PaymentStatus`, and `PaymentMessage` rows. `PaymentRejected` means the bank rejected the whole batch.

The package does not decide who may submit a payment.

## Choosing a bank

`Bank::capabilities()` lists every registered driver and the capabilities it implements. `Bank::supports('example', Capability::Payments)` is false when that driver cannot submit payments. `Bank::payments('example')` then throws `UnsupportedCapability`. An unknown name throws `UnknownSource`.

```php
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Facades\Bank;

Bank::capabilities();
Bank::supports('example', Capability::Payments);
$movements = Bank::source('example')->fetch($account);
```

## Writing a driver

Register the driver from your own service provider. `callAfterResolving()` runs whether this package's provider was registered before yours or after it. `Bank::extend()` in `boot()` is safe too, because every provider has been registered by then.

```php
use Illuminate\Support\ServiceProvider;
use SloukaPetr\Bank\BankManager;
use SloukaPetr\Bank\Contracts\BalanceSource;
use SloukaPetr\Bank\Contracts\TransactionSource;
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Support\Capabilities;

final class ExampleDriver implements TransactionSource, BalanceSource
{
    public function name(): string
    {
        return 'example';
    }

    public function capabilities(): array
    {
        return Capabilities::fromInterfaces($this);
    }

    public function supports(Capability $capability): bool
    {
        return in_array($capability, $this->capabilities(), true);
    }

    // verify(), fetch(), and balance()
}

final class ExampleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->callAfterResolving(BankManager::class, function (BankManager $bank): void {
            $bank->extend('example', fn () => new ExampleDriver);
        });
    }
}
```

`capabilities()` must list exactly the interfaces the class implements. The manager checks that the first time the driver is created.

## Parsing statements

Parsers live in their own packages. Register one and let the core pick the first parser whose `supports()` returns true. The file is not part of the error when none match.

```php
Bank::parsers()->register(new ExampleParser);
$statements = Bank::parse($contents);
```

## Throttling

Drivers that share a token limit call `TokenThrottle`. Pass `Credentials::fingerprint()`, never the token. Cache and lock keys are `bank:throttle:{fingerprint}` and `bank:throttle-lock:{fingerprint}`.

`run()` holds a cache lock, waits until the previous call is `interval` seconds old, runs the callback, then reserves the next interval. The wait uses Laravel `Sleep`, so tests can call `Sleep::fake()`. If the wait would be longer than `bank.throttle.max_wait` (35 seconds), `run()` throws `RateLimited` and does not call the bank. `penalize($seconds)` is for a bank that answers "too soon" (Fio HTTP 409): the next `run()` waits that long.

The lock uses the cache store from `bank.throttle.store` (`BANK_THROTTLE_STORE`). An empty value uses the application's default store. The store must support locks (`redis`, `database`, `file`, or `array`).

```php
use SloukaPetr\Bank\Throttle\TokenThrottle;

$throttle = TokenThrottle::for($account->credentials->fingerprint(), 30);

$throttle->run(function () {
    // one request for this token
});
```

## Contract

The public API is described in [`.ai/specs/contract.md`](.ai/specs/contract.md).

## Testing

`Bank::fake()` replaces registered drivers and returns `FakeBankManager`. A value is either a `FakeBankDriver` or a list of `Transaction` objects. Statement parsers stay registered.

```php
use SloukaPetr\Bank\Enums\Capability;
use SloukaPetr\Bank\Facades\Bank;
use SloukaPetr\Bank\Testing\FakeBankDriver;

$driver = FakeBankDriver::make()
    ->withTransactions([$movement])
    ->acceptPayments();
$driver->capabilities(Capability::Transactions);

Bank::fake(['fio' => $driver]);

Bank::source('fio')->fetch($account);
Bank::assertFetched('fio');
```

`capabilities()` with arguments limits what that fake exposes. `Bank::payments('fio')` then throws `UnsupportedCapability`. Called without arguments it returns the current list, because `BankDriver::capabilities()` has to return that list, so the limiter does not return `$this`.

`acceptPayments()` makes `submit()` return `AwaitingAuthorization`. `rejectPayments($messages)` throws `PaymentRejected`. `failWith($exception)` throws that exception on the next call. `cursorAfterFetch()`, `withAccount()`, `withAccounts()`, `withBalance()`, and `withStatement()` set the other reads. Recorded accounts and payment batches do not keep `Credentials`. `recordedLog()` returns those stored calls.

Assertions before `Bank::fake()` throw `LogicException`.

```bash
composer test
```
