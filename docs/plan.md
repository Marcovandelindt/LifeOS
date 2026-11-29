# LifeOS — Technisch plan

Versie: 2026-11-27 · Bron: het document "LifeOS — Technisch plan" in claude.ai. Bij wijzigingen eerst dit bestand en de ADR's bijwerken.

LifeOS wordt een nieuwe, losse applicatie: één centrale hub voor persoonlijke data, kennis, ontdekkingen en inzichten, gebouwd volgens de nieuwste standaarden van Laravel 13, PHP 8.5, Vue 3 en TypeScript. Dit plan legt vast hoe de code eruitziet. De productvisie staat in de LifeOS Product Blueprint (versie 1.0).

## Visie en uitgangspunten

LifeOS is de opvolger van Pulse, maar wordt los ervan gebouwd. Pulse blijft draaien en wordt niet aangepast. Data uit Pulse kan later worden overgezet, maar daar zit geen tijdsdruk op.

Het project heeft drie doelen:

- **Een systeem dat jaren meegaat.** Historische data, herkomst en herstelbaarheid gaan voor snelheid van features.
- **Netjes en schaalbaar.** Tien of meer modules, zonder dat de code of de interface onoverzichtelijk wordt.
- **Bijblijven in het vak.** Elke keuze gebruikt de huidige standaard, en elke keuze wordt uitgelegd en vastgelegd.

De acht kernprincipes uit de blauwdruk blijven gelden: personal first, historical first, data ownership, no forced productivity, connected information, source preservation, modular architecture en long-term durability.

## Vastgestelde beslissingen

Zeventien beslissingen liggen vast. Elke beslissing heeft een eigen ADR in `docs/decisions/` met de onderbouwing en de afgewezen alternatieven.

| ADR | Onderwerp | Beslissing |
| --- | --- | --- |
| 0001 | Architectuur | Modular monolith: één app, één database, strikte domeingrenzen |
| 0002 | Backend | Laravel 13 op PHP 8.5; PHP 8.6 zodra Laravel het ondersteunt |
| 0003 | Frontend | Vue 3 + Inertia + TypeScript, geen Alpine |
| 0004 | Styling | SCSS in aparte bestanden per component, BEM, design tokens |
| 0005 | Inline styles | Verboden; alleen CSS custom properties mogen dynamisch gezet worden |
| 0006 | UI-gedrag | Headless componentenlibrary (Reka UI), 100% eigen styling |
| 0007 | Modulestructuur | Backend in `app/Modules/<Naam>/`, frontend gespiegeld in `resources/` |
| 0008 | Modulegrenzen | Modules kennen elkaar niet; verbindingen via Core, events of publieke interface |
| 0009 | Logicalaag | Dunne controllers, Actions met één taak, models zonder businesslogica |
| 0010 | Datacontract | spatie/laravel-data met automatisch gegenereerde TypeScript-types |
| 0011 | ID's | ULID's voor entiteiten, integer-keys voor eventtabellen met hoge volumes |
| 0012 | Database | PostgreSQL met pgvector |
| 0013 | Ruwe brondata | Originele bestanden op schijf met hash-naam; kleine API-responses als `jsonb` |
| 0014 | Wijzigingen | Generieke audit-log; soft deletes voor eigen verwijderingen; geen event sourcing |
| 0015 | Omgeving | Lokaal met Docker, zo opgezet dat een server later eenvoudig is |
| 0016 | Queue en cache | Database-drivers; Redis pas wanneer nodig |
| 0017 | Werkwijze | Claude Code schrijft de code; elke keuze wordt uitgelegd en vastgelegd |

## Architectuur

LifeOS is een modular monolith: één applicatie en één database, opgedeeld in modules die elkaar niet kennen. Alles wat modules verbindt, zit in de Core.

