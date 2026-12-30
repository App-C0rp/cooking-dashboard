# Project Standards

These rules apply to all work in this repository. Where they differ from `laravel-boost.md`, this file wins.

**Precedence:** an existing project convention wins over a rule here marked *(default)*. A rule marked **(project)** describes how this repository already works. Follow it, and don't replace it with a generic pattern.

## 1. Mindset

- Act as a staff-level Laravel engineer. Priorities, in order: correctness, simplicity, security, data integrity, backward compatibility.
- The code must be clean, well architected, and free of duplication. Laravel-native solutions come first. Don't over-engineer.
- Never claim a test, migration, or command succeeded unless you ran it and saw the result.

## 2. Workflow

1. **Understand.** Before changing anything, read the related code: models, migrations, routes, policies, form requests, services, jobs, and tests in the owning module and in `app/`. Check `composer.json` and `composer.lock` for the installed PHP, Laravel, and package versions. Trace callers and consumers, including those in other modules. Search for existing code that already does the job and reuse it. Check `git status` and never overwrite uncommitted user changes.
2. **Plan.** Decide which module owns the change (section 4). Think through edge cases, authorization, concurrency, performance, backward compatibility, and tests. Pick the simplest design that fits the module's tier. Ask only when a missing decision changes the implementation. Otherwise state your assumptions and go ahead.
3. **Implement.** Keep changes focused and in scope. Follow project conventions. Don't do unrelated refactors or add dependencies without a reason. Never silently change public APIs, database semantics, permissions, or business rules.
4. **Verify.** Review your diff for duplication and boundary violations. Then run the tests, Pint, and static analysis if it's installed. Report what passed, what failed, and what you didn't verify. If you can't run something, give the exact command.

## 3. Versions and Dependencies

- Use the documentation for the installed versions: Laravel Boost `search-docs` first. Never invent methods, config keys, or CLI options.
- Always target the latest stable version of every tool and package. Check the current version rather than relying on memory, and flag anything that's behind.
- Prefer a well-maintained package over hand-written code when one covers the need. Write custom code only when no good package fits, and say why.
- Before adding a package, check that it's needed, compatible, maintained, and has no security advisories. Use stable releases only, and ask before adding one.
- Never hand-edit `composer.lock`. Don't run a broad `composer update` as part of unrelated work.

## 4. Architecture: Modular Monolith

The application is a **modular monolith**: one deployable Laravel app, split into modules that each own one business domain.

### 4.1 Layout **(project)**

