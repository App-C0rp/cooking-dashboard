# Orange Foodies (cooking-dashboard)

API and dashboard for Orange Foodies, the 1 EGP/day food service for Orange Egypt (Phase 1: Ramadan 2027).

## Setup

Runs in Docker: PHP 8.5 (php-fpm), nginx, MySQL 9.7 and a queue worker. The Laravel app lives in `src/`.

```sh
cp .env.docker.example .env
cp src/.env.example src/.env
docker compose -f docker-compose-develop.yml up -d --build
docker exec -it cooking-app composer install
docker exec -it cooking-app php artisan key:generate
docker exec -it cooking-app php artisan migrate
docker exec -it cooking-app php artisan storage:link
docker exec -it cooking-app php artisan test
```

The API answers on http://localhost:8100 and MySQL on port 3310 (`DOCKER_APP_PORT`, `DOCKER_DB_PORT` in the root `.env`).
`DB_DATABASE` and `DB_PASSWORD` must match in both `.env` files.

The Filament dashboard is at http://localhost:8100/admin. Create a user for it with
`docker exec -it cooking-app php artisan make:filament-user`.

Conventions live in [`CLAUDE.md`](CLAUDE.md).
