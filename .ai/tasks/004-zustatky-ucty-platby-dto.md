# 004 – Data pro zůstatky, seznam účtů a platební příkazy

## Cíl
Jádro umí popsat všechno, co bankovní API běžně nabízí, nejen pohyby: zůstatek, účty dostupné tokenu a dávku platebních příkazů k autorizaci v bankovnictví. Ovladače bank (Fio, Moneta, další) pak mluví stejným jazykem i u plateb.

## Kontext
- Kontrakt `.ai/specs/contract.md`, kap. 2: `AccountInfo`, `Balance`, „Platby“ a enumy `Capability`, `PaymentType`, `PaymentPriority`, `ChargeBearer`, `PaymentStatus`; kap. 8: `PaymentRejected`, `InvalidPaymentOrder`.
- Rozhodnutí Petra (22. 11. 2026): balíčky umí vše, co API dovolí. **Kdo smí platby zadávat, řeší aplikace** – jádro žádná oprávnění nezná.
- Příklady bank: Fio přijímá dávku (tuzemské, SEPA, zahraniční) a vrací číslo dávky, která čeká na autorizaci v internetbankingu; Moneta PISP vrací `batchId` a umí stav (`ACTC` čeká na podpis, `ACSP` podepsáno, `RJCT` zamítnuto). Proto `PaymentStatus` a samostatná schopnost `PaymentStatus`.

## Kroky
1. `src/Enums/Capability.php`, `PaymentType.php`, `PaymentPriority.php`, `ChargeBearer.php`, `PaymentStatus.php` podle kontraktu.
2. `src/Data/AccountInfo.php`, `src/Data/Balance.php`.
3. `src/Data/Payments/PaymentOrder.php` s obecnou kontrolou v konstruktoru (kladná částka; `Domestic` má číslo a kód banky; `Sepa` má IBAN a měnu `EUR`; `Foreign` má IBAN nebo číslo účtu + BIC a jméno příjemce; `ownReference` max. 35 znaků; symboly přes `Symbols::normalize()`); porušení → `InvalidPaymentOrder` s `PaymentMessage` (pole a důvod).
4. `PaymentBatch` (aspoň jeden příkaz, všechny příkazy ze stejného účtu `from`), `PaymentSubmission`, `PaymentMessage`.
5. Výjimky `PaymentRejected` (`messages`) a `InvalidPaymentOrder`.
6. `toArray()` u všech DTO **bez credentials** (`PaymentBatch::from`).
7. README: sekce „Balances, accounts and payments“.

## Nedělat
- Rozhraní a manager (005). Žádné kontroly konkrétní banky (délky polí Fio, limity Monety) – to dělá ovladač.
- Žádná oprávnění ani schvalování v jádru.

## Hotovo když (`composer test`)
- Platný tuzemský, SEPA a zahraniční příkaz projde; chybějící kód banky, záporná částka, SEPA v CZK, `ownReference` 36 znaků → `InvalidPaymentOrder` se správným polem.
- `PaymentBatch` s příkazy z různých účtů → výjimka.
- `json_encode($batch->toArray())` neobsahuje token.
- `composer validate --strict` a `vendor/bin/pint --test` projdou.

## Po dokončení
Stav do `.ai/tasks/README.md`, CHANGELOG, shrnutí, necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Jádro umí popsat všechno, co bankovní API běžně nabízí, nejen pohyby: zůstatek, účty dostupné tokenu a dávku platebních příkazů k autorizaci v bankovnictví. Ovladače bank (Fio, Moneta, další) pak mluví stejným jazykem i u plateb.
- **Odchylky:** nesoulad — stav v README je done, commit `^004:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
