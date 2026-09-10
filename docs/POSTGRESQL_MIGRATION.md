# MySQL → PostgreSQL Migration

Working record of the migration of `mts-pos-system-v2` from MySQL 8.0 to PostgreSQL 16.

**Branch:** `dian-md/migrate-postgresql`
**Started:** 2026-09-06
**Status:** Stage A complete locally — data migrated and verified, all Phase 3 application code rewrites done and tested, local MySQL formally decommissioned (2026-09-07). Outstanding: delete-flow testing, manual browser verification, the `SQLSeeder`/`default_data/` decision, and Stage B (production).

## MySQL decommissioned (2026-09-07)

The local `mysql` Docker service, its volume, and the `mysql`/`mariadb` connections in `config/database.php` have been removed. `docker-compose.yml` now runs only `postgres`, `app`, `web`, `adminer`.

**A non-obvious gotcha hit during this**: simply deleting the `mysql`/`mariadb` keys from `config/database.php`'s `connections` array did **not** remove them — Laravel 11+'s `LoadConfiguration` bootstrapper (`Illuminate\Foundation\Bootstrap\LoadConfiguration::mergeableOptions()`) merges `database.connections` with the framework's own default config, and `array_merge` keeps a key present in the base array when the app's array doesn't mention it at all. The fix is to explicitly set `'mysql' => null` and `'mariadb' => null` — an explicit override, not an omission. Confirmed: `DB::connection('mysql')` now throws a clean `InvalidArgumentException: Database connection [mysql] not configured.` rather than silently reconnecting to framework defaults.

**Stage B will need a real `mysql` connection block again, temporarily** — `db:audit-integrity`, `db:copy-mysql-to-pgsql`, and `db:verify-migration` are all designed to be reused then, against a restored production MySQL dump. See [POSTGRESQL_CUTOVER_RUNBOOK.md](POSTGRESQL_CUTOVER_RUNBOOK.md).

Verified after decommissioning: `pgsql` connection intact (184,951 receipts, all 109 tables), `php artisan db:preflight` clean (0 MySQL-only SQL, `mysql` connection correctly and gracefully reports "not configured" rather than crashing), `./vendor/bin/pest` 17/17 green.

---

## 1. Decisions

| Decision | Choice | Why |
|---|---|---|
| Driver strategy | **Full cut to PostgreSQL** | Raw SQL is rewritten to PG syntax; no dual-driver abstraction to maintain. |
| Migration history | **Guard, don't squash** | All 176 migrations stay replayable; the MySQL-only ones were fixed in place. |
| Environment order | **Local first, remote later** | All rewriting and verification happens on local Docker, where rollback is a `.env` edit. Production cutover is a separate stage. |
| Orphaned data | **Delete nothing** | Every row transfers exactly. Constraints that existing data violates are created `NOT VALID` (see §4). |

### Two stages

**Stage A (in progress) — local.** App fully working on local Docker PostgreSQL with the local MySQL data loaded. Reversible, no downtime, no production exposure.

**Stage B (not started) — remote/production.** Provision hosted PostgreSQL, migrate production data, cut over.

### Blast radius

Stage A cannot affect production: both databases are local Docker containers, `.env` is gitignored, and pgloader runs container-to-container.

**The code is the exception.** The rewritten SQL is PostgreSQL-only and **will fail on MySQL**, which production still runs. Therefore:

- Keep this work on `dian-md/migrate-postgresql`; **do not merge to `main` until Stage B cutover**, and merge + database cutover must happen together.
- Any production hotfix during this period branches from `main`, not from here.
- Confirm CI is branch-scoped before pushing — the test connection moves to PostgreSQL.

---

## 2. Environment

`docker-compose.yml` runs MySQL and PostgreSQL side by side. MySQL stays up for the duration of Stage A: pgloader reads from it, and reports are diffed against it.

| Service | Image | Host port | Notes |
|---|---|---|---|
| `postgres` | `postgres:16` | `127.0.0.1:5433` | Target. `mts_pos` / user `mts`. |
| `mysql` | `mysql:8.0` | `127.0.0.1:3307` | Source. Removed after verification. |
| `adminer` | `adminer:latest` | `127.0.0.1:8081` | Dev only, no auth. |

Compose changes made:

