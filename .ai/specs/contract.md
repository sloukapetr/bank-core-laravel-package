# Kontrakt `sloukapetr/bank-core-laravel-package` 1.x

Namespace `SloukaPetr\Bank`. Zdroj pravdy pro úkoly 002–006 a pro balíčky, které na jádru staví
(`bank-statements-laravel-package`, `fio-laravel-package`, `moneta-laravel-package` 2.x) a pro aplikaci it-elektro.
Změna tohoto souboru po vydání 1.0.0 = změna veřejného API (SemVer).

Návrh: Claude, 20. 11. 2026, rozšířeno 22. 11. 2026. Schválil: Petr (rozhodnutí v projektovém dokumentu „Banky – bank-core, bank-statements, Fio a Moneta 2.0“).

**Rozhodnutí Petra (22. 11. 2026):** bankovní balíčky umí všechno, co jejich API dovolí (čtení i platby). `bank-core-laravel-package` je jednotná vrstva, přes kterou aplikace s bankami pracuje a vybírá banku. Kdo smí co použít, řeší aplikace it-elektro.

---

## 1. Základní pravidla
- `declare(strict_types=1)`, `final` třídy, `readonly` DTO, enumy jako `string`-backed.
- Peníze: `int` v haléřích (minor units) + měna ISO 4217. Převod jen z textu (`MinorAmount::fromDecimal()`), nikdy přes `float`.
- Datumy: `CarbonImmutable` (jen datum, čas 00:00, zóna `Europe/Prague`).
- Žádné migrace, modely, UI, HTTP klient konkrétní banky ani párování.
- Citlivé údaje (tokeny) nesmí být v logu, ve zprávě výjimky, v `toArray()`, `json_encode()`, `var_dump()` ani v serializaci.

## 2. Data (`src/Data`)

### `Credentials` (citlivé údaje ovladače)
- `Credentials::of(array $values): self`, `Credentials::none(): self`
- `get(string $key): ?string`, `require(string $key): string` (výjimka `MissingCredentials` **bez hodnoty**)
- `fingerprint(): string` – `sha256` všech hodnot (pro klíč zámku, nikdy hodnota)
- `isEmpty(): bool`
- `__debugInfo()` vrací `['keys' => [...], 'values' => '***']`
- `__serialize()` a `jsonSerialize` nejsou: `__serialize()` vyhodí `LogicException` (nesmí se dostat do fronty ani cache)

### `AccountRef`
```php
final readonly class AccountRef {
    public function __construct(
        public ?string $accountNumber,   // „prefix-číslo“ bez kódu banky, normalizované (bez nul na začátku)
        public ?string $bankCode,        // 4 číslice
        public ?string $iban,            // bez mezer, velkými písmeny
        public string $currency = 'CZK',
        public Credentials $credentials = new Credentials([]),  // = Credentials::none()
        public array $meta = [],         // array<string, scalar|null> pro ovladač (Moneta: account_id, profile)
    ) {}
    public static function fromAccountNumber(string $formatted, string $currency = 'CZK', ...): self; // „19-2000145399/0800“
    public function key(): string;          // identita účtu pro otisk: „prefix-číslo/kód“, jinak IBAN; jinak výjimka
    public function withCredentials(Credentials $c): self;
    public function withMeta(array $meta): self;
    public function sameAccountAs(self $other): bool; // porovná key(), případně IBAN ↔ české číslo
    public function toArray(): array;       // BEZ credentials
}
```

### `Transaction`
```php
final readonly class Transaction {
    public function __construct(
        public ?string $externalId,          // ID pohybu od banky; null = banka nedává
        public CarbonImmutable $bookedOn,
        public ?CarbonImmutable $valueOn,
        public int $amountMinor,             // SE ZNAMÉNKEM: výdaj záporný
        public string $currency,
        public Direction $direction,         // Credit | Debit (musí sedět se znaménkem, jinak výjimka v konstruktoru)
        public TransactionStatus $status = TransactionStatus::Booked,
        public bool $isReversal = false,
        public ?string $counterAccountNumber = null,
        public ?string $counterBankCode = null,
        public ?string $counterIban = null,
        public ?string $counterName = null,
        public ?string $variableSymbol = null,  // normalizované přes Symbols
        public ?string $constantSymbol = null,
        public ?string $specificSymbol = null,
        public ?string $message = null,
        public ?string $type = null,            // text typu operace od banky
        public array $raw = [],                 // původní data od banky (bez tokenů)
        public int $occurrence = 1,             // pořadí mezi shodnými pohyby bez ID (nastavuje Fingerprint::assignOccurrences)
    ) {}
    public function fingerprint(AccountRef $account): string;  // viz 2.1
    public function matchKey(AccountRef $account): string;     // viz 2.2
    public function isIncoming(): bool;                        // Credit && Booked && !isReversal
    public function withOccurrence(int $n): self;
}
```

