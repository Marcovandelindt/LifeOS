# 0010. Data objects als contract met de frontend

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Backend en frontend moeten exact weten welke vorm data heeft. Handmatig onderhouden TypeScript-types raken uit sync.

## Beslissing

Gebruik spatie/laravel-data voor input (inclusief validatie) en output. Genereer daaruit automatisch TypeScript-types naar `resources/js/types/`. Genereer routes op dezelfde manier (Laravel Wayfinder of vergelijkbaar, te bevestigen bij de start).

## Gevolgen

- Een veldwijziging in PHP geeft direct een typefout in de Vue-component die het gebruikt.
- Form Requests zijn niet nodig; Data objects valideren zelf.
- `resources/js/types/` wordt nooit met de hand aangepast.

## Afgewezen alternatieven

- **Eloquent API Resources + handgeschreven types:** twee bronnen van waarheid.
- **Form Requests naast aparte DTO's:** dubbel werk.
