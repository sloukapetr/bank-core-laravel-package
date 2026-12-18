# 006 – `TokenThrottle` a `FakeBankDriver`

## Cíl
Ovladače bank s limitem na token (Fio: 1 dotaz za 30 s) nikdy nepustí dva dotazy najednou ani příliš brzy. Aplikace testuje synchronizaci i zadávání plateb bez sítě přes `Bank::fake()`.

## Kontext
- Kontrakt `.ai/specs/contract.md`: kap. 6 (fake) a 7 (throttle).
- Fio: „Konkrétní token lze použít pouze 1x pro čtení nebo zápis během 30 sekund“, jinak HTTP 409 (dokumentace Fio API v1.9, kap. 8). Limit platí napříč procesy (plánovač, fronta, web) → zámek musí být v cache (v aplikaci Redis), ne v paměti.
- `Cache::lock()` potřebuje store s podporou zámků (`redis`, `database`, `file`, `array`). V testech `array`.

## Kroky
1. `src/Throttle/TokenThrottle.php`:
   - `for(string $key, int $intervalSeconds)`, `run(Closure)`, `penalize(int $seconds)`,
   - zámek `bank:throttle-lock:{key}` (blokující, `block()` max. `max_wait`),
   - po získání zámku: přečti `bank:throttle:{key}` (čas dalšího povoleného volání), počkej (`Sleep::for()` z Laravelu, aby šlo v testech `Sleep::fake()`), zavolej callback, ulož `now + interval`,
   - když by čekání přesáhlo `max_wait` → `RateLimited` se zbývajícími sekundami,
   - zámek se uvolní i při výjimce v callbacku.
2. `src/Testing/FakeBankDriver.php` (implementuje všechna rozhraní, `capabilities()` jde omezit) a `FakeBankManager.php` podle kontraktu kap. 6; `BankManager::fake()` + `@method` na facade.
3. README: sekce „Throttling“ a „Testing“.

## Nedělat
- Žádný HTTP klient ani konkrétní interval banky (ten dodá ovladač).

## Hotovo když (`composer test`)
- S `Sleep::fake()`: dvě volání `run()` za sebou se stejným klíčem → druhé počká `interval` sekund; s jiným klíčem nečeká.
- `penalize(30)` → další `run()` počká 30 s.
- Čekání nad `max_wait` → `RateLimited` s `retryAfterSeconds`.
- Výjimka v callbacku uvolní zámek (další `run()` projde).
- Klíč v cache je jen otisk: test ověří, že v klíčích cache není token.
- `Bank::fake(['fio' => [$tx]])` → `Bank::source('fio')->fetch($ref)` vrátí `$tx`; `assertFetched('fio')` projde; `assertNothingFetched()` selže se srozumitelnou zprávou; `failWith(new AuthenticationFailed())` se projeví při dalším volání.
- `FakeBankDriver::make()->acceptPayments()` → `Bank::payments('fio')->submit($batch)` vrátí `AwaitingAuthorization`, `assertPaymentsSubmitted('fio', fn ($b) => count($b->orders) === 2)` projde; `rejectPayments([...])` vyhodí `PaymentRejected`.
- `capabilities(Capability::Transactions)` → `Bank::payments('fio')` vyhodí `UnsupportedCapability`.
- Fake nezaznamená token (aserce na zaznamenaná volání neobsahují `Credentials` v čitelné podobě).
- `composer validate --strict` a `vendor/bin/pint --test` projdou.

## Po dokončení
Stav do `.ai/tasks/README.md`, CHANGELOG, shrnutí, necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Ovladače bank s limitem na token (Fio: 1 dotaz za 30 s) nikdy nepustí dva dotazy najednou ani příliš brzy. Aplikace testuje synchronizaci i zadávání plateb bez sítě přes Bank::fake().
- **Odchylky:** nesoulad — stav v README je done, commit `^006:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
