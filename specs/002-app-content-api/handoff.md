# Handoff: app content endpoints (spec 002)

Written 2026-12-24 so that a session on another machine (for example Claude Code on the web) can continue without the original conversation. Read this first, then [spec.md](./spec.md), [plan.md](./plan.md), [research.md](./research.md) and [tasks.md](./tasks.md).

## Where things stand

| PR | Tasks | State |
|---|---|---|
| 1. Slugs for tags and meals | T003–T012 | **Merged** (#17 into `develop`, #18 into `main`) |
| 2. Ramadan card | T001, T002, T013–T020 | **Merged** (#19 into `develop`) |
| 3. Recipe filters (tags, meal slug, upcoming meal, search, video length) | T023, T024, T026, T028–T030 | **Merged** (#20 into `develop`) |
| 4. Carousel and dish types endpoints | T021, T022, T025, T027 | **Merged** (#21 into `develop`) |
| 5. API docs (Scramble) | T031, T032 | **Done**, PR into `develop` from `feature/api-docs-scramble` |

### PR 2: what is on the branch

- `calendar` added to CI's `PHP_EXTENSIONS` (`.github/workflows/ci.yaml`). The local Docker image (`../docker/develop/Dockerfile`, outside this repo) has it too.
- `composer.json`: `ext-calendar` and `islamic-network/prayer-times` ^1.0.29.
- New module `Modules/Ramadan` (tier 3, depends on nothing): config (`ramadan.start_date`, `ramadan.days`, Cairo coordinates; time zone is `app.local_timezone`), `RamadanMeal` enum (`iftar`, `suhoor`) with labels, `Support/RamadanClock`, `ShowRamadanCardController` + `RamadanCardResource`, route `GET /api/v1/ramadan`. `Ramadan` added to `MODULE_DEPENDENCIES` in `tests/Arch/ModulesTest.php`.
- `.env.example`: `RAMADAN_START_DATE=2027-02-08`, `RAMADAN_DAYS=30`.
- Tests: `Modules/Ramadan/tests/Unit/RamadanClockTest.php`, `Modules/Ramadan/tests/Feature/RamadanCardApiTest.php`. All 20 pass; the full suite passes (232 tests).

### Notes for later PRs

- The Laravel test client sends `Accept-Language: en-us,en;q=0.5` by default, so API tests that check Arabic labels must send `Accept-Language: ar`.
- `Recipe` depends on `Ramadan` only through `RamadanMeal::upcoming()` (the user's choice; standards §4.3 forbid using another module's `Support/`).
- Search lowercases both sides, because MySQL compares JSON text case-sensitively (research R6).

## Decisions made in chat (not all are in the other files)

- **Users and favourites are built** (2026-12-30, `Modules/User` and `favorite_recipes` in `Modules/Recipe`): guests and registered users (name, phone, one-time code). Content endpoints stay public. No SMS provider is chosen yet (`SmsChannel` logs the code and fails in production). Don't build subscriptions or provider integrations until the user brings them back.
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
