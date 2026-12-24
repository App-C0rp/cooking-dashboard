# Quickstart: check the app endpoints

Run from `src/` in Docker (`docker exec cooking-app …`). Endpoints are on `APP_URL` (`http://localhost:8100`).

## Setup

1. `php -m | grep calendar` prints `calendar` (after the Dockerfile change and a rebuild).
2. `.env`: `RAMADAN_START_DATE=2027-02-08`.
3. In the dashboard: meals with slugs `iftar` and `suhoor`; a tag "لينا" with slug `lina`; recipes tagged `lina` for each meal; two featured recipes with a video, one paid; an active carousel for today.

## Checks

| # | Call | Expect |
|---|---|---|
| 1 | `GET /api/v1/ramadan` | `upcoming_meal` matches the time of day in Cairo; `upcoming_meal_at` is today's Maghrib or the next Fajr; `is_ramadan` false today (December) |
| 2 | Same, with the clock set to 2027-02-10 15:00 Cairo (a test, `travelTo`) | `day: 3`, `iftar`, Maghrib within 2 minutes of the Egyptian authority's time |
| 3 | `GET /api/v1/carousel` | Today's carousel recipes in order; switch it off in the dashboard → `{"data": []}` |
| 4 | `GET /api/v1/recipes?tags=lina&upcoming_meal=1` | Only `lina` recipes for the upcoming meal |
| 5 | Rename the tag "لينا" in the dashboard, repeat 4 | Same recipes |
| 6 | `GET /api/v1/recipes?featured=1&has_video=1&per_page=2` | Two reels, `meta` shows more pages; the paid one has `video.url: null` and a `video.duration` |
| 7 | `GET /api/v1/dish-types` | Dish types in the admin's order, no meals |
| 8 | `GET /api/v1/recipes?search=عدس` | Recipes with عدس in the title or an ingredient |
| 9 | `/docs/api` locally | Every endpoint above, with its parameters |
| 10 | `php artisan test --compact` | All pass |
