# Orange Foodies (cooking-dashboard)

API and dashboard for Orange Foodies, the 1 EGP/day food service for Orange Egypt (Phase 1: Ramadan 2027).

## Setup

Runs in Docker: PHP 8.5 (php-fpm), nginx, MySQL 9.7 and a queue worker.

```sh
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan storage:link
docker compose exec app php artisan test
```

The API answers on http://localhost:8100 and MySQL on port 3310 (`DOCKER_APP_PORT`, `DOCKER_DB_PORT` in `.env`).

Conventions live in [`CLAUDE.md`](CLAUDE.md).