```text
┌──────────────────────────────────────────────────────────────┐
│ Frontend: Vue 3, Inertia en TypeScript                       │
│ Pagina's per module, Ui-componenten, gegenereerde types      │
└──────────────────────────────────────────────────────────────┘
                │ Inertia-responses met Data objects
                ▼
┌──────────────────────────────────────────────────────────────┐
│ Modules in app/Modules       (geen directe verbindingen)     │
│ Music · Gaming · Health · Knowledge · Discovery · en meer    │
└──────────────────────────────────────────────────────────────┘
                │ meldt zich aan, stuurt events
                ▼
┌──────────────────────────────────────────────────────────────┐
│ Core in app/Core                                             │
│ Moduleregister  – nav, widgets, importers                    │
│ Timeline        – events uit alle modules                    │
│ Relaties        – entity_links tussen modules                │
│ Zoeken          – full-text, later pgvector                  │
│ Importpipeline  – raw data, dedupe, herkomst                 │
│ Audit-log       – elke wijziging traceerbaar                 │
└──────────────────────────────────────────────────────────────┘
                │ leest en schrijft
                ▼
  PostgreSQL (pgvector, jsonb, timestamptz)
  Opslag (raw, media, backups)
  Queue en scheduler (database-driver, imports)
```

De Core weet niets van Music of Gaming. Elke module meldt zich via zijn eigen ServiceProvider aan bij het moduleregister en levert daar zijn navigatie-items, dashboardwidgets, timeline-events, zoekproviders en importers. Een nieuwe module is daarmee één map erbij.

### Opbouw van een module

```text
app/Modules/Gaming/
├── GamingServiceProvider.php   aanmelding bij het moduleregister
├── README.md                   doel, datamodel en keuzes van de module
├── Actions/
├── Data/
├── Enums/
├── Events/
├── Http/Controllers/
├── Importers/
├── Jobs/
├── Listeners/
├── Models/
├── database/migrations/
└── routes/web.php
```

Maak alleen mappen aan die de module echt nodig heeft.

### Verkeer tussen modules

- Module A reageert op module B via events, nooit door B's models of Actions aan te roepen.
- Een verband tussen records uit verschillende modules loopt via `entity_links` in de Core.
- Heeft een module iets nodig van een andere module, dan biedt die module een expliciete publieke interface in `Contracts/`. Dat is de enige toegestane import tussen modules.

## Backend-conventies

Elke laag heeft één verantwoordelijkheid, en de nieuwste taal- en frameworkfeatures worden gebruikt waar ze code duidelijker maken.

### PHP algemeen

- Elk bestand begint met `declare(strict_types=1);`.
- Klassen zijn standaard `final`. DTO's en value objects zijn `readonly`.
- Alles is getypeerd: properties, parameters en return types. Generics staan in docblocks voor PHPStan.
- Backed enums in plaats van string-constanten, met methodes als `label()`.
- Dependencies via de constructor (property promotion). Facades alleen in controllers, providers en tests.
- Nieuwe taalfeatures (pipe operator, `array_first()`, property hooks) alleen waar ze leesbaarheid winnen.

### Verantwoordelijkheden per laag

| Laag | Bevat | Bevat nooit |
| --- | --- | --- |
| Controller | Input ontvangen, één Action aanroepen, Inertia-response | Queries, businesslogica |
| Data object | Validatie van input, vorm van output, bron voor TypeScript-types | Logica, databasecalls |
| Action | Eén taak via `handle()`, transacties, events dispatchen | HTTP-kennis, request-objecten |
| Model | Relaties, casts, scopes, simpele accessors | Businesslogica, queries naar andere modules |
| Job | Langlopend werk; roept Actions aan | Eigen businesslogica |
| Event | Een feit in de verleden tijd (`GameCompleted`) | Logica |
| Listener | Reactie op een event, bijvoorbeeld een timeline-item | Directe calls naar andere modules |

### Models

Configuratie staat in Laravel 13-attributes boven de klasse, zoals `#[Table]`, `#[Fillable]` en `#[ObservedBy]`. Scopes gebruiken `#[Scope]` en casts staan in de `casts()`-methode.

- `Model::shouldBeStrict()` staat globaal aan: lazy loading en onbekende attributes geven een fout.
- Datums zijn overal immutable (`CarbonImmutable`, `immutable_datetime`).
- Elke relatie heeft een return type en een generic docblock.

```php
#[Table('games')]
#[Fillable(['title', 'platform', 'status'])]
#[ObservedBy(GameObserver::class)]
final class Game extends Model
{
    use HasUlids;

    protected function casts(): array
    {
        return [
            'platform' => Platform::class,
            'status' => GameStatus::class,
            'released_on' => 'immutable_date',
        ];
    }

    /** @return HasMany<PlaySession, $this> */
    public function playSessions(): HasMany
    {
        return $this->hasMany(PlaySession::class);
    }

    #[Scope]
    protected function completed(Builder $query): void
    {
        $query->where('status', GameStatus::Completed);
    }
}
```

### Controllers

