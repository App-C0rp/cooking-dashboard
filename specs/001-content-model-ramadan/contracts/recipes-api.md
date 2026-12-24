# Contract: recipe endpoints after this feature

Only the two existing recipe endpoints stay. The new app endpoints (Home, chef picks, Explore tiles, the planner and the Ramadan card) are a later feature.

## Removed (now 404)
- `GET /api/v1/categories` and `GET /api/v1/categories/{id}`
- `GET /api/v1/cuisines`
- `GET /api/v1/daily-ideas` and `GET /api/v1/daily-ideas/today`
- `GET /api/v1/reels`

## `GET /api/v1/recipes`
Published recipe cards, newest first, paginated.

| Filter | Before | After |
|---|---|---|
| `meal` | none | a meal id |
| `dish_type` | none | a dish type id |
| `tag` | a Tag enum value | a tag id |
| `quick` | kept | kept |
| `has_video` | kept | kept |
| `featured` | none | `true` returns featured recipes only |
| `category`, `cuisine` | existed | removed (ignored) |

An unknown value still returns an empty list with `200`, not `422`.

## `GET /api/v1/recipes/{id}`
Unchanged rules: draft returns 404, and a locked recipe returns `null` steps and video.

## Recipe shape (changes only)

```json
{
  "cost_per_person": "22.50",
  "is_featured": true,
  "dish_type": { "id": 1, "name": "شوربة", "translations": {"name": {"ar": "شوربة", "en": "Soup"}}, "image": { } },
  "meals": [ { "id": 1, "name": "فطار", "translations": { }, "image": { } } ],
  "tags": [ { "id": 3, "name": "شيف لينا", "translations": { } } ],
  "ingredients": [ { "id": 301, "text": "بيض", "quantity": "2.00", "unit": {"value": "piece", "label": "حباية"}, "translations": { } } ]
}
```

- **Removed fields:** `servings`, `cost`, `cuisine`, `categories`, and `ingredients[].ingredient`.
- **`tags`** changes from a list of `{value, label}` enum items to tag objects.
- **Ingredient `quantity`** is for one person; the app multiplies it by the number of people.
- **Relations** use `whenLoaded`: the list loads `dishType`, `meals` and `tags`, and the detail page also loads `ingredients`.
