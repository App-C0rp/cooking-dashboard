---
description: "Task list for the app content endpoints of the Ramadan app"
---

# Tasks: App content endpoints for the Ramadan app

**Input**: design documents in `specs/002-app-content-api/`
**Prerequisites**: [plan.md](./plan.md), [spec.md](./spec.md), [research.md](./research.md), [data-model.md](./data-model.md), [contracts/app-api.md](./contracts/app-api.md)

**Tests**: required by the constitution (principle V). Every story has Pest tests, written first.

**Paths** are relative to the repository root (`src/`). PHP commands run in Docker: `docker exec cooking-app …`. The Dockerfile (`../docker/develop/Dockerfile`) sits outside the git repository.

## Format: `[ID] [P?] [Story] Description`
- **[P]**: can run in parallel (different files, no dependency on an unfinished task)
- **[Story]**: US1–US6 from spec.md

---

## Phase 1: Setup

- [ ] T001 Add `calendar` to `docker-php-ext-install` in `../docker/develop/Dockerfile` and to `PHP_EXTENSIONS` in `.github/workflows/ci.yaml`; rebuild the `cooking-app` image, after asking, and check `php -m | grep calendar` (research R1)
- [ ] T002 Install `islamic-network/prayer-times` (1.0.29) and add `"ext-calendar": "*"` to `require` in `composer.json`; check `composer audit` (research R1)
- [ ] T003 Publish `config/tags.php` (`php artisan vendor:publish --tag=tags-config`) and set `tag_model` to `Modules\Recipe\Models\Tag` (research R4)

---

## Phase 2: Foundational (blocks every story)

**Slugs** (PR 1). Tag and meal slugs are what the app and the code use instead of ids.

- [ ] T004 [P] Create `Modules/Recipe/tests/Feature/Filament/SlugTest.php`, written first: a tag and a meal are refused without a slug, with a taken slug, or with `Lina`, `لينا`, `lina_1`; renaming a tag keeps its slug; a tag typed into the recipe form gets `lina` from the English name, `tag` from an Arabic-only name, and `lina-2` when `lina` is taken
- [ ] T005 Create `database/migrations/…_change_tags_slug_to_string.php`: `tags.slug` from `json` to a unique `string(100)`, keeping each row's old text (data-model.md: tags.slug; research R10). Never edit the published migration: production has run it
- [ ] T006 Create `Modules/Recipe/database/migrations/…_add_slug_to_meals_table.php`: a nullable unique `slug` `string(100)` after `name_ar` (data-model.md: meals.slug)
- [ ] T007 Create `Modules/Recipe/app/Models/Tag.php` extending `Spatie\Tags\Tag`: `$translatable = ['name']`, an empty `bootHasSlug()`, and a `creating` hook that fills an empty slug from the English, then the Arabic name, with the `tag` fallback and a numeric suffix when taken (data-model.md: tags.slug). Point `Spatie\Tags\Tag` imports in `TagResource`, `TagPolicy`, `RecipeServiceProvider`, the seeder and `Http/Resources/TagResource.php` at it, and register the policy for the new class
- [ ] T008 [P] Create `Modules/Recipe/app/Rules/Slug.php` (the slug pattern from data-model.md: tags.slug, with formal Arabic and English messages in `Modules/Recipe/lang/{ar,en}/validation.php`)
- [ ] T009 Add `slug` to `Meal`'s `$fillable` in `Modules/Recipe/app/Models/Meal.php` and to `MealFactory` (unique word); add a `slug` to the tag factory states used in tests
- [ ] T010 Add a required, unique slug `TextInput` with the `Slug` rule and help text to the tag form (`Modules/Recipe/app/Filament/Resources/Tags/Schemas/`) and to the meal form only (`Modules/Recipe/app/Filament/Schemas/NamedImageListForm.php` takes the field as an option, so dish types stay without one); show the slug as a column in both tables. Labels in formal Arabic and English in `Modules/Recipe/lang/{ar,en}/dashboard.php`; the meal help text says `iftar` and `suhoor` drive chef picks
- [ ] T011 [P] Add `slug` to `Modules/Recipe/app/Http/Resources/TagResource.php` and `MealResource.php`
- [ ] T012 Create the command `recipe:fill-slugs` in `Modules/Recipe/app/Console/FillSlugsCommand.php` with its test `Modules/Recipe/tests/Feature/FillSlugsCommandTest.php` (old JSON tag slugs become real slugs, meals without a slug get one, a second run changes nothing; research R10). Run `php artisan migrate` and the command locally; give the seeded meals the slugs `iftar` and `suhoor` in `Modules/Recipe/database/seeders/RecipeDatabaseSeeder.php`

