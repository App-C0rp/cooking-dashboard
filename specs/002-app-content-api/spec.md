# Feature Specification: App content endpoints for the Ramadan app

**Feature Branch**: `feature/app-content-api`

**Created**: 2026-12-24

**Status**: Draft

**Input**: User description: "The app's endpoints for the Ramadan screens, without users: today's Home carousel at `/v1/carousel`; chef picks and Home's chef rows through the recipe list filtered by tag slug (`/v1/recipes?tags=lina`), showing iftar recipes when iftar is the upcoming meal and suhoor recipes otherwise; the Explore screen (dish type tiles, then reels loaded page by page as the user scrolls), which is the same as Home's "اكتشف وصفات الشيف" row; the Ramadan card counting down to iftar or suhoor in Cairo, calculated locally, with Ramadan's start date in config; search on the recipe list. Add generated API documentation for the mobile team. The table planner is skipped for now."

## User Scenarios & Testing *(mandatory)*

The users of this feature are the people using the mobile app, through the mobile team that builds it. Every endpoint is public: there are no users or subscriptions yet (decided 2026-12-22, still true on 2026-12-24).

The screens are the Ramadan UI the user shared on 2026-12-24: Home in its iftar and suhoor modes, and Explore.

### User Story 1 - See the Ramadan card on Home (Priority: P1)

The top of Home shows the Ramadan card: "رمضان كريم", the day of Ramadan ("اليوم 1"), and a countdown in hours and minutes to the next event in Cairo:

- between Fajr and Maghrib: to **iftar** ("على المغرب");
- between Maghrib and the next Fajr: to **suhoor's end** ("على الفجر").

The same upcoming meal decides whether Home's chef row is "فطارك مع لينا" or "سحورك مع لينا" (User Story 3).

**Why this priority**: the card opens every visit and decides what the rest of Home shows.

**Independent Test**: set Ramadan's start date in config, ask for the card on day 3 at 15:00 Cairo time and get "day 3", iftar mode, and today's Maghrib time.

**Acceptance Scenarios**:

1. **Given** Ramadan started on 8 February 2027, **When** the app asks on 10 February at 15:00 Cairo time, **Then** it gets day 3, iftar mode, and that day's Maghrib time in Cairo.
2. **Given** it is 21:00 Cairo time, **When** the app asks, **Then** it gets suhoor mode and tomorrow's Fajr time.
3. **Given** it is 01:00 Cairo time on 11 February, before Fajr, **When** the app asks, **Then** it gets suhoor mode, that morning's Fajr time, and the day number of the coming fast.
4. **Given** a date before Ramadan starts or after it ends, **When** the app asks, **Then** it learns that Ramadan is not on, so it can hide the card.
5. **Given** the times are calculated for Cairo, **When** compared with the Egyptian authority's published Fajr and Maghrib times for the same day, **Then** each differs by at most 2 minutes.

---

### User Story 2 - See today's carousel on Home (Priority: P1)

Below the Ramadan card, Home shows the carousel admins prepared for today: video recipes in the order the admin set. When no carousel is active today, Home shows no carousel.

**Why this priority**: it is Home's main content, and admins already prepare it in the dashboard.

**Independent Test**: create an active carousel for today in the dashboard, call the carousel endpoint and get its recipes in order. Switch it off and get an empty answer.

**Acceptance Scenarios**:

1. **Given** an active carousel for today with three video recipes, **When** the app asks for the carousel, **Then** it gets the three recipes as cards, in the admin's order.
2. **Given** today's carousel is switched off, or there is none, **When** the app asks, **Then** it gets an empty list, not an error.
3. **Given** a carousel for tomorrow only, **When** the app asks today, **Then** it gets an empty list.
4. **Given** today's carousel holds a recipe that has since been moved back to draft, **When** the app asks, **Then** that recipe is left out and the others keep their order.
5. **Given** it is 00:30 on 10 February in Cairo (still 9 February in UTC), **When** the app asks, **Then** it gets the carousel for 10 February.

