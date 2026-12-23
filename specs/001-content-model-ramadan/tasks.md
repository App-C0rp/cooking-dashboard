---
description: "Task list for the content model of the Ramadan app"
---

# Tasks: Content model for the Ramadan app

**Input**: design documents in `specs/001-content-model-ramadan/`
**Prerequisites**: [plan.md](./plan.md), [spec.md](./spec.md), [research.md](./research.md), [data-model.md](./data-model.md), [contracts/recipes-api.md](./contracts/recipes-api.md)

**Tests**: required by the constitution (principle V). Every story has Pest tests.

**Paths** are relative to the repository root (`src/`). PHP commands run in Docker: `docker exec cooking-app …`.

## Format: `[ID] [P?] [Story] Description`
- **[P]**: can run in parallel (different files, no dependency on an unfinished task)
- **[Story]**: US1–US4 from spec.md

---

## Phase 1: Setup

- [x] T001 Install spatie/laravel-tags 4.12.1 and filament/spatie-laravel-tags-plugin v5.12.7 (Filament → v5.12.7) in `composer.json`
- [x] T002 Publish the spatie tags migration into `database/migrations/` (`php artisan vendor:publish --provider="Spatie\Tags\TagsServiceProvider" --tag="tags-migrations"`) and add `declare(strict_types=1);`

---

## Phase 2: Foundational (blocks every story)

**Purpose**: remove the old content and build the new schema and models that every story uses.

- [x] T003 Delete the `Modules/Explore` folder (daily ideas, reels, `BelongsToRecipe`, `PublishedRecipeSelect`, `KeepRecipeUsedByDailyIdeas`, its tests)
- [x] T004 Delete the `Modules/Catalog` folder (Cuisine, Category, Ingredient: models, migrations, factories, policies, resources, API, lang, tests)
- [x] T005 Remove Catalog and Explore from `modules_statuses.json`, set `MODULE_DEPENDENCIES` to `['Recipe' => []]` in `tests/Arch/ModulesTest.php`, then run `composer dump-autoload`
- [x] T006 [P] Create the meals migration in `Modules/Recipe/database/migrations/2026_12_16_090001_create_meals_table.php` (data-model.md: meals.id, meals.name, meals.sort_order, meals.created_at)
- [x] T007 [P] Create the dish_types migration in `Modules/Recipe/database/migrations/2026_12_16_090002_create_dish_types_table.php` (data-model.md: dish_types, same columns as meals)
- [x] T008 Edit `Modules/Recipe/database/migrations/2026_12_16_100001_create_recipes_table.php`:
  - add `dish_type_id`, a restrict FK (data-model.md: recipes.dish_type_id);
  - add `is_featured`, boolean, default false, indexed (data-model.md: recipes.is_featured);
  - rename `cost` to `cost_per_person` (data-model.md: recipes.cost_per_person);
  - drop `cuisine_id`, `servings` and `tags`.
- [x] T009 Replace `Modules/Recipe/database/migrations/2026_12_16_100002_create_category_recipe_table.php` with `…_create_meal_recipe_table.php`: primary key (meal_id, recipe_id), both FKs cascade, index on recipe_id (data-model.md: meal_recipe.meal_id, meal_recipe.recipe_id)
- [x] T010 Edit `Modules/Recipe/database/migrations/2026_12_16_100003_create_recipe_ingredients_table.php` to drop `ingredient_id` (data-model.md: recipe_ingredients)
- [x] T011 [P] Create `Modules/Recipe/app/Models/Meal.php` with `HasImage`, `HasSortOrder`, `HasTranslations` and `meals.name` translatable, plus `recipes(): BelongsToMany`, and `Modules/Recipe/database/factories/MealFactory.php` (data-model.md: meals.name, meals.image)
- [x] T012 [P] Create `Modules/Recipe/app/Models/DishType.php` like Meal, with `recipes(): HasMany`, and `Modules/Recipe/database/factories/DishTypeFactory.php` (data-model.md: dish_types.name, dish_types.image)
- [x] T013 Update `Modules/Recipe/app/Models/Recipe.php`:
  - add the `HasTags` trait, `dishType(): BelongsTo` and `meals(): BelongsToMany`;
  - update the fillable fields, casts and `CARD_COLUMNS` (data-model.md: recipes.dish_type_id, recipes.is_featured, recipes.cost_per_person);
  - remove `cuisine()`, `categories()` and the `Tag` cast;
  - `forCard()` loads `dishType`, `meals` and `tags`.
