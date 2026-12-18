# 002 – DTO, enumy, `Credentials`, `AccountNumber`, `Iban`, `Symbols`, `MinorAmount`

## Cíl
Jádro má datové typy a normalizaci podle kontraktu, takže ovladače bank a parsery výpisů mluví stejným jazykem.

## Kontext
- Kontrakt: `.ai/specs/contract.md`, kap. 2 (bez otisků), 5 (bez `Fingerprint`), 8 (jen `InvalidAmount`, `MissingCredentials` a základ `BankException`).
- Otisky a `Statement` jsou v úkolu 003. V `Transaction` teď metody `fingerprint()` a `matchKey()` ještě nedělej.
- Kontrolní součet českého čísla účtu: vážený součet mod 11, váhy předčíslí `10,5,8,4,2,1`, čísla `6,3,7,9,10,5,8,4,2,1` (zarovnáno zprava). Předčíslí max. 6 číslic, číslo 2–10 číslic.
- IBAN CZ: `CZkk` + kód banky (4) + předčíslí (6, doplněno nulami) + číslo (10, doplněno nulami), kontrola mod 97 (ISO 13616).

## Kroky
1. `src/Exceptions/BankException.php`, `InvalidAmount.php`, `MissingCredentials.php` (zpráva jen s názvem klíče, nikdy s hodnotou).
2. `src/Enums/Direction.php`, `TransactionStatus.php`.
3. `src/Data/Credentials.php` přesně podle kontraktu (veřejný konstruktor s polem, `of()`, `none()`, `get()`, `require()`, `fingerprint()`, `isEmpty()`, `__debugInfo()`, `__serialize()` vyhodí `LogicException`).
4. `src/Support/MinorAmount.php`, `Symbols.php`, `AccountNumber.php`, `Iban.php`.
5. `src/Data/AccountRef.php` (vč. `fromAccountNumber()`, `key()`, `sameAccountAs()`, `withCredentials()`, `withMeta()`, `toArray()` bez credentials).
6. `src/Data/Transaction.php` bez otiskových metod; konstruktor ověří, že `direction` sedí se znaménkem (`Credit` ⇒ `amountMinor >= 0`, `Debit` ⇒ `<= 0`), jinak `InvalidArgumentException`. Symboly v konstruktoru projdou `Symbols::normalize()`.
7. `src/Data/Cursor.php`, `SkippedTransaction.php`, `TransactionBatch.php`.
8. README: krátká sekce Data.

## Nedělat
- `Fingerprint`, `Statement`, data plateb, rozhraní, manager (úkoly 003–006).
- Žádné závislosti navíc (žádné `brick/money`).

## Hotovo když (`composer test`)
- `MinorAmount::fromDecimal()`: `"1234.5"` → 123450, `"-1 234,50"` → −123450, `"0.02"` → 2, `"1.005"` → `InvalidAmount`, `"abc"` → `InvalidAmount`.
- `Symbols::normalize()`: `"0000123"` → `"123"`, `"0"` → `null`, `""` → `null`, `"VS 12"` → `"12"`, 11 číslic → `null`.
- `AccountNumber`: `19-2000145399/0800` platné, `2000145398/0800` neplatné, formát bez nul na začátku, `toIban()` → `CZ6508000000192000145399`; `Iban::isValid()` pro tento IBAN true, se změněnou číslicí false; `Iban::toCzech()` vrátí zpět stejné číslo.
- `AccountRef::key()` pro `fromAccountNumber('000019-2000145399/0800')` je `19-2000145399/0800`; bez čísla i IBAN → výjimka.
- `Credentials`: `json_encode`, `var_export`, `print_r`, `serialize` ani `toArray()` účtu neobsahují hodnotu tokenu (test hledá řetězec tokenu ve výstupu). `fingerprint()` je 64 hex znaků a liší se pro různé tokeny.
- `Transaction` s `Credit` a zápornou částkou vyhodí výjimku.
- `composer validate --strict` a `vendor/bin/pint --test` projdou.

## Po dokončení
Stav do `.ai/tasks/README.md`, CHANGELOG (Unreleased → Added), shrnutí, necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Jádro má datové typy a normalizaci podle kontraktu, takže ovladače bank a parsery výpisů mluví stejným jazykem.
- **Odchylky:** nesoulad — stav v README je done, commit `^002:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