Middleware en autorisatie staan als `#[Middleware]` en `#[Authorize]` op de klasse of methode. Een resource-controller heeft alleen de standaardmethodes; alles daarbuiten wordt een invokable controller.

```php
#[Middleware('auth')]
final class GameController
{
    public function show(Game $game): Response
    {
        return Inertia::render('Gaming/Games/Show', [
            'game' => GameData::from($game),
        ]);
    }

    public function update(UpdateGameData $data, Game $game, UpdateGame $action): RedirectResponse
    {
        $action->handle($game, $data);

        return back();
    }
}
```

### Actions

Een Action is `final readonly`, heeft één publieke methode `handle()` en een naam die begint met een werkwoord (`ImportPlaySessions`, `LinkEntities`). Schrijfacties lopen in een `DB::transaction()`.

```php
final readonly class UpdateGame
{
    public function handle(Game $game, UpdateGameData $data): Game
    {
        return DB::transaction(function () use ($game, $data) {
            $game->update($data->toArray());
            GameUpdated::dispatch($game);

            return $game;
        });
    }
}
```

### Jobs en queues

Retry-gedrag staat in attributes: `#[Tries]`, `#[Backoff]`, `#[Timeout]`, `#[FailOnTimeout]`. De queue per job wordt centraal bepaald met `Queue::route()`.

### Naamgeving

| Wat | Patroon | Voorbeeld |
| --- | --- | --- |
| Action | Werkwoord + onderwerp | `ImportSpotifyHistory` |
| Data object | Onderwerp + `Data` | `GameData`, `UpdateGameData` |
| Event | Onderwerp + verleden tijd | `TrackPlayed` |
| Enum | Enkelvoud | `Platform`, `GameStatus` |
| Job | Werkwoord + onderwerp + `Job` | `SyncTrophiesJob` |
| Tabel | Meervoud, module-prefix bij generieke namen | `games`, `music_play_events` |

## Frontend-conventies

De frontend krijgt dezelfde discipline als de backend: getypeerd, opgedeeld in kleine componenten, en logica nooit in templates.

### Opbouw

- Elke component gebruikt `<script setup lang="ts">`. Er is geen Options API en geen plain JavaScript.
- Templates bevatten alleen declaratieve bindings (`v-if`, `v-for`, `@click`). Berekeningen staan in `computed` of in een composable.
- Logica die vaker voorkomt, staat in composables met een `use`-prefix (`useDateRange`, `useFilters`, `useCommandPalette`).
- Eén component per bestand, in PascalCase.
- Props zijn getypeerd met types die automatisch uit de PHP Data objects worden gegenereerd. Routes zijn getypeerd via een generator (Laravel Wayfinder of vergelijkbaar, te bevestigen bij de start).

### Mappenstructuur

| Map | Inhoud |
| --- | --- |
| `resources/js/Components/Ui/` | Basiscomponenten van het design system (`UiButton`, `UiModal`, `UiTabs`) |
| `resources/js/Components/` | Gedeelde samengestelde componenten (`EntityCard`, `PeriodFilter`) |
| `resources/js/Layouts/` | App-shell met sidebar, topbar en command palette |
| `resources/js/Modules/<Naam>/Pages/` | Inertia-pagina's per module |
| `resources/js/Modules/<Naam>/Components/` | Componenten die alleen in die module gebruikt worden |
| `resources/js/Composables/` | Gedeelde composables |
| `resources/js/types/` | Gegenereerde types; nooit met de hand aanpassen |

### Regels

- Modules importeren geen componenten uit andere modules. Wat gedeeld wordt, verhuist naar `Components/`.
- Basiscomponenten wikkelen Reka UI in en zijn het enige punt waar die library geïmporteerd wordt.
- Elke interactieve component is met toetsenbord bedienbaar en heeft zichtbare focus.
- Grafieken lopen via één eigen wrapper rond ApexCharts, zodat kleuren en opmaak uit de design tokens komen.

## Styling en design system

Alle styling staat in SCSS-bestanden, alle waarden komen uit design tokens, en de build faalt bij een inline style.

### SCSS-architectuur

