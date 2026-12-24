# Quickstart: validate the content model feature

PHP runs in Docker. Prefix each command with `docker exec cooking-app`.

## Setup
1. `composer require filament/spatie-laravel-tags-plugin:^5.12.7 -W`, which also moves Filament to v5.12.7.
2. `php artisan migrate:fresh --seed`. This rebuilds the **local** database only; ask before running it.
3. Sign in at `http://localhost:8100/admin` as the super admin.

## Automated checks
- `php artisan test --compact` passes, including `tests/Arch/ModulesTest.php` without Explore.
- `vendor/bin/pint --dirty --format agent` leaves nothing to fix.

## Manual checks in the dashboard
1. **The menu** shows Recipes, Meals, Dish types and Tags, and no Cuisines, Ingredients, Categories, Reels or Daily ideas.
2. **Meals:** add فطار and سحور with pictures and drag to reorder; the order is kept. A second "فطار" is refused.
3. **Dish types:** add شوربة, سلطة, طبق رئيسي, حلو and مشروب. Delete one used by a recipe and see the "in use" notification.
4. **A new recipe:**
   - pick dish type شوربة and meals فطار + سحور;
   - type the new tag "شيف لينا";
   - enter ingredients per person and a cost per person;
   - save without a video with featured on, and see it refused;
   - add a video and save, and it works.
5. **Tags:** rename "شيف لينا", and see the recipe show the new name.

## API checks
- `GET /api/v1/recipes?meal=<id>&dish_type=<id>` returns the recipe, with `dish_type`, `meals`, `tags`, `cost_per_person` and `is_featured`.
- `GET /api/v1/reels`, `/categories`, `/cuisines` and `/daily-ideas` return 404.
