# DPA-01 — REST API pre zariadenia a ich pingy

**Ticket:** self-assigned (bez trackera), prefix `DPA`
**Type:** Feature
**Status:** open
**Branch:** `feature/DPA-01/devices-ping-api`

---

## Goal

Jednoduché REST API v Laraveli (11 alebo novší) na evidenciu zariadení a ich pingov so stavom batérie. Bez frontendu a bez autentifikácie. Spustiteľné jedným príkazom cez Docker aj lokálne bez Dockeru.

---

## Acceptance Criteria

**Dátový model**
- [ ] Tabuľka `devices`: `id`, `uuid` (string, unique), `name` (string), `created_at`, `updated_at`.
- [ ] Tabuľka `pings`: `id`, `device_id` (FK na `devices`, `cascadeOnDelete`), `battery_percent` (integer), `created_at` (bez `updated_at`).
- [ ] `Device hasMany Ping`, `Ping belongsTo Device`, plus `Device hasOne latestPing` (`latestOfMany()`).

**Endpointy**
- [ ] `POST /api/devices` vráti **201** a presne `{ "id", "uuid", "name" }`.
- [ ] `POST /api/devices/{uuid}/ping` uloží ping, vráti **201** a `{ "status": "ok" }`. Neznáme uuid vráti **404**.
- [ ] `GET /api/devices/{uuid}` vráti **200** a `{ "uuid", "name", "last_ping", "last_battery_percent" }`. `last_ping` je ISO 8601 v UTC so `Z` (`2026-05-26T10:00:00Z`). Zariadenie bez pingu má obe hodnoty `null`. Neznáme uuid vráti **404**.
- [ ] `GET /api/devices` vráti **200** a holé pole `[{ "uuid", "name", "last_battery_percent" }]`, bez obalu `data`.
- [ ] Alias pre React zadanie: `POST /api/ping` s telom `{ "uuid", "battery_percent" }` robí to isté ako `POST /api/devices/{uuid}/ping` (rovnaký kód, rovnaké status kódy).

**Validácia (FormRequest, chyby vždy 422 v JSON)**
- [ ] Zariadenie: `uuid` povinné, formát UUID, unikátne. `name` povinné, string, max 255.
- [ ] Ping: `battery_percent` povinné, integer, 0 až 100.
- [ ] Alias: navyše `uuid` povinné, formát UUID.

**Ostatné**
- [ ] 404 a 422 sa vracajú ako JSON aj vtedy, keď klient nepošle `Accept: application/json` (napr. holý `curl`).
- [ ] Odpovede tvoria API Resource triedy, nie ručne skladané polia v controlleri.
- [ ] Zoznam nerobí N+1 dopyty (eager load `latestPing`).
- [ ] Všetky testy nižšie prechádzajú cez `php artisan test` (lokálne aj cez Sail).
- [ ] `vendor/bin/pint --test` bez chýb.
- [ ] Popis PR vysvetľuje použité Laravel koncepty (FormRequest, Resource, route model binding, `latestOfMany`), nielen diff.
- [ ] README so sekciami v poradí podľa zadania (inštalácia, .env, migrácie, testy, spustenie).
- [ ] Voliteľné: GitHub Actions spúšťa testy na každý push a PR (`/github-actions-setup`).

---

## Implementation Plan

Každý krok je jeden commit vo formáte `DPA-01 - Summary`.