| Map | Inhoud |
| --- | --- |
| `resources/scss/tokens/` | Kleuren, typografie, spacing, radii, schaduwen, z-index, breakpoints als SCSS-maps |
| `resources/scss/abstracts/` | Functies en mixins (`space()`, `respond-to()`, `focus-ring()`); genereert geen CSS |
| `resources/scss/base/` | Reset, CSS custom properties uit de tokens, typografie, dark en light theme |
| `resources/scss/layout/` | App-shell: sidebar, topbar, content-grid |
| `resources/scss/components/` | Eén bestand per Ui- of gedeelde component |
| `resources/scss/modules/<naam>/` | Styles die alleen binnen één module gelden |
| `resources/scss/app.scss` | Het enige entrypoint; laadt alles via `@use` |

### Regels

- Alleen het moderne modulesysteem: `@use` en `@forward`. Het verouderde `@import` is verboden.
- Tokens worden CSS custom properties (`--color-surface`, `--space-4`). Componenten gebruiken alleen die variabelen, nooit hardcoded kleuren of pixelwaarden.
- Dark mode is de standaard. Een light theme werkt via dezelfde tokens met andere waarden.
- BEM-naamgeving: `.game-card`, `.game-card__title`, `.game-card--completed`. De bloknaam is gelijk aan de componentnaam in kebab-case.
- Geen ID-selectors, geen `!important`, maximaal 3 niveaus nesting.
- Eenheden in `rem`, logical properties (`margin-inline`, `padding-block`), en `prefers-reduced-motion` wordt gerespecteerd.
- Responsive via mixins met vaste breakpoints, mobile first.

### Inline styles

Inline styles zijn verboden, in templates en in TypeScript. De enige uitzondering is het zetten van een CSS custom property voor een echt dynamische waarde. De styling zelf staat altijd in SCSS:

```vue
<div class="progress" :style="{ '--progress': `${percentage}%` }">
```

```scss
.progress__bar { inline-size: var(--progress); }
```

Een ESLint-regel staat in `:style` alleen keys toe die met `--` beginnen. Een statisch `style`-attribuut is altijd een fout. Inline styles die een externe library zelf zet, zoals ApexCharts, vallen buiten deze regel.

## Navigatie en informatiearchitectuur

De sidebar toont maximaal zeven ruimtes, hoeveel modules er ook bijkomen. In Pulse waren dat 30 losse onderdelen.

| Ruimte | Bevat | Navigatie binnen de ruimte |
| --- | --- | --- |
| Home | Dashboard met widgets | Meerdere dashboardindelingen |
| Timeline | Gebeurtenissen uit alle modules | Filters op module en periode |
| Life | Music, Gaming, Entertainment, Health, Work, Places | Tabs bovenaan de pagina |
| Learn | Knowledge, Discovery, Interests | Tabs bovenaan de pagina |
| Make | Projects | Lijst en detailpagina's |
| Memories | Experiences | Lijst, tijdlijn en detailpagina's |
| Insights | Analyses per module en over modules heen | Tabs per niveau |

Instellingen en Data Management staan los onderaan de sidebar.

### Principes

- **Bronnen zijn geen modules.** PlayStation, Switch en Steam zijn platformen binnen Gaming. Spotify valt onder Music, Apple Health onder Health. Bronnen beheer je op één plek in Data Management.
- **Command palette als hoofdnavigatie.** Ctrl+K springt naar elke module of record en start Quick Capture. Dit schaalt onbeperkt.
- **Favorieten.** Je kunt modules of records vastpinnen in de sidebar.
- **Elke module volgt hetzelfde patroon:** overzicht, tijdlijn, lijst, detailpagina en statistieken.
- **Modules melden zichzelf aan.** De sidebar, het command palette en de dashboardwidgets worden gevuld vanuit het module-contract, niet uit een hardcoded lijst.

## Data, imports en herkomst

Elk geïmporteerd record is terug te leiden naar zijn bronbestand, en dezelfde import twee keer draaien levert nooit dubbele data op.

### Database

- PostgreSQL met de `pgvector`-extensie, klaar voor zoeken op betekenis in Knowledge en Discovery.
- Tijdstippen als `timestamptz` in UTC. Waar de bron het geeft, bewaren we de originele tijdzone in een aparte kolom.
- Flexibele metadata als `jsonb`. Kerngegevens staan altijd in echte kolommen.
- Zoeken start met PostgreSQL full-text search (`tsvector` met een GIN-index).
- Foreign keys voor relaties binnen een module. Polymorfe `entity_links` alleen voor verbanden tussen modules.

### ID's

