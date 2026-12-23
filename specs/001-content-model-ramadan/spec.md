# Feature Specification: Content model for the Ramadan app

**Feature Branch**: `feature/content-model-ramadan`

**Created**: 2026-12-21

**Status**: Draft

**Input**: User description: "Bring the content model and the dashboard in line with the new Ramadan UI screens. Recipes get a meal (several), a dish type (one) and tags (several). Ingredient quantities and cost are entered for one person. A recipe's video makes it a reel, and a featured flag puts it on the Home carousel. Remove cuisines, ingredients, reels, daily ideas and categories."

## User Scenarios & Testing *(mandatory)*

The users of this feature are the content admins who fill the app through the dashboard.
The app's screens that read this content (Home, Chef picks, Explore, the table planner) are a later feature.

### User Story 1 - Manage meals and dish types (Priority: P1)

An admin opens the dashboard and manages two lists that organise every recipe:

- **Meals**: when a recipe is eaten (سحور، فطار، غداء، عشاء…).
- **Dish types**: what kind of dish it is (مقبلات، شوربة، سلطة، طبق رئيسي، حلو، مشروب…).

Each item has an Arabic name (English optional), a picture for its Explore tile, and an order.

**Why this priority**: every recipe needs a meal and a dish type, so these lists must exist before recipes can be entered.

**Independent Test**: create, rename, reorder and delete meals and dish types in the dashboard, and see the order kept.

**Acceptance Scenarios**:

1. **Given** an admin on the Meals page, **When** they add "فطار" with a picture, **Then** it appears in the list at the end of the order.
2. **Given** several dish types, **When** the admin drags "حلو" above "مشروب", **Then** the new order is saved.
3. **Given** a dish type used by a recipe, **When** the admin tries to delete it, **Then** the dashboard refuses and says it is in use.
4. **Given** a meal used by recipes, **When** the admin deletes it, **Then** the dashboard warns first, and on confirmation the meal is removed from those recipes.

---

### User Story 2 - Enter a recipe for the Ramadan app (Priority: P1)

An admin creates or edits a recipe. On top of its title, description, time, difficulty, steps and picture, the admin sets:

- one **dish type**;
- one or more **meals**;
- any number of **tags** (شيف لينا، وجبات سريعة، مميز…), picking existing ones or typing new ones;
- the **cost per person** and each ingredient's **quantity for one person**;
- an optional **video** (uploaded, or the path of a file already in storage);
- **featured**, which is only allowed when the recipe has a video.

**Why this priority**: recipes are the whole app. Chef picks, the planner, reels and the Home carousel all come from these fields.

**Independent Test**: create a recipe with every field, save it, reopen it and see every value kept.

**Acceptance Scenarios**:

1. **Given** the new recipe form, **When** the admin saves without a dish type or without a meal, **Then** the form shows which field is missing.
2. **Given** a recipe with no video, **When** the admin turns on featured and saves, **Then** the form refuses and says featured needs a video.
3. **Given** a featured recipe, **When** the admin removes its video and saves, **Then** the form refuses until featured is turned off.
4. **Given** the tags field, **When** the admin types a tag that does not exist yet, **Then** it is created and attached; typing an existing name reuses it.
5. **Given** an ingredient line, **When** the admin enters 0.25 kilo, **Then** the form makes clear the amount is for one person.
6. **Given** an ingredient "to taste", **When** the admin leaves the quantity empty, **Then** the line saves.

---

### User Story 3 - Manage tags (Priority: P2)

An admin sees the list of tags, renames a tag (Arabic required, English optional) or deletes one.

**Why this priority**: chef picks depend on a tag's name being right, but tags can also be created from the recipe form, so a separate page is a convenience.

**Independent Test**: rename a tag and see the new name on every recipe that has it.

**Acceptance Scenarios**:

1. **Given** the tag "لينا" on 10 recipes, **When** the admin renames it to "شيف لينا", **Then** all 10 recipes show the new name.
2. **Given** a tag on recipes, **When** the admin deletes it, **Then** the dashboard warns first, and on confirmation it is removed from those recipes.

---

### User Story 4 - Old content is gone (Priority: P2)

Cuisines, the ingredient master list, reels, daily ideas and categories no longer exist: not in the dashboard menu, not in the database, not in the app's endpoints.

**Why this priority**: leftover pages would let admins enter content the app never shows.

**Independent Test**: browse the dashboard menu and the list of app endpoints and find none of them.

**Acceptance Scenarios**:

