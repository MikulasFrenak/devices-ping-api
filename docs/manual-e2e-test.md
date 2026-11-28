# Manual end-to-end test

Run this after the automated checks pass (`sail test`, `sail bin pint --test` here, and `npm test`, `npm run lint`, `npm run build` in the form). It checks what the automated tests can't: the real [devices-ping-form](https://github.com/MikulasFrenak/devices-ping-form) talking to this API over HTTP, with CORS, against PostgreSQL in Docker.

## Setup

1. API: follow the [README](../README.md) with Docker, so it runs at `http://localhost:8000`.
2. Form: in `devices-ping-form`, `cp .env.example .env` (`VITE_API_URL=http://localhost:8000`), `npm install`, `npm run dev`. It runs at `http://localhost:5173`.
3. Create a test device:

   ```bash
   curl -X POST http://localhost:8000/api/devices -H 'Content-Type: application/json' \
     -d '{"uuid": "3f1d2c4b-5a6e-4f70-8a9b-0c1d2e3f4a5b", "name": "Form test"}'
   ```

   201 on a fresh database. A 422 "The uuid has already been taken." means the device is already there from an earlier run, which is fine.

## Scenarios

| # | Form input | API response | Form shows |
|---|---|---|---|
| 1 | existing uuid, battery `33` | 201 `{"status":"ok"}` (after a 204 CORS preflight) | "Data sent successfully" |
| 2 | unknown uuid `00000000-0000-4000-8000-000000000000`, battery `50` | 404 `{"message":"Not found."}` | "Device not found." |
| 3 | existing uuid, battery `101` | no request sent | field error "Battery must be a whole number from 0 to 100." |
| 4 | uuid `not-a-uuid`, battery `50` | no request sent | field error "UUID must be in the format xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx." when the field is left and on Send |
| 5 | API stopped (`sail stop`), existing uuid, battery `50` | no response (connection refused) | "Network error, is the API running?", Send is usable again, inputs keep their values |

The form now catches a malformed uuid itself, so the API's own 422 for it is checked with curl:

```bash
curl -X POST http://localhost:8000/api/ping -H 'Content-Type: application/json' \
  -d '{"uuid": "not-a-uuid", "battery_percent": 50}'
# 422 {"message":"The uuid field must be a valid UUID.","errors":{"uuid":[...]}}
```

## Check the result

After scenario 1, `GET http://localhost:8000/api/devices` shows `last_battery_percent: 33` for the device. Each ping is its own row in the `pings` table: `./vendor/bin/sail psql`, then `select * from pings order by id desc;`.

![The form after a successful ping](img/form-success.png)

![GET /api/devices after pings from the form](img/api-device-list.png)

## Last run

2026-11-28, API `main` after PR #1, form `main`: all five scenarios passed. Scenario 4 then predated client-side UUID validation (devices-ping-form PR #2): the form sent the request and showed the API's 422 message. After `sail up -d` both devices and all earlier pings were still there, and the ping from scenario 5 was not stored.