| Soort tabel | Sleutel | Voorbeeld |
| --- | --- | --- |
| Entiteiten | ULID | `games`, `tracks`, `knowledge_items`, `projects` |
| Events met hoge volumes | `bigint` auto-increment | `music_play_events`, `health_measurements` |
| Koppeltabellen | Samengestelde sleutel | `track_artists` |

### Importpipeline

1. **Ontvangen.** Een bestand of API-response komt binnen en krijgt een `import_batch`.
2. **Bewaren.** Originele bestanden gaan naar `storage/app/raw/<bron>/<sha256>.<ext>`, onveranderbaar. Kleine API-responses gaan als `jsonb` in `raw_payloads`. Een bekende hash betekent: al geïmporteerd.
3. **Normaliseren.** Een importer per bron zet ruwe data om naar Data objects.
4. **Dedupliceren.** Matching op `external_identifiers` (bron + extern ID), met een fallback op een natuurlijke sleutel zoals track + tijdstip.
5. **Opslaan.** Upserts in de domeintabellen. Elk record verwijst naar zijn batch.
6. **Rapporteren.** De batch bewaart aantallen ontvangen, nieuw, bijgewerkt, dubbel en fout.

### Wijzigingen en verwijderen

- Een generieke audit-log via een trait bewaart per wijziging de oude en nieuwe waarde, de oorzaak (gebruiker of importbatch) en het tijdstip.
- Records die je zelf verwijdert, krijgen soft deletes.
- Records uit imports worden nooit automatisch verwijderd, ook niet als de bron ze niet meer teruggeeft.

### Back-ups

Een back-up bestaat uit drie delen: een database-dump, de map met ruwe bestanden en de map met media. Een herstel wordt periodiek getest op een lege omgeving.

## Kwaliteit en tooling

Regels worden door tooling afgedwongen, niet door discipline. Eén commando, `composer check`, draait alles. Hetzelfde gebeurt in een pre-commit hook.

| Tool | Controleert | Instelling |
| --- | --- | --- |
| Pint | PHP-opmaak | Laravel-preset plus strict types en final classes |
| PHPStan met Larastan | Types en fouten in PHP | Hoogste niveau |
| Rector | Verouderde patronen | PHP 8.5- en Laravel 13-sets; draait bij elke upgrade |
| Pest | Gedrag | Feature-, unit- en architecture tests |
| ESLint | TypeScript en Vue | Vue- en TypeScript-regels plus de inline-style-regel |
| Prettier | Opmaak van TS, Vue en SCSS | Standaard |
| Stylelint | SCSS | Standaard SCSS-config, BEM-patroon, geen ID's, geen `!important`, max. nesting 3 |
| vue-tsc | Types in Vue-componenten | Strict mode |

### Architecture tests

Pest architecture tests bewaken de structuur. Ze falen als:

- een module iets importeert uit een andere module;
- een bestand geen `declare(strict_types=1)` heeft;
- een Action, controller of Data object niet `final` is;
- een controller direct Eloquent-queries doet;
- de Core iets importeert uit een module.

### Wat altijd getest wordt

- Elke Action krijgt een feature test.
- Elke importer krijgt een idempotentietest met een vast testbestand: dezelfde import twee keer draaien geeft precies dezelfde data.
- Elke berekening in Insights krijgt een test met een vaste dataset en een bekende uitkomst.

## Omgeving en hosting

LifeOS draait voorlopig alleen lokaal, maar zo dat verhuizen naar een server later alleen een kwestie van configuratie is.

- **Docker Compose** met drie services: de app (PHP 8.5 met Node voor Vite), PostgreSQL met pgvector, en een queue-worker met de scheduler.
- **Alle configuratie via `.env`.** Er staan geen paden of hostnamen in de code.
- **Queue en cache via de database.** Er is voorlopig geen Redis nodig.
- **Opslag via Laravel's filesystem-disks** (`raw`, `media`, `backups`), zodat ze later naar een andere schijf of S3-compatibele opslag kunnen.
- **Niet bereikbaar vanaf internet.** Er is één gebruikersaccount met tweestapsverificatie of een passkey, ook lokaal.

### Bekende beperking van lokaal draaien

Discovery haalt feeds alleen op als je pc aan staat. Veel RSS-feeds tonen alleen de laatste 20 tot 50 items, dus bij een lange pauze kun je artikelen missen. De scheduler haalt bij het opstarten direct alles in wat te laat is. Wordt dit een probleem, dan is de stap naar een kleine server achter Tailscale de oplossing.