- [x] T014 [P] Update `Modules/Recipe/app/Models/RecipeIngredient.php`: remove `ingredient_id` and `ingredient()`, and change the docblock to say quantity is for one person (data-model.md: recipe_ingredients.quantity)
- [x] T015 Delete `Modules/Recipe/app/Enums/Tag.php` and its keys in `Modules/Recipe/lang/{ar,en}/enums.php`, delete `Modules/Recipe/app/Listeners/KeepIngredientUsedByRecipes.php` and `Modules/Recipe/tests/Feature/Filament/DeleteUsedIngredientTest.php`
- [x] T016 Update `Modules/Recipe/app/Providers/RecipeServiceProvider.php`:
  - add the `meal` and `dish_type` morph aliases;
  - remove the Ingredient listener;
  - update the PHPDoc: tier 2, owns the recipes, meals, dish types and tags, depends on no module.
- [x] T017 Update `Modules/Recipe/database/factories/RecipeFactory.php` (`dish_type_id` from `DishType::factory()`, `cost_per_person`, a `featured()` state) and `RecipeIngredientFactory.php` (no `ingredient_id`)
- [x] T018 Run `php artisan migrate:fresh --seed` on the **local** database, after asking the user

**Checkpoint**: the app boots and migrations run. The Recipe tests are expected to fail until US2 and US4.

---

## Phase 3: US1, manage meals and dish types (P1) 🎯 MVP

**Goal**: admins create, rename, reorder and delete meals and dish types.
**Independent test**: do this in the dashboard and see the order kept; deleting a dish type in use is refused.

### Tests (write first, see them fail)
- [x] T019 [P] [US1] `Modules/Recipe/tests/Feature/Filament/MealResourceTest.php`:
  - create with an image;
  - a duplicate Arabic name is refused;
  - reorder;
  - deleting a used meal detaches it from its recipes, and the modal names the count.
- [x] T020 [P] [US1] `Modules/Recipe/tests/Feature/Filament/DishTypeResourceTest.php`:
  - create;
  - a duplicate is refused;
  - reorder;
  - deleting one in use is refused with `dashboard.delete_blocked.title`;
  - deleting an unused one works;
  - a bulk delete removes only the unused ones.

### Implementation
- [x] T021 [US1] Create the shared list form and table, used by both resources (the second use is the trigger, standards §5), in `Modules/Recipe/app/Filament/Schemas/NamedImageListForm.php` and `NamedImageListTable.php`:
  - form: `RequiredTranslatableTextInput` name with a unique `name->ar` rule, and a required image;
  - table: image and name columns, `reorderable(SORT_COLUMN)`, edit and delete actions.
- [x] T022 [P] [US1] Create `Modules/Recipe/app/Filament/Resources/Meals/` (`MealResource`, `Pages/{List,Create,Edit}Meals`) on the shared form and table, with a delete description that shows the recipe count (data-model.md: meals.name, meals.sort_order)
- [x] T023 [P] [US1] Create `Modules/Recipe/app/Filament/Resources/DishTypes/` the same way (data-model.md: dish_types.name, dish_types.sort_order)
- [x] T024 [US1] Create `Modules/Recipe/app/Listeners/KeepDishTypeUsedByRecipes.php` (returns false when a recipe uses the dish type) and register `DishType::deleting` in `RecipeServiceProvider` (data-model.md: recipes.dish_type_id restrict)
- [x] T025 [P] [US1] Add the meal and dish-type labels and navigation group in formal Arabic and English to `Modules/Recipe/lang/{ar,en}/dashboard.php`
- [x] T026 [US1] Run `php artisan shield:generate --resource=MealResource --panel=admin --option=policies_and_permissions` and the same for `DishTypeResource`. Check that the policies land in `Modules/Recipe/app/Policies/`.
- [x] T027 [US1] Update `tests/Feature/Filament/RolesTest.php` to use `ListMeals` and `ViewAny:Meal` instead of Cuisine, and add a test that the dashboard menu lists Recipes, Meals, Dish types and Tags and none of Cuisines, Ingredients, Categories, Reels or Daily ideas (spec US4 scenario 1)

**Checkpoint**: the US1 tests pass.

---

## Phase 4: US2, enter a recipe for the Ramadan app (P1)

