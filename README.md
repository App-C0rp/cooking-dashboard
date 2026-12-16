# Orange Foodies (cooking-dashboard)

API and dashboard for Orange Foodies, the 1 EGP/day food service for Orange Egypt (Phase 1: Ramadan 2027).

## Local setup (Docker)

Like the sports engine, this repository is the `src/` folder of a project folder that holds the Docker files
(they are not in git):

```
cooking-dashboard/
├── .env                  UID, GID, DOCKER_APP_PORT, DOCKER_DB_PORT, DB_DATABASE, DB_PASSWORD
├── docker-compose.yml    app (PHP 8.5 FPM), queue, server (nginx), database (MySQL)
├── docker/develop/       Dockerfile, nginx/server.conf, php/server.ini
└── src/                  this repository
```

From the project folder:

```sh
cp src/.env.example src/.env
docker compose up -d --build
docker exec -it cooking-app composer install
docker exec -it cooking-app php artisan key:generate
docker exec -it cooking-app php artisan migrate
docker exec -it cooking-app php artisan storage:link
docker exec -it cooking-app php artisan test
```

The API answers on http://localhost:8100 and MySQL on port 3310. `DB_DATABASE` and `DB_PASSWORD` must match in both
`.env` files.

The Filament dashboard is at http://localhost:8100/admin. Create a user for it with
`docker exec -it cooking-app php artisan make:filament-user`.

## API responses

Every API response goes through `App\Http\Responses\V1\ApiResponse` (the Sports API v1 format):
`{"data": …}` (+ `meta` when paginated), `{"message", "data": null}` after a write, and
`{"message", "error": {"code", "request_id"}}` (+ `errors` for validation) for every error.
