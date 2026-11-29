# 0008. Strikte grenzen tussen modules

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Verbanden tussen domeinen zijn de kern van LifeOS. Zonder regels gaan modules elkaars models en Actions direct gebruiken, en wordt alles aan elkaar geknoopt.

## Beslissing

Modules kennen elkaar niet. Verkeer tussen modules loopt via:

- events (een module reageert op een feit uit een andere module);
- `entity_links` in de Core (verbanden tussen records);
- een expliciete interface in `app/Modules/<Naam>/Contracts/` (de enige toegestane import).

De Core importeert niets uit modules. Modules melden zich aan via hun ServiceProvider. Pest architecture tests dwingen dit af.

## Gevolgen

- Een cross-module verband vraagt soms een extra stap, maar is altijd bewust en zichtbaar.
- Een module kan worden aangepast of verwijderd zonder andere modules te breken.

## Afgewezen alternatieven

- **Modules mogen elkaars models gebruiken:** werkt in het begin, wordt bij tien modules onbeheersbaar.