1. **Given** an admin in the dashboard, **When** they open the menu, **Then** they see Recipes, Meals, Dish types and Tags, and no Cuisines, Ingredients, Reels, Daily ideas or Categories.
2. **Given** the app's endpoints, **When** a client calls the old cuisines, categories, reels or daily-ideas addresses, **Then** they get "not found".
3. **Given** the existing recipe list and recipe detail endpoints, **When** a client calls them, **Then** they still answer, now with the new fields.

### Edge Cases

- A dish type, meal or tag with the same Arabic name as an existing one: refused, so lists have no duplicates.
- A recipe whose only meal is deleted keeps its other data; its next save requires choosing a meal.
- Drafts follow the same rules: a dish type and at least one meal are always required.
- A quantity of 0 or less: refused. Very small amounts (0.25, 0.125) are allowed.
- Cost per person of 0: allowed (free dishes such as water); below 0 refused.
- A video file that cannot be read: the existing upload rules apply unchanged.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The dashboard MUST let admins create, edit, reorder and delete **meals**, each with a required Arabic name, optional English name and a required picture.
- **FR-002**: The dashboard MUST let admins create, edit, reorder and delete **dish types**, with the same fields as meals.
- **FR-003**: A dish type in use by any recipe MUST NOT be deletable. Deleting a meal or tag in use MUST ask for confirmation and then detach it from its recipes.
- **FR-004**: A recipe MUST have exactly one dish type, and at least one meal whenever it is saved. (Deleting a meal can leave a recipe with none until its next save; see Edge Cases.)
- **FR-005**: A recipe MAY have any number of tags. Admins MUST be able to pick existing tags or create new ones from the recipe form, and manage all tags on their own page.
- **FR-006**: Ingredient quantities and the recipe's cost MUST be entered and stored for one person, and the form MUST label them "per person".
- **FR-007**: A recipe's video MUST stay optional, uploaded or linked by path, never both, as today.
- **FR-008**: A recipe MUST have a **featured** switch, off by default, that can only be on while the recipe has a video.
- **FR-009**: The recipe list in the dashboard MUST show and filter by dish type, meal, tag, featured and "has video".
- **FR-010**: Cuisines, the ingredient master list, reels, daily ideas and categories MUST be removed from the dashboard, the database and the app's endpoints, together with recipes' cuisine, servings and old tag values.
- **FR-011**: The existing recipe list and detail endpoints MUST keep working and return the new fields (dish type, meals, tags, cost per person, featured, per-person quantities). New app endpoints are out of scope.
- **FR-012**: All new dashboard labels MUST be in formal Arabic, with English translations.
- **FR-013**: The dashboard MUST let admins manage **carousels** (added 2026-12-23): one per date, an ordered list of recipes that have a video, and an active switch. The app later shows the active carousel for today, and nothing when there is none. `is_featured` stays as a separate flag: featured recipes show in the reels section on Explore.

### Key Entities

- **Meal**: when a recipe is eaten. Name, picture, order. Shown as an Explore tile; used later by Home, the planner and chef picks.
- **Dish type**: what kind of dish a recipe is. Name, picture, order. Shown as an Explore tile; the planner asks how many of each; chef picks group by it.
- **Tag**: a free label on recipes (شيف لينا، وجبات سريعة، مميز). Chef picks later use one chosen tag.
- **Recipe**: title, description, cooking time, difficulty, cost per person, steps, picture, optional video, featured, free, status. Belongs to one dish type, fits one or more meals, has tags and ingredient lines.
- **Ingredient line**: text, quantity for one person (optional), unit, order.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: An admin can enter a complete recipe (dish type, meals, tags, 6 ingredients, 6 steps, picture, video) in one form, without leaving the page to create a tag.
- **SC-002**: 100% of saved recipes have a dish type and at least one meal.
- **SC-003**: No featured recipe exists without a video.
- **SC-004**: The dashboard menu has no page for removed content, and the removed endpoints answer "not found".
- **SC-005**: The full automated test suite passes, including the module boundary checks.

## Assumptions

- Nothing is in production yet, so removed tables and columns can be dropped without migrating data.
- Existing local content can be discarded; admins will re-enter recipes.
- The app endpoints for Home, Chef picks, Explore tiles, reels, the planner and the Ramadan card come in a later feature; until then the removed endpoints simply disappear.
- Users and subscriptions are untouched by this feature.
- "Featured" stays a switch on the recipe, separate from any "مميز" tag.
- Which tag means "chef picks" is decided in the later app feature, not here.
