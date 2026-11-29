# 0007. Modulestructuur op schijf

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Een module moet makkelijk te vinden en toe te voegen zijn. De tooling (Vite, ESLint, Stylelint) moet zonder trucs blijven werken.

## Beslissing

- Backend per module in `app/Modules/<Naam>/`, met een eigen ServiceProvider, routes, migraties, Actions, Data, Models, Events, Jobs, Importers en een `README.md`.
- Frontend gespiegeld op de standaardplekken: `resources/js/Modules/<Naam>/` en `resources/scss/modules/<naam>/`.
- Gedeelde functionaliteit in `app/Core/`.

## Gevolgen

- Een nieuwe module is één map in de backend en één in de frontend.
- De ServiceProvider is de enige plek waar een module zich aanmeldt (ADR 0008).
- Mappen worden alleen aangemaakt als de module ze nodig heeft.

## Afgewezen alternatieven

- **Alles per module bij elkaar, inclusief frontend:** vraagt aangepaste Vite- en lintconfiguratie.
- **`app/Domain/` zoals in de blauwdruk, met migraties en routes op de standaardplekken:** de onderdelen van één module raken dan verspreid.
