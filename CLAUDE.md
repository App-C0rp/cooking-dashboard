# CLAUDE.md

Rules carried over from Kuiper (`kuiper_backend/CLAUDE.md`), adapted to this project. Follow them whenever working in
this repo. The Laravel Boost guidelines for the package versions are in `.claude/rules/laravel-boost.md`.

## Project Context

Orange Foodies (working name) is the backend of a mobile-web food app sold to Orange Egypt subscribers for 1 EGP a day:
recipes by cuisine, "Pick" by ingredients or mood, nutrition tips, Food Ambassador reels/articles/FAQs/questions, and a
Ramadan mode with an iftar planner. Phase 1 goes live 28 Jan 2027, before Ramadan (~8 Feb 2027).

All project code lives under `src/`; Docker, CI and docs stay at the repo root.

This repo is a modular, API-first Laravel 13 application with Sanctum, Pest and Spatie packages.

- php 8.3+
- laravel/framework v13
- laravel/sanctum v4
- spatie/laravel-medialibrary v11
- spatie/laravel-translatable v6
- tucker-eric/eloquentfilter v3
- brick/money
- propaganistas/laravel-phone v6
- laravel/pint v1
- pestphp/pest v4

Every piece of content is bilingual (Egyptian Arabic first, English second). Arabic is the default and fallback locale.

## General Best Practices

- Follow PSR-12 coding standards; format with Laravel Pint.
- Use type hints, explicit return types, and named arguments where possible.
- Apply SOLID, DRY, and KISS principles.
- Avoid bloated controllers or models — extract logic into service classes.
- Prefer `readonly` or `final` classes when applicable.
- Follow all existing code conventions in this app — check sibling files for structure, approach, and naming before
  writing new code.
- Use descriptive names for variables and methods (e.g. `isFreeToday`, not `free()`).
- Check for existing components/services to reuse before writing a new one.
- Be concise in explanations — focus on what matters, skip obvious details.
- Only create documentation files if explicitly requested.
- Do not create verification scripts or use tinker when tests already cover that functionality — tests are the source of
  truth.
- Stick to the existing directory structure; don't create new base folders without approval.
- Do not change application dependencies without approval.

## Controllers

- Follow the resource controller pattern.
- Use `__invoke` for single-action controllers.
- Name invokable controllers starting with a noun, not a verb (e.g. `SubscriptionCancelController`).
- Keep controllers thin; delegate logic to service classes.
- Use route model binding and API Resource classes.
- Nested child routes use scoped bindings (`->scopeBindings()` on the group, or `->scoped()`), with the child route
  parameter named after the parent's relation — no manual "child belongs to parent" checks in controllers.
- A controller class holds only its route handler method(s) (`__invoke`, or the resource actions) and nothing else — no
  private helper methods. Data shaping, row building and query composition move out of it.
- Shape every response with API Resource classes, nesting one Resource per related object (e.g. `RecipeResource` →
  `CuisineResource`, `MediaResource`) — not private shaping methods or hand-built arrays. A Resource that needs extra
  context takes it as a constructor argument.
- Return the Resource itself as the response's `data` (`GeneralResponse::make(RecipeResource::make($recipe))`) — don't
  wrap it in an extra key such as `['recipe' => ...]`. When a read endpoint has nothing to return, return no data
  (`GeneralResponse::make(null)`). Writes answer differently: a store returns only the new id
  (`GeneralResponse::make(['id' => $model->id], statusCode: Response::HTTP_CREATED)`) and an update, delete or reorder
  returns `GeneralResponse::successMessage()` — never the created or updated Resource; the client reads the record back
  through `show`.
- Return an error (from a controller or middleware) with `GeneralResponse::errorMessage(__('module::errors.key'), $status)`
  — not `GeneralResponse::make([...payload], $message, 4xx)`. The translated message is the error; don't add a `data`
  payload to identify it.
- Every relation in a Resource goes through `whenLoaded()` (e.g. `CuisineResource::make($this->whenLoaded('cuisine'))`) —
  the caller decides what is returned by what it eager-loads.
- Data that belongs to a relation lives inside its parent Resource behind `whenLoaded()`, not as a sibling top-level key.
- Translatable attributes return the current-locale value under the attribute name plus every locale under
  `translations`: `'name' => $this->name, 'translations' => $this->getTranslations()`.
- Nested resources and relations go at the end of the Resource array, after every scalar key.
- A nested JSON payload gets its own Resource nested under its key — never spread into the parent with
  `...Arr::only(...)`. Option lists built in a controller also go through Resources, not `->map(fn () => [...])`.
- A null relation is returned as `null` — no fallback names in the backend; the client renders its own fallback.
- Return enums through `Modules\Core\Http\Resources\V1\EnumResource` (`{value, label}`) — never a bare `->value` or a
  separate `*_label` field.