---

### User Story 3 - Chef picks follow the upcoming meal (Priority: P1)

The chef picks tab and Home's chef row ("فطارك مع لينا" / "سحورك مع لينا") show the latest recipes with the chef's tag for the **upcoming meal**: iftar recipes between Fajr and Maghrib, suhoor recipes between Maghrib and the next Fajr, in Cairo. The app asks the recipe list by tag **slug** (a fixed text such as `lina`, the same in every environment) and asks for the upcoming meal; the server decides which meal that is, with the same clock as the Ramadan card.

**Why this priority**: the chef row is most of Home, and chef picks is a main tab.

**Independent Test**: tag two iftar recipes and one suhoor recipe "lina". At 15:00 Cairo time, asking for `lina` and the upcoming meal returns the two iftar recipes, newest first; at 21:00 it returns the suhoor recipe.

**Acceptance Scenarios**:

1. **Given** published recipes tagged "lina", **When** the app asks for recipes with the tag slug `lina`, **Then** it gets only those recipes, newest first, page by page.
2. **Given** it is 15:00 Cairo time, **When** the app asks for `lina` and the upcoming meal, **Then** it gets only "lina" recipes for iftar.
3. **Given** it is 21:00 Cairo time, **When** the app asks the same, **Then** it gets only "lina" recipes for suhoor.
4. **Given** two slugs, **When** the app asks for recipes with either tag, **Then** it gets recipes that have at least one of them, each recipe once.
5. **Given** a slug no tag has, **When** the app asks, **Then** it gets an empty list, not an error.
6. **Given** an admin renames the tag, **When** the app asks with the same slug, **Then** it still gets the same recipes.
7. **Given** the app doesn't ask for the upcoming meal, **When** it lists recipes (search, Explore, see all), **Then** no meal filter is applied: the time of day never changes those lists.

---

### User Story 4 - Explore: dish type tiles and reels (Priority: P1)