**Ramadan module** (PR 2, with US1).

- [ ] T013 Create the module: `php artisan module:make Ramadan --api`, trim it to the skeleton in plan.md, make `RamadanServiceProvider` extend `App\Support\ModuleServiceProvider` with its tier note (tier 3: a calculation helper), add strict types, run `composer dump-autoload`, and list it in `modules_statuses.json`
- [ ] T014 Set `MODULE_DEPENDENCIES` to `['Recipe' => ['Ramadan'], 'Ramadan' => []]` in `tests/Arch/ModulesTest.php`
- [ ] T015 [P] Create `Modules/Ramadan/config/config.php` (data-model.md: Configuration) and add `RAMADAN_START_DATE` and `RAMADAN_DAYS` to `.env.example`
- [ ] T016 [P] Create `Modules/Ramadan/app/Enums/RamadanMeal.php` with `HasTranslatedLabel` and labels in `Modules/Ramadan/lang/{ar,en}/enums.php` (data-model.md: RamadanMeal)

**Checkpoint**: slugs work in the dashboard; the Ramadan module loads; the full suite passes.

---

## Phase 3: US1, the Ramadan card (P1) 🎯 MVP

**Goal**: `GET /v1/ramadan` answers the day, the upcoming meal and its time in Cairo.

### Tests (write first, see them fail)
- [ ] T017 [P] [US1] `Modules/Ramadan/tests/Unit/RamadanClockTest.php` with `travelTo` and a dataset: 15:00 → iftar at today's Maghrib; 21:00 → suhoor at tomorrow's Fajr; 01:00 → suhoor at today's Fajr, day of today's date; the exact Maghrib minute → suhoor; day 1, day 30, the day before and after Ramadan; no start date → not Ramadan; Fajr and Maghrib for 2027-02-10 within 2 minutes of the Egyptian authority's published times
- [ ] T018 [P] [US1] `Modules/Ramadan/tests/Feature/RamadanCardApiTest.php`: the response shape of contracts/app-api.md `GET /ramadan`, in and out of Ramadan, with `upcoming_meal_at` in UTC

### Implementation
- [ ] T019 [US1] Create `Modules/Ramadan/app/Support/RamadanClock.php` (research R2): the prayer times for a date, `upcomingMeal()`, `upcomingMealAt()`, `isRamadan()`, `day()`
- [ ] T020 [US1] Create `Modules/Ramadan/app/Http/Resources/RamadanCardResource.php` (data-model.md: Ramadan card) and the invokable `ShowRamadanCardController`, routed as `GET v1/ramadan` in `Modules/Ramadan/routes/api.php`

**Checkpoint**: Home's card can be built.

---

## Phase 4: US2, today's carousel (P1)

