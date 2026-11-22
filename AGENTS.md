# Agent Instructions for bank-core-laravel-package

## Purpose
Shared banking layer for Laravel 13 through which the app talks to every bank and picks one: DTOs, capability contracts (`BankDriver`, `TransactionSource`, `StatementSource`, `BalanceSource`, `AccountDirectory`, `PaymentSubmitter`, `PaymentStatusSource`, `StatementParser`), account number / IBAN / symbol normalization, transaction fingerprints for deduplication, a per-token throttle and a fake driver for tests. No bank-specific HTTP client and no permission logic (the app decides who may use what).

## Source of Truth
- `.ai/specs/contract.md` – the public API. Do not invent anything that is not there; ask instead.
- `tests/` – the contract for supported behavior.

## Working Rules
- Amounts are `int` minor units with sign (debit negative), parsed from strings, never via float math.
- `Credentials` must never leak into logs, exception messages, arrays, JSON, dumps or serialization.
- No migrations, models, UI, HTTP calls or payment matching in this package.
- The fingerprint format `v1` is frozen after 1.0.0.

## Testing Rules
- Run `composer test` and `vendor/bin/pint --test` after code changes.

## Detailed Rules and Tasks
- Detailed rules (Czech) are in `.ai/rules/package.md`; the index is `.ai/rules/index.md`. They take precedence over this summary.
- Work items are in `.ai/tasks/NNN-*.md`; status overview in `.ai/tasks/README.md`. Update the status when a task is done.
- Do not commit or tag; the maintainer does that.
