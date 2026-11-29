# 0003. Vue 3 + Inertia + TypeScript

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

In Pulse werd Alpine gebruikt. Daardoor stond JavaScript verspreid over attributen in de Blade-views, wat onoverzichtelijk werd. De frontend kreeg in eerdere projecten te weinig aandacht.

## Beslissing

Vue 3 met `<script setup lang="ts">`, Inertia als brug met Laravel, en TypeScript overal.

## Gevolgen

- Logica staat in het script-blok en in composables; templates bevatten alleen declaratieve bindings.
- Types uit de backend worden automatisch gegenereerd (ADR 0010), dus fouten in props worden in de editor zichtbaar.
- Een build-stap met Vite is nodig.

## Afgewezen alternatieven

- **Alpine + Blade:** JavaScript in de views, dat was precies het probleem.
- **Livewire:** houdt logica in PHP, maar UI-gedrag lekt alsnog in de templates; past minder bij het doel om een volwaardige frontend te bouwen.
- **Vue zonder TypeScript:** bij een project van deze omvang te foutgevoelig.
