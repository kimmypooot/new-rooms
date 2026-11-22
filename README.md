# ROOMS

The Regional Office Orders and Memoranda Management System of the Civil Service
Commission Regional Office VIII: the archive of Regional Office Orders and Memoranda and
of the policy issuances on recruitment and promotion, alternative work
arrangements, attendance and leave, training, and welfare fund and employees'
benefits. Rebuilt on Laravel + Vue + Inertia + Tailwind + MySQL.
It replaces the legacy PHP app at `../rooms` (reference only). It is a
separate app under the IMIS hub: staff sign in only through IMIS, and IMIS
grants their ROOMS role.

## What it does

- A page per category (`App\Enums\IssuanceCategory`), filterable by year and
  title, and a search across every category.
- Everyone signed in reads and opens the PDFs. `admin` also adds, edits and
  deletes (`edit-records` gate). PDFs, 10 MB at most, are checked by content
  and kept on the private disk under `rooms/{category}/{year}/`.
- Deleting is soft; `rooms:purge-deleted` (scheduled daily) removes rows and
  files deleted more than 30 days ago.

## Stack

Laravel 13, PHP 8.3+, Inertia 3 + Vue 3 (JavaScript, no TypeScript),
Tailwind v4, MySQL, PHPUnit.

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve --port=8100
```

Then fill in `.env`:

| Variable | What it is |
| --- | --- |
| `IMIS_SSO_URL` | IMIS `POST /api/v1/sso/validate`, e.g. `http://localhost:8000/api/v1/sso/validate` |
| `IMIS_PORTAL_URL` | IMIS home, linked from the sign-in page |
| `LEGACY_DB_*` | The legacy IMIS database holding `rood_orders` (import command only) |
| `ROOMS_LEGACY_ROOT` | The legacy `rooms` folder; its `uploads/` is read from here until copied under `storage/app/private` |

In IMIS: add ROOMS's `host:port` to `SSO_HUB_HOSTS`, register ROOMS as an
application pointing at `http://localhost:8100/sso`, and give it the roles
in `App\Enums\UserRole` (`admin`, `user`: set these as the `code` of the ROOMS
roles in IMIS, and clear their legacy launch URLs).

## Moving the legacy data

```bash
php artisan rooms:import-legacy
```

Reads `rood_orders` from the `legacy` connection (never writes to it) into
`issuances`, keeping ids and the `uploads/...` paths. Safe to run again. Who
added a row is not carried over, since legacy user ids are not this app's.

## Conventions

- Staff accounts are stubs linked by `imis_user_id` and rewritten from IMIS
  at every sign-in. There are no passwords and no sign-in form.
- Every staff action goes in `audit_logs` (`AuditLog::record()`).
- Brand tokens live in `resources/css/app.css` under `@theme`, matching IMIS.
- Tests: `php artisan test --compact`.
