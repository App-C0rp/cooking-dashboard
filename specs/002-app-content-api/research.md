# Research: App content endpoints for the Ramadan app

## R1. Prayer times: package and server requirement

- **Decision**: `islamic-network/prayer-times` 1.0.29 (latest stable), with `Method::METHOD_EGYPT`, Cairo's coordinates from config and dates in `Africa/Cairo`. Times are asked in `PrayerTimes::TIME_FORMAT_ISO8601` and parsed with Carbon. Add `"ext-calendar": "*"` to `composer.json`, `calendar` to the Dockerfile's `docker-php-ext-install` line and to CI's `PHP_EXTENSIONS`.
- **Rationale**: it is the library behind the Aladhan API, has the Egyptian method, and needs no network call. It has no Laravel dependency, so the Laravel version doesn't matter. Tested on PHP 8.5.13 in a temporary folder on 2026-12-24: it fails with `Call to undefined function gregoriantojd()` because it uses PHP's `calendar` extension without declaring it. `ext-calendar` in `composer.json` turns a missing extension into a failed `composer install` at deploy time (FR-013). On Debian/Ubuntu the extension ships in `php8.5-common` and is usually already on.
- **Version note**: last release March 2024; acceptable because the astronomy doesn't change. The source moved to the maintainers' own Git host (`1x.ax`).
- **Alternatives considered**: `geniusts/prayer-times` (last release 2019, needs Carbon ≤ 2, won't install with Carbon 3); the Aladhan HTTP API (an outside call on every request, or a cache to manage, and a failure mode); hand-written astronomy (no package-first reason to).

## R2. The Ramadan clock: one home for "which meal is next"

- **Decision**: a new **Ramadan** module owns the clock. `Modules\Ramadan\Support\RamadanClock` takes a moment (default `now()`) and answers: today's Fajr and Maghrib in Cairo, the upcoming meal (`RamadanMeal::Iftar` from Fajr until Maghrib, `RamadanMeal::Suhoor` from Maghrib until the next Fajr), the time of that meal (Maghrib, or the next Fajr), whether Ramadan is on, and the day number. The `RamadanMeal` enum (`Iftar = 'iftar'`, `Suhoor = 'suhoor'`, user's design) lives in the same module, with Arabic and English labels.
- **Day number**: the date of the fast the user is heading into. Before Fajr and after Fajr it is today's date; after Maghrib it is tomorrow's. `day = that date − start date + 1`, and Ramadan is on when `1 ≤ day ≤ days`. A missing start date means "not on".
- **Rationale**: the card (FR-001) and the recipe filter (FR-005) must agree to the minute, so both read the same class. Recipe depends on Ramadan, never the reverse, so the module graph stays acyclic. The module is tier 3 (calculations, a multi-method helper in `Support/`), but small: no services, no tables.
- **Alternatives considered**: putting the clock in Recipe (a Ramadan calendar is not a recipe concern, and the card would live in the wrong module); in `app/` (only one module uses it, so the shared-kernel rule says no).

## R3. Configuration

- **Decision**: `Modules/Ramadan/config/config.php`, read as `config('ramadan.*')`: `start_date` (`RAMADAN_START_DATE`, e.g. `2027-02-08`, nullable), `days` (`RAMADAN_DAYS`, default 30), `timezone` (`Africa/Cairo`), `latitude` and `longitude` (Cairo, 30.0444 / 31.2357). The timezone reuses the existing `config('app.local_timezone')` value as its default, so Cairo is named once.
- **Rationale**: FR-002 asks for config, not a dashboard setting. `env()` is read only in the config file.

## R4. Tag slugs that admins type

- **Decision**: a custom model `Modules\Recipe\Models\Tag extends Spatie\Tags\Tag`, set as `tags.tag_model` (publish `config/tags.php`). It:
  - makes `slug` a plain string, not a translation (`$translatable = ['name']`);
  - overrides `bootHasSlug()` with an empty method, so saving never rebuilds the slug;
  - on `creating`, fills an empty slug from the English name, else the Arabic name, through `Str::slug`, with `tag` as the fallback for an empty result and `-2`, `-3`… when taken. Tags typed into the recipe form get a slug this way; admins edit it later.
- The `tags.slug` column becomes `string(100)` with a unique index, through a new migration (R10). The Tags page gets a required slug field (`alpha_dash`-style, lowercase Latin `^[a-z0-9]+(?:-[a-z0-9]+)*$`, unique, help text: "used by the app, don't change it after release").
- **Rationale**: spatie regenerates the slug from the name on every save (`HasSlug::bootHasSlug`), so a rename changes it, and an Arabic-only "لينا" gets `lyna` (checked 2026-12-24). The package supports a custom model through `tags.tag_model`, which `HasTags` and `SpatieTagsInput` both read.
- **Alternatives considered**: keep a translatable `slug` json and write the same value in every locale (two places to match, and the package would still overwrite it); a `slugger` config callable (still runs on every save).

## R5. Meal slugs and the upcoming meal filter