- [ ] **Scaffold.** Projekt cez Sail s Postgresom (`curl -s "https://laravel.build/devices-ping-api?with=pgsql" | bash`), potom vlastný `routes/api.php` zaregistrovaný v `bootstrap/app.php` (od Laravelu 11 defaultne neexistuje; `install:api` by pridal Sanctum, ktorý nepotrebujeme). Do `.env.example` dať `APP_PORT=8000`, aby nekolidoval port 80 a URL sedela s React `.env`. Zmazať default `tests/Feature/ExampleTest.php` (testuje `/`, ktoré API nepotrebuje) alebo route `/`.
- [ ] **Pest.** `sail composer remove phpunit/phpunit && sail composer require pestphp/pest pestphp/pest-plugin-laravel --dev --with-all-dependencies && sail exec laravel.test ./vendor/bin/pest --init`. Testy idú nad SQLite `:memory:` z `phpunit.xml`, takže nepotrebujú Postgres.
- [ ] **Migrácie a modely.** `Device` (`$fillable = ['uuid','name']`), `Ping` (`const UPDATED_AT = null`, `$fillable = ['battery_percent']`). Index na `pings(device_id, created_at)`. Factories pre oba modely.
- [ ] **JSON chyby pre API.** V `bootstrap/app.php`: `->withExceptions(fn (Exceptions $e) => $e->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*')))`.
- [ ] **Resources.** `JsonResource::withoutWrapping()` v `AppServiceProvider::boot()` (zadanie ukazuje odpovede bez `data`). Tri tvary = tri triedy: `DeviceResource` (create), `DeviceDetailResource` (detail), `DeviceListItemResource` (zoznam).
- [ ] **Zariadenia.** `StoreDeviceRequest`, `DeviceController@store/index/show`, routy s `{device:uuid}` (route model binding podľa uuid dáva 404 zadarmo). Testy.
- [ ] **Pingy.** `StorePingRequest`, `RecordPing` action (`app/Actions/RecordPing.php`) volaná z `DevicePingController`. Testy.
- [ ] **Alias `/api/ping`.** `StorePingByUuidRequest` (`uuid` + `battery_percent`), controller nájde zariadenie cez `firstOrFail()` a volá tú istú `RecordPing`. Testy.
- [ ] **Pint.** `sail bin pint` pred každým commitom (je v Laravel skeletone).
- [ ] **README** podľa osnovy. Ručne prejsť všetky curl príklady z README proti bežiacemu Sailu.
- [ ] Voliteľne CI (`/github-actions-setup`): PHP 8.4, `composer install`, `cp .env.example .env`, `php artisan key:generate`, `vendor/bin/pint --test`, `./vendor/bin/pest`. Postgres service netreba, testy bežia nad SQLite.

---

## Test plan (Pest, `tests/Feature/`)

Povinné podľa zadania sú prvé štyri skupiny. Ostatné ukazujú, že si myslel na hrany.

| # | Test | Očakávanie |
|---|---|---|
| 1 | vytvorí zariadenie | 201, presný JSON `{id, uuid, name}`, riadok v DB |
| 2 | validácia zariadenia: chýba uuid, chýba name (dataset) | 422, `errors.uuid` / `errors.name` |
| 3 | uuid nie je vo formáte UUID | 422 |
| 4 | duplicitné uuid | 422 |
| 5 | name dlhšie ako 255 znakov | 422 |
| 6 | uloží ping | 201, `{status: "ok"}`, riadok v `pings` s daným `device_id` |
| 7 | validácia pingu: chýba, `-1`, `101`, `"abc"`, `50.5` (dataset) | 422 |
| 8 | hraničné hodnoty `0` a `100` (dataset) | 201 |
| 9 | ping na neznáme zariadenie | 404 JSON |
| 10 | detail zariadenia s dvoma pingami | 200, `last_ping` a `last_battery_percent` z **novšieho** pingu (čas cez `$this->travelTo()`), formát `...Z` |
| 11 | detail zariadenia bez pingu | 200, `last_ping: null`, `last_battery_percent: null` |
| 12 | detail neznámeho zariadenia | 404 JSON |
| 13 | zoznam zariadení | 200, holé pole (bez `data`), každá položka presne `{uuid, name, last_battery_percent}` |
| 14 | alias `POST /api/ping` uloží ping | 201, `{status: "ok"}` |
| 15 | alias: neznáme uuid → 404, chýbajúce uuid → 422 | |
| 16 | 404 je JSON aj bez hlavičky `Accept` | `Content-Type: application/json` |

Voliteľne: zoznam s 10 zariadeniami spraví konštantný počet dopytov (`DB::enableQueryLog()`), čím dokážeš, že nie je N+1.

---

## Files to Touch