- A fixed list of options the client picks from (cuisines, moods, diets, courses, difficulty levels…) is a lookup
  endpoint in the module's `Route::prefix('lookup')` group returning `EnumResource::collection(...)`, optionally filtered
  by query params a FormRequest validates — not a key of another endpoint's payload. Keep filters optional so a client
  that needs every option makes one request. Back the list with an enum whose `label()` reads its translation. A lookup
  item identifies itself as `value` next to its `label` — never `key` or `id`. A lookup over a model applies the
  request's `filters` through that model's ModelFilter (`->filter(request()->get('filters', []))`) — no hand-rolled `if`
  chains on query params.

## Dates

- Store and return dates in UTC (`config('app.timezone')`). Dates are `CarbonImmutable` (set in `AppServiceProvider`).
- Return dates and datetimes unformatted (the model's cast value, ISO-8601) — no `toDateString()`/`format()` in a
  Resource; the client formats them and converts them to the user's time zone.
- Cast every date column in the model (`'renews_at' => 'datetime'`, `'published_on' => 'date'`).
- Compare and compute with Carbon (`now()`, `->isPast()`, `->addDay()`), never with strings or timestamps.
- Times that depend on Cairo (iftar/suhoor message slots, Maghrib, the start and end of Ramadan) are computed in
  `Africa/Cairo` explicitly (`now('Africa/Cairo')`) and stored in UTC.

## State

- A record's state (subscription status, question status, publish state) is a string-backed enum cast on the model
  (`'status' => SubscriptionStatus::class`), never a free string or a set of booleans.
- Each state enum has `label(?string $locale = null)` reading `__("{module}::enums.{enum_key}.{$this->value}.label", locale: $locale)`
  and, where the dashboard searches by it, implements `SearchableStateEnum` with `SearchableEnumTrait`.
- Groups of states (closed states, states a user can open) are static methods on the enum
  (e.g. `SubscriptionStatus::activeStates()`), not arrays repeated across services.
- State changes happen in a service (`CancelSubscriptionService`), never by setting the column from a controller. A
  transition that is not allowed throws a custom exception (see Error handling).
- State enums leave the API through `EnumResource`, and their full list is a `lookup/...` endpoint.

## Error Handling

- Every API response goes through `App\Http\Responses\V1\GeneralResponse`.
- Validation errors (422) are rendered in `bootstrap/app.php`: the first error is the `message`, followed by
  "(and N more errors)", plus the full `errors` bag.
- All validation lives in FormRequest classes — never in controllers, services, models, or other classes (no
  `$request->validate()`, `Validator::make()`, or `ValidationException::withMessages()` outside a FormRequest).
- Validation of submitted input that needs database state goes into custom Rule classes (`php artisan make:rule`, placed
  in the module's `app/Rules/`) used from the FormRequest.
- Checks not related to form input (resource state or business rules such as "subscription already cancelled",
  "free question already used", "not an Orange number" once the line is checked against Orange) are NOT validation: throw
  a custom exception from the service.
- A custom exception lives in the module's `app/Exceptions/`, and its `render()` returns only a message —
  `return GeneralResponse::errorMessage(__('module::messages.key'), $status);` — with no extra body keys. Use 400 by
  default, or 403/404/409 where it fits. Implement `ShouldntReport` for expected business errors.
- Controllers and services must never return or throw a 422. They may only respond with error exceptions for
  non-validation failures (400, 403, 404, 409, ...) — via `abort()` or a custom exception with `render()`. 422 is
  reserved for FormRequest validation.
- Handle all exceptions via Laravel's exception handler (`bootstrap/app.php`).

## Modular Structure

- Organize code into modules under `Modules/{Name}` (e.g. `Modules/Recipe`, `Modules/Subscription`), namespace
  `Modules\{Name}\`.
- Each module contains its own:
    - Routes (`routes/v1/api.php`, served under `/api/v1`)
    - Controllers (`app/Http/Controllers`)
    - Resources (`app/Http/Resources/V1`)
    - Models (`app/Models`), ModelFilters (`app/ModelFilters`), ModelSorts (`app/ModelSort`)
    - Services (`app/Services/`)
    - Form Requests (`app/Http/Requests/`)
    - Enums (`app/Enums`), Exceptions (`app/Exceptions`), Rules (`app/Rules`)
    - Translations (`lang/{locale}`, read as `__('{module}::file.key')`, module name in lower case)
    - Migrations (`database/migrations`), factories (`database/factories`)
    - Tests (`tests/Feature`, `tests/Unit`)
    - An optional `app/Providers/{Name}ServiceProvider.php` (registered automatically)
- `App\Providers\ModuleServiceProvider` loads every module's provider, routes, translations and migrations.
- A new module also gets its PSR-4 entries in `composer.json` (`Modules\\{Name}\\` → `Modules/{Name}/app/`,
  `Modules\\{Name}\\Database\\` → `Modules/{Name}/database/`, `Modules\\{Name}\\Tests\\` → `Modules/{Name}/tests/`).
- `Modules/Core` holds what every module shares: media, `EnumResource`, shared enums, traits and rules.
- Prevent logic bleeding between modules unless via interfaces or services.

## Service Class Conventions

- Single-action service classes with one `execute()` method, returning `void` (or the model a caller needs).
- Name starts with the action, e.g. `CancelSubscriptionService`.
- Place under each module's `Services/`.
- Inject dependencies through method arguments, not constructors.
- A stateless support helper a service uses internally is resolved with `app()` where it is used, not added as an
  extra `execute()` parameter every caller has to pass.
- One responsibility per service class.
- Only single-action classes with one `execute()` method live in `Services/`. A class with several public methods — a
  guard, a registry, a mapper, a matcher — is a support class under the module's `app/Support/`.
- When a service acts on a model its caller may have just created in the same request, branch on
  `$model->wasRecentlyCreated` rather than inferring "new" from the model's state.
- A service never calls another service — neither injected nor resolved with `app()`. Orchestrate from the entry point
  (controller, console command, job, listener), or dispatch an event and do the follow-up work in a listener.
  Lookups a service needs belong on the model (scopes, relation helpers), not in a second service.
- Usage: `$service->execute($user, $request->validated());`

## Models

- Define `$fillable` explicitly — never `$guarded = []`.
- Use `casts()` for booleans, dates, arrays, enums and money.
- Use `HasMedia` (Spatie) for media — no manual paths.
- Use `HasTranslations` (Spatie) for bilingual columns (`name`, `blurb`, `steps`…), stored as JSON `{ar, en}`.
- Start Eloquent queries with `::query()`.
- Use proper Eloquent relationship methods with return type hints; prefer relationships over raw queries/joins.
- Avoid `DB::`; prefer `Model::query()`.
- Eager-load to prevent N+1 queries (lazy loading throws outside production).
- Every model that owns a morph relation (media, likes, saves) is added to `Relation::enforceMorphMap()` in
  `AppServiceProvider`.
- When creating new models, also create factories/seeders; ask the user about other artisan options.

## Filtering & Sorting

- Models that are listed or filtered use `App\Traits\FilterableWithModule`. Filters live in the module's
  `app/ModelFilters/{Model}Filter.php`, sorts in `app/ModelSort/{Model}Sort.php`.
- List endpoints sort through the model's `ModelSort` class — not `orderBy()` in the controller. Pass the default sort
  as the second argument of `request()->get()`, e.g. `->sort(request()->get('sort', ['created_at' => ['type' => 'desc']]))`.
- One public method per sortable column, named after the camelCased sort key. Every method guards with
  `if (! is_array($sortData)) { return; }`, then `return $this->query->orderBy('column', $sortData['type']);`.
- Every direction written into raw SQL goes through `App\Enums\SortDirection::resolve($sortData)->value` — never
  interpolate `$sortData['type']` into SQL.
- Translatable JSON columns sort with
  `orderByRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.".app()->getLocale()."'))) ".SortDirection::resolve($sortData)->value)`.
- Raw SQL never contains request or form values: bind them, or take them from an enum or code constant.
- A boolean filter param is read with a plain `(bool) $value` cast.

## Authentication & Security

- Use Sanctum for API authentication; apply `auth:sanctum` on protected endpoints. Guests can browse.
- Enforce policies for model-level access control.
- Validate all input via FormRequest classes — no inline validation.
- Don't add a custom validation message when the default one is already clear. Add one only where the default misleads.
- A boolean input with a UI default is `required` + `boolean` in the Store request, and the client sends the default —
  no silent server-side default. The Update request keeps it `sometimes`.
- Create separate `Store…Request` and `Update…Request` classes when create and update rules differ.
- The condition that decides whether a custom Rule applies lives inside the Rule class (it returns early). A Rule that
  needs a sibling input implements `DataAwareRule`.
- A submitted id that must belong to the parent gets an `exists` rule scoped to the parent, with a custom message.
- Translatable input requires every supported locale. Build its rules with `...translatedRules(['name' => ['required', …]])`
  — never list `'name.ar'`/`'name.en'` by hand. No server-side fallback that copies one language into the other.
- Use `laravel-phone` for phone validation (`'mobile' => ['required', 'phone:EG']`), not regex. Orange lines (012) only.
- Rate-limit sensitive endpoints (OTP send/verify, subscribe, ask a question); validate files.
- Sanitize all input/output.

## Media Handling

- Use Spatie Media Library for uploads; define collections/conversions per model. The media model is
  `Modules\Core\Models\Media`.
- An upload first goes to the uploader's `media_library` collection (`StoreMediaService`, with
  `HasMediaLibraryInterface` + `HasMediaLibrary` on the owner), and the API returns its id. A later request sends the
  media ids; `ValidMediaRule` validates them and `Media::moveAttachments()` / `Media::copyAttachments()` attaches them
  to the record.
- Upload types and size limits come from `Modules\Core\Enums\AttachmentType` and `config/model-media-library.php`.
- File names keep their original text (Arabic included); `OriginalFileNameSanitizer` only drops invisible characters.
- Media leaves the API through `App\Http\Resources\V1\MediaResource`.
- URLs come from `CustomUrlGenerator`: signed temporary URLs when `IS_SECURE_URL` is on.
- Unused uploads are removed hourly by `media:remove-unused` (scheduled in `routes/console.php`).
- Heavy media (reels/video) is served from cloud storage/CDN, never streamed through PHP.

## Money

- Use `brick/money` for currency — never floats. Store minor units (piastres) as integers with `App\Casts\Money`.

## Testing Strategy

- Use Pest with AAA (arrange-act-assert).
- Organize tests per module under `Modules/{Name}/tests/Feature` and `tests/Unit`; app-wide tests under `tests/`.
- Cover success, failure (validation, unauthorized), and "weird path" cases.
- Use factories, not manual inserts.
- Every change must be programmatically tested — write or update a test, then run it.
- Run the minimum tests needed: `php artisan test --compact` with a specific file or `--filter`.
- Use specific assertion methods (`assertForbidden`, `assertNotFound`) instead of `assertStatus(403)`.
- Use `Pest\Laravel\mock` (imported via `use function`) or `$this->mock()` for mocking.
- Use datasets to reduce duplication (e.g. validation rule tests).
- Do not remove tests/test files without approval.
- When related tests pass, ask if the user wants the full suite run.

## Performance

- Eager-load relationships to prevent N+1 problems.
- Use Laravel's cache layer for expensive data (today's picks, lookups, the Ramadan page).
- Offload heavy work (SMS, push, image processing) to queues via `ShouldQueue`.
- Use DB indexes; avoid nested loops and unnecessary joins.
- The iftar message peak (1 PM) and Maghrib are the load peaks: keep those paths cached.