- All published ports bound to `127.0.0.1` instead of all interfaces.
- `mysql` given `command: --default-authentication-plugin=mysql_native_password` — pgloader's driver cannot negotiate `caching_sha2_password`. Removed with the service.

### Connection configuration

`.env` now targets PostgreSQL, with the MySQL source reachable under separate keys:

```
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=mts_pos
DB_USERNAME=mts

DB_MYSQL_HOST=mysql          # source, for pgloader and report diffing
DB_MYSQL_PORT=3306
DB_MYSQL_DATABASE=mts_pos
DB_MYSQL_USERNAME=root
```

`config/database.php`:

- The `mysql` connection block now reads `DB_MYSQL_*` rather than `DB_*`, so both connections resolve simultaneously. **Delete this block and `mariadb` once verified.**
- `pgsql.sslmode` now reads `env('DB_SSLMODE', 'prefer')` so Stage B can require TLS without a code change.
- A backup of the original env is at `.env.mysql.bak` (untracked).

---

## 3. Phase 0 — the blocking prerequisite

`config/database.php` set `PDO::MYSQL_ATTR_INIT_COMMAND => 'SET FOREIGN_KEY_CHECKS=0;'` on **every** MySQL connection. Foreign keys were declared but never enforced at runtime. PostgreSQL has no equivalent escape hatch.

A read-only audit was built to size the problem before anything else:

```bash
php artisan db:audit-integrity --connection=mysql
```

### Findings

**55 of 153 foreign keys have orphaned rows.**

Table scale for context:

| Table | Rows |
|---|---|
| `receipt_items` | 325,885 |
| `receipts` | 184,951 |
| `inventory_transactions` | 56,342 |
| `items` | 30,763 |
| `inventories` | 20,328 |
| `sale_items` | 17,929 |
| `sales` | 2,765 |

Most orphan sets are under 1% of their table. Two are structural:

- **`sale_items.sale_id` — 9,570 of 17,929 rows (53%)**, column is `NOT NULL`. Only 780 of those parents survive in `deleted_models`; 8,790 are gone without trace.
- **`inventory_transactions` — 1,020 rows**, `company_id` is `NOT NULL`, all tracing to a **single deleted company** (the same rows also miss `outlet_id`; 869 also miss `performed_by_id`).

**Mechanism:** `sales` has no `deleted_at` — deletes are hard deletes. Running them with `FOREIGN_KEY_CHECKS=0` meant the declared cascades never fired, so children were stranded.

**Declared referential actions** (none ever enforced): 92 `ON DELETE CASCADE`, 42 `NO ACTION`/`RESTRICT`, 19 `SET NULL`.

### Backup

Taken before any further work:

```
mts_pos_pre_migration.sql   365 MB   mysqldump --single-transaction --routines --triggers --hex-blob
```

---

## 4. The `NOT VALID` strategy

Requirement: no data deleted, everything transferred exactly. That conflicts with enforcing 55 constraints the data violates. PostgreSQL resolves this in a way MySQL cannot.

A `NOT VALID` foreign key:
- accepts existing rows unconditionally and never checks them retroactively;
- **enforces every new insert and update**.

So the data transfers intact *and* integrity going forward is stronger than MySQL provided. Each constraint can later be promoted with `VALIDATE CONSTRAINT` once its orphans are cleaned up, at whatever pace the business chooses.

The load sequence is therefore:

```bash
php artisan db:pg-constraints dump     # record all 153 definitions
php artisan db:pg-constraints drop     # remove them so the load cannot be blocked
# ... pgloader ...
php artisan db:pg-constraints restore  # re-add as NOT VALID, then try VALIDATE on each
php artisan db:verify-migration        # row counts + financial totals
```

`restore` re-adds everything as `NOT VALID` and then *attempts* `VALIDATE CONSTRAINT` on each one. Clean constraints are promoted automatically; violated ones stay `NOT VALID` and are reported. Nothing needs to be hardcoded, and nothing is ever deleted to make a validation pass.

> **Deliberately avoided:** loading with `session_replication_role = replica` while leaving constraints marked valid. PostgreSQL would then hold constraints it believes are satisfied but aren't, and a later `pg_dump`/restore or validation would fail. `NOT VALID` records the truth.

---

## 5. Bugs found — all pre-existing, all masked by MySQL

