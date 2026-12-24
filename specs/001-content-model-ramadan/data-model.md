# Data model: Content model for the Ramadan app

The source of truth is the schema doc "Orange Foodies database schema". This file lists what this feature builds and what it removes.

## Recipe module (tier 2, workflow): the lists

### meals (new; replaces `categories`)
| Column | Type | Rules |
|---|---|---|
| id | bigint unsigned | PK |
| name | json | translatable; `ar` required and unique; `en` optional |
| image | media | `image` collection, required (`HasImage`) |
| sort_order | int unsigned | default 0 (`HasSortOrder`) |
| created_at, updated_at | timestamp | |

Model `Modules\Recipe\Models\Meal`, morph alias `meal`.

### dish_types (new)
Same columns and rules as `meals`. Model `Modules\Recipe\Models\DishType`, morph alias `dish_type`. It can't be deleted while any recipe uses it.

### tags, taggables (package: spatie/laravel-tags)
`tags.name` is translatable, with the Arabic name unique. Recipes use the `HasTags` trait.

### Removed
The whole Catalog module: `cuisines`, `ingredients` and `categories` (models, factories, policies, resources, API).

## Recipe module: recipes

### recipes (changed)
| Change | Column | Rules |
|---|---|---|
| add | dish_type_id | bigint unsigned, FK → dish_types, **restrict**, required |
| add | is_featured | boolean, default false, indexed; true only with a video (`FeaturedNeedsVideo`) |
| rename | cost → cost_per_person | decimal(8,2), ≥ 0, EGP for one person |
| remove | cuisine_id, servings, tags (json) | |
| keep | title, description, cook_minutes, difficulty, steps, video_path, video_duration, is_free, status, published_at, timestamps, soft deletes | unchanged |

### meal_recipe (new; replaces `category_recipe`)
| Column | Type | Rules |
|---|---|---|
| meal_id | bigint unsigned | FK → meals, cascade; PK with recipe_id |
| recipe_id | bigint unsigned | FK → recipes, cascade; indexed |

A recipe must have at least one meal.

### recipe_ingredients (changed)
- **Remove** `ingredient_id`.
- `quantity` is for **one person**: nullable, and greater than 0 when set.

### Relationships on `Recipe`
`dishType(): BelongsTo`, `meals(): BelongsToMany`, `tags()` (`HasTags`), `ingredients(): HasMany`, `image`, `video`.

### Removed
- the `Tag` enum and its labels;
- `KeepIngredientUsedByRecipes`;
- `cuisine()` and `categories()`.

## Explore module
Removed entirely: `daily_ideas`, `reels`, their models and everything that uses them.

## carousels (added 2026-12-23)

| Column | Type | Rules |
|---|---|---|
| id | bigint | |
| date | date | required, unique: one carousel per day |
| is_active | boolean | default true |
| created_at, updated_at | timestamp | |

## carousel_recipes

| Column | Type | Rules |
|---|---|---|
| id | bigint | |
| carousel_id | FK → carousels | cascade |
| recipe_id | FK → recipes | cascade; indexed; only recipes with a video can be picked |
| sort_order | int unsigned | order in the carousel |

Unique (`carousel_id`, `recipe_id`).
