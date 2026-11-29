# 0018. Gaming module — datamodel, bronnen en Timeline-integratie

- **Status:** Geaccepteerd
- **Datum:** 2026-11-29

## Context

De Gaming module is de eerste echte datamodule van LifeOS. Ze moet historische PlayStation-data importeren en bijhouden: welke spellen zijn gespeeld, wanneer en hoe lang, welke trophies zijn behaald. De keuzes hier worden het patroon voor latere modules (Music, Health, etc.).

Drie vragen liggen voor:
1. Hoe ziet het datamodel eruit, en welke ID-strategie past bij elk type tabel?
2. Welke externe bronnen worden gebruikt, en hoe worden die geïntegreerd met de bestaande importpipeline?
3. Wat schrijven we naar de centrale Timeline?

## Beslissing

### Datamodel

Vier tabellen:

| Tabel | Sleutel | Reden |
|---|---|---|
| `gaming_games` | ULID | Entiteit met identity, weinig records |
| `gaming_sessions` | bigint auto-increment | Eventtabel met hoog volume |
| `gaming_trophies` | ULID | Entiteit met identity, beperkt aantal per spel |
| `gaming_genres` | ULID | Referentiedata |

`gaming_game_genre` is een koppeltabel met samengestelde sleutel (`gaming_game_id` + `gaming_genre_id`).

**`gaming_games`** slaat alles op wat bij een spel hoort: naam, platform, cover, gespeelde uren, sessieaantal, gemiddelde sessieduur, laatste speeldatum, trophyvoortgang, afgerond-datum, plus redactionele velden die Marco zelf beheert (backlog-status, speelmodus, beoordeling, notities, verborgen, favoriet).

**`gaming_sessions`** heeft een unieke constraint op `(gaming_game_id, started_at)` voor deduplicatie.

**`gaming_trophies`** bewaard definitie én verdienstatus in één rij: naam, omschrijving, type, rarity, `is_earned`, `earned_at`. Bij re-sync worden rijen bijgewerkt, niet verwijderd en opnieuw aangemaakt.

### Bronnen

| Bron | Wat | Hoe |
|---|---|---|
| ps-timetracker.com | Spellenlijst, uren, sessies | HTML-scraping, `_my_app_session` cookie |
| PSN API (`m.np.playstation.com`) | Trophy-definities en verdienstatus | NPSSO → OAuth, `np_communication_id` per spel |
| IGDB (via Twitch API) | Genres | OAuth client credentials, 30 dagen cache |

Elk sync-run krijgt een `ImportBatch`. Spellen worden gededupliceerd via `external_identifiers` met bron `ps-timetracker` en het genormaliseerde spelnaam als extern ID. Sessies worden gededupliceerd via de unieke constraint op `(gaming_game_id, started_at)`. Trophies worden gededupliceerd via `(gaming_game_id, trophy_id)`.

Ruwe API-responses worden niet bewaard als `RawPayload` omdat de bron live is en altijd opnieuw bevraagd kan worden. Alleen de geïmporteerde structuurdata wordt opgeslagen.

### Timeline

Alleen mijlpalen schrijven een `TimelineEvent`, geen individuele sessies:

| Event | Wanneer |
|---|---|
| `gaming.game.started` | Eerste sessie ooit voor dit spel |
| `gaming.game.completed` | Platinum trophy behaald of `completed_at` handmatig gezet |

Sessies zijn zichtbaar op de detailpagina van het spel, niet op de centrale tijdlijn. Dit voorkomt dat honderden sessies de tijdlijn van andere modules verdringen. De keuze kan later worden herzien door ook `gaming.session.played` events toe te voegen.

## Gevolgen

- Het patroon (ImportBatch per run, ExternalIdentifier voor dedup, Timeline voor mijlpalen) is nu concreet gemaakt voor een echte module. Latere modules volgen hetzelfde patroon.
- De scraper voor ps-timetracker is afhankelijk van de HTML-structuur van die site. Als die verandert, breekt de import.
- IGDB vereist Twitch API-credentials naast de PSN NPSSO. Beide staan in `.env`.
- Trophy-sync vereist dat `np_communication_id` per spel bekend is. Dit wordt bepaald via fuzzy matching op spelnamen, wat een handmatige correctie per spel kan vereisen als de match mislukt.

## Afgewezen alternatieven

- **Één tabel voor alle platforms:** later komen Steam en Nintendo Switch erbij. Een gedeeld `gaming_games`-model met een `platform`-kolom schaalt beter dan aparte `playstation_games`- en `steam_games`-tabellen.
- **Sessies op de centrale Timeline:** bij een spel met 300+ uur zijn er honderden sessies. Dat verdrinkt mijlpalen van andere modules.
- **RawPayloads opslaan voor API-responses:** de PSN API en IGDB zijn altijd beschikbaar voor re-sync. Opslaan voegt opslagdruk toe zonder dat het herstelbaarheid vergroot.
