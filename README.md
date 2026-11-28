# devices-ping-api

REST API na evidenciu zariadení a ich pingov so stavom batérie. Postavené na Laravel 13 a PostgreSQL, spúšťa sa cez Docker (Laravel Sail) alebo lokálne bez Dockeru so SQLite. Bez frontendu a bez autentifikácie, podľa zadania.

| Metóda | Cesta | Úspech | Chyby |
|---|---|---|---|
| `POST` | `/api/devices` | 201 `{ id, uuid, name }` | 422 |
| `POST` | `/api/devices/{uuid}/ping` | 201 `{ status: "ok" }` | 404, 422 |
| `GET` | `/api/devices/{uuid}` | 200 `{ uuid, name, last_ping, last_battery_percent }` | 404 |
| `GET` | `/api/devices` | 200 `[{ uuid, name, last_battery_percent }]` | |
| `POST` | `/api/ping` | 201 `{ status: "ok" }` (alias, uuid v tele) | 404, 422 |

## 1. Inštalácia závislostí

**S Dockerom (odporúčané).** Stačí Docker. Composer sa spustí v dočasnom kontajneri:

```bash
git clone https://github.com/MikulasFrenak/devices-ping-api.git && cd devices-ping-api
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

**Bez Dockeru.** PHP 8.3+ (s `pdo_sqlite`) a Composer:

```bash
git clone https://github.com/MikulasFrenak/devices-ping-api.git && cd devices-ping-api
composer install
```

## 2. Nastavenie .env

```bash
cp .env.example .env
```

**S Dockerom** sú hodnoty pripravené (Postgres v kontajneri, aplikácia na porte 8000). Spusti kontajnery a vygeneruj kľúč:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
```

**Bez Dockeru** prepni databázu na SQLite a vygeneruj kľúč:

```bash
sed -i.bak -e 's/^DB_CONNECTION=pgsql/DB_CONNECTION=sqlite/' -e 's/^DB_DATABASE=/# DB_DATABASE=/' .env
touch database/database.sqlite
php artisan key:generate
```

## 3. Migrácie

```bash
./vendor/bin/sail artisan migrate     # s Dockerom
php artisan migrate                   # bez Dockeru
```

## 4. Spustenie testov

```bash
./vendor/bin/sail test                # s Dockerom
php artisan test                      # bez Dockeru
```

Pest testy pokrývajú všetky endpointy, validáciu (chýbajúce polia, zlý formát UUID, duplicitné uuid, batéria mimo 0 až 100, desatinné číslo), 404 pre neznáme zariadenie, výber posledného pingu a to, že zoznam nerobí N+1 dopyty. Bežia nad SQLite v pamäti, takže databázu na ne netreba.

Štýl kódu: `./vendor/bin/pint --test`.

## 5. Spustenie aplikácie

**S Dockerom** aplikácia beží už po `sail up -d` na `http://localhost:8000`.

**Bez Dockeru:**

```bash
php artisan serve                     # http://localhost:8000
```

Príklady:

```bash
# vytvor zariadenie → 201
curl -X POST http://localhost:8000/api/devices \
  -H 'Content-Type: application/json' \
  -d '{"uuid": "9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c", "name": "Kitchen sensor"}'
# {"id":1,"uuid":"9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c","name":"Kitchen sensor"}

# pošli ping → 201
curl -X POST http://localhost:8000/api/devices/9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c/ping \
  -H 'Content-Type: application/json' \
  -d '{"battery_percent": 85}'
# {"status":"ok"}

# detail zariadenia → 200
curl http://localhost:8000/api/devices/9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c
# {"uuid":"9b2f1c4e-...","name":"Kitchen sensor","last_ping":"2026-05-26T10:00:00Z","last_battery_percent":85}

# zoznam zariadení → 200
curl http://localhost:8000/api/devices
# [{"uuid":"9b2f1c4e-...","name":"Kitchen sensor","last_battery_percent":85}]

# neplatná batéria → 422
curl -X POST http://localhost:8000/api/devices/9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c/ping \
  -H 'Content-Type: application/json' \
  -d '{"battery_percent": 101}'
# {"message":"The battery percent field must be between 0 and 100.","errors":{"battery_percent":[...]}}
```

## Rozhodnutia

- **Status kódy.** 201 pri vytvorení zariadenia aj pingu, lebo v oboch prípadoch vzniká nový záznam. 404 pri neznámom uuid, 422 pri chybnej validácii.
- **Chyby sú vždy JSON** pre `/api/*`, aj keď klient nepošle `Accept: application/json` (napr. holý `curl`). 404 vracia krátke `{"message": "Not found."}` bez detailov výnimky.
- **Odpovede bez obalu `data`** (`JsonResource::withoutWrapping()`), aby tvar sedel so zadaním. Každý tvar odpovede má vlastnú API Resource triedu.
- **`last_ping`** je ISO 8601 v UTC so `Z`, `null` ak zariadenie ešte nemá ping. Posledný ping je vzťah `latestOfMany()`, takže zoznam ho načíta jedným dopytom.
- **Zariadenie sa hľadá podľa uuid v URL** (route model binding `{device:uuid}`), interné `id` v URL nie je.
- **Alias `POST /api/ping`.** Zadanie React formulára posiela `POST /api/ping` s `uuid` v tele, kým toto zadanie má uuid v URL. Alias volá ten istý kód (`App\Actions\RecordPing`) a vracia rovnaké status kódy, aj 404 pri neznámom uuid. Formulár je v repe [devices-ping-form](https://github.com/MikulasFrenak/devices-ping-form). CORS pre `/api/*` je v Laraveli povolený defaultne, takže formulár z `http://localhost:5173` funguje bez úprav.
- **Vedome mimo rozsahu:** autentifikácia (pre produkciu napr. Sanctum token pre každé zariadenie), stránkovanie zoznamu (zoznam je zoradený podľa `id`), rate limit pingov.

## Ako som pracoval

Projekt som robil AI-asistovane s Claude Code podľa môjho verejného postupu [ai-delivery-playbook](https://github.com/MikulasFrenak/ai-delivery-playbook): najprv špecifikácia a akceptačné kritériá ([`tasks/DPA-01.md`](tasks/DPA-01.md)), potom testy, implementácia a review. Každý riadok som prešiel a viem ho vysvetliť. AI mi skracuje čas na písanie, rozhodnutia a kontrola sú moje.

Mikuláš Frenák · [mikulas-frenak.com](https://mikulas-frenak.com)