The Explore screen ("اكتشف وصفات الشيف") shows a search box, then the **dish type** tiles (picture and name, in the admin's order), then reels: featured recipes that have a video, each showing its video length. Every recipe on Explore comes from the recipe list (`/v1/recipes`); there is no separate Explore endpoint for recipes. The first two reels show at once, and more load page by page as the user scrolls down. Tapping a tile opens the recipe list filtered by that dish type. Home's "اكتشف وصفات الشيف" row is a preview of this screen: it shows the first reels, and its arrow opens Explore.

**Why this priority**: Explore is a main tab and the way users browse the whole catalogue.

**Independent Test**: with six dish types and five featured video recipes, the app gets the dish types in the admin's order, then the reels two at a time, newest first, until none are left.

**Acceptance Scenarios**:

1. **Given** dish types in a set order, **When** the app opens Explore, **Then** it gets them in that order, each with its name and picture, and no meals.
2. **Given** five featured published recipes with a video, **When** the app asks for reels two at a time, **Then** it gets pages of 2, 2 and 1, newest first, and knows when there are no more.
3. **Given** a draft featured recipe, or a featured recipe without a video, **When** the app loads reels, **Then** it is not among them.
4. **Given** a paid reel, **When** a guest loads reels, **Then** its card shows the video length, but not the video itself.
5. **Given** a dish type with no published recipe, **When** the app opens Explore, **Then** the tile is still shown.

---

### User Story 5 - Search recipes (Priority: P2)

On Explore the user types in "دوّر على أي أكلة" and gets published recipes whose title or ingredients match, in Arabic or English.

**Why this priority**: useful, but users can browse by tile and tag without it.

**Independent Test**: search "عدس" and get the lentil soup by its title, and another recipe that lists lentils among its ingredients.

**Acceptance Scenarios**:

1. **Given** a recipe titled "شوربة عدس", **When** the user searches "عدس", **Then** it is in the results.
2. **Given** a recipe with "lentils" in its English title, **When** the user searches "lentils", **Then** it is in the results.
3. **Given** a draft recipe that matches, **When** the user searches, **Then** it is not in the results.
4. **Given** a search with a meal or tag filter, **When** the user searches, **Then** both the search and the filter apply.
5. **Given** a search with no match, **When** the user searches, **Then** they get an empty list.

---

### User Story 6 - The mobile team reads the API documentation (Priority: P3)

The mobile team opens a documentation page that lists every endpoint with its parameters, its answer and an example. They can call an endpoint from the page. The page follows the code, so it can't fall out of date.

**Why this priority**: it saves the mobile team time, but the app works without it.

**Independent Test**: open the documentation page and find every endpoint of this feature with its parameters.

**Acceptance Scenarios**:

1. **Given** the documentation page in the local environment, **When** a developer opens it, **Then** it lists the Ramadan card, carousel, dish type and recipe endpoints with their parameters.
2. **Given** production, **When** someone who isn't a signed-in admin opens the page, **Then** they can't see it.

### Edge Cases

- Paid recipes in any list (carousel, rows, reels, search) stay locked the way they are today: card fields show, steps and video don't.
- A soft-deleted recipe never appears in any endpoint.
- Repeated and blank tag slugs are ignored (`tags=lina,,lina` is the same as `tags=lina`).
- A search of one character or only spaces: treated as no search.
- Ramadan's start date missing from config: the card says Ramadan is not on, rather than failing.
- The exact minute of Fajr or Maghrib: the mode switches at that minute (at Maghrib, suhoor mode begins).
- Cairo's daylight-saving change: times follow Cairo's local time on that date.
- No meal with the slug `iftar` (or `suhoor`): asking for the upcoming meal returns an empty list, not an error.
- A tag created from the recipe form whose name gives an empty or taken slug (an Arabic-only name, a duplicate): it still saves, with a unique fallback slug the admin can edit.
- Two carousels can't share a date (the dashboard already refuses it), so "today's carousel" is never ambiguous.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The app MUST be able to get the Ramadan card: whether Ramadan is on, the day number, the current mode (iftar or suhoor), and the time of the next event (Maghrib for iftar, the next Fajr for suhoor) in Cairo, calculated with the Egyptian method. The app counts down from that time.
- **FR-002**: Ramadan's start date and its number of days MUST come from configuration, so they can be set without a code change.
- **FR-003**: The app MUST be able to get today's active carousel, with "today" in Cairo time: its published recipes as cards, in the admin's order, or an empty list when there is no active carousel today.
- **FR-004**: The recipe list MUST filter by one or more tag **slugs**, returning recipes that have any of them. A tag's slug MUST NOT change when the tag is renamed. The current filter by tag id is replaced.
- **FR-005**: The recipe list MUST accept a request for the **upcoming meal**: iftar recipes from Fajr until Maghrib, suhoor recipes from Maghrib until the next Fajr, in Cairo, with the same clock as the Ramadan card. Without that request, no meal filter is applied. The iftar and suhoor meals are found by their slugs, `iftar` and `suhoor`.
- **FR-006**: The recipe list MUST keep its other filters (dish type, featured, has video) and its sort, and every recipe card MUST carry its cooking time and, when it has a video, the video's length, also when the recipe is locked.
- **FR-014**: Tags and meals MUST each have a slug that the admin types in the dashboard: required, unique, Latin lowercase letters, digits and hyphens. Renaming a tag or meal MUST NOT change its slug. A tag created from the recipe form gets a slug made from its name, which the admin can edit later.
- **FR-007**: The app MUST be able to get the Explore tiles: all dish types in the admin's order, each with its name and picture. Meals are not tiles. The recipes shown on Explore (reels, a tile's list, search) all come from the recipe list.
- **FR-008**: The app MUST be able to load reels page by page: published featured recipes that have a video, newest first, with the page size chosen by the app (2 on the first screen).
- **FR-009**: The recipe list MUST accept a search text that matches published recipes by title or ingredient text, in Arabic and English, and combines with the other filters.
- **FR-010**: Every endpoint MUST be public, return only published, non-deleted recipes, and lock paid recipes' steps and video as the recipe detail does today.
- **FR-011**: Every endpoint MUST answer in the project's single response format.
- **FR-012**: The API MUST have documentation generated from the code, open in local and for signed-in admins in production.
- **FR-013**: A server missing what the prayer time calculation needs MUST fail at deploy time, not when a user opens the app.

