# Contract: app endpoints (`/api/v1`)

All endpoints are public `GET`s and answer through `ApiResponse`. Dates are ISO-8601 in UTC. Translatable fields return only the request's language (`Accept-Language`: `ar` or `en`, Arabic otherwise). Enums return `{value, label}`.

A **recipe card** is `RecipeResource` without `steps` and `ingredients`: `id, title, description, cook_minutes, difficulty, cost_per_person, is_featured, is_free, is_locked, has_video, published_at, image, video, dish_type, meals, tags`.

## GET /ramadan (new)

```json
{
  "data": {
    "is_ramadan": true,
    "day": 3,
    "upcoming_meal": {"value": "iftar", "label": "الإفطار"},
    "upcoming_meal_at": "2027-02-10T15:41:00.000000Z"
  }
}
```

Outside Ramadan: `is_ramadan: false`, `day: null`; `upcoming_meal` and `upcoming_meal_at` are still filled.

## GET /carousel (new)

Today's active carousel in Cairo time, as recipe cards in the admin's order. Drafts and deleted recipes are left out.

```json
{"data": [{"id": 12, "title": "...", "video": {"url": "...", "duration": 300}, "...": "..."}]}
```

No active carousel today: `{"data": []}`.

## GET /dish-types (new)

Every dish type in the admin's order, for Explore's tiles. Not paginated.

```json
{"data": [{"id": 3, "name": "الحلويات", "image": {"url": "..."}}]}
```

## GET /meals and GET /tags (new)

Every meal in the admin's order (`id, slug, name, image`), and every tag, oldest first (`id, slug, name`). Their slugs are the values of the `meal` and `tags` filters. Not paginated.

## GET /recipes (changed)

Published recipe cards, newest first, paginated (`page`, `per_page`).

| Parameter | Change | Meaning |
|---|---|---|
| `tags` | **new**, replaces `tag` (id) | One or more tag slugs, as `tags=lina,quick` or `tags[]=lina&tags[]=quick`. A recipe matches if it has **any** of them. Blank and repeated slugs are ignored. |
| `meal` | **changed**: slug instead of id | `meal=iftar` |
| `upcoming_meal` | **new** | `upcoming_meal=1`: only recipes for the upcoming meal (iftar from Fajr to Maghrib, suhoor otherwise, Cairo time). Without it, the time of day never changes the list. |
| `search` | **new** | At least 2 characters after trimming. Matches the title or any ingredient, Arabic or English. Shorter: ignored. |
| `dish_type` | unchanged | Dish type id, from `GET /dish-types` |
| `featured`, `has_video`, `quick`, `sort` | unchanged | Reels are `featured=1&has_video=1&per_page=2` |

Screens:

| Screen | Call |
|---|---|
| Chef picks tab, Home's "فطارك / سحورك مع لينا" | `/recipes?tags=lina&upcoming_meal=1` |
| Explore reels and Home's "اكتشف وصفات الشيف" | `/recipes?featured=1&has_video=1&per_page=2&page=N` |
| Explore tile | `/recipes?dish_type=3` |
| Explore search | `/recipes?search=عدس` |

Invalid or unknown filter values return `200` with an empty list, never `422` (standards §7).

## Recipe resource change (all endpoints)

`video` is `{url, duration}` whenever the recipe has a video; `url` is `null` while it is locked. `tags[]` and `meals[]` now include `slug`.

## Docs

`GET /docs/api` (Scramble): public in every environment.