- [ ] T021 [P] [US2] `Modules/Recipe/tests/Feature/Api/CarouselApiTest.php`: today's active carousel in order; switched off, none, or tomorrow's only → `{data: []}`; a draft or deleted recipe left out; 00:30 Cairo (still yesterday in UTC) gets Cairo's date
- [ ] T022 [US2] Add an `activeOn(date)` scope to `Modules/Recipe/app/Models/Carousel.php`, create the invokable `ShowTodayCarouselController` (today in `config('app.local_timezone')`; published recipes as cards, in the items' order) and route `GET v1/carousel` (research R9)

---

## Phase 5: US3, chef picks follow the upcoming meal (P1)

### Tests
- [ ] T023 [P] [US3] Extend `Modules/Recipe/tests/Feature/Api/RecipeApiTest.php`: `tags=lina` by slug; two slugs match any, each recipe once; blank and repeated slugs ignored; unknown slug → empty; renamed tag still matches; `meal=iftar` by slug; `upcoming_meal=1` at 15:00 → iftar only, at 21:00 → suhoor only; no meal with the slug → empty; without `upcoming_meal` the time never changes the list; the old `tag` id filter is gone

### Implementation
- [ ] T024 [US3] Update `Modules/Recipe/app/ModelFilters/RecipeFilter.php` (research R5): replace `tag` with `tags` (slugs, any), make `meal` take a slug, add `upcomingMeal` reading `RamadanClock`; update its docblock

---

## Phase 6: US4, Explore tiles and reels (P1)

### Tests
- [ ] T025 [P] [US4] `Modules/Recipe/tests/Feature/Api/DishTypeApiTest.php`: every dish type in order with name and image, no meals
- [ ] T026 [P] [US4] Extend `RecipeApiTest.php`: reels with `featured=1&has_video=1&per_page=2` page 2, 2, 1 newest first; drafts and featured recipes without a video left out; a locked reel has `video.url` null and `video.duration` set. Update the existing locked-video expectations in `RecipeApiTest.php` and `RecipeVideoTest.php`

### Implementation
- [ ] T027 [US4] Create `Modules/Recipe/app/Http/Controllers/DishTypeController.php` (`index` only: ordered, with `image`) and route `GET v1/dish-types`
- [ ] T028 [US4] Change `video` in `RecipeResource.php` to be present whenever the recipe has a video, and give `VideoResource` a null `url` when locked (research R8)

---

## Phase 7: US5, search (P2)

The user chose the plain filter on 2026-12-24 (research R6); Scout comes with Meilisearch later.

- [ ] T029 [P] [US5] Extend `RecipeApiTest.php`: Arabic title, English title, an ingredient's text; drafts excluded; combined with `tags` and `meal`; one character or spaces ignored; no match → empty
- [ ] T030 [US5] Add `search` to `RecipeFilter.php`: trimmed, at least 2 characters, `%` and `_` escaped, bound `LIKE` through `whereAny(translatedSearchColumns(…))` on the title and, through `orWhereHas('ingredients')`, on the ingredient text

---

## Phase 8: US6, API documentation (P3)

- [ ] T031 [US6] Install `dedoc/scramble` `^0.13` (0.13.55), publish `config/scramble.php` with the `api/v1` path, and define the `viewApiDocs` gate in `app/Providers/AppServiceProvider.php` as `auth('admin')->check()` (research R7)
- [ ] T032 [US6] `tests/Feature/ApiDocsTest.php`: `/docs/api.json` lists `/v1/ramadan`, `/v1/carousel`, `/v1/dish-types` and `/v1/recipes` with the `tags`, `meal`, `upcoming_meal` and `search` parameters; outside local, a guest gets 403 and a signed-in admin gets 200. Add PHPDoc to `RecipeFilter` methods only where a parameter is missing

---

## Phase 9: Polish

- [ ] T033 Run `vendor/bin/pint --dirty --format agent`
- [ ] T034 Run the full suite, `php artisan test --compact`, and fix any failures
- [ ] T035 Walk through [quickstart.md](./quickstart.md) and report the results
- [ ] T036 Add the new decisions (slugs, the Ramadan module, `RamadanMeal`) to the schema doc as suggestions for the user to accept, and list any difference from the code
- [ ] T037 In each PR, list deploy steps: PR 1 `migrate`, then `recipe:fill-slugs`, then set the `iftar` and `suhoor` meal slugs in the dashboard; PR 2 the `calendar` extension on the server, `RAMADAN_START_DATE`, `config:cache`

---

## Dependencies

- **Setup → Foundational → stories.** Phase 2 changes the schema and adds the Ramadan module.
- **US1** needs T013–T016. **US3** needs the slugs (T004–T012) and `RamadanClock` (T019).
- **US2, US4, US5** need only Phase 2's slugs; they don't depend on each other.
- **US6** comes after the endpoints it documents.

## Running tasks in parallel

- **Phase 2:** T004, T008, T011; then T015 and T016.
- **US1:** T017 and T018. **US4:** T025 and T026.
- **US2, US4 and US5** can run side by side once Phase 2 is done.

## Implementation strategy

One PR per row, into `develop`, each at most 20 files:

| PR | Tasks | Delivers |
|---|---|---|
| 1. Slugs | T003–T012 | Admins type tag and meal slugs; existing data converted |
| 2. Ramadan card | T001, T002, T013–T020 | `GET /v1/ramadan` |
| 3. Recipe filters | T023, T024, T026, T028–T030 | Chef picks, reels, search |
| 4. Carousel and dish types | T021, T022, T025, T027 | Home carousel, Explore tiles |
| 5. API docs | T031, T032 | `/docs/api` |

**Total:** 37 tasks. Setup 3, foundational 13, US1 4, US2 2, US3 2, US4 4, US5 2, US6 2, polish 5.
