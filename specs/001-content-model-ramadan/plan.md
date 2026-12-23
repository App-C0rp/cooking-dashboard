# Implementation Plan: Content model for the Ramadan app

**Branch**: `feature/content-model-ramadan` | **Date**: 2026-12-21 | **Spec**: [spec.md](./spec.md)

## Summary

This feature changes the content model and the dashboard to fit the Ramadan screens.

- **Recipes** get one dish type, one or more meals and admin-managed tags. Cost and ingredient quantities are now per person. A `is_featured` switch is added, which only works when the recipe has a video.
- **Meals and dish types** become two new lists in the Recipe module, each with a name, picture and order.
- **Tags** use spatie/laravel-tags, with Filament's tags input.
- **Removed:** the whole Catalog module (cuisines, the ingredient master list, categories) and the whole Explore module (reels, daily ideas).
- **The two existing recipe endpoints** keep working and return the new fields.

## Technical Context

| | |
|---|---|
| **Language/Version** | PHP 8.5 |
| **Primary Dependencies** | Laravel 13, Filament 5 (v5.12.7), nwidart/laravel-modules, spatie medialibrary, translatable and eloquent-sortable, **spatie/laravel-tags 4.12.1** (installed), **filament/spatie-laravel-tags-plugin v5.12.7** (installed) |
| **Storage** | MySQL (Docker `cooking-database`); media on `MEDIA_DISK` |
| **Testing** | Pest 5, with architecture tests in `tests/Arch/ModulesTest.php` |
| **Target Platform** | Linux server (Docker: `cooking-app`, `cooking-server`, `cooking-queue`) |
| **Project Type** | Web service: JSON API plus the Filament admin panel |
| **Performance Goals** | Recipe list without N+1 queries: `dishType`, `meals` and `tags` are eager-loaded |
| **Constraints** | Arabic-first, right-to-left dashboard in formal Arabic; nothing in production yet |
| **Scale/Scope** | A few hundred recipes, about 10 meals, about 10 dish types, about 20 tags |

## Constitution Check

| Principle | Status |
|---|---|
| I. Modular monolith | **Pass.** Meal, DishType and the tag pages live in Recipe, next to the recipes they organise. Catalog and Explore are deleted and removed from `MODULE_DEPENDENCIES`, so Recipe depends on no module. |
| II. Lightest tier | **Pass.** Recipe stays tier 2 with no new services: the forms save directly, and the "in use" guard is a listener, as today. Meals, dish types and tags are plain lists inside it. |
| III. One home | **Pass.** Reuses `HasImage`, `HasSortOrder`, `HasVideo` + `VideoFieldset`, `RequiredTranslatableTextInput`, `BlockedDeleteMessages` and the `KeepIngredientUsedByRecipes` pattern, renamed for dish types. |
| IV. One API contract | **Pass.** `ApiResponse` plus one Resource per model (`MealResource`, `DishTypeResource`, `TagResource`). Removed endpoints and changed fields are listed in [contracts/recipes-api.md](./contracts/recipes-api.md). |
| V. Tested | **Pass.** Pest tests for every story, the existing tests updated, and the architecture tests kept green. |
| VI. Safe data | **Pass.** Migrations are edited in place because nothing is deployed; `migrate:fresh` runs only on the local database, after asking. |
| VII. Latest stable, packages first | **Pass.** spatie/laravel-tags plus its Filament plugin, at the latest stable versions; Filament moves to its latest patch release. |

No violations, so Complexity Tracking is empty. Re-checked after the design: still all passing.

## Project Structure

### Documentation
```text
specs/001-content-model-ramadan/
├── spec.md  plan.md  research.md  data-model.md  quickstart.md
├── contracts/recipes-api.md
└── checklists/requirements.md
```

### Source code (changed areas)
```text
Modules/Recipe/
  app/Models/{Meal,DishType}.php                      # new
  app/Models/{Recipe,RecipeIngredient}.php            # new relations, HasTags, fields
  app/Filament/Resources/{Meals,DishTypes,Tags}/      # new
  app/Filament/Schemas/NamedImageList{Form,Table}.php # new, shared by Meals and DishTypes
  app/Filament/Resources/Recipes/{Schemas,Tables}/…   # new fields and filters
  app/Http/Resources/{Meal,DishType,Tag}Resource.php  # new
  app/Http/Resources/{Recipe,RecipeIngredient}Resource.php, ModelFilters/RecipeFilter.php
  app/Policies/{Meal,DishType,Tag}Policy.php          # shield:generate per resource
  app/Rules/FeaturedNeedsVideo.php                    # new
  app/Listeners/KeepDishTypeUsedByRecipes.php         # replaces KeepIngredientUsedByRecipes
  app/Enums/Tag.php                                   # deleted
  database/migrations/…{meals,dish_types,recipes,meal_recipe,recipe_ingredients}…
  database/factories/{Meal,DishType,Recipe}Factory.php, lang/*, tests/Feature/…
Modules/Catalog/                                      # deleted
Modules/Explore/                                      # deleted
database/migrations/…create_tag_tables.php            # published from spatie/laravel-tags
modules_statuses.json, tests/Arch/ModulesTest.php, tests/Feature/Filament/RolesTest.php
```

**Structure Decision**: an existing modular monolith, now with one content module. Recipe owns recipes and the lists that organise them (meals, dish types, tags). No new module is created; Catalog and Explore are removed.

## Implementation order

1. Install the Filament tags plugin, then publish and adjust the tags migration.
2. **Recipe, lists:** add Meal and DishType (model, migration, factory, form, table, policy, lang) and the Tag pages.
3. **Recipe, recipes:**
   - change the migrations, models and factory;
   - update the form: dish type, meals, tags, per-person labels, and `is_featured` with `FeaturedNeedsVideo`;
   - update the table: columns and filters;
   - update the API resources and the filter;
   - add the dish-type delete guard.
4. **Catalog and Explore:** delete both modules, update `modules_statuses.json` and `MODULE_DEPENDENCIES`, then run `composer dump-autoload`.
5. Run `shield:generate` for the three new resources only.
6. Update the tests: remove the old ones, add new ones per story, and fix `RolesTest`.
7. Run `migrate:fresh --seed` on the local database (after asking), the full test suite and Pint.
8. **Schema doc:** the meals and dish types suggestion is already laid; the user accepts it.

## Complexity Tracking

None.
