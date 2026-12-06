# Orange Foodies (cooking-dashboard)

API and dashboard for Orange Foodies, the 1 EGP/day food service for Orange Egypt (Phase 1: Ramadan 2027).

## Setup

```sh
composer install        # first run resolves the versions and writes composer.lock
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan test
```

Conventions live in [`CLAUDE.md`](CLAUDE.md).
