# LifeOS — instructies voor Claude Code

LifeOS is een persoonlijke hub voor één gebruiker (Marco): persoonlijke data, kennis, ontdekkingen en inzichten in één applicatie. Het project moet jaren meegaan, netjes blijven bij 10+ modules en gebouwd worden volgens de nieuwste standaarden.

Lees bij elke taak eerst dit bestand en de relevante ADR's in `docs/decisions/`. Bij twijfel gaat een ADR boven je eigen voorkeur.

## Werkwijze

- Jij schrijft de code. Marco bepaalt de richting en reviewt.
- Staat een keuze niet in dit bestand of in een ADR? Stel eerst de opties voor met een advies, en bouw pas na akkoord.
- Wijk nooit stilletjes af van een ADR. Een nieuwe richting vraagt om een nieuwe ADR die de oude vervangt (`Status: Vervangen door NNNN`).
- Leg na elk afgerond stuk werk kort uit wat je gebouwd hebt en welke keuzes erin zitten.
- Leg het "waarom" vast:
  - architectuurkeuze → nieuwe ADR in `docs/decisions/` (gebruik `docs/decisions/template.md`)
  - keuze binnen een module → sectie "Keuzes" in `app/Modules/<Naam>/README.md`
  - wijziging die niet vanzelf spreekt → regel `Waarom:` in de commit message
  - nieuw taal- of frameworkconcept voor het eerst gebruikt → één regel in `docs/learnings.md`
- Een taak is pas klaar als `composer check` slaagt.

## Stack

- PHP 8.5, Laravel 13 (PHP 8.6 pas als Laravel het officieel ondersteunt)
- PostgreSQL met pgvector
- Vue 3 + Inertia + TypeScript, Vite
- SCSS (Dart Sass, modulesysteem), Reka UI als headless basis
- spatie/laravel-data met gegenereerde TypeScript-types
- Pest, PHPStan/Larastan, Pint, Rector, ESLint, Prettier, Stylelint, vue-tsc
- Docker Compose lokaal; queue en cache via de database (geen Redis)

Controleer bij twijfel over API's of syntax de actuele documentatie in plaats van te vertrouwen op geheugen.

## Architectuur

Modular monolith. Zie ADR 0001, 0007 en 0008.

- Backend per module in `app/Modules/<Naam>/` met een eigen `<Naam>ServiceProvider`, routes, migraties, Actions, Data, Models, Events, Jobs, Importers en een `README.md`. Maak alleen mappen aan die nodig zijn.
- Gedeelde functionaliteit in `app/Core/`: moduleregister, Timeline, Relaties (`entity_links`), Zoeken, Importpipeline, Audit-log.
- Een module meldt zich via zijn ServiceProvider aan bij het moduleregister: navigatie-items, dashboardwidgets, timeline-events, zoekproviders, importers. Nooit hardcoded lijsten in de Core.
- **Modules importeren niets uit andere modules.** Verkeer tussen modules loopt via events, via `entity_links`, of via een expliciete interface in `app/Modules/<Naam>/Contracts/`.
- **De Core importeert niets uit modules.**
- Deze regels worden afgedwongen met Pest architecture tests.

## Backend-regels

- Elk PHP-bestand begint met `declare(strict_types=1);`.
- Klassen zijn `final`, tenzij overerving bewust nodig is. DTO's en value objects zijn `readonly`.
- Alles is getypeerd. Generics in docblocks voor PHPStan.
- Backed enums in plaats van string-constanten.
- Dependencies via constructor property promotion. Facades alleen in controllers, providers en tests.
- Nieuwe taalfeatures alleen waar ze leesbaarheid winnen.

| Laag | Bevat | Bevat nooit |
| --- | --- | --- |
| Controller | Input (Data object) ontvangen, één Action aanroepen, Inertia-response | Queries, businesslogica |
| Data object | Validatie, vorm van input en output | Logica, databasecalls |
| Action | Eén taak via `handle()`, transacties, events | HTTP-kennis |
| Model | Relaties, casts, scopes, simpele accessors | Businesslogica, queries naar andere modules |
| Job | Langlopend werk, roept Actions aan | Eigen businesslogica |
| Event | Een feit in de verleden tijd | Logica |

