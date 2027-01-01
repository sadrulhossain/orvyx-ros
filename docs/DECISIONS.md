# Decisions

Log of architecture decisions. Format: `## NNN — Title` / Date / Decision / Why.

## 001 — API-only Laravel, one JSON error format
Routes live in `routes/api.php` under `/api/v1`. Every exception renders as `{"error": {"code", "message", "details"?}}` via `App\Exceptions\JsonErrorRenderer`; 5xx messages are hidden unless `APP_DEBUG`. Scramble serves docs at `/docs/api` (local only).

## 002 — PostgreSQL, no Redis
Superseded by the Redis decision below (2026-12-31).

Cache, sessions and queue use the database drivers. Queue latency is polling based, which is enough at one factory's scale. Tests run in the php container against `<POSTGRES_DB>_testing`, never the dev database.

## 003 — Sign-in: Authorization Code + PKCE (Passport)
Public first-party client with fixed id `OAUTH_ADMIN_CLIENT_ID`, S256 only, no password grant. The admin origin proxies `/api/*` and `/oauth/token`, so no CORS is needed. Tokens live only in memory; a reload signs in again silently through the API session cookie.

## 004 — Authorization
Roles and permissions use guard `api`. Routes use `can:<permission>` or a policy; the superadmin passes through one `Gate::before`.

## 005 — Uploads
Stored on a volume shared by php, php-queue and nginx, with random server-side names; WebP variants are made by a queued job. nginx serves `/uploads/` as static files only.

## 006 — Frontend: one pnpm workspace, source-only packages
`@orvyx/tokens` (Tailwind 4 theme), `@orvyx/api-types` (generated from `packages/api-types/openapi.json`) and `@orvyx/api-client` are used by `web/admin`. Shared versions live in the workspace catalog.

## 007 — phpseclib 4.0.5 overrides Passport's 4.0.1 pin
2026-11-12. `laravel/passport` 13.11.0 requires 4.0.1, which has advisory PKSA-h7cz-q7zq-mdkt. `api/composer.json` requires `"4.0.5 as 4.0.1"` (raised from 4.0.3 on 2026-12-14 for two high advisories, and to 4.0.5 on 2026-12-21 for five more). Drop the alias when Passport allows 4.0.5.

## 008 — Seeding never undoes client changes
2026-12-07. Default roles are created on first install; a permission is granted to them only when it is first synced. Menu rows are found by a stable `key`; title, order, place, icon and visibility are never overwritten.

## 009 — Money, quantities, time
2026-12-07. Money was integer paisa shown as BDT (replaced by 010); quantities are exact decimals (`config/inventory.php`). Timestamps are stored in UTC; business dates are read in Asia/Dhaka.

## 010 — Money in 1/10000 with a currency and a rate
2026-12-17 (merge into ROS). Stored money is a whole number of 1/10000 of its currency (`App\Support\Money`); a document in another currency carries the value of one unit in BDT. The migration `convert_money_to_ten_thousandths` multiplies every paisa column and approval limit by 100, and rolls back only while no value is finer than 0.01. Totals worked out from unit prices and quantities (stock value, purchase order lines, approval amounts, BDT worth of a payment) round to 0.01, so converted figures do not move; unit prices keep four decimals. Audit-log entries written earlier stay as recorded, in paisa.

## 011 — One order model
2026-12-17 (merge into ROS). The order owns its bill of materials (`order_bom_lines`). Saving the order plan works out what each material requires (`App\Support\Requirements`), cuts the quantities into batches of one colour (12 pieces by default) and marks the order `planned`; quantities, materials and certifications are then fixed until the plan is removed. Purchasing and reservations read the saved requirements, so they exist only for a planned order. The migration `merge_orders_and_plans` moves existing materials onto their order, works out their requirements with the old formula, keeps batches and shade lots, and marks those orders `planned`. It cannot be rolled back.

## 012 — Enums for fixed keys
2026-12-31. Statuses and other repeated keys are backed enums in `app/Enums`. Models keep plain string columns without enum casts, so comparisons, API responses and stored data are unchanged. Config keeps the labels and flows.

## 013 — Cache, sessions and queue on Redis
2026-12-31, at the client's request. One Redis service with the phpredis extension, no published port, a password in production, the append-only file on its own volume. Failed jobs and job batches stay in PostgreSQL. Jobs are queued after the database commit. Redis is not backed up: nothing in it is a record, and restoring old queued jobs could send mail twice. `restore.sh` flushes it.

## 014 — No database tables for cache, sessions and queue
2027-01-01. `sessions`, `cache`, `cache_locks` and `jobs` are dropped and Redis is the default driver in the config. `failed_jobs` and `job_batches` stay. The `php-queue` worker stays: Redis stores jobs, it does not run them. Redis cannot be searched by user, so a browser session signs itself out after a password change (`EndSessionOnPasswordChange`).
