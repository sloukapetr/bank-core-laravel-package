# 1.0.0

Shared banking core for Laravel 13. An application picks a bank through `Bank` and talks to it with the same data types. Bank-specific HTTP stays in the driver packages.

The public contract is [`.ai/specs/contract.md`](.ai/specs/contract.md). The fingerprint format `v1` does not change in this major version.

## What it does

- Normalizes Czech account numbers, IBANs, payment symbols and amounts in minor units.
- Describes one movement, a statement, a balance, an account and a payment order.
- `Transaction::fingerprint()` identifies a movement. `matchKey()` only warns about a likely duplicate.
- `Bank::source()`, `statements()`, `balances()`, `accounts()`, `payments()` and `paymentStatus()` select a driver and reject a capability it does not implement.
- `Bank::parse()` runs the first registered statement parser that recognizes the file.
- `TokenThrottle` keeps one in-flight request per credential fingerprint and throws `RateLimited` when the wait would exceed `bank.throttle.max_wait`.
- `Bank::fake()` records fetches, account checks and payment batches without storing credentials.

## Install

```bash
composer require sloukapetr/bank-core-laravel-package
```
