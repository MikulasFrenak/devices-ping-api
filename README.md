# devices-ping-api

A REST API for registering devices and recording their battery pings. Built with Laravel 13 and PostgreSQL. It runs in Docker (Laravel Sail) or locally without Docker on SQLite. As the assignment asks, there is no frontend and no authentication.

| Method | Path | Success | Errors |
|---|---|---|---|
| `POST` | `/api/devices` | 201 `{ id, uuid, name }` | 422 |
| `POST` | `/api/devices/{uuid}/ping` | 201 `{ status: "ok" }` | 404, 422 |
| `GET` | `/api/devices/{uuid}` | 200 `{ uuid, name, last_ping, last_battery_percent }` | 404 |
| `GET` | `/api/devices` | 200 `[{ uuid, name, last_battery_percent }]` | |
| `POST` | `/api/ping` | 201 `{ status: "ok" }` (alias, uuid in the body) | 404, 422 |

## 1. Install dependencies

**With Docker (recommended).** You only need Docker. Composer runs in a throwaway container:

```bash
git clone https://github.com/MikulasFrenak/devices-ping-api.git && cd devices-ping-api
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

**Without Docker.** PHP 8.3+ (with `pdo_sqlite`) and Composer:

```bash
git clone https://github.com/MikulasFrenak/devices-ping-api.git && cd devices-ping-api
composer install
```

## 2. Configure .env

```bash
cp .env.example .env
```

**With Docker** the values are ready (Postgres in a container, the app on port 8000). Start the containers and generate the app key:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
```

**Without Docker** switch the database to SQLite and generate the app key:

```bash
sed -i.bak -e 's/^DB_CONNECTION=pgsql/DB_CONNECTION=sqlite/' -e 's/^DB_DATABASE=/# DB_DATABASE=/' .env
touch database/database.sqlite
php artisan key:generate
```

## 3. Run migrations

```bash
./vendor/bin/sail artisan migrate     # with Docker
php artisan migrate                   # without Docker
```

## 4. Run the tests

```bash
./vendor/bin/sail test                # with Docker
php artisan test                      # without Docker
```

The Pest tests cover every endpoint, validation (missing fields, a malformed UUID, a duplicate uuid, battery outside 0 to 100, a decimal value), 404 for an unknown device, picking the latest ping, and that the device list does not run N+1 queries. They run on in-memory SQLite, so no database is needed.

Code style:

```bash
./vendor/bin/sail bin pint --test     # with Docker
./vendor/bin/pint --test              # without Docker
```

After the automated checks pass, the [manual end-to-end test](docs/manual-e2e-test.md) checks the API together with the React form.

## 5. Run the app

**With Docker** the app is already running after `sail up -d` at `http://localhost:8000`.

**Without Docker:**

```bash
php artisan serve                     # http://localhost:8000
```

Examples:

```bash
# create a device → 201
curl -X POST http://localhost:8000/api/devices \
  -H 'Content-Type: application/json' \
  -d '{"uuid": "9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c", "name": "Kitchen sensor"}'
# {"id":1,"uuid":"9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c","name":"Kitchen sensor"}

# send a ping → 201
curl -X POST http://localhost:8000/api/devices/9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c/ping \
  -H 'Content-Type: application/json' \
  -d '{"battery_percent": 85}'
# {"status":"ok"}

# device detail → 200
curl http://localhost:8000/api/devices/9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c
# {"uuid":"9b2f1c4e-...","name":"Kitchen sensor","last_ping":"2026-05-26T10:00:00Z","last_battery_percent":85}

# device list → 200
curl http://localhost:8000/api/devices
# [{"uuid":"9b2f1c4e-...","name":"Kitchen sensor","last_battery_percent":85}]

# invalid battery level → 422
curl -X POST http://localhost:8000/api/devices/9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c/ping \
  -H 'Content-Type: application/json' \
  -d '{"battery_percent": 101}'
# {"message":"The battery percent field must be between 0 and 100.","errors":{"battery_percent":[...]}}
```

## Decisions

- **Status codes.** 201 when a device or a ping is created, because both add a new record. 404 for an unknown uuid, 422 for failed validation.
- **Errors are always JSON** under `/api/*`, even when the client sends no `Accept: application/json` header (a bare `curl`, for example). A 404 returns a short `{"message": "Not found."}` without exception details.
- **No `data` wrapper** in responses (`JsonResource::withoutWrapping()`), so the shape matches the assignment. Each response shape has its own API Resource class.
- **`last_ping`** is ISO 8601 in UTC with a `Z`, or `null` when the device has no ping yet. The latest ping is a `latestOfMany()` relation, so the list loads it in one query.
- **Devices are looked up by the uuid in the URL** (route model binding with `{device:uuid}`). The internal `id` never appears in a URL.
- **The `POST /api/ping` alias.** The React form assignment sends `POST /api/ping` with the `uuid` in the body, while this assignment puts the uuid in the URL. The alias calls the same code (`App\Actions\RecordPing`) and returns the same status codes, including 404 for an unknown uuid. The form lives in [devices-ping-form](https://github.com/MikulasFrenak/devices-ping-form). Laravel allows CORS for `/api/*` by default, so the form works from `http://localhost:5173` without changes.
- **Out of scope on purpose:** authentication (for production, a Sanctum token per device), pagination of the list (it is ordered by `id`), and rate limiting pings.

## How I worked

I built this AI-assisted with Claude Code, following my public [ai-delivery-playbook](https://github.com/MikulasFrenak/ai-delivery-playbook): spec and acceptance criteria first ([`tasks/DPA-01.md`](tasks/DPA-01.md)), then tests, implementation and review. I went through every line and can explain it. AI saves me typing time; the decisions and the review are mine.

Mikuláš Frenák · [mikulas-frenak.com](https://mikulas-frenak.com)
