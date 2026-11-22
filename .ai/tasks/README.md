# Úkoly – bank-core-laravel-package

Jeden úkol = jeden soubor `.ai/tasks/NNN-nazev.md` = jeden commit. Části: Cíl, Kontext, Kroky, Nedělat, Hotovo když, Ruční kroky pro Petra, Po dokončení.

V Cursoru: *„Udělej úkol @.ai/tasks/NNN-….md“*. Dělej jen to, co je v zadání; další nálezy napiš do shrnutí. Necommituj.

Stavy: `todo` · `doing` · `done` · `blocked`

| # | Úkol | Stav |
|---|------|------|
| 001 | Kostra repa, composer, service provider, README | todo |
| 002 | DTO, enumy, `Credentials`, `AccountNumber`, `Iban`, `Symbols`, `MinorAmount` | todo |
| 003 | Otisky pohybů a výpis (`Fingerprint`, `Transaction::fingerprint()`, `Statement`) | todo |
| 004 | Data pro zůstatky, seznam účtů a platební příkazy | todo |
| 005 | Rozhraní schopností, `BankManager`, facade, registr parserů, výjimky | todo |
| 006 | `TokenThrottle` a `FakeBankDriver` | todo |
| 007 | Vydání 1.0.0 | todo |

Pořadí: 001 → 002 → 003 → 004 → 005 → 006 → 007. Na vydání 1.0.0 čekají `bank-statements-laravel-package`, `fio-laravel-package` a `moneta-laravel-package` 012.

Pozn.: B2 z projektového dokumentu je kvůli velikosti rozdělený na 002 a 003. Úkol 004 přibyl 22. 11. 2026 (balíčky umí vše, co API dovolí, včetně plateb). B3 = 005, B4 = 006, B5 = 007.
