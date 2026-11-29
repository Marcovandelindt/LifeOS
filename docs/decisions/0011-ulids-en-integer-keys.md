# 0011. ULID's en integer-keys

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

LifeOS moet exporteerbaar en herstelbaar zijn, en imports samenvoegen zonder botsingen. Tegelijk bevatten sommige tabellen miljoenen rijen, zoals de volledige Spotify-luistergeschiedenis.

## Beslissing

- ULID's voor entiteiten (`games`, `tracks`, `knowledge_items`, `projects`).
- `bigint` auto-increment voor eventtabellen met hoge volumes (`music_play_events`, `health_measurements`).
- Samengestelde sleutels voor koppeltabellen.

## Gevolgen

- Entiteit-ID's blijven stabiel bij export, herstel en migratie, en lekken geen aantallen in URL's.
- Polymorfe `entity_links` zijn robuuster met ULID's.
- Eventtabellen blijven compact en snel.

## Afgewezen alternatieven

- **Overal auto-increment:** botsingen en instabiele ID's bij samenvoegen en herstel.
- **Overal ULID's:** grotere indexen en tragere queries op tabellen met miljoenen rijen.