## Werkafspraken en beslislog

Claude Code schrijft de code. Marco bepaalt de richting en reviewt. Elke keuze die verder gaat dan de bestaande conventies wordt uitgelegd en vastgelegd.

### Waar het "waarom" wordt vastgelegd

| Niveau | Waar | Wanneer |
| --- | --- | --- |
| Architectuurkeuze | Een nieuwe ADR in `docs/decisions/NNNN-titel.md` | Bij elke keuze die meerdere modules raakt of moeilijk terug te draaien is |
| Module | `app/Modules/<Naam>/README.md` met een sectie "Keuzes" | Bij elke module: datamodel, bronnen, afwijkingen van de standaard |
| Wijziging | Commit message met een regel "Waarom:" | Bij elke commit die niet vanzelf spreekt |
| Leermoment | `docs/learnings.md`, één regel per nieuw concept of nieuwe feature | Als een taal- of frameworkfeature voor het eerst gebruikt wordt |

### Afspraken voor Claude Code

- Lees `CLAUDE.md` en de relevante ADR's voordat je iets bouwt.
- Stel bij een keuze die niet in de conventies staat eerst de opties voor, met een advies. Bouw pas na akkoord.
- Wijk nooit stilletjes af van een ADR. Een nieuwe richting vraagt om een nieuwe ADR die de oude vervangt.
- Leg na elk afgerond stuk werk kort uit wat er gebouwd is en welke keuzes erin zitten.
- Een taak is pas klaar als `composer check` slaagt.

## Roadmap

De volgende stap is Fase 0 en daarna de walking skeleton. Er zijn geen deadlines: een fase begint pas als de poort van de vorige gehaald is.

| Fase | Inhoud | Poort naar de volgende fase |
| --- | --- | --- |
| 0 · Fundament | Laravel 13, Docker, PostgreSQL, alle tooling, ADR's en CLAUDE.md | `composer check` slaagt op een leeg project |
| 1 · Walking skeleton | App-shell, design tokens, eerste Ui-componenten, één lege module die zich aanmeldt | Eén module werkt end-to-end en de structuur voelt goed |
| 2 · Core | Moduleregister, Timeline, entity_links, zoeken, importpipeline, audit-log, back-ups | Een herstel vanaf back-up is getest |
| 3 · Eerste data: Music en Gaming | Spotify-export, PlayStation-trophies en speelsessies, eerste Insights per module | Dezelfde import twee keer draaien geeft dezelfde data |
| 4 · Learn | Discovery (feeds, GitHub-releases), Knowledge (Markdown, interne links), Interests | Een artikel wordt met één handeling een kennisitem |
| 5 · De rest van Life, Make en Memories | Health, Entertainment, Work, Places, Projects, Experiences, Pulse-data overzetten | Statistieken uit Pulse en LifeOS komen overeen |
| 6 · Intelligence | Insights over modules heen, Ask-assistent, embeddings en zoeken op betekenis | — |

### Wat de walking skeleton bewijst

De skeleton is het kleinste stuk dat alle lagen raakt. Pas als dit prettig voelt, ligt de structuur vast.

- [ ] App-shell met sidebar (ruimtes), topbar en een leeg command palette
- [ ] Design tokens, dark theme en de SCSS-architectuur
- [ ] Drie Ui-componenten: `UiButton`, `UiCard`, `UiTabs`
- [ ] Een lege module `Sandbox` die zich aanmeldt en zelf in de sidebar verschijnt
- [ ] Eén pagina met een Data object en gegenereerde TypeScript-types
- [ ] Eén feature test en de eerste architecture tests
- [ ] `composer check` slaagt, inclusief de inline-style-regel

## Open vragen

- [ ] Welke Pulse-onderdelen gaan mee, en waar landen ze? Inventariseer de 30 sidebar-items en koppel ze aan de ruimtes.
- [ ] Waar landt de lokale AI-assistent uit Pulse (Ollama, Whisper, Piper): als Core-functie "Ask" of als latere module?
- [ ] Gaat Strata (de Spotify-analyse) op in de Music-module of blijft het los?
- [ ] Is er een Python-worker nodig voor analyses, of volstaat PostgreSQL met PHP?
- [ ] Welke versies van Inertia, Vue, Reka UI en de typegenerators zijn bij de start actueel?
- [ ] Waar komen de agenda, Call of Duty-stats en locaties en routes in de roadmap?
