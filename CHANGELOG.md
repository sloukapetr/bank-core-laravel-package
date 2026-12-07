# Changelog

All notable changes to this project will be documented in this file.

The format is based on Keep a Changelog, and this project adheres to Semantic Versioning.

## [Unreleased]

## [1.0.0] - 2026-12-07

### Added

- Package skeleton for Laravel 13: Composer metadata, `BankServiceProvider`, published `config/bank.php`, and a Testbench check that `bank.throttle.max_wait` defaults to 35.
- Account, transaction, and cursor DTOs, `Credentials`, and normalization for amounts, symbols, Czech account numbers, and IBANs.
- Frozen `v1` transaction fingerprints, `matchKey` for likely duplicates, and statement balance checks.
- Balances, account lists, and payment orders, batches, and submissions. Credentials stay out of `toArray()`.
- Bank driver contracts, `BankManager`, the `Bank` facade, and statement parser detection.
- `TokenThrottle` spaces calls that share a token and throws `RateLimited` when the wait would exceed `bank.throttle.max_wait`. The cache key is the credential fingerprint, never the token.
- `Bank::fake()` records transactions, account checks, and payment batches without storing credentials.
