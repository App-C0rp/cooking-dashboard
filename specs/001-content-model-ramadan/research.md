# Research: Content model for the Ramadan app

## R1. Tags: package and dashboard input

- **Decision**: spatie/laravel-tags 4.12.1 (installed, no advisories) for the `tags` and `taggables` tables and the `HasTags` trait on `Recipe`. The dashboard uses filament/spatie-laravel-tags-plugin (`SpatieTagsInput`, `SpatieTagsColumn`), latest stable v5.12.7.
- **Rationale**: admins create tags such as شيف لينا while typing, with no deploy. The tag name is translatable (`{ar, en}`) like the rest of the content, and `findOrCreate` reuses an existing name instead of making a duplicate. The Filament plugin is maintained alongside Filament itself.
- **Version note**: the app runs filament/filament v5.12.6. The plugin requires the same Filament version, so installing it with `-W` moves Filament to v5.12.7, the latest patch release. That is wanted under the "latest stable" rule.
- **Alternatives considered**: keep the `Tag` enum (each new chef tag needs a deploy); a hand-written `tags` table (duplicates a well-maintained package).

## R2. Meals and dish types: two tables, not one with a type column

- **Decision**: two models in the Recipe module, `Meal` and `DishType`, each with `name` (translatable), an image and `sort_order`. Recipes link to meals through `meal_recipe` (many) and to one dish type through `recipes.dish_type_id`.
- **Rationale**: the user asked for simple names and two separate fields. Separate tables keep each relationship plain (`belongsToMany` vs `belongsTo`) with no type check in every query. They share the existing traits (`HasImage`, `HasSortOrder`, `HasTranslations`), so nothing is duplicated except two small models.
- **Alternatives considered**: `categories` with `type = meal|dish_type`, rejected because every query and form would need a type filter and the one-dish-type rule could not be enforced by a foreign key.

## R3. Featured requires a video

- **Decision**: a Rule class `Modules\Recipe\Rules\FeaturedNeedsVideo` (`DataAwareRule`) on the form's `is_featured` toggle. It reads the video source, the uploaded file and `video_path` from the form data, and fails when `is_featured` is true and neither source is filled.
- **Rationale**: the standards put validation that spans several inputs in a Rule class. The video lives in two places (media collection or `video_path`), and only the form sees both before saving.
- **Alternatives considered**: a model `saving` hook, which can't see an upload that has not reached the media table yet.

## R4. Deleting what recipes use

- **Decision**:
  - **Dish type**: deleting one in use is refused through a `deleting` listener, `KeepDishTypeUsedByRecipes`. This follows `KeepIngredientUsedByRecipes`, so the existing `App\Filament\Support\BlockedDeleteMessages` shows the "in use" notification. The foreign key is `restrict` as a backstop.
  - **Meal and tag**: deleting one is allowed. The `meal_recipe` foreign key cascades, and spatie's `taggables` rows go with the tag. Filament's delete confirmation modal gets a description naming how many recipes use it.
- **Rationale**: matches the spec (FR-003) and reuses the project's existing delete-guard pattern.

## R5. Unique names

- **Decision**: meals, dish types and tags refuse a second item with the same Arabic name. For meals and dish types this is the form's `unique` rule on `name->ar` (JSON path), ignoring the current record. For tags, spatie's `findOrCreate` already reuses an existing name; the tag edit page uses the same unique rule.
- **Rationale**: an admin can't end up with two "شوربة" tiles.

## R6. Migrations

- **Decision**: nothing is in production, so the existing migrations are edited in place and the old ones deleted. The local database is rebuilt with `migrate:fresh --seed`, after asking. The spatie tags migration is published into `database/migrations/` because it's a package table.
- **Alternatives considered**: drop migrations. They're only needed once there's deployed data.

## R7. The Catalog and Explore modules

- **Decision**: delete both modules. Meals, dish types and tags move into Recipe, because they exist only to organise recipes (user's choice, 2026-12-21). Explore loses everything: DailyIdea, Reel, their resources, API, listener, `BelongsToRecipe` and `PublishedRecipeSelect`. Remove both from `modules_statuses.json` and `MODULE_DEPENDENCIES`, then run `composer dump-autoload`.
- **Rationale**: one module for content means no cross-module dependency for something that is only used by recipes. The later app-API feature will create the modules it needs.
- **Alternatives considered**: renaming Catalog to Menu or Labels, which keeps a module boundary with only one user.