## Tooling

- Run `vendor/bin/pint --dirty --format agent` before finalizing changes (not `--test`).
- Config via `.env`, never hardcoded — and never call `env()` outside config files; use `config('app.name')`.
- Never commit `.env`, `.sqlite`, or `vendor/`.
- CI runs `pint --test` and `pest`.

## PHP Style

- Always use curly braces for control structures, even single-line ones.
- No nested `if`. Flatten with guard clauses or extract the inner condition into its own method.
- No multi-level indentation. A method body holds at most one level of nesting; extract the inner block otherwise.
- Use PHP 8 constructor property promotion.
- No empty `__construct()` with zero parameters unless it's private.
- Always use explicit return type declarations and parameter type hints.
- Prefer PHPDoc blocks over inline comments; avoid comments unless something is genuinely complex.
- Add array shape PHPDoc types for arrays where useful.
- Enum case names are TitleCase (`InProgress`), values snake_case (`in_progress`).
- Name an enum helper that maps many raw values to cases and drops unknown ones `tryFrom*`; keep `from*` for helpers
  that throw.
- Read the locale list from `supportedLocales()` and the fallback locale from `config('app.fallback_locale')` — never
  hard-code `['ar', 'en']` or `'ar'`.
- Read a keyed array with `Arr::get($array, $key, $default)`, not `$array[$key] ?? $default`.
- Ask the positive question when one exists: `$set->isNotEmpty()`, not `! $set->isEmpty()`.
- Don't assign a value to a local variable that is read only once; pass the expression where it is used.
- Code that can run in a queue or the background (jobs, listeners, notifications, scheduled messages) must not read
  `auth()`/`Auth::user()`: take what it needs as an argument or from the stored payload.
- Give constructor parameters defaults so a named constructor passes only what it sets.

## Laravel 13 Structure Notes

- Middleware is registered in `bootstrap/app.php` via `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` handles middleware, exceptions, and routing registration.
- `bootstrap/providers.php` holds app-specific service providers.
- No `app/Console/Kernel.php` — schedules go in `routes/console.php`.
- When modifying a column in a migration, include all previously defined attributes or they'll be dropped.
- A migration holds only schema changes — never a data backfill or business logic. Put that logic behind its own console
  command, run after the migration, and list the command in the PR's deploy notes.

## Do Things the Laravel Way

- Use `php artisan make:*` to scaffold files; pass `--no-interaction` plus correct options, then move the file into its
  module.
- Prefer named routes and `route()` for links.
- Manipulate strings with Laravel's `Str` / `Str::of()` helpers rather than raw `preg_*` / `str_*` functions.
- Search Laravel ecosystem docs before implementing when uncertain about version-specific APIs.
