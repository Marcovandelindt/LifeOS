# 0014. Audit-log en soft deletes

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Historische data mag niet ongemerkt veranderen of verdwijnen. Correcties moeten traceerbaar zijn.

## Beslissing

- Een generieke audit-log via een trait bewaart per wijziging de oude en nieuwe waarde, de oorzaak (gebruiker of importbatch) en het tijdstip.
- Records die de gebruiker verwijdert, krijgen soft deletes.
- Records uit imports worden nooit automatisch verwijderd.

## Gevolgen

- Elke wijziging is terug te zien en te verklaren.
- De audit-log groeit; opschoning of archivering kan later nodig zijn.

## Afgewezen alternatieven

- **Event sourcing:** leerzaam, maar maakt elke module complexer dan de eisen vragen.
- **Geen audit-log:** in strijd met het principe dat historische data betrouwbaar moet blijven.
