# 0012. PostgreSQL met pgvector

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

De blauwdruk koos MySQL 8. Laravel 13 heeft native vector search, maar dan met PostgreSQL en `pgvector`. Zoeken op betekenis in Knowledge en Discovery is een gewenste uitbreiding.

## Beslissing

PostgreSQL met de `pgvector`-extensie.

## Gevolgen

- Tijdstippen als `timestamptz`, metadata als `jsonb`, full-text search via `tsvector` met een GIN-index.
- Vector search en embeddings zijn later zonder migratie mogelijk.
- Partial indexes en betere JSON-queries zijn beschikbaar.
- Een nieuwe database leren kennen hoort bij het doel van het project.

## Afgewezen alternatieven

- **MySQL 8:** vertrouwd uit Pulse, maar geen native vector search in Laravel en zwakkere JSON- en zoekmogelijkheden. Later overstappen is veel duurder dan nu.
