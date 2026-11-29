# 0002. Laravel 13 op PHP 8.5

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Het project moet de nieuwste standaarden volgen. Laravel 13 verscheen op 17 maart 2026 en ondersteunt PHP 8.3 tot en met 8.5. PHP 8.6 verscheen op 19 november 2026, maar staat nog niet in de ondersteuningstabel van Laravel 13.

## Beslissing

Start op Laravel 13 met PHP 8.5. Stap over op PHP 8.6 zodra Laravel dat officieel ondersteunt. Plan de upgrade naar Laravel 14 in zodra die uitkomt (verwacht rond Q1 2027).

## Gevolgen

- De nieuwe attributes van Laravel 13 (`#[Table]`, `#[Fillable]`, `#[Middleware]`, `#[Authorize]`, `#[Tries]` enzovoort) zijn de standaard.
- Rector houdt de code bij elke upgrade automatisch bij.

## Afgewezen alternatieven

- **Direct PHP 8.6:** nog niet officieel ondersteund door Laravel 13; risico op incompatibele packages.
- **Laravel 12:** krijgt minder lang support en mist de nieuwe attributes.
