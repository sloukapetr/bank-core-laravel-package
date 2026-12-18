# 001 – Kostra repa, composer, service provider, README

## Cíl
Prázdný, ale funkční Laravel 13 balíček `sloukapetr/bank-core-laravel-package`: instaluje se, CI projde, service provider se načte.

## Kontext
- Repo je nové (`C:\Users\slouka\bank-core-laravel-package`, větev `main`). Už v něm je: `.ai/` (pravidla, kontrakt, úkoly), `.cursor/rules/package.mdc`, `AGENTS.md`, `CHANGELOG.md`, `RELEASE_CHECKLIST.md`, `.github/workflows/ci.yml`, `.gitignore`, `.gitattributes`. Ty neměň, jen je použij.
- Vzor struktury: `C:\Users\slouka\moneta-laravel-package` (composer, `phpunit.xml`, `LICENSE`). Rozdíl: jen PHP `^8.3` a Laravel 13, navíc Pint.
- Veřejné API je popsané v `.ai/specs/contract.md`. V tomto úkolu z něj vzniká jen `config/bank.php` a service provider.

## Kroky
1. `composer.json`:
   - `name: sloukapetr/bank-core-laravel-package`, `type: library`, `license: MIT`, popis „Shared banking core for Laravel: DTOs, contracts, normalization and deduplication of bank transactions.“
   - `keywords`: laravel, bank, banking, transactions, statements, fio, gpc, camt053, mt940
   - `homepage` a `support` na `https://github.com/sloukapetr/bank-core-laravel-package`
   - `require`: `php: ^8.3`, `illuminate/support: ^13.0`, `illuminate/cache: ^13.0`, `nesbot/carbon: ^3.0`
   - `require-dev`: `orchestra/testbench: ^11.0`, `laravel/pint: ^1.0`
   - autoload `SloukaPetr\\Bank\\` → `src/`, autoload-dev `SloukaPetr\\Bank\\Tests\\` → `tests/`
   - `extra.laravel.providers`: `SloukaPetr\\Bank\\BankServiceProvider`, `aliases.Bank`: `SloukaPetr\\Bank\\Facades\\Bank`
   - `scripts`: `"test": "vendor/bin/phpunit"`, `"lint": "vendor/bin/pint"`
   - `minimum-stability: stable`, `prefer-stable: true`, `config.sort-packages: true`
2. `phpunit.xml` podle Monety (testsuite „Bank Core“), `pint.json` s presetem `laravel`, `LICENSE` (MIT, Petr Slouka, 2026).
3. `config/bank.php` přesně podle kontraktu, kap. 9.
4. `src/BankServiceProvider.php`: `mergeConfigFrom`, `publishes` (tag `bank-config`). Registrace `BankManager` až v úkolu 004 – zatím jen prázdná `register()`.
5. `tests/TestCase.php` (Testbench, načte provider) a `tests/ServiceProviderTest.php` (config `bank.throttle.max_wait` je 35).
6. `README.md`: k čemu balíček je, instalace, odkaz na kontrakt, sekce Testing. Krátké, v angličtině jako u Monety.

## Nedělat
- Žádné DTO, rozhraní ani logiku (úkoly 002–006).
- Neměnit soubory v `.ai/`, `.cursor/`, `AGENTS.md`, CI.

## Hotovo když
- `composer validate --strict`, `composer test` a `vendor/bin/pint --test` projdou.

## Ruční kroky pro Petra
- Na GitHubu založ prázdné repo `sloukapetr/bank-core-laravel-package` (public) a nastav `origin`:
  ```bash
  git remote add origin https://github.com/sloukapetr/bank-core-laravel-package.git
  ```
- Po commitu push a zkontroluj, že CI je zelené.

## Po dokončení
Stav do `.ai/tasks/README.md`, krátké shrnutí, necommitovat.

## Zpráva pro Clauda
_Doplněno zpětně 18. 12. 2026._
- **Stav:** done
- **Co je hotové:** Prázdný, ale funkční Laravel 13 balíček sloukapetr/bank-core-laravel-package: instaluje se, CI projde, service provider se načte.
- **Odchylky:** nesoulad — stav v README je done, commit `^001:` v gitu není (doplněno zpětně)
- **Commit:** nenalezen