#### 2.1 Otisk (`fingerprint`) – přesná identita pohybu
- S `externalId`: `sha256("v1|id|{account.key}|{externalId}")`
- Bez `externalId`: `sha256("v1|content|{account.key}|{bookedOn Y-m-d}|{amountMinor}|{counterAccountNumber}/{counterBankCode}|{VS}|{normalizovaná zpráva}|{occurrence}")`
- Normalizovaná zpráva: `trim`, více mezer → jedna, velikost písmen beze změny.
- Výsledek: 64 znaků hex. Formát `v1` se po vydání nemění (aplikace ho ukládá do DB).

#### 2.2 Klíč pro podobné pohyby (`matchKey`) – volná shoda napříč zdroji
- `sha256("v1|match|{account.key}|{bookedOn}|{amountMinor}|{VS}")`
- Slouží aplikaci jen k upozornění „pravděpodobně už existuje“ (stejný pohyb z API a z výpisu, kde banka dává jiné ID). Nikdy k automatickému zahození.

### `TransactionBatch`
- `transactions: list<Transaction>`, `cursor: Cursor`, `skipped: list<SkippedTransaction>`
- `SkippedTransaction(string $reason, array $raw)` – např. `invalid_amount`, `missing_date`

### `Cursor`
- Neprůhledný stav ovladače. Aplikace ho jen uloží a příště vrátí.
- `Cursor::empty()`, `Cursor::fromArray(array)`, `toArray(): array` (jen skaláry), `get(string $key, mixed $default = null)`, `with(string $key, scalar|null $value): self`, `isEmpty()`.
- Aplikace smí před prvním stažením nastavit `Cursor::startingFrom(CarbonInterface $date)` (= klíč `from`, datum `Y-m-d`). Každý ovladač klíč `from` respektuje.

### `Statement`
- `number: ?string`, `account: AccountRef` (bez credentials), `from: CarbonImmutable`, `to: CarbonImmutable`,
  `openingMinor: int`, `closingMinor: int`, `creditsMinor: int` (kladné), `debitsMinor: int` (kladné, součet výdajů),
  `currency: string`, `transactions: list<Transaction>`, `format: string` (`gpc`, `camt.053`, `mt940`, `fio-json`…), `raw: array` (hlavička)
- `isBalanced(): bool` – `opening + credits − debits === closing`
- `transactionsMatchTotals(): bool` – součet kladných pohybů = `creditsMinor`, součet záporných = `−debitsMinor`
- Konstruktor zavolá `Fingerprint::assignOccurrences()` na pohyby.

### `AccountInfo` (účet ze seznamu účtů tokenu)
- `account: AccountRef` (bez credentials, `meta` s ID účtu u banky), `name: ?string`, `product: ?string`, `bic: ?string`, `raw: array`

### `Balance`
- `account: AccountRef`, `bookedMinor: int` (účetní zůstatek se znaménkem), `availableMinor: ?int` (disponibilní), `currency: string`, `at: CarbonImmutable` (k jakému dni/okamžiku), `raw: array`

### Platby (`src/Data/Payments`)
- `PaymentOrder` (`readonly`):
  - `type: PaymentType` (`Domestic`, `Sepa`, `Foreign`), `priority: PaymentPriority` (`Standard`, `Express`, `Instant`)
  - `amountMinor: int` (**kladné**), `currency: string`, `requestedOn: CarbonImmutable` (datum splatnosti)
  - příjemce: `counterAccountNumber`, `counterBankCode` (tuzemsko) nebo `counterIban` + `bic` (SEPA, zahraničí), `counterName`, `counterStreet`, `counterCity`, `counterCountry` (ISO 3166 alpha-2)
  - `variableSymbol`, `constantSymbol`, `specificSymbol` (přes `Symbols`), `message` (pro příjemce), `comment` (pro plátce), `ownReference` (max. 35 znaků – ID z aplikace), `chargeBearer: ?ChargeBearer` (`Our`, `Ben`, `Sha`), `paymentReason: ?string`, `extra: array` (pole jen pro konkrétní banku)
  - konstruktor kontroluje jen obecná pravidla (kladná částka, tuzemská platba má číslo a kód banky, SEPA/zahraniční má IBAN nebo účet + BIC). Pravidla konkrétní banky (délky, povolené měny) kontroluje ovladač.