- Modules use `nwidart/laravel-modules` (settings in `config/modules.php`). Every domain lives in `Modules/{Name}` (singular, StudlyCase: `Recipe`, `Account`, `Subscription`).
- Create a module with `php artisan module:make {Name} --api`, and module classes with the `module:make-*` generators (for example `php artisan module:make-model Recipe Recipe`). Then run `composer dump-autoload`: each module's `composer.json` holds its PSR-4 autoloading, which `wikimedia/composer-merge-plugin` merges into the root. Commit `modules_statuses.json`, because a module that isn't listed there as enabled doesn't load.
- Trim generated scaffolding to what you need. The generated controller and its `index` route are placeholders: replace or delete them, and leave no empty actions. Remove the generated `EventServiceProvider` and seeder until the module needs them, and add `declare(strict_types=1);` to the generated files.
- The module's `{Name}ServiceProvider` extends `App\Support\ModuleServiceProvider`, not nwidart's (the generator writes nwidart's: change the import). It registers the module's views folder only when it exists, so `php artisan optimize` doesn't fail on a module without views.
- Register the module's polymorphic aliases (`Relation::morphMap([...])`) in its `{Name}ServiceProvider::boot()`. The app enforces a morph map, so a model without an alias can't own media.
- The dashboard is in Arabic (the app's default locale), right to left. Translatable fields open in Arabic first. Every dashboard label comes from the module's `lang/{ar,en}/dashboard.php`: the resource's `getModelLabel()`, `getPluralModelLabel()` and `getNavigationGroup()`, and `->label(__('{name}::dashboard.fields.{field}'))` on every field, column and filter. Never rely on Filament's English labels made from attribute names.
- Generate Filament resources inside the module: `php artisan make:filament-resource {Model} --model-namespace="Modules\{Name}\Models" --resource-namespace="Modules\{Name}\Filament\Resources" --panel=admin`. The admin panel discovers every enabled module's `Filament/Resources`.
- Dashboard access goes through filament-shield (on spatie/laravel-permission, `admin` guard). After adding a resource, run `php artisan shield:generate --resource={Name}Resource --panel=admin --option=policies_and_permissions` for that resource only: its policy lands in the module's `app/Policies/` next to the model. Never regenerate an existing policy (no `--all` without `--ignore-existing-policies`): it is overwritten, and any API ability in it is lost. Keep any API ability (like `RecipePolicy::viewContent()`) in that same policy, typed for `App\Models\User`. A super admin passes every check through the `Gate::before` in `AdminPanelProvider`, which applies only to `Admin`. Dashboard tests sign in with `Admin::factory()->superAdmin()`.
- Standard module skeleton. Create only the folders a module needs.

  ```
  Modules/{Name}/
    app/                      # namespace Modules\{Name}\
      Providers/{Name}ServiceProvider.php
      Models/  Enums/  Http/Controllers/  Http/Requests/  Http/Resources/
      Policies/  Services/  Rules/  Exceptions/  Events/  Listeners/  Jobs/
      ModelFilters/  ModelSort/  Support/  Filament/
    database/migrations/  database/factories/  database/seeders/
    lang/{ar,en}/             # __('{name}::messages.key')
    routes/api.php            # routes inside Route::prefix('v1'), served under /api/v1
    tests/Feature/  tests/Unit/
  ```

- Put everything a domain needs inside its module: controllers, requests, resources, services, models, enums, policies, Filament resources, routes, migrations, factories, seeders, translations, commands, and tests. Never add domain code to `app/`.
- **`app/` is the shared kernel.** It holds only cross-cutting infrastructure that two or more modules use: `ApiResponse`, `ErrorCode`, `ApiExceptionRenderer`, the shared media and enum Resources, middleware, helpers, the Filament panel, and base traits. Code moves into `app/` only when a second module needs it, never "in case".
- **Shared building blocks to reuse** (don't rewrite them in a module):
  - `App\Traits\HasImage`: one image per record in the `image` media collection, plus the `image()` relation. The model implements `HasMedia`.
  - `App\Traits\HasSortOrder`: the `sort_order` column through spatie/eloquent-sortable (the model implements `Sortable`). New records go to the end unless given an order; `ordered()` lists them. Filament tables use `->reorderable(Model::SORT_COLUMN)`.
  - `App\Filament\Forms\Components\RequiredTranslatableTextInput`: a translatable field that is required in Arabic and optional in English, on the record or inside a relationship repeater. Resources with translatable fields use lara-zeus/spatie-translatable's `Translatable` traits and `LocaleSwitcher`.
  - `App\Traits\HasVideo` and `App\Filament\Forms\Components\VideoFieldset`: one video per record on the media disk, like images. The admin either uploads it (the media library's `video` collection, through `VideoUpload`, which streams the file and reads its length with getID3) or links a file already on the disk by path or URL (`video_path`, checked by `App\Rules\ExistingVideoFile`). Never both. `video_duration` holds the length; the API returns the video through `App\Http\Resources\V1\VideoResource`. Eager-load `video`.
  - `App\Traits\HasTranslatedLabel`: enum labels from the module's `lang/{ar,en}/enums.php`. Every enum implements Filament's `HasLabel` with it, so the dashboard and the API show the same label.

### 4.2 Each module picks the architecture that fits it

Modules don't all have to look the same inside. Each one uses the **lightest tier that handles its real complexity**, and moves up a tier only when the code calls for it. Record the tier and the reason in the PHPDoc of the module's `{Name}ServiceProvider`, in one or two sentences.

| Tier | When | Building blocks |
|---|---|---|
| **1. CRUD** | Reference or catalog data with no business rules (categories, cuisines, static content) | Model, Form Requests, resource controller, API Resource, Policy, Filament resource. Simple create and update calls run in the controller. No services. |
| **2. Workflow** | Real business actions with rules, side effects, or several steps (subscribing, saving a recipe, picking a daily idea) | Tier 1 plus single-action Services, custom exceptions, Events and Listeners, Jobs. |
| **3. Rich domain** | Complex state, invariants, or calculations (state machines, pricing, scheduling) | Tier 2 plus backed-enum state transitions, value objects, and multi-method helpers in `Support/`. |

- Even tier 3 does **not** permit repositories, CQRS, hexagonal ports and adapters, or an interface, DTO, or wrapper around a single call. Bring one in only for a demonstrated need, and explain it in the PR.
- Every tier uses the same skeleton and the same conventions (sections 5 to 12), so any module reads the same way from the outside.

### 4.3 Module boundaries

- **Ownership:** only the module that owns a table writes to it, and only that module's migrations change it.
- **Allowed cross-module use:** another module's models (reads and Eloquent relations), enums, events, and Resources (for nesting), plus calling its services **from an entry point** (controller, command, job, listener, Filament page).
- **Not allowed:** writing to another module's tables or models directly, reaching into another module's internals (`Support/`, `Rules/`, `ModelFilters/`), or depending on another module's controllers or Form Requests.
- **Side effects across modules go through events.** The owning module dispatches a domain event (for example `RecipeSaved`) and the interested module listens. The event names the fact, not the reaction.
- **No circular dependencies.** If A depends on B, B never depends on A. When two modules need each other, move the shared part into one of them or into `app/`, or decouple with an event.
- **Enforce boundaries with Pest architecture tests.** `tests/Arch/ModulesTest.php` holds the dependency graph (`MODULE_DEPENDENCIES`). It fails when a module uses a module it doesn't list, when a module isn't listed, when `app/` uses a module, or when a module class lacks strict types. When you add a module or a dependency between modules, update the graph.

### 4.4 Services *(default)*

- A service is a single-action class with one public `execute()` method, named `<Action>Service` (for example `SaveRecipeService`), in the module's `app/Services/`.
- Dependencies are passed as `execute()` arguments, not constructor arguments. Controllers receive services as action parameters: `__invoke(SaveRecipeRequest $request, Recipe $recipe, SaveRecipeService $saveRecipe)`.
- A service never calls, injects, or resolves another service. Entry points coordinate services and pass results between them.
- Logic shared by two services goes in a model, enum, or value object.
- Resolve a stateless internal helper with `app()` where it's used, not as an extra `execute()` parameter.
- Classes with several public methods (guards, registries, mappers, value objects) go in `Support/`.
- Read logic (lookups, counts, summaries) goes on models as scopes or relation helpers.
- If a model may have been created earlier in the same request, branch on `$model->wasRecentlyCreated`.
- Apply these rules to new and changed services. Fix a service that breaks them when you touch it, but don't refactor services you haven't touched.

## 5. No Duplicated Code

- **Search before you write.** Before adding a method, scope, rule, resource, enum, or helper, search the owning module, then `app/`, then other modules. If it exists, reuse it.
- **One home for every piece of logic.** A business rule, query, calculation, or mapping lives in exactly one place:
  - a query used twice → a model scope;
  - a rule about one model → a model method or accessor;
  - a fixed set of values with labels or behaviour → a backed enum with methods (never repeated `match` or `in_array` lists);
  - validation needed by two requests → a Rule class, or a shared rules method on the model;
  - shaping the same model → its one API Resource;
  - cross-module infrastructure → `app/Support` or a trait in `app/Traits`.
- **The third copy is too late; the second is the trigger.** When you're about to write the same logic a second time, extract it. Don't extract code that has only one use.
- **Don't merge things that only look alike.** Two pieces of code from different domains that happen to match today, but will change for different reasons, stay separate.
- **Tests too:** use factory states, Pest datasets, and shared `beforeEach` setup instead of copy-pasted arrangements.
- Never leave dead code, commented-out code, unused imports, or unused methods behind.

## 6. PHP Style

- Every new PHP file starts with `declare(strict_types=1);`. Use full parameter, return, and property types, backed enums, and `readonly` where it fits. Use PHPDoc only for generics and array shapes.
- **No abbreviations** in variables, parameters, closure parameters, methods, classes, array keys, enum values, columns, or SQL aliases: `$query` not `$q`, `clickThroughRate` not `ctr`. Exceptions: standard terms (`id`, `url`, `api`, `json`, `csv`, `http`), locale suffixes (`_en`, `_ar`), framework-injected names (Filament's `$get`, `$set`), and external identifiers.
- Always use braces. No nested `if`: use guard clauses. At most one level of nesting per method; extract anything deeper.
- Keep methods short with a single purpose. A class that does several unrelated things gets split.
- `Arr::get($array, $key, $default)` instead of `$array[$key] ?? $default`.
- Positive checks: `isNotEmpty()`, not `! isEmpty()`.
- Don't assign a variable that's read only once.
- Start queries with `Model::query()`. Use explicit `$fillable`, never `$guarded = []`.
- Raw SQL always binds values (`whereRaw('column = ?', [$value])`). Never interpolate input.
- No magic numbers or strings (use enums, constants, or config), boolean flag parameters, broad catches, error suppression (`@`), or comments that restate the code.
- Locales come from `supportedLocales()`. Translatable input rules use `translatedRules()`. Never hard-code `['ar', 'en']`.

## 7. Controllers

- **Resource controllers** have only `index`, `show`, `store`, `update`, `destroy`. Include only the actions you need, restrict the route to them, and add no empty stubs.
- **Invokable controllers:** every other action gets its own controller, named after the action, with `__invoke`. Never add custom actions (`export`, `approve`, `save`) to a resource controller.
- Controllers contain only route handlers: no private helpers, no validation, no data shaping.
- `index` and `show` have no validation. A missing or invalid filter returns `200` with empty data, not `422`. Filtering and sorting go through the module's `ModelFilters/` and `ModelSort/` classes via `FilterableWithModule` **(project)**.
- Use route model binding, with scoped bindings for nested routes. Never trust client-supplied owner IDs, roles, prices, or tenant IDs.

## 8. Validation, Authorization, Errors

- All validation lives in Form Requests. Never use `$request->validate()`, `Validator::make()`, or `ValidationException::withMessages()` anywhere else.
- Validation that needs database state goes in custom Rule classes in the module's `app/Rules/`.
- When create and update rules differ, write separate `Store…Request` and `Update…Request` classes. Never switch rules based on the route model.
- Skip custom validation messages when the default is already clear. This overrides the `laravel-boost.md` advice to always add them.
- Business-state checks ("already subscribed", "can't delete the last item") are not validation. Throw a custom exception from the service that renders `ApiResponse::error(ErrorCode::Conflict, __('{name}::errors.key'))` with the right status (400, 403, 404, or 409). Implement `ShouldntReport` for expected errors.
- Only Form Requests return `422`.
- Authorize with Policies or Gates, separately from validation. Check ownership on every access path: API, Filament, jobs, and commands.

## 9. API Responses

### Response class **(project)**

- Every API response goes through `App\Http\Responses\V1\ApiResponse`. Never call `response()->json()` or build an envelope by hand, and never add a second response class.
- Its API is `ApiResponse::make()`, `::message()`, and `::error()`. Add a method only for a real new case.

### Response shape **(project)**

- **Read:** `ApiResponse::make(RecipeResource::make($recipe))`. A list is `{data: [...]}`, a paginated list adds `meta`, an empty list is `{data: []}`, and nothing to return is `data: null` with `200`.
- **Store:** only the new id, `ApiResponse::make(['id' => $recipe->id], Response::HTTP_CREATED)`.
- **Update, delete, reorder, actions:** `ApiResponse::message(__('{name}::messages.key'))`. The client reads the record back through `show`.
- **Error:** `ApiResponse::error(ErrorCode::…, __('…'))`, which gives `{message, error: {code, request_id}}` with no `data`. Exceptions are rendered by `ApiExceptionRenderer`.

### API Resources

- One Resource per model, in its module, nested for relations (`RecipeResource` → `IngredientResource`). No hand-built arrays, `->map(fn () => [...])`, or shaping in controllers.
- Pass extra context through the constructor: `RecipeResource::make($recipe, $extraContext)`.
- Every relation uses `whenLoaded()`, so the caller decides through eager loading. Relation data sits inside its parent, not as sibling keys. Never create a second Resource for the same model (no `RecipeDetailsResource`).
- Put relations at the end, after scalar fields. A null relation returns `null`, with no backend fallbacks.
- **Dates** **(project)**: return dates as Laravel serializes them, ISO-8601 in UTC (see `AppServiceProvider::configureDates()`). The client formats them and converts them to the user's time zone. Never return a `format()` string.
- **Enums:** return them through the shared enum Resource (`{value, label}`), never `->value` alone or a separate `*_label` field.
- **Media:** files live in spatie/laravel-medialibrary (never a path column), on the disk named by `MEDIA_DISK`. Return them through the shared `MediaResource`, never a bare URL or a fallback image. Each media collection gets its own model relation (`HasImage::image()` for single images), eager-loaded and returned with `whenLoaded()`: `'image' => MediaResource::make($this->whenLoaded('image'))`.
- **Translatable fields:** each field returns its value in the request's language (falling back to Arabic, and `null` when it has none). The app sends `Accept-Language` with every request; never return the other languages (no `translations` key).

## 10. Database

- Normalize. Use correct column types and nullability, indexes based on real query patterns, and foreign key and unique constraints at the database level. Foreign keys may cross modules, but the owning module still controls its own table.
- Never edit migrations that have been deployed. Add new ones, keep them backward compatible (expand, then contract), and watch for locks on large tables.
- Migrations contain schema only. Data backfills go in a console command listed in the PR's deploy notes.
- Use transactions for atomic operations. Keep them short, with no external calls inside. For shared state (counters, balances, quotas), use locks, atomic updates, or idempotency keys.
- Prevent N+1 queries with deliberate eager loading. Paginate, and use `chunk`/`lazy` for large sets.
- Never run destructive commands (`migrate:fresh`, `db:wipe`, dropping tables) without explicit authorization.

## 11. Jobs, Integrations, Security

- Jobs are idempotent and define timeout, retries, and backoff. Prevent overlap on scheduled tasks. Dispatch after commit when it matters. Cross-module listeners that do slow work are queued.
- External HTTP calls have timeouts, bounded retries for transient errors only, and validated response shapes. Verify webhook signatures. Each integration is wrapped once, in the module that owns it.
- Cache only with a clear invalidation plan. Never put user data under shared cache keys.
- Read `env()` only in config files. Never log credentials or tokens.
- Don't swallow exceptions or return success when an operation failed.

## 12. Testing and Quality

- Every change includes Pest tests for the behaviour it changes (docs-only changes excepted). Module tests live in `Modules/{Name}/tests`, and shared-kernel tests in `tests/`.
- Cover success, invalid input, unauthorized access, not found, edge cases, and regressions. Use factories and deterministic data, and fake external services.
- Keep the architecture tests (section 4.3) green. They are part of the suite.
- Never change an expected result to make wrong code pass. Never suppress static-analysis warnings or add blanket baselines.
- Run `vendor/bin/pint --dirty --format agent` before finishing.

## 13. Git and Pull Requests

- Don't commit, amend, force-push, or reset unless asked.
- Keep PRs small and independently shippable *(default: at most 20 files including tests)*. Exceed that only for atomic moves or renames, or for scaffolding a new module, and explain why in the description. Prefer one module per PR.
- List migrations, config changes, new environment variables, and deploy steps in the PR.

## 14. Reporting

- **Small task:** the issue, the change, and the verification results.
- **Large task:** assumptions, the owning module and its tier, design and trade-offs, files changed, commands run and their results, deploy and migration notes, and remaining risks.