| File | Change |
|---|---|
| `compose.yaml` | generuje Sail (app + pgsql) |
| `.env.example` | `DB_CONNECTION=pgsql`, `DB_HOST=pgsql`, `APP_PORT=8000`, Sail defaulty |
| `bootstrap/app.php` | JSON chyby pre `api/*` |
| `routes/api.php` | 5 rout |
| `database/migrations/*_create_devices_table.php` | nová |
| `database/migrations/*_create_pings_table.php` | nová |
| `app/Models/Device.php`, `app/Models/Ping.php` | nové |
| `database/factories/DeviceFactory.php`, `PingFactory.php` | nové |
| `app/Http/Requests/StoreDeviceRequest.php`, `StorePingRequest.php`, `StorePingByUuidRequest.php` | nové |
| `app/Http/Resources/DeviceResource.php`, `DeviceDetailResource.php`, `DeviceListItemResource.php` | nové |
| `app/Http/Controllers/DeviceController.php`, `DevicePingController.php`, `PingController.php` | nové |
| `app/Actions/RecordPing.php` | nová, zdieľaná logika pingu |
| `app/Providers/AppServiceProvider.php` | `JsonResource::withoutWrapping()` |
| `tests/Feature/DeviceTest.php`, `PingTest.php`, `PingAliasTest.php` | nové |
| `README.md` | podľa osnovy |

---

## Open Questions

Všetky rozhodnuté, zdôvodnenie je v Architecture Notes.

---

## Security Considerations

Výstup `/security-check`:

| Otázka | Odpoveď |
|---|---|
| Nový vstup (endpoint)? | **Áno.** Všetko ide cez FormRequest, `$fillable` na modeloch, Eloquent (žiadne raw SQL). Rate limit je vedome mimo rozsahu (README ho uvádza ako ďalší krok). |
| Mení, kto čo vidí/robí? | Zadanie výslovne **bez autentifikácie**. V README to uveď ako vedomé rozhodnutie a napíš, čo by si pridal pre produkciu (napr. Sanctum token na zariadenie). |
| Citlivé dáta? | Nie. |
| Nové závislosti? | Len Laravel, Sail, Pest. Sanctum sa neinštaluje (`routes/api.php` je registrovaný ručne). |
| Tajomstvá? | `APP_KEY` a heslo DB len v `.env`. Do gitu ide iba `.env.example` so Sail defaultmi (`sail` / `password`, len lokálne). |

---

## Architecture Notes

- **Prečo FormRequest:** validácia je mimo controllera, controller dostane už platné dáta (`$request->validated()`), a pri chybe Laravel sám vráti 422 s poľom `errors`.
- **Prečo API Resource:** tvar odpovede je oddelený od modelu. Keď pribudne stĺpec v DB, neunikne do API.
- **Prečo `{device:uuid}`:** route model binding nájde zariadenie podľa uuid a pri neúspechu vráti 404 bez kódu v controlleri. Interné `id` nie je v URL.
- **Prečo `latestOfMany()`:** posledný ping ako vzťah, ktorý ide eager loadovať v zozname jedným dopytom.
- **Prečo `RecordPing` action:** dva endpointy (REST aj alias pre React) zdieľajú jednu logiku, žiadna kópia.
- **Nezrovnalosť zadaní:** React posiela `POST /api/ping` s uuid v tele, Laravel zadanie má uuid v URL. Riešené aliasom, opísané v README oboch projektov.
- **Docker cez Sail.** Oficiálny nástroj, reviewer ho pozná. README opisuje aj lokálny postup bez Dockeru (SQLite).
- **Ping vracia 201.** Vzniká nový záznam v `pings`.
- **Alias s neznámym uuid vracia 404, nie 422.** Rovnaké správanie ako `POST /api/devices/{uuid}/ping`; pravidlo `exists` by dalo 422.
- **Zoznam je zoradený podľa `id` vzostupne.** Zadanie poradie neurčuje, stránkovanie je mimo rozsahu.
- **Ping na neznáme zariadenie zariadenie nevytvorí.** Na vytvorenie je samostatný endpoint.
