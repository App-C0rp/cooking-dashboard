# Data model: App content endpoints for the Ramadan app

Only two tables change. Everything else in this feature is calculated or read from feature 001's tables.

## Changed tables

### tags (new migration changes the column; see research R4, R10)

| Column | Before | After | Rules |
|---|---|---|---|
| `slug` | `json` (`{ar, en}`, rebuilt from the name on every save) | `string(100)` | Required, unique, `^[a-z0-9]+(?:-[a-z0-9]+)*$`. Typed by the admin; never changed by a rename. Filled from the name on create when empty (`lina`, `tag`, `lina-2`…). |

Model: `Modules\Recipe\Models\Tag extends Spatie\Tags\Tag`, registered as `tags.tag_model`. `$translatable = ['name']`; `bootHasSlug()` does nothing.

### meals (new migration adds the column)

| Column | Type | Rules | What it is for |
|---|---|---|---|
| `slug` | `string(100)`, nullable in the database until every production meal has one | Required in the dashboard form, unique, same pattern as tags | The fixed name the app and the code use. `iftar` and `suhoor` are the meals chef picks follow. |

Existing rows get their slugs from `php artisan recipe:fill-slugs` (research R10).

Dish types get no slug: the app reads their ids from `GET /v1/dish-types`.

## Calculated, not stored (Ramadan module)

### RamadanMeal (enum)

| Case | Value | Arabic label | English label |
|---|---|---|---|
| `Iftar` | `iftar` | الإفطار | Iftar |
| `Suhoor` | `suhoor` | السحور | Suhoor |

The value is also the slug of the meal it names.

### Ramadan card

| Field | Type | Meaning |
|---|---|---|
| `is_ramadan` | bool | Whether the fast the user is heading into is a day of Ramadan |
| `day` | int, null | That fast's day of Ramadan (1–`days`); `null` when not Ramadan |
| `upcoming_meal` | `{value, label}` | `iftar` from Fajr until Maghrib, `suhoor` from Maghrib until the next Fajr |
| `upcoming_meal_at` | ISO-8601 UTC | Maghrib today, or the next Fajr; the app counts down to it |

### Configuration (`config('ramadan.*')`)

| Key | Env | Default | Example |
|---|---|---|---|
| `start_date` | `RAMADAN_START_DATE` | `null` (Ramadan off) | `2027-02-08` |
| `days` | `RAMADAN_DAYS` | `30` | `29` |
| `timezone` | | `config('app.local_timezone')` | `Africa/Cairo` |
| `latitude`, `longitude` | | Cairo | `30.0444`, `31.2357` |

## Recipe card change

`video` is present whenever the recipe has a video: `{url, duration}`, with `url` `null` while the recipe is locked (research R8).
