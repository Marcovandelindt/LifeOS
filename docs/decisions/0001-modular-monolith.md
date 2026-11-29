# 0001. Modular monolith

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

LifeOS krijgt meer dan tien domeinen (Music, Gaming, Health, Knowledge, Discovery en meer) en moet jaren onderhoudbaar blijven. Er is één gebruiker en één ontwikkelaar.

## Beslissing

Eén Laravel-applicatie met één database, opgedeeld in modules met strikte grenzen en een gedeelde Core.

## Gevolgen

- Eén deployment, één database, transacties over modules heen blijven mogelijk.
- Domeingrenzen moeten actief bewaakt worden (zie ADR 0008), anders groeit het uit tot spaghetti.
- Een module kan later relatief makkelijk worden losgetrokken, omdat de grenzen al bestaan.

## Afgewezen alternatieven

- **Klassieke Laravel-structuur zonder modules:** bij tien domeinen worden `app/Models` en `app/Http/Controllers` onoverzichtelijk; dit was het probleem in Aura.
- **Microservices:** veel infrastructuur en complexiteit zonder voordeel voor één gebruiker.