These were latent defects that MySQL's permissiveness hid. PostgreSQL surfaced them.

### 5.1 `dropUnique()` on a plain index

`database/migrations/2025_10_31_164732_alter_table_inventory_transactions.php`

`inventory_transactions_lookup` is created with `->index()` but was dropped with `->dropUnique()`. MySQL emits `DROP INDEX` for both, so it silently worked. PostgreSQL emits `DROP CONSTRAINT` for `dropUnique()`, and a plain index is not a constraint.

**Fixed:** `->dropIndex()`.

### 5.2 Data migration creating orphans

`database/migrations/2026_01_18_213000_add_missing_malaysia_data.php`

Inserted `world_divisions`/`world_cities` rows referencing `world_countries` id 87 and hardcoded division ids — reference data supplied by the `khsing/world` **seeder**, not by any migration. With FK checks disabled, running it without the seeder silently created orphans.

**Fixed:** skips when the prerequisite rows are absent, and filters cities to divisions that exist.

### 5.3 `uuid()` columns holding ULIDs — **3,051 rows silently lost**

`database/migrations/2025_12_02_142835_create_print_receipt_cache_table.php`
`database/migrations/2025_12_05_123442_add_pos_device_id_to_print_receipt_cache_table.php`

Seven columns (`id`, `sale_id`, `outlet_id`, `shift_id`, `department_printer_id`, `printer_setting_id`, `pos_device_id`) were declared `uuid()`, but the model uses **ULIDs** — 26 characters, not valid UUIDs. MySQL's `char(36)` accepted them. PostgreSQL's `uuid` type rejected **every row in the table**.

**Fixed:** `ulid()`, matching the `char(26)` convention used everywhere else in the schema.

### 5.4 `uuidMorphs()` on a bigint notifiable — **175 rows silently lost**

`database/migrations/2025_01_09_114627_create_notifications_table.php`

`uuidMorphs('notifiable')` declared `notifiable_id` as `uuid`. All 175 notifications belong to `App\Models\User`, whose `id` is **bigint** — the stored values are `"1"`, `"111"`. PostgreSQL rejected the whole table.

**Fixed:** `morphs()`.

> §5.3 and §5.4 are the reason the verification step in §7 exists. pgloader reported only "1 error" per table while dropping every row in it. Trusting the loader's summary would have shipped a database missing two tables.
>
> §5.5 is a reminder that a clean load is not a working application. It was found only by opening the app, and no data check would have caught it. Phase 3 (§9.1) is where the rest of that class of failure lives.

### 5.5 `text` column queried with a JSON operator — Filament notifications

`database/migrations/2025_01_09_114627_create_notifications_table.php`

Found at runtime, after the load, opening the app:

```
SQLSTATE[42883]: operator does not exist: text ->> unknown
... where "data"->>'format' = 'filament' and "read_at" is null
```

Filament's database-notifications query uses the JSON operator `data->>'format'`. The column was declared `$table->text('data')` (Laravel's stock notifications migration). MySQL casts text to JSON implicitly for that operator; **PostgreSQL defines `->>` only for `json`/`jsonb`**, so every page load that polls notifications threw.

**Fixed:** `$table->json('data')`. All 175 rows were verified to cast cleanly first (`data::json`), and the live column was altered in place so no reload was needed:

```sql
ALTER TABLE notifications ALTER COLUMN data TYPE json USING data::json;
```

Verified by running the exact failing query — it now returns results (e.g. notifiable 93 has 11 unread).

#### Related audit — other JSON-in-`text` columns

Model attributes cast to `array`/`json` were cross-checked against their PostgreSQL column types. Most are already `json` (`items.variant_option_json`, `sale_items.variant_option_json`, `shifts.sales_summary_json`, `print_receipt_cache.print_data`, `printer_settings.*`, `role_groups.roles`, `slideshows.*`).

Five remain `text` while holding JSON:

- `receipt_items.modifiers`, `.variants`, `.discounts`, `.taxes` (from the `longText(...)->change()` migration)
- `receipts.split_amount`

No current application code applies SQL JSON operators to these — only `SalesByTaxTable`, which is already Phase 3 work (9.1a). PHP-side casts are unaffected, since Laravel decodes text fine. **They are safe today but are the same latent bug**: any future `whereJsonContains` or `->>` against them will throw.