- **Decision**: `meals.slug` (`string(100)`, unique), typed by the admin on the meal form with the same pattern and help text as tags, telling the admin that `iftar` and `suhoor` drive chef picks. The recipe filter's `meal` parameter takes a slug instead of an id. A new `upcoming_meal` parameter (true) asks `RamadanClock` for the upcoming `RamadanMeal` and filters by the meal whose slug is its value.
- **Rationale**: user's design (2026-12-24). Ids differ between environments; slugs don't. Making the app ask explicitly keeps search, Explore and "see all" independent of the time of day (spec US3 AC7).
- **Alternatives considered**: apply the upcoming meal whenever `tags` is sent (lists would change silently with the clock); a "Ramadan meal" column on meals (user preferred the enum + slug).

## R6. Search: Scout's database driver can't reach ingredients

- **Finding**: laravel/scout 11.11.0's `DatabaseEngine` searches only the columns named by the keys of `toSearchableArray()`, with `orWhere(column, 'like', …)` on the model's own table (read from the source on 2026-12-24). JSON paths such as `title->ar` work, but ingredient text sits in `recipe_ingredients`, another table. Searching ingredients through Scout's database driver needs a copy of the ingredient text on `recipes`, kept in step whenever ingredients change.
- **Decision** (user, 2026-12-24): no Scout yet. A `search` method on `RecipeFilter`: at least 2 characters after trimming, matching `title->ar`, `title->en`, or any ingredient's `text->ar` / `text->en` (`whereHas`), with values bound. Moving to Meilisearch later means adding Scout then and changing this one method.
- **Alternative (the user's earlier choice)**: Scout with the database driver, plus an `ingredients_text` column on `recipes` rebuilt after every recipe save. More code and a denormalized column, for the same results as the filter today.
- **Arabic note**: spatie/laravel-translatable stores json with `JSON_UNESCAPED_UNICODE`, so `LIKE '%عدس%'` on a JSON path matches Arabic text.

## R7. Generated API documentation

- **Decision**: `dedoc/scramble` v0.13.55 (latest stable; PHP ^8.1, Laravel 10–13; about 3.9M downloads a month). It documents the `api/v1` routes from their Form Requests, filters and Resources. Its `RestrictedDocsAccess` middleware lets everyone in locally, and elsewhere asks the `viewApiDocs` gate. Define that gate in `AppServiceProvider` to allow a signed-in admin: `auth('admin')->check()`, because the dashboard signs in on the `admin` guard, not the default one. Add `@queryParam`-style PHPDoc on `RecipeFilter` methods only where Scramble can't infer a parameter.
- **Rationale**: FR-012, docs that follow the code.
- **Note**: pre-1.0, so a minor update can change output; pin with `^0.13`.

## R8. Recipe cards show video length when locked

- **Decision**: `video` is returned whenever the recipe has a video. Its `url` is `null` while the recipe is locked; `duration` is always there. Today the whole `video` is `null` when locked.
- **Rationale**: reels show 5:00 / 6:00 on every card (FR-006), including paid ones. One `video` object keeps the length in one place; a separate `video_duration` key would duplicate it.
- **Alternatives considered**: a top-level `video_duration` (two places for one value).

## R9. Endpoints and controllers

- **Decision**:
  - `GET /api/v1/ramadan` → `Modules\Ramadan\Http\Controllers\ShowRamadanCardController` (invokable), `RamadanCardResource`.
  - `GET /api/v1/carousel` → `Modules\Recipe\Http\Controllers\ShowTodayCarouselController` (invokable): today's active carousel in Cairo time; its published recipes as cards in order; `{data: []}` when none.
  - `GET /api/v1/dish-types` → `DishTypeController@index` (resource, index only): all dish types, ordered, with images. No pagination (about 10 rows).
  - `GET /api/v1/recipes` keeps its controller and gains filters `tags`, `meal` (slug), `upcoming_meal`, `search`; `tag` (id) is removed.
- **Rationale**: standards §7: one invokable controller per non-resource action; resource controllers keep only `index`/`show`. A missing or invalid filter returns 200 with empty data, not 422.
- **Carousel "today"**: `today(config('app.local_timezone'))`. The carousel belongs to Recipe and only needs Cairo's date, not the Ramadan clock, so it reads the app's local timezone directly.

## R10. Migrations: new ones, because production has run the old ones

- **Decision** (user, 2026-12-24: production's database has run the existing migrations): never edit them. Expand, then fill, as standards §10 asks:
  1. Migration `Modules/Recipe/database/migrations/…_add_slug_to_meals_table.php`: `meals.slug` `string(100)`, **nullable**, unique. Nullable because existing meals have no slug yet.
  2. Migration `database/migrations/…_change_tags_slug_to_string.php`: `tags.slug` from `json` to `string(100)`, unique. MySQL keeps each row's old JSON text (`{"ar":"lyna","en":"lina"}`) as the string; those are already unique because Arabic tag names are unique.
  3. Command `php artisan recipe:fill-slugs`: turns each tag's old JSON text into a real slug (its English slug, else its Arabic one, else `tag`, with `-2`, `-3`… when taken), and gives each meal without a slug one made from its English, then Arabic name. Idempotent: a value that already matches the slug pattern is left alone. Listed in the PR's deploy steps: `migrate`, then `recipe:fill-slugs`, then the admin sets `iftar` and `suhoor` on the two meals.
- **Later contract step**: once every meal has a slug in production, a later migration can make `meals.slug` not null. Until then the dashboard form requires it, and a meal without a slug simply never matches a `meal` or `upcoming_meal` filter.
- **Alternatives considered**: editing the migrations in place (breaks production, which has run them); a new `fixed_slug` column beside spatie's `slug` (two slug columns on one table).
