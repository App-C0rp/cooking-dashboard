# Orange Foodies (cooking-dashboard)

API and Filament dashboard for Orange Foodies, the 1 EGP/day food service for Orange Egypt (Phase 1: Ramadan 2027).
Laravel 13, PHP 8.5, Filament 5, Sanctum, Pest, MySQL. Locales: `ar` (default) and `en`.

@AGENTS.md

## Where things live

- `Modules/{Name}/`: one module per business domain (modular monolith), built with `nwidart/laravel-modules` (`php artisan module:make {Name} --api`, then `composer dump-autoload`). See `.claude/rules/project-standards.md` §4.
- `app/`: the shared kernel only (`ApiResponse`, `ErrorCode`, `ApiExceptionRenderer`, shared Resources, middleware, helpers, the Filament panel).

## Git workflow

- Start every new task on a new branch made from the latest `develop`, in the `feature/` folder: `git switch develop && git pull && git switch -c feature/<short-kebab-name>` (e.g. `feature/setup-spec-kit`).
- Never work directly on `develop` or `main`.

## Commands

Run these from the repository root. Developers run PHP either locally or in Docker. Before running a command, check which setup is in use (look at `DB_HOST` and `APP_URL` in `.env`, or ask). In Docker, prefix the command with `docker exec <app-container>` (the optional Docker setup is described in `README.md`).

```sh
php artisan test --compact                 # tests (add a path or --filter)
vendor/bin/pint --dirty --format agent     # format changed files
php artisan migrate                        # never migrate:fresh or db:wipe without asking
```

The API is served under `/api/v1` and the Filament dashboard under `/admin`, both on the host in `APP_URL`.