All values were validated as well-formed JSON, so converting them to `json`/`jsonb` is viable:

| Column | Non-empty rows | Valid JSON |
|---|---|---|
| `receipt_items.taxes` | 325,558 | 325,558 |
| `receipt_items.modifiers` | 325,558 | 325,558 |
| `receipt_items.discounts` | 325,630 | 325,630 |
| `receipt_items.variants` | 98,168 | 98,168 |
| `receipts.split_amount` | 55 | 55 |

Note the gap against `receipt_items`' 325,885 total rows — **some rows hold `''` or NULL**. This confirms the `NULLIF(col, '')` guard is required in 9.1a: `''::jsonb` throws on PostgreSQL where MySQL returned NULL.

### 5.6 MySQL-only SQL in migrations

- `2026_03_07_154930_add_variants_enabled_to_items_table.php` — `SET variants_enabled = 1` into a boolean, plus `variant_option_json != 'null'` on a `json` column. PostgreSQL's `json` type has **no equality operator**. Fixed with `= true` and `::text` casts.
- `2026_04_24_222235_add_barcode_and_sku_to_inventories_table.php` — MySQL multi-table `UPDATE ... INNER JOIN ... SET`. Rewritten as PostgreSQL `UPDATE ... FROM`, and a second `json` comparison cast to text.

---

## 6. Phase 4 — the data load

pgloader, run as a throwaway container on the compose network. Definition: `docker/pgloader/mts_pos.load`.

```powershell
$net  = docker inspect mts_postgres -f '{{range $k,$v := .NetworkSettings.Networks}}{{$k}}{{end}}'
$src  = "<repo>\docker\pgloader"
$logs = "<repo>\storage\app\migration\pgloader-logs"
docker run --rm --network $net -v "${src}:/load:ro" -v "${logs}:/tmp/pgloader" `
  dimitri/pgloader:latest pgloader /load/mts_pos.load
