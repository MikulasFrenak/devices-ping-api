# AGENTS.md — devices-ping-api

REST API pre zariadenia a ich pingy (Laravel). Postup podľa verejného [ai-delivery-playbook](https://github.com/MikulasFrenak/ai-delivery-playbook).

## Stack
- Laravel (11 alebo novší), PHP 8.3+, PostgreSQL cez Laravel Sail (Docker)
- Pest na testy (SQLite in-memory, Postgres netreba), Pint na štýl
- Bez frontendu, bez autentifikácie (podľa zadania)

## Príkazy
- `./vendor/bin/sail up -d` — spustí app a Postgres
- `./vendor/bin/sail artisan migrate`
- `./vendor/bin/sail test` — všetky testy
- `./vendor/bin/sail bin pint` — štýl

## Konvencie
- Prefix ticketov `DPA`. Branche `feature/DPA-NN/short-kebab-desc`, commity `DPA-NN - Summary`.
- Task súbor `tasks/DPA-NN.md` vzniká pred implementáciou (`/create-task`).
- Každá zmena správania má Pest test. Testy aj Pint musia prejsť pred mergom.
- Validácia len cez FormRequest, odpovede len cez API Resource triedy, žiadne ručne skladané polia v controlleroch.
- API chyby (404, 422) sú vždy JSON.
- Do gitu ide len `.env.example`. Žiadne tajomstvá ani odkazy na iné projekty.
- Merguje človek, agent nikdy.
