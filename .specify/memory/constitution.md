# Orange Foodies Constitution

This constitution states the non-negotiable principles for Orange Foodies (cooking-dashboard).
It does not repeat the detailed rules. Those live in these files, which every spec, plan and task
MUST follow:

- `.claude/rules/project-standards.md` (the "standards"; § numbers below refer to it)
- `.claude/rules/laravel-boost.md` (the standards win where they differ)
- `CLAUDE.md` and `AGENTS.md`

## Core Principles

### I. Modular Monolith with Clear Ownership

- All domain code MUST live in a `nwidart/laravel-modules` module under `Modules/{Name}`; `app/`
  holds only the shared kernel used by two or more modules (standards §4.1).
- Only the owning module writes to its tables. Cross-module side effects MUST go through events,
  and module dependencies MUST NOT be circular (standards §4.3).
- Every plan MUST name the owning module of each change and MUST update the dependency graph in
  `tests/Arch/ModulesTest.php` when it adds a module or a dependency.

Rationale: the app grows feature by feature (Account, Subscription, Orange integration); clear
ownership keeps each one changeable without breaking the others.

### II. Lightest Tier That Fits

- Each module MUST use the lightest tier that handles its real complexity: CRUD, Workflow or Rich
  domain (standards §4.2), recorded in its `{Name}ServiceProvider` PHPDoc.
- Repositories, CQRS, ports and adapters, or an interface, DTO or wrapper around a single call
  MUST NOT be added without a demonstrated need explained in the plan.
- Services are single-action classes that never call other services (standards §4.4).

Rationale: correctness and simplicity come before abstraction.

### III. One Home for Every Piece of Logic

- Search before writing; reuse the shared building blocks (`HasImage`, `HasVideo`,
  `HasSortOrder`, `HasTranslatedLabel`, `RequiredTranslatableTextInput`) instead of rewriting
  them (standards §4.1, §5).
- A rule, query, calculation or mapping MUST live in exactly one place. The second copy is the
  trigger to extract it; code that only looks alike across domains stays separate.
- No dead code, commented-out code or unused imports.

### IV. One API Contract

- Every API response MUST go through `App\Http\Responses\V1\ApiResponse` with the shapes in
  standards §9: one API Resource per model, relations through `whenLoaded()`, enums as
  `{value, label}`, media through `MediaResource`, dates in ISO-8601 UTC.
- Validation lives only in Form Requests; business-state errors are custom exceptions rendered
  through `ApiResponse::error()`; authorization uses Policies on every access path (standards §8).
- Routes are versioned under `/api/v1`. A change to a public API, permission or business rule
  MUST be stated in the spec; it is never made silently.

Rationale: the mobile app depends on a stable, predictable contract.

### V. Tested and Verified Changes

- Every behaviour change MUST include Pest tests covering success, invalid input, unauthorized
  access, not found and edge cases, with external services faked (standards §12).
- Architecture tests MUST stay green. Expected results MUST NOT be changed to make wrong code pass.
- A task is done only when tests and `vendor/bin/pint --dirty --format agent` have been run and
  their results reported. Nothing is claimed to pass without being run.

### VI. Safe Data and Integrations

- Schema changes are additive migrations; deployed migrations are never edited; backfills are
  console commands (standards §10). Destructive database commands need explicit approval.
- Money and subscription state (Orange charging, renewals, cancellations) MUST be idempotent,
  use short transactions with no external calls inside, and guard shared state with locks or
  idempotency keys.
- Each external integration is wrapped once in the module that owns it, with timeouts, bounded
  retries for transient errors, validated responses and verified webhook signatures (standards §11).
- Credentials and tokens MUST NOT be logged; `env()` is read only in config files.

Rationale: users are charged daily through their mobile operator; a duplicated or lost event is a
real billing error.

### VII. Latest Stable, Packages First

- Target the latest stable version of every tool and package, checked rather than remembered.
- Prefer a well-maintained package over custom code when one covers the need; custom code MUST
  say why no package fits. New packages are added only after asking (standards §3).

## Technology and Product Constraints

- Stack: Laravel 13, PHP 8.5, Filament 5 (dashboard at `/admin`), Sanctum, Pest, MySQL.
- Locales: `ar` (default) and `en`, from `supportedLocales()`. The dashboard is right to left, and
  its Arabic texts are formal Modern Standard Arabic, never dialect.
- Dashboard access uses filament-shield on spatie/laravel-permission (`admin` guard); app
  subscribers are `App\Models\User` and have no roles.
- Media (images and videos) lives in spatie/laravel-medialibrary on the disk named by
  `MEDIA_DISK` (Bunny storage).
- The data model follows the "Orange Foodies database schema" document; a spec that needs a
  schema change MUST say so explicitly.
- Product scope: Phase 1 of the 1 EGP/day Orange Egypt food service (Ramadan 2027), per the
  confirmed Ramadan UI screens: Home with the Ramadan card (computed by the API), Chef picks
  (latest recipes with a chosen tag), Explore by meal and dish type, the table planner (a query by
  meal, dish type or tag, nothing saved) and Favorites. Onboarding, Pick for me, daily ideas and saved tables
  are out of scope.
- Content is recipes, organised by meals, dish types and tags. A recipe's video makes it a reel, and `is_featured` puts it
  in the Home carousel. Ingredient quantities and cost are entered for one person.

## Development Workflow

- Every task starts on a new branch from the latest `develop`, named `feature/<short-kebab-name>`.
  Nobody works directly on `develop` or `main`.
- Large or unclear features follow Spec Kit: `/speckit-specify` → `/speckit-clarify` →
  `/speckit-plan` → `/speckit-tasks` → `/speckit-analyze` → `/speckit-implement` →
  `/speckit-converge`. Each spec covers one bounded change, not the whole system.
- Small changes MAY skip Spec Kit but still follow the standards.
- `spec.md` and `plan.md` MUST be reviewed by a person before `/speckit-implement`.
- Pull requests target `develop`, stay small (default at most 20 files, preferably one module),
  and list migrations, config changes, new environment variables and deploy steps (standards §13).
- No commit, amend, force-push or reset unless the developer asks.

## Governance

- This constitution and the standards files override any spec, plan or task. When a spec or plan
  conflicts with them, the conflict MUST be raised before implementation, not resolved silently.
- The standards files hold the detailed rules. Changing a rule there that a principle here depends
  on MUST be reflected in this file in the same pull request.
- Amendments are made with `/speckit-constitution` in a pull request to `develop` and follow
  semantic versioning: MAJOR for removing or redefining a principle, MINOR for a new principle or
  section, PATCH for wording.
- `/speckit-analyze` and code review check every feature against these principles.

**Version**: 1.0.1 | **Ratified**: 2026-12-21 | **Last Amended**: 2026-12-22
