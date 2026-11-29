# 0006. Headless componentenlibrary

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Dropdowns, modals, comboboxes en tabs goed toegankelijk maken (toetsenbord, focus, ARIA) is veel werk en zit vol randgevallen. Het design system moet wel volledig eigen blijven.

## Beslissing

Gebruik een headless library voor gedrag en toegankelijkheid, met 100% eigen styling. Uitgangspunt is Reka UI; de actuele versie wordt bij de start gecontroleerd. Alleen de `Ui*`-basiscomponenten importeren deze library.

## Gevolgen

- Toegankelijkheid is grotendeels opgelost zonder concessies aan het ontwerp.
- Als de library ooit vervangen moet worden, raakt dat alleen de `Ui*`-componenten.

## Afgewezen alternatieven

- **Alles zelf bouwen:** veel werk, grote kans op toegankelijkheidsfouten.
- **Een gestylede library (zoals Vuetify of PrimeVue):** botst met het eigen design system.
