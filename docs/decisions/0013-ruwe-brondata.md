# 0013. Opslag van ruwe brondata

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Originele bronbestanden moeten bewaard blijven voor herverwerking. Sommige exports (Spotify, Apple Health) zijn honderden megabytes groot.

## Beslissing

- Originele bestanden gaan onveranderbaar naar `storage/app/raw/<bron>/<sha256>.<ext>`, via de `raw`-disk.
- Kleine API-responses gaan als `jsonb` in de tabel `raw_payloads`.
- De database bewaart verwijzingen en hashes.

## Gevolgen

- Een bekende hash betekent dat een bestand al geïmporteerd is.
- Ongemerkte wijzigingen aan bronbestanden zijn uitgesloten.
- De `raw`-map moet in elke back-up zitten.

## Afgewezen alternatieven

- **Alles in de database:** grote bestanden maken de database traag en back-ups zwaar.
