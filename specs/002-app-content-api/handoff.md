# Handoff: app content endpoints (spec 002)

Written 2026-12-24 so that a session on another machine (for example Claude Code on the web) can continue without the original conversation. Read this first, then [spec.md](./spec.md), [plan.md](./plan.md), [research.md](./research.md) and [tasks.md](./tasks.md).

## Where things stand

| PR | Tasks | State |
|---|---|---|
| 1. Slugs for tags and meals | T003–T012 | **Merged** (#17 into `develop`, #18 into `main`) |
| 2. Ramadan card | T001, T002, T013–T020 | **Paused by the user, work in progress** on branch `feature/ramadan-card` |
| 3. Recipe filters (tags, meal slug, upcoming meal, search, video length) | T023, T024, T026, T028–T030 | Not started |
| 4. Carousel and dish types endpoints | T021, T022, T025, T027 | Not started |
| 5. API docs (Scramble) | T031, T032 | Not started |

### PR 2: what is on the branch

- `calendar` added to CI's `PHP_EXTENSIONS` (`.github/workflows/ci.yaml`). The local Docker image (`../docker/develop/Dockerfile`, outside this repo) has it too.
- `composer.json`: `ext-calendar` and `islamic-network/prayer-times` ^1.0.29.
- New module `Modules/Ramadan` (tier 3, depends on nothing): config (`ramadan.start_date`, `ramadan.days`, Cairo coordinates; time zone is `app.local_timezone`), `RamadanMeal` enum (`iftar`, `suhoor`) with labels, `Support/RamadanClock`, `ShowRamadanCardController` + `RamadanCardResource`, route `GET /api/v1/ramadan`. `Ramadan` added to `MODULE_DEPENDENCIES` in `tests/Arch/ModulesTest.php`.
- `.env.example`: `RAMADAN_START_DATE=2027-02-08`, `RAMADAN_DAYS=30`.
- Tests: `Modules/Ramadan/tests/Unit/RamadanClockTest.php`, `Modules/Ramadan/tests/Feature/RamadanCardApiTest.php`. **19 of 20 pass.**

### The failing test, and what to do next on PR 2

`RamadanCardApiTest` › "returns the day, the upcoming meal and its time in UTC" expects `upcoming_meal.label` = `الإفطار` but gets `Iftar`. The request sends no `Accept-Language` header; `App\Http\Middleware\SetLocale` sets the API locale with `$request->getPreferredLanguage(supportedLocales())`, which picked English here. Decide whether the test should send `Accept-Language: ar` (check how `Modules/Recipe/tests/Feature/Api/RecipeApiTest.php` handles labels) or whether the API's default language is wrong; don't change the middleware without asking the user, because it affects every endpoint.

Then: run the full suite and Pint, mark T001, T002, T013–T020 done in tasks.md, open the PR into `develop` with deploy notes (the server needs PHP's `calendar` extension, usually already on with `php8.5-common`; set `RAMADAN_START_DATE`; run `config:cache`).

## Decisions made in chat (not all are in the other files)

- **No users yet.** Every app endpoint is public. Don't build users, subscriptions, saved recipes or provider integrations until the user brings them back.
- **Endpoints**: `/v1/carousel` (not `/v1/home`); chef picks and Explore both use `/v1/recipes`. Chef picks = `?tags=<slug>&upcoming_meal=1`. The app asks for the upcoming meal explicitly, so search and other lists never change with the time of day.
- **Slugs** (done in PR 1): admins type a fixed slug for tags and meals; renaming never changes it. `RamadanMeal` values are meal slugs (`iftar`, `suhoor`), the user's design. Dish types have no slug.
- **Explore tiles are dish types only**, not meals. Home's "اكتشف وصفات الشيف" row is a preview of Explore (the first reels).
- **Ramadan card**: only the day and the countdown to iftar (Maghrib) or suhoor (next Fajr) in Cairo, no five prayer times. Prayer times are calculated locally with `islamic-network/prayer-times`, Egyptian method; they match the Egyptian General Authority for Survey's published Cairo times for Ramadan 2027 to within a minute (days 1, 10, 29, as published by Masrawy on 2026-12-08).
- **The table planner is skipped completely** for now.
- **Search** is a plain `search` filter in `RecipeFilter` (title + ingredients, Arabic and English, `LIKE`), not Scout. Scout's database driver can't search ingredients in another table. **Remind the user about moving to Scout + Meilisearch whenever they say search is slow or ask for a change to the search API.**
- **Migrations are not deployed** on any server yet: change existing migration files in place, don't add change migrations. Ask before assuming a deploy.
- **Scramble** for API docs: open locally; elsewhere only to a signed-in dashboard admin (gate `viewApiDocs` on the `admin` guard).

## How the user works (from their global settings, which live on their PC)

- Before following a plan or spec, say so if you know a better option, with the reason, and let the user choose.
- Always use the latest stable versions of tools and packages; check instead of relying on memory, and flag anything behind. Prefer a well-maintained package over hand-written code.
- Start every task on a new branch from the latest `develop`, named `feature/<short-kebab-name>`. Never work directly on `develop` or `main`.
- Dashboard texts are formal Modern Standard Arabic, never Egyptian dialect.
- Follow `AGENTS.md`, `.claude/rules/project-standards.md` and `.claude/rules/laravel-boost.md`.

## Other open points

- `composer audit` reports two advisories that were already on `develop`: `league/commonmark` (medium, via Laravel) and `openspout/openspout` (high, via Filament). Both have newer releases. Suggested as a small separate PR; the user hasn't decided.

## Running without Docker

Tests use SQLite in memory (`phpunit.xml`), so a machine with PHP 8.5 and the extensions in CI's `PHP_EXTENSIONS` (including `calendar`) can run them: `composer install`, then `php artisan test --compact`. The local MySQL database and Docker containers are only on the user's PC.
