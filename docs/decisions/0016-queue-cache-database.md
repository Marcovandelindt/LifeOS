# 0016. Queue en cache via de database

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

De blauwdruk koos Redis voor queue en cache. Voor één gebruiker op een lokale machine is dat een extra service zonder duidelijk voordeel.

## Beslissing

Gebruik de database-drivers van Laravel voor queue en cache. Queue-routing per job staat centraal via `Queue::route()`.

## Gevolgen

- Eén service minder in Docker.
- Laravel Horizon (vereist Redis) is niet beschikbaar; monitoring van imports loopt via `import_batches`.
- Overstappen naar Redis is een configuratiewijziging.

## Afgewezen alternatieven

- **Redis vanaf het begin:** extra complexiteit zonder merkbaar voordeel op deze schaal.
