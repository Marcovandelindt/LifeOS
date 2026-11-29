# 0017. Werkwijze met Claude Code

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Claude Code schrijft de code. Marco wil het overzicht houden en bij kunnen blijven met nieuwe standaarden, ook als hij de code niet zelf typt.

## Beslissing

- Claude Code schrijft de code en volgt `CLAUDE.md` en de ADR's.
- Bij een keuze die nergens is vastgelegd, stelt Claude Code eerst opties met een advies voor.
- Het "waarom" wordt vastgelegd: ADR's voor architectuur, een sectie "Keuzes" in elke module-README, een regel `Waarom:` in commits, en `docs/learnings.md` voor nieuwe concepten.
- Na elk afgerond stuk werk volgt een korte uitleg van wat er gebouwd is.

## Gevolgen

- Keuzes blijven begrijpelijk, ook maanden later.
- Het leerlog laat zien welke nieuwe technieken het project gebruikt.

## Afgewezen alternatieven

- **Marco schrijft de kernlogica zelf:** bewust niet gekozen; reviewen en sturen staat centraal.
