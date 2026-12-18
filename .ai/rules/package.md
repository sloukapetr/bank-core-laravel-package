# Pravidla pro vývoj balíčku bank-core-laravel-package

Balíček: `sloukapetr/bank-core-laravel-package`, namespace `SloukaPetr\Bank`. Jednotná vrstva, přes kterou aplikace pracuje se všemi bankami a vybírá banku: DTO, rozhraní schopností (pohyby, výpisy, zůstatky, účty, platby, stav plateb), normalizace čísel účtů a symbolů, otisky pohybů pro deduplikaci, zámek na token a testovací ovladač. Bez HTTP klienta konkrétní banky.

Rozhodnutí Petra (22. 11. 2026): balíčky bank umí všechno, co jejich API dovolí. Kdo smí kterou schopnost použít, řeší aplikace – **jádro žádná oprávnění nezná**.

Podpora: PHP `^8.3`, Laravel 13 (`illuminate/*: ^13.0`, `orchestra/testbench: ^11.0`). CI na PHP 8.3 a 8.5. Vydané verze: `1.0.0`. Dodržuj SemVer.

Zdroj pravdy o veřejném API: `.ai/specs/contract.md`. Co v kontraktu není, nevymýšlej a napiš jako otázku do shrnutí. Kontrakt měníš jen tehdy, když to úkol výslovně říká.

## Kdo na jádru staví
- `sloukapetr/bank-statements-laravel-package` (parsery GPC, CAMT.053, MT940 → `Statement`)
- `sloukapetr/fio-laravel-package` (ovladač `fio`)
- `sloukapetr/moneta-laravel-package` 2.x (ovladač `moneta`)
- další banky později (každá vlastní balíček s ovladačem)
- aplikace it-elektro (ukládá pohyby, kurzor a otisky do DB)

Proto: žádné odkazy na konkrétní banku ani aplikaci v kódu jádra. Formát otisku (`v1`) se po vydání nemění.

## Struktura (drž se jí)
- `src/Data/` – `Credentials`, `AccountRef`, `AccountInfo`, `Balance`, `Transaction`, `TransactionBatch`, `SkippedTransaction`, `Cursor`, `Statement`; `src/Data/Payments/` – `PaymentOrder`, `PaymentBatch`, `PaymentSubmission`, `PaymentMessage`
- `src/Enums/` – `Direction`, `TransactionStatus`, `Capability`, `PaymentType`, `PaymentPriority`, `ChargeBearer`, `PaymentStatus`
- `src/Contracts/` – `BankDriver`, `TransactionSource`, `StatementSource`, `BalanceSource`, `AccountDirectory`, `PaymentSubmitter`, `PaymentStatusSource`, `StatementParser`
- `src/Support/` – `AccountNumber`, `Iban`, `Symbols`, `MinorAmount`, `Fingerprint`
- `src/Throttle/` – `TokenThrottle`
- `src/Exceptions/` – vše dědí z `BankException`
- `src/Testing/` – `FakeBankDriver`, `FakeBankManager`
- `src/BankManager.php`, `src/ParserRegistry.php`, `src/Facades/Bank.php`, `src/BankServiceProvider.php`, `config/bank.php`
- `tests/` – kontrakt chování (PHPUnit + Orchestra Testbench)

## Schopnosti
- Do jádra patří schopnosti, které nabízí víc bank (pohyby, výpisy, zůstatky, účty, platební příkazy, stav plateb). Co má jen jedna banka, zůstává v jejím balíčku.
- `capabilities()` ovladače musí odpovídat implementovaným rozhraním.

## Kód
- `declare(strict_types=1);` všude, `final` třídy, `readonly` DTO s pojmenovanými argumenty.
- Peníze jen `int` v haléřích se znaménkem podle kontraktu. Převod z textu přes `MinorAmount::fromDecimal()`, nikdy `(int) ($float * 100)`.
- Datumy `CarbonImmutable`, jen datum, zóna `Europe/Prague`.
- Každá veřejná třída a metoda: PHPDoc s typy polí (`list<Transaction>`, `array<string, scalar|null>`), test, zmínka v README a `CHANGELOG.md` (Unreleased).

## Bezpečnost
- `Credentials` se nikdy neobjeví v logu, zprávě výjimky, `toArray()`, `json_encode()`, `var_dump()`/`dump()` ani v serializaci (fronta, cache). Na to jsou testy.
- Klíč zámku i cache je jen otisk (`sha256`), nikdy token.

## Co balíček nedělá
- Žádné migrace, modely, UI, plánování, fronty, párování plateb ani oprávnění (kdo smí platit).
- Žádné HTTP volání.

## Testy
- Po každé změně `composer test` a `vendor/bin/pint --test`. Všechny testy musí projít.
- PHPUnit styl `test_…` ve třídách (jako moneta a comgate), Orchestra Testbench.
- Čísla účtů v testech jen vymyšlená, ale s platným kontrolním součtem: vlastní účet `2000000018/2010`, protiúčet `1000000005/0100`, vzor ČNB `19-2000145399/0800` (IBAN `CZ6508000000192000145399`). Pozor: `2000000000` kontrolou mod 11 neprojde.

## Vydání
- Postup v `RELEASE_CHECKLIST.md`, release notes do `RELEASE_NOTES_vX.Y.Z.md`.
- `composer validate --strict` musí projít.
- Necommituj a netaguj. To dělá Petr.

## Zpráva pro Clauda
- Po dokončení úkolu, nebo když se zastavíš, připiš na konec jeho souboru `.ai/tasks/NNN-*.md` sekci `## Zpráva pro Clauda` a dej ji do commitu úkolu (při zastavení do commitu `NNN: zastaveno – zpráva pro Clauda`, jen soubor zadání, a push).
- Obsah v bodech, krátce: **stav** (hotovo / zastaveno), **co je hotové**, **odchylky** od zadání nebo návrhu a proč, **otázky pro Petra**, **nové chyby** (`BNNN`), **commit** (hash).
- Claude zprávu čte sám při kontrole bloku. Petr nic nepřeposílá.