```

Key settings:

- `WITH data only` — the schema belongs to Laravel migrations, which run first. pgloader must not create it.
- `ALTER SCHEMA 'mts_pos' RENAME TO 'public'` — pgloader otherwise looks for a target schema named after the source database.
- `EXCLUDING TABLE NAMES MATCHING 'migrations'` — Laravel owns the target's copy; loading the source's would overwrite the record of what actually ran against PostgreSQL.
- Casts: `tinyint(1)` → `boolean`, zero-dates → `NULL`.

### Source credentials

A dedicated **read-only** MySQL user was created rather than reusing `root`:

```sql
CREATE USER 'pgloader'@'%' IDENTIFIED WITH mysql_native_password BY 'pgloader_ro';
GRANT SELECT, SHOW VIEW ON mts_pos.* TO 'pgloader'@'%';
```

### The one data representation change

`print_receipt_cache.status` held `''` in **272 rows**. That is MySQL's placeholder for an invalid enum value written in non-strict mode — `''` is not a member of the column's own `enum('1','2','3','4')` definition, and PostgreSQL's CHECK constraint rejects it.

Mapped to `NULL` (the column is nullable) via a column cast. **All 3,051 rows preserved; no row deleted.** A scan confirmed this is the only enum column in the source with empty values.

> If literal `''` must be preserved instead, widen the CHECK constraint rather than deleting rows.

---

## 7. Verification results

```bash
php artisan db:verify-migration
```

**Load:** 967,446 rows, **zero errors**.

**Row counts:** all 108 loaded tables match MySQL exactly.

**Financial totals** — identical to 4 decimal places on both databases:

| Column | Value |
|---|---|
| `receipts.payable_amount` | 41,003,398,675.0400 |
| `receipts.net_sale` | 41,020,299,996.8800 |
| `receipt_items.price` | 15,003,050,646.8400 |
| `receipt_items.quantity` | 550,627.0440 |
| `shifts.expected_cash` | 6,002,005,743.6800 |
| `inventory_transactions.quantity` | −4,752,266.0670 |
| `inventories.last_cost` | 175,146.7280 |
| `cash_managements.amount` | 416,804.9100 |

(plus `receipt_items.cost`, `sale_items.price`, `sale_items.quantity`, `shifts.starting_cash`, `inventory_transactions.stock_after`, `inventories.current_quantity` — all matching.)

**Sequences:** 28/28 in sync with their column maxima, confirmed by a live insert-and-rollback probe. Sequence desync is the most common post-migration production failure, so this is checked explicitly rather than assumed.

**Constraints:** 98 fully validated, 55 `NOT VALID`.

> The 55 `NOT VALID` constraints match the 55 found by the Phase 0 MySQL audit **exactly**. Two independent methods — a `LEFT JOIN` orphan count on MySQL and PostgreSQL's own `VALIDATE CONSTRAINT` — agreeing is the strongest available evidence that the load is faithful.

---

## 8. Tooling added

All re-runnable, and all reused for the Stage B production cutover.

| Command | File | Purpose |
|---|---|---|
| `db:audit-integrity` | `app/Console/Commands/AuditDatabaseIntegrity.php` | Read-only. Reports FK orphans, NULLs in NOT NULL columns, and duplicate unique keys. Safe against production. |
| `db:pg-constraints {dump\|drop\|restore\|status}` | `app/Console/Commands/PgConstraints.php` | Manages FKs around a bulk load; `restore` re-adds as NOT VALID then auto-promotes the clean ones. |
| `db:verify-migration` | `app/Console/Commands/VerifyMigratedData.php` | Compares row counts across all tables and financial totals across 14 money columns. |
| — | `docker/pgloader/mts_pos.load` | The load definition. |

**Full reload procedure** (repeatable — expect to run it repeatedly as code rewrites land):

```bash
php artisan migrate:fresh --force
php artisan db:pg-constraints dump
php artisan db:pg-constraints drop
# ... pgloader ...
php artisan db:pg-constraints restore
php artisan db:verify-migration
```

---

## 8a. Docker-free alternative: `db:copy-mysql-to-pgsql`

**File:** `app/Console/Commands/CopyMysqlToPostgres.php`

Built for platforms (Laravel Cloud, and similar managed PaaS) where a pgloader Docker container cannot be launched and the databases are not reachable from outside the platform's own network — i.e. the only tool available is a `php artisan ...` command console.

Does the same job as pgloader using nothing but Laravel's query builder: enumerates source tables, chunks rows out (`chunkById` on the primary key where one exists, offset-based `chunk()` on the id-less pivot tables), applies the same three transformations pgloader's cast rules did — MySQL zero-dates to NULL, an empty string into a `json`/`jsonb` target to NULL, and `print_receipt_cache.status` empty string to NULL — and inserts into the target.

**Chunk size is self-limiting per table**, not a fixed guess: PostgreSQL (and the pgsql PDO driver) rejects more than 65,535 bound parameters per statement, and `receipts` (41 columns) hit that limit at a chunk size that worked fine everywhere else. The command computes `65535 / column_count` per table automatically.

**Aborts on the first table that fails**, same discipline as everywhere else in this migration: a half-copied database must never be reported as successful.

**Verified locally as fully equivalent to the pgloader path**: same 967,446 rows, same 108/108 table match, same 14/14 financial totals, same 153 FKs with the same 55 `NOT VALID`, both previously-lost tables (`notifications`, `print_receipt_cache`) intact. Slower — 76s vs pgloader's 17s for the same dataset — but that is not a concern at production scale within a maintenance window.

Usage is identical in spirit to the pgloader step it replaces:

```bash
php artisan db:pg-constraints dump
php artisan db:pg-constraints drop
php artisan db:copy-mysql-to-pgsql
php artisan db:pg-constraints restore
php artisan db:verify-migration
```

Options: `--chunk=N` (upper bound, auto-reduced per table), `--only=table1,table2` (copy a subset, useful for testing), `--no-truncate` (skip truncating target tables first — they must already be empty).

---

## 9. Outstanding work

### 9.1 Phase 3 — application code rewrites (NOT STARTED)

~40 raw SQL sites across 15 files. The reporting pages will misbehave until these land. **None of this code is covered by any test today** — the suite runs on SQLite (see 9.2).

| # | Area | Sites | Change |
|---|---|---|---|
| a | JSON functions | `SalesByTaxTable.php:27-32` | `JSON_UNQUOTE(JSON_EXTRACT(taxes,"$[0].name"))` → `taxes::jsonb -> 0 ->> 'name'`; `JSON_LENGTH` → `jsonb_array_length`. Column is `longText`/`text`, so every access needs `::jsonb`. Guard `''` with `NULLIF` — `''::jsonb` throws where MySQL returned NULL. |
| b | Date/time parts | ~14 sites | `HOUR()`/`MONTH()`/`YEAR()` → `EXTRACT(... FROM ...)`; `DATE(x)` → `x::date`; `TIME(x)` → `x::time`. |
| b2 | **`GROUP BY` strictness** | every site in (b) | PostgreSQL requires grouping by the **expression**, not the alias. `->groupBy('hour')` after `selectRaw('HOUR(created_at) as hour')` works on MySQL and fails on PG. Needs `groupByRaw` or a subquery. |
| c | `GROUP_CONCAT` | `CheckDuplicateBarcodes.php:99-100` | → `string_agg(DISTINCT items.id::text, ',')`. |
| d | `?` in SELECT lists | `SalesByTaxTable.php:43-53`, `SalesByOutlet.php:126-132` | PG raises *"could not determine data type of parameter $n"*. Add casts or inline the trusted enum constants. |
| e | `LIKE` → `ILIKE` | ~16 sites | PG `LIKE` is case-**sensitive**; MySQL's collation is not. Every user-facing search silently stops matching. JSON-blob LIKE matches are case-exact by intent — leave those. |
| f | MySQL introspection | `FixNullUpdatedAt.php:47-51` | `SHOW TABLES` + `Tables_in_{db}` → `information_schema.tables`. |
| g | Raw interpolation | `InventoryResource.php:178` | `$direction` interpolated into `orderByRaw`. Pre-existing; whitelist to `asc`/`desc` while in the file. |

Files: `app/Filament/Customer/Widgets/SalesByTaxTable.php`, `SalesSummaryChart.php`, `SalesSummaryStatsOverview.php`, `SalesByPaymentTypeTable.php`, `app/Filament/Customer/Pages/SalesByOutlet.php`, `SalesByEmployee.php`, `SalesByCategory.php`, `app/Filament/Exports/SalesSummaryExporter.php`, `app/Console/Commands/CheckDuplicateBarcodes.php`, `app/Http/Controllers/api/v1/CustomerController.php`, and the Filament resources listed under (e).

### 9.2 Tests still run on SQLite

`phpunit.xml` / `.env.testing` use SQLite `:memory:`. SQLite will not validate any of the PostgreSQL SQL above. **Switch the test connection to PostgreSQL** — this is the mitigation for rewriting ~40 raw fragments with no safety net.

### 9.3 ⚠ Runtime behaviour change — delete flows

Independent of the migration path, foreign keys becoming real changes application behaviour on **delete**, and this has never happened before in this app:

- **92 `ON DELETE CASCADE` FKs will now actually cascade.** Deleting a `Sale` will delete its `sale_items`, where previously they were silently orphaned. Correct, but new — and it deletes rows at runtime.
- **42 `NO ACTION`/`RESTRICT` FKs will now raise errors** where MySQL silently permitted the delete. Admin flows deleting a `category`, `outlet`, or `staff` that still has children will throw.

**Exercise every delete path during Phase 3 verification.** This is the most likely source of runtime breakage after cutover, and it will not appear in any report diff.

### 9.4 Seeders — decide at the end of Stage A

`DatabaseSeeder` does nothing but call `SQLSeeder`, which replays the 104 `mysqldump` files in `database/seeders/default_data/`. That is a snapshot-restore mechanism, not seed logic, and every file is MySQL-only (backticks, `LOCK TABLES`, `/*!40000 */` directives, backslash escapes, `INSERT ... VALUES` with no column list).

Since real data arrives via pgloader, **none of it is on the critical path.** Options in order of preference:

1. **Delete it** — if nothing spins up fresh installs from these dumps, `default_data/` and `SQLSeeder` are dead weight that also carries real customer data in the repo.
2. Regenerate from PostgreSQL, only if a genuine consumer exists (new-tenant onboarding, CI fixtures, demo environment).
3. Fixing the existing files for PostgreSQL is the one option not worth taking.

`SQLSeeder.php:25,67` (`SET FOREIGN_KEY_CHECKS`) and `database/seeds/WorldTablesSeeder.php:16-33` (driver switch with no pgsql branch) are broken on PostgreSQL but only reachable via seeding — deferred behind this decision.

### 9.5 Unrelated repo issue

The staged `.gitignore` adds `/docker`, but the committed `docker-compose.yml` references `docker/app/Dockerfile` and `docker/nginx/default.conf` as its build context. **A fresh clone cannot `docker compose up`.** Fix by un-ignoring `docker/`. Independent of this migration.

`/docs` is also gitignored, so **this file will not be committed without `git add -f`** (the existing `docs/*.md` files predate the ignore rule).

### 9.6 `customers.phone_no` is not a unique field — schema correction

`database/migrations/2026_09_08_000001_drop_customers_phone_no_unique.php` drops
`customers_phone_no_unique`. This is a **permanent correction, not a temporary
drop.**

The `->unique()` in `2024_05_21_091756_create_customers_table.php` was a
mistake. `phone_no` has always held free text — the production `customers`
table contains values like `dvdvdvcvfv`, `ALI`, `( 2)`, `00000000`,
`0000000000`, `00000000000`, with obvious repeats — so the index was dropped
by hand on MySQL long ago and no migration recorded it. `db:audit-integrity`
reads MySQL's *actual* indexes, so it saw no uniqueness to check; a fresh
PostgreSQL schema re-created the index from the stale declaration and
`db:copy-mysql-to-pgsql` aborted on table `customers` with `23505
unique_violation`.

`2025_11_15_180528_remove_unique_from_phone_no_column.php` already removed the
identical erroneous `->unique()` from `users.phone_no`. That migration simply
missed `customers`; `2026_09_08_000001` finishes the job.

`email` **is** a real unique field on both tables — `users.email` and
`customers.email` were both checked (`GROUP BY email HAVING count(*) > 1`) and
are clean, so those indexes are kept.

If uniqueness on `phone_no` is ever actually wanted, it is a fresh product
decision requiring data cleanup first (normalise the column, resolve every
duplicate set, then add `$table->unique('phone_no')` — it will fail while any
duplicate remains) plus application-layer validation in `CustomerResource` and
the API `CustomerController`. Nothing in the migration path is holding a place
for it.

**Action — does not block the cutover.** Raise one low-priority question with
the business: *should customer phone numbers be enforced unique going forward?*

- **No** (expected — matches the data and the earlier `users.phone_no`
  decision): nothing to do, `2026_09_08_000001` stands as the final state.
- **Yes**: schedule the data-cleanup task above for after Stage B. The
  migration still ships as-is for now so the cutover is not held up.

---

## 10. Stage B — production cutover (not started)

Three Stage A decisions are hard to reverse later:

- **Database collation is fixed at `initdb`.** MySQL's `utf8mb4_unicode_ci` sorts case-insensitively; PostgreSQL sorts by the database collation. Item and customer list ordering will visibly change. Whatever is chosen locally must match the remote database, or dev and production will sort differently.
- **The `jsonb` conversion decision (9.1a)** propagates into the Stage B load.
- **Phase 0's audit must stay a re-runnable command**, because production data needs the same treatment — production will have orphans the local copy does not.

Security items still owed at Stage B:

1. `DB_SSLMODE=verify-full` with a pinned CA. `prefer` and `require` both accept a MITM.
2. Database port never published — private subnet with an IP allowlist.
3. Fresh credentials generated at provisioning; do not reuse the MySQL or local `mts` password.
4. Restore-**tested** MySQL backup before the window, plus PITR/WAL archiving proven before go-live.
5. **Connection pooling.** This project runs Laravel Octane, which holds persistent connections. PostgreSQL's process-per-connection model plus Octane workers exhausts `max_connections` faster than MySQL did — PgBouncer (transaction mode) is a requirement, not an optimisation.
6. Non-superuser application role. The local `mts` user is the container's bootstrap superuser; production must not copy that.
7. `REVOKE CREATE ON SCHEMA public FROM PUBLIC;`

Sequence: provision → restore a production dump locally → re-run `db:audit-integrity` against it → rehearse the load end-to-end **twice, timed** (the timing determines the announced downtime window) → cutover: read-only → final dump → load → verify → flip `.env` → smoke test.

**Rollback:** trivial in Stage A (`.env` edit + `git checkout`). Not trivial in Stage B — a full cut means rollback requires reverting the deploy *and* replaying any PostgreSQL writes since cutover. Keep the write window short, and decide the rollback deadline in advance.