- `PaymentBatch`: `from: AccountRef` (s credentials), `orders: list<PaymentOrder>`, `ownReference: ?string`
- `PaymentSubmission`: `bankReference: ?string` (ID dávky u banky), `status: PaymentStatus`, `messages: list<PaymentMessage>`, `orderReferences: array<int, string>` (index příkazu → ID u banky, pokud ho banka vrací), `raw: array`
- `PaymentMessage`: `level` (`error` | `warning` | `info`), `message`, `orderIndex: ?int`, `field: ?string`, `code: ?string`
- `PaymentStatus`: `AwaitingAuthorization` (přijato, čeká na podpis v bankovnictví), `AcceptedWithWarnings`, `Authorized`, `Executed`, `Rejected`, `Unknown`

### Enumy (`src/Enums`)
- `Direction`: `Credit = 'credit'`, `Debit = 'debit'`
- `TransactionStatus`: `Booked = 'booked'`, `Pending = 'pending'`
- `Capability`: `Transactions`, `Statements`, `Balances`, `Accounts`, `Payments`, `PaymentStatus`
- `PaymentType`, `PaymentPriority`, `ChargeBearer`, `PaymentStatus` (viz výše)

## 3. Rozhraní (`src/Contracts`)
Jádro popisuje **společné schopnosti** bank. Ovladač implementuje všechny, které API banky umí. Co je jen pro jednu banku (např. Fio karetní transakce obchodníka, Moneta trvalé příkazy), zůstává ve vlastním API balíčku banky (`Fio::…`, `Moneta::…`). **Kdo smí kterou schopnost použít, řeší aplikace, ne balíčky.**

```php
interface BankDriver {
    public function name(): string;               // 'fio', 'moneta', …
    /** @return list<Capability> */
    public function capabilities(): array;
    public function supports(Capability $capability): bool;
    /** Ověří přístup a vrátí účet doplněný o skutečné číslo, kód banky, IBAN, měnu a meta od banky. */
    public function verify(AccountRef $account): AccountRef;
}

interface TransactionSource extends BankDriver {      // Capability::Transactions
    /** @throws BankException */
    public function fetch(AccountRef $account, ?Cursor $cursor = null): TransactionBatch;
}

interface StatementSource extends BankDriver {        // Capability::Statements – oficiální výpisy
    public function statement(AccountRef $account, int $year, int $number): Statement;
    /** @return array{year: int, number: int}|null */
    public function lastStatement(AccountRef $account): ?array;
}

interface BalanceSource extends BankDriver {          // Capability::Balances
    public function balance(AccountRef $account): Balance;
}

interface AccountDirectory extends BankDriver {       // Capability::Accounts – token vidí víc účtů
    /** @return list<AccountInfo> */
    public function accounts(Credentials $credentials): array;
}

interface PaymentSubmitter extends BankDriver {       // Capability::Payments – příkazy k autorizaci v bankovnictví
    /** @throws PaymentRejected když banka dávku odmítne celou */
    public function submit(PaymentBatch $batch): PaymentSubmission;
}

interface PaymentStatusSource extends BankDriver {    // Capability::PaymentStatus
    public function paymentStatus(AccountRef $account, PaymentSubmission $submission): PaymentSubmission;
}

interface StatementParser {
    public function format(): string;                 // 'gpc' | 'camt.053' | 'mt940'
    public function supports(string $content): bool;  // rychlá kontrola začátku obsahu, bez výjimek
    /** @return list<Statement> jeden soubor může obsahovat víc výpisů */
    public function parse(string $content): array;
}
```
- `capabilities()` musí odpovídat implementovaným rozhraním (test v každém ovladači: `Capability::Payments` ⇔ `instanceof PaymentSubmitter` …). `BankManager` to při registraci ověří.

## 4. `BankManager` a facade `Bank`
- `extend(string $name, Closure $factory): void` – factory vrací `BankDriver`
- `driver(string $name): BankDriver` (neznámý → `UnknownSource`)
- zkratky s kontrolou schopnosti (neumí → `UnsupportedCapability` s názvem ovladače a schopnosti):
  - `source(string $name): TransactionSource`
  - `statements(string $name): StatementSource`
  - `balances(string $name): BalanceSource`
  - `accounts(string $name): AccountDirectory`
  - `payments(string $name): PaymentSubmitter`
  - `paymentStatus(string $name): PaymentStatusSource`
- `supports(string $name, Capability $c): bool`, `has(string $name): bool`, `names(): list<string>`, `capabilities(): array<string, list<Capability>>` (pro výběr banky v aplikaci)
- `parsers(): ParserRegistry` → `register(StatementParser $p)`, `all()`, `detect(string $content): StatementParser`
- `parse(string $content): list<Statement>` – vybere parser podle `supports()`; žádný → `UnsupportedStatementFormat`; víc → první registrovaný
- `fake(array $drivers = []): FakeBankManager` (viz 6)
- Singleton v kontejneru, facade `SloukaPetr\Bank\Facades\Bank`, alias `Bank`.