**Goal**: the recipe form has a dish type, meals, tags, per-person amounts, a video and featured.
**Independent test**: create a recipe with every field, reopen it, and every value is kept.

### Tests
- [x] T028 [P] [US2] Update `Modules/Recipe/tests/Feature/Filament/RecipeResourceTest.php`:
  - dish type and at least one meal are required;
  - tags: a new name is created and an existing one is reused;
  - a quantity of 0 or less is refused, and an empty one is allowed;
  - a cost of 0 is allowed and a negative one is refused;
  - the table filters by dish type, meal, tag, featured and has video.
- [x] T029 [P] [US2] Create `Modules/Recipe/tests/Feature/Filament/FeaturedNeedsVideoTest.php`:
  - featured with no video is refused;
  - featured with an uploaded video passes;
  - featured with a linked `video_path` passes;
  - removing the video while featured is refused.

### Implementation
- [x] T030 [US2] Create `Modules/Recipe/app/Rules/FeaturedNeedsVideo.php` (`DataAwareRule`; reads `video_source`, `video` and `video_path`) (data-model.md: recipes.is_featured)
- [x] T031 [US2] Update `Modules/Recipe/app/Filament/Resources/Recipes/Schemas/RecipeForm.php`:
  - replace `cuisine_id`, `categories`, `servings`, `cost` and the tags `CheckboxList` with: required `dish_type_id` select, required multiple `meals` select, `SpatieTagsInput::make('tags')`, and `cost_per_person` with ≥ 0 and the "per person" label;
  - ingredient `quantity`: greater than 0, "per person" label; remove the `ingredient_id` select;
  - add the `is_featured` toggle with `FeaturedNeedsVideo` in the publishing section.

  (data-model.md: recipes.dish_type_id, recipes.cost_per_person, recipes.is_featured, recipe_ingredients.quantity)
- [x] T032 [US2] Update `Modules/Recipe/app/Filament/Resources/Recipes/Tables/RecipesTable.php`:
  - columns: `dishType.name`, meals, `SpatieTagsColumn` and an `is_featured` icon;
  - filters: dish type, meals, tags, `is_featured`, and has video (`withVideo()`);
  - eager-load `dishType`, `meals` and `tags`.
- [x] T033 [P] [US2] Update the recipe labels in `Modules/Recipe/lang/{ar,en}/dashboard.php`: dish type, meals, tags, cost per person, quantity per person, featured and its help text; remove the cuisine, categories, servings and ingredient keys

**Checkpoint**: the US1 and US2 tests pass.

---

## Phase 5: US3, manage tags (P2)

**Goal**: a Tags page to rename and delete tags.
**Independent test**: renaming a tag shows the new name on its recipes.

- [x] T034 [P] [US3] Create `Modules/Recipe/tests/Feature/Filament/TagResourceTest.php`:
  - a rename shows on the recipe;
  - a duplicate Arabic name is refused;
  - deleting a tag detaches it from its recipes, and the modal names the count.
- [x] T035 [US3] Create `Modules/Recipe/app/Filament/Resources/Tags/` (`TagResource` for `Spatie\Tags\Tag`):
  - form: name only, with `RequiredTranslatableTextInput` and a unique Arabic name (data-model.md: tags.name);
  - table: name and recipe count, no reorder;
  - delete description with the recipe count.
- [x] T036 [US3] Run `shield:generate` for `TagResource`. If the policy lands in `app/Policies`, move it to `Modules/Recipe/app/Policies/TagPolicy.php`. Register it for `Spatie\Tags\Tag` with `Gate::policy` in `RecipeServiceProvider`, because the model belongs to the package.
- [x] T037 [P] [US3] Add the tag labels to `Modules/Recipe/lang/{ar,en}/dashboard.php`

**Checkpoint**: the US3 tests pass.

---

## Phase 6: US4, old content gone and recipe API updated (P2)

**Goal**: the removed endpoints return 404; the recipe endpoints return the new fields ([contracts/recipes-api.md](./contracts/recipes-api.md)).
**Independent test**: call the endpoints listed in the contract.

- [x] T038 [P] [US4] Update `Modules/Recipe/tests/Feature/Api/RecipeApiTest.php`:
  - the new fields are returned and the removed ones are absent;
  - the filters `meal`, `dish_type`, `tag` and `featured` work, and an unknown value returns an empty list;
  - the removed endpoints return 404;
  - the list makes no N+1 queries.
