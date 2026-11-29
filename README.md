# LifeOS

A personal hub for one user — Marco. All personal data, knowledge, discoveries and insights in one application, built to last years, stay clean across 10+ modules, and use current standards throughout.

LifeOS is the successor to Pulse, built from scratch rather than migrated.

---

## What it is

LifeOS is a **modular monolith**: one application, one database, modules that do not know each other. Everything that connects modules lives in the Core.

The goal is not productivity tracking or habit streaks. The goal is a durable personal record — music listened to, games played, knowledge built up, experiences had — with full data ownership and a clear trail back to every source.

Eight principles guide every decision: *personal first, historical first, data ownership, no forced productivity, connected information, source preservation, modular architecture, long-term durability.*

---

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.5, Laravel 13 |
| Database | PostgreSQL 17 with pgvector |
| Frontend | Vue 3, Inertia.js, TypeScript |
| Styling | SCSS (Dart Sass), Reka UI (headless), design tokens |
| Tooling | Pest, PHPStan/Larastan (max level), Rector, Pint, ESLint, Prettier, Stylelint, vue-tsc |
| Infrastructure | Docker Compose (local), database-driven queue and cache |

---

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│  Frontend — Vue 3, Inertia, TypeScript                      │
│  Pages per module · Ui components · generated types         │
└─────────────────────────────────────────────────────────────┘
              │ Inertia responses via Data objects
              ▼
┌─────────────────────────────────────────────────────────────┐
│  Modules — app/Modules/           (no cross-module imports) │
│  Music · Gaming · Health · Knowledge · Discovery · …        │
└─────────────────────────────────────────────────────────────┘
              │ register themselves · dispatch events
              ▼
┌─────────────────────────────────────────────────────────────┐
│  Core — app/Core/                                           │
│  ModuleRegistry  nav, widgets, search providers             │
│  Timeline        event stream from all modules              │
│  EntityLinks     polymorphic cross-module record links      │
│  Search          SearchProvider interface, SearchResult VO  │
│  ImportPipeline  raw data, deduplication, provenance        │
│  AuditLog        every change traceable                     │
└─────────────────────────────────────────────────────────────┘
              │
              ▼
  PostgreSQL · storage/app/raw · storage/app/media
```

**Module isolation rules:**
- Modules never import from other modules. Cross-module traffic goes via events, `entity_links`, or an explicit `Contracts/` interface.
- The Core never imports from modules.
- Both rules are enforced by Pest architecture tests.

Each module lives in `app/Modules/<Name>/` with its own ServiceProvider, routes, migrations, Actions, Data objects, Models, and a `README.md`. It registers its navigation items, dashboard widgets, search provider, and importers in that ServiceProvider — no hardcoded lists anywhere in the Core.

---

## Getting started

**Prerequisites:** Docker Desktop, `pg_dump`/`pg_restore` (for backup scripts).

```bash
# 1. Clone and configure
cp .env.example .env
# edit .env: set DB_*, APP_KEY (php artisan key:generate)

# 2. Start the stack
make up

# 3. Install dependencies and migrate
docker-compose exec app composer install
docker-compose exec app npm install
docker-compose exec app php artisan migrate

# 4. Build frontend assets
docker-compose exec app npm run build
# or for local development:
npm run dev
```

The application is then available at `http://localhost:8080` (or the port set in `APP_PORT`).

---

## Development

```bash
# Run the full quality check (Pint, PHPStan, Rector dry-run, Pest, ESLint, Prettier, Stylelint, vue-tsc)
composer check

# PHP formatting only
vendor/bin/pint

# Frontend development server (Vite HMR)
npm run dev

# Generate TypeScript types from PHP Data classes
php artisan typescript:transform

# Shell inside the app container
make bash
```

`composer check` must pass before every commit. The same check runs as a pre-commit hook.

---

## Project structure

```
app/
  Core/                     Shared infrastructure (never imports from modules)
    Audit/                  AuditLog model + RecordsAuditLog trait
    EntityLink/             entity_links — cross-module record associations
    Import/                 ImportBatch, RawPayload, ExternalIdentifier, actions
    ModuleRegistry/         Collects nav, widgets, search providers from modules
    Search/                 SearchProvider interface + SearchResult value object
    Timeline/               TimelineEvent model + RecordTimelineEvent action
  Modules/
    <Name>/                 One directory per module
      <Name>ServiceProvider.php
      README.md
      Actions/
      Data/
      Http/Controllers/
      Models/
      database/migrations/
      routes/web.php

resources/
  js/
    Components/Ui/          Design system base components (UiButton, UiCard, …)
    Layouts/                App shell (AppLayout)
    Modules/<Name>/Pages/   Inertia pages per module
    types/                  Generated TypeScript types (do not edit by hand)
  scss/
    tokens/                 Design tokens as SCSS maps → CSS custom properties
    base/                   Reset, global styles, theme
    components/             One file per Ui or shared component
    modules/<name>/         Styles scoped to one module

docs/
  decisions/                Architecture Decision Records (ADRs 0001–0017)
  learnings.md              One line per new language or framework concept used
  plan.md                   Full technical plan (Dutch)

scripts/
  backup.sh                 pg_dump + raw/media archives → storage/backups/<timestamp>
  restore.sh                pg_restore + tar extract from a backup directory

tests/
  Architecture/             Module boundary and structure tests
  Feature/                  One feature test per Action
```

---

## Backups

```bash
# Create a backup (reads DB credentials from .env)
./scripts/backup.sh

# Restore from a backup
./scripts/restore.sh storage/backups/20260101T120000Z
```

A backup contains a `pg_dump` archive, a tarball of `storage/app/raw` (immutable raw import files), and a tarball of `storage/app/media`.

---

## Roadmap

| Phase | Contents | Gate |
|---|---|---|
| 0 · Foundation | Laravel 13, Docker, PostgreSQL, tooling, ADRs | `composer check` passes on empty project |
| 1 · Walking skeleton | App shell, design tokens, Ui components, first module end-to-end | ✅ done |
| 2 · Core | ModuleRegistry, Timeline, EntityLinks, Search, ImportPipeline, AuditLog, backups | ✅ done |
| 3 · First data | Music (Spotify), Gaming (PlayStation, Steam), Insights per module | — |
| 4 · Learn | Discovery (feeds, GitHub releases), Knowledge (Markdown), Interests | — |
| 5 · Life, Make, Memories | Health, Entertainment, Work, Places, Projects, Experiences, Pulse migration | — |
| 6 · Intelligence | Cross-module Insights, Ask assistant, embeddings, semantic search | — |

---

## Decisions

All architectural decisions are documented as ADRs in [`docs/decisions/`](docs/decisions/). When a decision changes, the old ADR gets `Status: Superseded by NNNN` and a new ADR is written — never a silent override.

Current ADRs: 0001 modular monolith · 0002 Laravel 13 / PHP 8.5 · 0003 Vue + Inertia + TypeScript · 0004 SCSS architecture · 0005 no inline styles · 0006 headless components · 0007 module structure · 0008 module boundaries · 0009 logic layers · 0010 Data objects + TypeScript · 0011 ULIDs and integer keys · 0012 PostgreSQL · 0013 raw source data · 0014 audit log · 0015 local environment · 0016 queue and cache · 0017 working with Claude Code
