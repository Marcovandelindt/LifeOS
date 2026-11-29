# Sandbox

De Sandbox-module bestaat uitsluitend als walking skeleton: het kleinste stuk dat alle lagen van de architectuur raakt, zodat de structuur vaststaat voor echte modules daarna.

## Datamodel

**`sandbox_items`**

| Kolom | Type | Nullable |
|-------|------|----------|
| `id` | ULID (primary) | nee |
| `title` | string(255) | nee |
| `note` | text | ja |
| `created_at` | timestamptz | nee |
| `updated_at` | timestamptz | nee |

## Keuzes

- **Routes worden gewrapped in `Route::middleware('web')`** in het module-routebestand, omdat `loadRoutesFrom()` in een ServiceProvider geen web-middleware-groep automatisch toepast. Zonder deze wrapper werkt sessieflashing (validatiefouten) niet.
- **`SandboxItemData` is `final` maar niet `readonly`**, omdat `Spatie\LaravelData\Data` zelf niet readonly is — PHPStan staat `final readonly` op een subklasse van een non-readonly klasse niet toe.
- **`CarbonImmutable $createdAt` krijgt `#[LiteralTypeScriptType('string')]`** omdat de TypeScript-transformer geen ingebouwde vertaling heeft voor Carbon-types. De waarde wordt als ISO-8601-string doorgegeven.
