# 0005. Geen inline styles

- **Status:** Geaccepteerd
- **Datum:** 2026-11-27

## Context

Inline styles maken styling onvindbaar en ondermijnen het design system. Soms is een waarde echt dynamisch, zoals een voortgangspercentage of een positie in het dashboardgrid.

## Beslissing

Inline styles zijn verboden. De enige uitzondering is het zetten van een CSS custom property via `:style` (keys die met `--` beginnen). De styling zelf staat altijd in SCSS. Een ESLint-regel dwingt dit af.

## Gevolgen

- Dynamische waarden werken zo:

  ```vue
  <div class="progress" :style="{ '--progress': `${pct}%` }">
  ```

  ```scss
  .progress__bar { inline-size: var(--progress); }
  ```
- Inline styles die externe libraries zelf zetten (bijvoorbeeld ApexCharts) vallen buiten deze regel.

## Afgewezen alternatieven

- **Absoluut geen `:style`:** dynamische waarden worden dan onnodig omslachtig (tientallen classes of data-attributen).
- **Inline styles toestaan "waar nodig":** in de praktijk sluipen ze overal in.