### Key Entities

- **Ramadan card**: not stored. Ramadan on or off, day number, mode (iftar or suhoor), next event's time.
- **Carousel**: one per date, active or not, an ordered list of video recipes (from feature 001). Read-only here.
- **Recipe card**: what a list shows for a recipe: title, picture, cooking time, difficulty, cost per person, free or locked, featured, video length, dish type.
- **Tag slug**: the fixed text that names a tag in the app (for example `lina`). It doesn't change when admins rename the tag.
- **Explore tile**: a dish type (name and picture) that opens the recipe list filtered by it.
- **Upcoming meal**: iftar or suhoor, decided by the Cairo clock. Each is a fixed value whose slug names the meal record (`iftar`, `suhoor`).
- **Slug**: a fixed Latin name an admin types for a tag or meal, used by the app and the code instead of ids, which differ between environments.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Each Home row, the chef picks tab, the Explore tiles and each page of reels needs one call to load.
- **SC-007**: Between Fajr and Maghrib the chef picks hold no suhoor-only recipe, and between Maghrib and Fajr no iftar-only recipe.
- **SC-002**: With 500 published recipes, every endpoint answers in under 1 second on the production server.
- **SC-003**: Fajr and Maghrib differ from the Egyptian authority's published Cairo times by at most 2 minutes on every day of Ramadan 2027.
- **SC-004**: 100% of the endpoints in this feature appear in the generated documentation, with their parameters.
- **SC-005**: No endpoint ever returns a draft or deleted recipe, or a paid recipe's steps or video to a guest.
- **SC-006**: The full automated test suite passes.

## Assumptions

- Out of scope: users, subscriptions, saved recipes (المفضلة), provider integrations, and the **table planner** (خطط الفطار / خطط السحور; skipped completely on 2026-12-24, its button waits for a later feature).
- Endpoint names were chosen by the user: `/v1/carousel` (not `/v1/home`), and chef picks and Home's rows through `/v1/recipes` filters (no separate endpoint). Which tag is the chef's is the app's choice, passed as a parameter.
- Several tag slugs match **any** of them (OR), as proposed on 2026-12-24.
- The Ramadan card shows only the countdown to iftar or suhoor, not the five prayer times (user, 2026-12-24). Suhoor ends at Fajr; there is no separate imsak time.
- Prayer times are calculated on the server with a package (`islamic-network/prayer-times`, Egyptian method), not fetched from an outside service. It needs PHP's calendar extension on every server.
- Search starts on the simplest engine that searches the existing database; a dedicated search server (Meilisearch) comes later, only if search proves slow.
- Prayer times are for Cairo only, for every user ("مواعيد القاهرة" on the card; settled 2026-12-21).
- Reels are the recipe list filtered to featured recipes that have a video; the app asks for 2 per page on the first screen and more as the user scrolls.
- Chef picks (اختيارات الشيف) and Explore (اكتشف) both get their recipes from the recipe list, `/v1/recipes` (user, 2026-12-24). The only other list the app needs for them is the dish types, for Explore's tiles.
- "اكتشف وصفات الشيف" on Home is a preview of Explore: the first reels, with an arrow to Explore (user, 2026-12-24).
- Explore's tiles are dish types only (user, 2026-12-24); the screen's إفطار and سحور tiles will change in the design.
- A recipe for both iftar and suhoor shows in both modes.
- Recipe quantities and cost are for one person; the app multiplies them by the number of people (settled 2026-12-21).
