# 0015. Lokaal met Docker, klaar voor een server

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Pulse draait alleen lokaal. Discovery en automatische synchronisaties werken beter op een machine die altijd aan staat, maar een server is nu nog niet nodig.

## Beslissing

Start lokaal met Docker Compose (app, PostgreSQL met pgvector, queue-worker met scheduler). Alle configuratie via `.env` en Laravel's filesystem-disks, zodat een verhuizing naar een server (bijvoorbeeld achter Tailscale) alleen configuratie vraagt.

## Gevolgen

- Feeds worden alleen opgehaald als de pc aan staat. Bij een lange pauze kunnen artikelen gemist worden; de scheduler haalt bij het opstarten direct in wat te laat is.
- Geen paden of hostnamen in de code.
- Ook lokaal: één account met tweestapsverificatie of passkey.

## Afgewezen alternatieven

- **Direct een server:** nog niet nodig; kan later zonder codewijzigingen.
- **Lokaal zonder Docker:** omgeving is dan niet reproduceerbaar.
