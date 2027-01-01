# Changelog

## Unreleased

- The unused `sessions`, `cache`, `cache_locks` and `jobs` tables are dropped. Changing a password signs other browser sessions out again.
- Cache, sessions and queue moved to Redis. Before upgrading, add `REDIS_VERSION`, `PHPREDIS_VERSION` and `REDIS_PASSWORD` to `.env.prod`; see docs/UPGRADE.md.
- Project base: Laravel API and React admin with users, roles, permissions, menus, settings and audit log.
- Default roles for the store and purchasing office; inventory catalogs in `config/inventory.php`.
- Master data with CSV import; orders, styles, bills of materials and order plan.
- Purchasing, receiving, stock ledger, issues, finished goods and scrap, opening stock CSV.
- Payments register with allocation, ageing and statements; stock reports; shared store computers with staff PINs.