- [x] T039 [P] [US4] Update `Modules/Recipe/tests/Feature/RecipeModelTest.php` and `RecipeVideoTest.php` for the new relations and fields
- [x] T040 [P] [US4] Create `Modules/Recipe/app/Http/Resources/{Meal,DishType,Tag}Resource.php` (id, name, translations, image via `MediaResource` with `whenLoaded`; Tag has no image)
- [x] T041 [US4] Update `Modules/Recipe/app/Http/Resources/RecipeResource.php`:
  - add `cost_per_person`, `is_featured`, and `dish_type`, `meals` and `tags` through `whenLoaded`;
  - remove `servings`, `cost`, `cuisine` and `categories`.

  Also update `RecipeIngredientResource.php` to drop `ingredient`. (data-model.md: recipes.cost_per_person, recipes.is_featured)
- [x] T042 [US4] Update `Modules/Recipe/app/ModelFilters/RecipeFilter.php`: replace `category`, `cuisine` and the enum `tag` with `meal`, `dish_type`, `tag` (by id) and `featured`, and update its docblock
- [x] T043 [US4] Update `Modules/Recipe/app/Http/Controllers/RecipeController.php` (`show` loads `dishType.image`, `meals.image`, `tags` and `ingredients`) and its docblock

**Checkpoint**: all stories pass.

---

## Phase 7: Polish

- [x] T044 Run `vendor/bin/pint --dirty --format agent`
- [x] T045 Run the full suite, `php artisan test --compact`, and fix any failures
- [x] T046 Walk through [quickstart.md](./quickstart.md) in the dashboard and the API, and report the results
- [x] T047 Check that the schema doc's meals and dish types suggestion was accepted and matches the code; list any difference

---

## Dependencies

- **Setup → Foundational → stories.** Phase 2 blocks everything because it changes the schema.
- **US1** comes first: recipes need dish types and meals.
- **US2** needs only the models and factories from Phase 2; it can run alongside US1.
- **US3** is independent after Phase 2.
- **US4** is independent after Phase 2.
- **Polish** comes last.

## Running tasks in parallel

- **Phase 2:** T006 and T007, T011 and T012, and T014 have no dependency on each other.
- **US1:** T019 and T020 (tests), then T022 and T023 (resources), and T025.
- **US2:** T028 and T029, then T033 alongside the form and table work.
- **US4:** T038, T039 and T040.

## Implementation strategy

1. **MVP:** Phase 1, Phase 2, then US1. Admins can build the meal and dish-type lists.
2. **US2:** recipes can be entered. This is the core value.
3. **US3 and US4,** in either order.
4. **Polish,** then a pull request into `develop`.

**Total:** 47 tasks (T001 done). Per story: US1 9, US2 6, US3 4, US4 6. Setup and foundational: 18. Polish: 4.

---

## Phase 8: Convergence

- [x] T048 Enforce the unique Arabic name in the database as well as the form: add a stored generated column for `name->ar` with a unique index to `meals` and `dish_types` (edit their migrations in place; nothing is deployed) and to `tags` (the published tag migration), and add a test that a duplicate insert outside the form is refused, per data-model.md meals.name / dish_types.name / tags.name and project-standards §10 (partial)
- [x] T049 Count trashed recipes too in the delete confirmation of meals and tags (`DeleteAndDetachFromRecipesAction`), because their links are removed as well and a restored recipe would come back without them, per FR-003 / US1 AC4 / US3 AC2 (partial)

---

## Phase 9: Carousels (FR-013, added 2026-12-23)

- [x] T050 [P] Create `Modules/Recipe/tests/Feature/Filament/CarouselResourceTest.php`: create with ordered video recipes; a recipe without a video, a duplicate date, a duplicate recipe and an empty list are refused; switch off from the list; filter by active; delete removes the list but not the recipes
- [x] T051 Create the `carousels` and `carousel_recipes` migrations, the `Carousel` and `CarouselRecipe` models and `CarouselFactory` (data-model.md: carousels.date, carousels.is_active, carousel_recipes.sort_order)
- [x] T052 Create `Modules/Recipe/app/Filament/Resources/Carousels/` (date, active toggle, a reorderable repeater of video recipes) with formal Arabic and English labels
- [x] T053 Run `shield:generate` for `CarouselResource` and add it to the page list in `tests/Feature/Filament/RolesTest.php`