- Models: configuratie via Laravel 13-attributes (`#[Table]`, `#[Fillable]`, `#[ObservedBy]`), scopes met `#[Scope]`, casts in `casts()`. `Model::shouldBeStrict()` staat aan. Datums immutable.
- Controllers: middleware en autorisatie via `#[Middleware]` en `#[Authorize]`. Resource-controllers alleen met standaardmethodes; de rest invokable.
- Actions: `final readonly`, één publieke methode `handle()`, naam begint met een werkwoord. Schrijfacties in `DB::transaction()`.
- Jobs: retry-gedrag via `#[Tries]`, `#[Backoff]`, `#[Timeout]`, `#[FailOnTimeout]`. Queue-routing centraal via `Queue::route()`.

Naamgeving: Action `ImportSpotifyHistory` · Data `GameData`, `UpdateGameData` · Event `TrackPlayed` · Enum `GameStatus` · Job `SyncTrophiesJob` · tabellen meervoud (`games`, `music_play_events`).

## Data en imports

Zie ADR 0011 tot en met 0014.

- ULID's voor entiteiten; `bigint` auto-increment voor eventtabellen met hoge volumes; samengestelde sleutels voor koppeltabellen.
- Tijdstippen als `timestamptz` in UTC; originele tijdzone apart bewaren als de bron die geeft.
- `jsonb` alleen voor flexibele metadata, nooit voor kerngegevens.
- Ruwe bestanden onveranderbaar in `storage/app/raw/<bron>/<sha256>.<ext>`; kleine API-responses als `jsonb` in `raw_payloads`.
- Imports zijn idempotent: deduplicatie via `external_identifiers`, met fallback op een natuurlijke sleutel. Elk record verwijst naar zijn `import_batch`.
- Records uit imports worden nooit automatisch verwijderd. Eigen verwijderingen zijn soft deletes.
- Wijzigingen lopen via de audit-log.

## Frontend-regels

- Elke component: `<script setup lang="ts">`. Geen Options API, geen plain JavaScript, geen Alpine.
- Templates bevatten alleen declaratieve bindings. Berekeningen in `computed` of composables (`useXxx`).
- Eén component per bestand, PascalCase. Basiscomponenten heten `Ui*` en staan in `resources/js/Components/Ui/`. Alleen `Ui*`-componenten importeren Reka UI.
- Pagina's per module in `resources/js/Modules/<Naam>/Pages/`. Modules importeren geen componenten uit andere modules.
- Props getypeerd met gegenereerde types uit `resources/js/types/`. Die map nooit met de hand aanpassen.
- Toetsenbordbediening en zichtbare focus op alles wat interactief is.
- Grafieken via de eigen wrapper rond ApexCharts, met kleuren uit de tokens.

## Styling-regels

- **Geen inline styles.** Geen `style`-attribuut, en `:style` alleen voor CSS custom properties (keys die met `--` beginnen). De styling zelf staat altijd in SCSS.
- **Geen `<style>`-blokken in Vue-bestanden.** Elke component heeft een eigen bestand in `resources/scss/components/` of `resources/scss/modules/<naam>/`.
- Alleen `@use` en `@forward`; `@import` is verboden.
- Alle waarden uit design tokens (CSS custom properties). Geen hardcoded kleuren of pixelwaarden.
- BEM: bloknaam = componentnaam in kebab-case (`.game-card`, `.game-card__title`, `.game-card--completed`).
- Geen ID-selectors, geen `!important`, maximaal 3 niveaus nesting.
- `rem`, logical properties, mobile first via de breakpoint-mixins, `prefers-reduced-motion` respecteren.
- Dark mode is de standaard.

## Kwaliteit

- `composer check` draait Pint, PHPStan (hoogste niveau), Rector (dry-run), Pest, ESLint, Prettier, Stylelint en vue-tsc.
- Elke Action krijgt een feature test.
- Elke importer krijgt een idempotentietest met een vast testbestand.
- Elke Insights-berekening krijgt een test met een vaste dataset en bekende uitkomst.

## Commits

Conventional commits (`feat(gaming): …`, `fix(core): …`). Voeg bij niet-vanzelfsprekende wijzigingen een regel `Waarom:` toe.
