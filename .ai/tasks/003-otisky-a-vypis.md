# 003 – Otisky pohybů a výpis (`Fingerprint`, `Transaction::fingerprint()`, `Statement`)

## Cíl
Aplikace pozná stejný pohyb, i když přijde dvakrát (opakované stažení, překryv období, API a pak výpis). Výpis umí ověřit zůstatky.

## Kontext
- Kontrakt `.ai/specs/contract.md`: kap. 2.1 (otisk), 2.2 (`matchKey`), `Statement`, kap. 5 (`Fingerprint`).
- Formát `v1` je po vydání zmrazený: aplikace otisky ukládá do DB (`rt_bank_transactions.fingerprint`, unikátně s účtem). Proto snapshot test s pevnými hodnotami.
- Některé banky nedávají ID pohybu (GPC výpisy, Moneta u čekajících pohybů). Pak se otisk počítá z obsahu a shodné pohyby v jednom seznamu se rozliší pořadím (`occurrence`).

## Kroky
1. `src/Support/Fingerprint.php`:
   - `forTransaction(AccountRef, Transaction): string` podle kap. 2.1,
   - `matchKey(AccountRef, Transaction): string` podle kap. 2.2,
   - `assignOccurrences(list<Transaction>): list<Transaction>` – pohyby **bez** `externalId` se stejným obsahovým klíčem (vše z 2.1 kromě `occurrence`) dostanou 1, 2, 3… v pořadí seznamu; pohyby s ID mají vždy 1.
2. `Transaction::fingerprint()`, `matchKey()`, `isIncoming()`, `withOccurrence()`.
3. `TransactionBatch` v konstruktoru zavolá `assignOccurrences()`.
4. `src/Data/Statement.php` podle kontraktu: konstruktor volá `assignOccurrences()`, `isBalanced()`, `transactionsMatchTotals()`, `account` se uloží bez credentials (`withCredentials(Credentials::none())`).
5. README: sekce „Deduplication“ – co je otisk, co je `matchKey` a že `matchKey` slouží jen k upozornění.

## Nedělat
- Neměnit vstupy otisku oproti kontraktu. Když něco nejde, zastav se a napiš otázku.

## Hotovo když (`composer test`)
- Snapshot: pro pevně daný účet a pohyb s ID i bez ID se otisk rovná konstantě uložené v testu (hodnotu spočítej jednou a zapiš do testu s komentářem „formát v1, nesmí se změnit“).
- Stejný pohyb s jiným `raw`, `type` nebo `counterName` má stejný otisk.
- Dva shodné pohyby bez ID v jednom seznamu mají různé otisky (`occurrence` 1 a 2); stejný seznam zpracovaný znovu dá stejné otisky.
- Pohyb s ID: otisk nezávisí na částce ani datu.
- `matchKey` je stejný pro pohyb s ID a stejný pohyb bez ID (stejné datum, částka, VS).
- `Statement::isBalanced()`: 1000 + 500 − 200 = 1300 → true, jinak false; `transactionsMatchTotals()` true/false podle pohybů.
- `composer validate --strict` a `vendor/bin/pint --test` projdou.

## Po dokončení
Stav do `.ai/tasks/README.md`, CHANGELOG, shrnutí, necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Aplikace pozná stejný pohyb, i když přijde dvakrát (opakované stažení, překryv období, API a pak výpis). Výpis umí ověřit zůstatky.
- **Odchylky:** nesoulad — stav v README je done, commit `^003:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
