# 0004. SCSS-architectuur met BEM en tokens

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

De frontend moet net zo netjes zijn als de backend. Er moet een eigen design system komen met dark mode als standaard.

## Beslissing

SCSS in aparte bestanden per component, met BEM-naamgeving en design tokens als CSS custom properties. Mappen: `tokens/`, `abstracts/`, `base/`, `layout/`, `components/`, `modules/<naam>/`, met `app.scss` als enig entrypoint. Alleen `@use` en `@forward`.

## Gevolgen

- Het hele design system is op één plek te overzien en te linten.
- Elke component heeft twee bestanden: `.vue` en `.scss`.
- Thema's (dark en light) werken via dezelfde tokens.

## Afgewezen alternatieven

- **`<style scoped>` in Vue-bestanden:** mengt styling met markup en logica; moeilijker te overzien als systeem.
- **Tailwind:** utility-classes in templates; past niet bij de wens om styling volledig in SCSS te houden.
