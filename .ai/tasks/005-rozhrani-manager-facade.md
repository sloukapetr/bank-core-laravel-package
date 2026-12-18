# 005 – Rozhraní schopností, `BankManager`, facade, registr parserů, výjimky

## Cíl
Ovladače bank a parsery výpisů se zaregistrují do jádra. Aplikace přes facade `Bank` vybere banku, zjistí, co umí (`capabilities()`), a použije ji jednotně – pro pohyby, výpisy, zůstatky, seznam účtů i platby.

## Kontext
- Kontrakt `.ai/specs/contract.md`: kap. 3 (rozhraní `BankDriver` a schopnosti), 4 (manager, facade), 8 (výjimky).
- Ovladače se registrují ze svých service providerů: `Bank::extend('fio', fn ($app) => …)`, parsery `Bank::parsers()->register(new GpcParser())`. Provider jádra se může načíst až po nich, proto manager musí být singleton a registrace musí fungovat v `boot()` i `register()` ostatních providerů (`$this->app->afterResolving(BankManager::class, …)` nebo `callAfterResolving`).
- `Bank::fake()` přijde v úkolu 006; zde jen připrav místo (metoda zatím chybí).

## Kroky
1. `src/Contracts/BankDriver.php`, `TransactionSource.php`, `StatementSource.php`, `BalanceSource.php`, `AccountDirectory.php`, `PaymentSubmitter.php`, `PaymentStatusSource.php`, `StatementParser.php` přesně podle kontraktu (PHPDoc s typy).
   - `src/Support/Capabilities.php`: `fromInterfaces(BankDriver $d): list<Capability>` – pomocník, kterým ovladače vrací `capabilities()` odvozené z implementovaných rozhraní (aby se nerozešly).
2. Výjimky z kap. 8: `AuthenticationFailed`, `RateLimited` (`retryAfterSeconds`), `BankUnavailable`, `RequestRejected` (`reason`), `UnsupportedCapability`, `UnsupportedStatementFormat`, `InvalidStatement`, `UnknownSource`. Všechny `final`, dědí z `BankException`.
3. `src/ParserRegistry.php`: `register()`, `all()`, `detect()`; `detect()` volá `supports()` v pořadí registrace, žádný → `UnsupportedStatementFormat` (zpráva bez obsahu souboru, jen délka a prvních 20 znaků bez řídicích znaků).
4. `src/BankManager.php`: `extend()`, `driver()` (factory se zavolá jednou, instance se drží; když `capabilities()` neodpovídá rozhraním → `LogicException`), zkratky `source()`, `statements()`, `balances()`, `accounts()`, `payments()`, `paymentStatus()` (neumí → `UnsupportedCapability`), `supports()`, `capabilities()`, `has()`, `names()`, `parsers()`, `parse()`.
5. `src/Facades/Bank.php` s `@method` pro všechny veřejné metody.
6. `BankServiceProvider`: singleton `BankManager`, alias `bank`.
7. README: sekce „Choosing a bank“ (`Bank::capabilities()`, `Bank::supports()`), „Writing a driver“ (krátký příklad `extend()` a ovladače s několika rozhraními) a „Parsing statements“.

## Nedělat
- `TokenThrottle`, fake (úkol 006).
- Oprávnění, kdo smí kterou schopnost použít (to je aplikace).
- Žádné vestavěné ovladače ani parsery.

## Hotovo když (`composer test`)
- Registrace ovladače přes `Bank::extend()` a `Bank::source('x')` vrací stále stejnou instanci; neznámý → `UnknownSource`.
- Ovladač, který implementuje jen `TransactionSource`: `Bank::payments('x')` → `UnsupportedCapability`, `Bank::supports('x', Capability::Payments)` false, `Bank::capabilities()` vrátí `['x' => [Transactions]]`.
- Ovladač, jehož `capabilities()` tvrdí `Payments`, ale `PaymentSubmitter` neimplementuje → `LogicException` při `driver()`.
- `Bank::parse()` vybere správný ze dvou testovacích parserů; nic nepodporuje → `UnsupportedStatementFormat`; zpráva neobsahuje celý obsah.
- Registrace z providera jiného (testovacího) balíčku funguje bez ohledu na pořadí providerů.
- `composer validate --strict` a `vendor/bin/pint --test` projdou.

## Po dokončení
Stav do `.ai/tasks/README.md`, CHANGELOG, shrnutí, necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Ovladače bank a parsery výpisů se zaregistrují do jádra. Aplikace přes facade Bank vybere banku, zjistí, co umí (capabilities()), a použije ji jednotně – pro pohyby, výpisy, zůstatky, seznam účtů i platby.
- **Odchylky:** nesoulad — stav v README je done, commit `^005:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
