# 0009. Dunne controllers, Actions en kale models

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Logica moet op één voorspelbare plek staan, herbruikbaar zijn vanuit controllers, jobs, commands en tests, en los te testen zijn.

## Beslissing

- Controllers ontvangen input, roepen één Action aan en geven een Inertia-response terug.
- Actions zijn `final readonly` klassen met één publieke methode `handle()` en een naam die met een werkwoord begint.
- Models bevatten alleen relaties, casts, scopes en simpele accessors, met configuratie via Laravel 13-attributes.
- Jobs roepen Actions aan en bevatten geen eigen businesslogica.

## Gevolgen

- Dezelfde Action werkt vanuit een controller, een import-job en een test.
- Er komen veel kleine klassen; de naamgeving moet consequent zijn.

## Afgewezen alternatieven

- **Fat models:** logica verspreid over models die steeds groter worden.
- **Service-klassen met veel methodes:** groeien uit tot vergaarbakken.
- **Logica in controllers:** niet herbruikbaar vanuit jobs en commands.