## 5. Pomocníci (`src/Support`)
- `AccountNumber`: `parse("19-2000145399/0800")`, `prefix`, `number`, `bankCode`, `format(withBankCode: true)`, `isValid()` (mod 11, váhy předčíslí `10,5,8,4,2,1`, čísla `6,3,7,9,10,5,8,4,2,1`), `toIban()`. `parse()` číslo s neplatným součtem **neodmítne** (staré a zahraniční účty), jen `isValid()` vrátí false; odmítne jen nečíselný nebo příliš dlouhý vstup.
- `Iban`: `normalize()`, `isValid()` (mod 97), `fromCzech(AccountNumber)`, `toCzech(): ?AccountNumber` (jen `CZ`).
- `Symbols`: `normalize(?string): ?string` – jen číslice, bez nul na začátku, prázdné → `null`; `"0"` → `null`; délka nad 10 → `null`.
- `MinorAmount`: `fromDecimal(string $value): int` (`"-1 234,50"`, `"1234.5"`, `"0.02"`; víc než 2 desetinná místa → `InvalidAmount`), `toDecimal(int): string`.
- `Fingerprint`: `forTransaction(AccountRef, Transaction)`, `assignOccurrences(list<Transaction>): list<Transaction>` (shodné pohyby bez `externalId` dostanou `occurrence` 1, 2, 3… v pořadí v seznamu).

## 6. Testování: `FakeBankDriver`
- `Bank::fake(['fio' => FakeBankDriver::make()->withTransactions([...])])` (nebo zkráceně `['fio' => [Transaction, ...]]`) vymění ovladače za `FakeBankDriver` a vrátí `FakeBankManager`.
- `FakeBankDriver` implementuje všechna rozhraní; `capabilities(Capability ...$c)` omezí, co umí (výchozí: vše).
- Builder: `withTransactions(array)`, `withAccount(AccountRef $verified)`, `withAccounts(array<AccountInfo>)`, `withBalance(Balance)`, `withStatement(Statement)`, `acceptPayments(PaymentStatus $status = AwaitingAuthorization)`, `rejectPayments(array<PaymentMessage>)`, `failWith(BankException $e)` (další volání), `cursorAfterFetch(Cursor)`.
- Aserce na `FakeBankManager`: `assertFetched(string $name, ?Closure $filter = null)`, `assertVerified(string $name)`, `assertPaymentsSubmitted(string $name, ?Closure $filter = null)`, `assertNoPaymentsSubmitted()`, `assertNothingFetched()`.
- Fake **nikdy** nezaznamená `Credentials` v čitelné podobě.

## 7. `TokenThrottle` (`src/Throttle`)
- `TokenThrottle::for(string $key, int $intervalSeconds): self` – `key` je otisk (`Credentials::fingerprint()`), nikdy token.
- `run(Closure $callback): mixed` – atomický zámek přes `Cache::lock()` (store z configu `bank.throttle.store`, výchozí výchozí cache). Když od posledního volání neuběhl interval, počká (`sleep`). Nikdy nepustí dvě volání najednou. Když by čekání překročilo `bank.throttle.max_wait` (výchozí 35 s), vyhodí `RateLimited` s `retryAfterSeconds`.
- `penalize(int $seconds)` – ovladač zavolá po odpovědi „příliš brzy“ od banky (Fio 409); další `run()` počká.
- Čas posledního volání se ukládá do cache pod `bank:throttle:{key}` s TTL `interval + 60`.

## 8. Výjimky (`src/Exceptions`)
Vše dědí z `BankException extends RuntimeException`. Zprávy nikdy neobsahují token ani URL s tokenem.
- `AuthenticationFailed` – neplatné, neaktivní nebo prošlé přístupové údaje (aplikace po opakování vypne synchronizaci)
- `RateLimited` – `public readonly int $retryAfterSeconds`
- `BankUnavailable` – výpadek, timeout, 5xx bez jiného významu (aplikace zkusí později)
- `RequestRejected` – banka dotaz odmítla z věcného důvodu; `public readonly string $reason` (`too_many_items`, `history_requires_strong_auth`, `bad_request`…)
- `PaymentRejected` – banka odmítla celou dávku; `public readonly array $messages` (`list<PaymentMessage>`)
- `InvalidPaymentOrder` – příkaz neprojde kontrolou ovladače ještě před odesláním (délky, měny); s `PaymentMessage`
- `UnsupportedCapability` – ovladač schopnost neumí
- `UnsupportedStatementFormat`, `InvalidStatement` (s číslem řádku / cestou v XML, pokud jde), `InvalidAmount`, `UnknownSource`, `MissingCredentials`

## 9. Konfigurace `config/bank.php`
```php
return [
    'throttle' => [
        'store' => env('BANK_THROTTLE_STORE'),  // null = výchozí cache store aplikace (v it-elektro Redis)
        'max_wait' => 35,                       // sekund
    ],
];
```
