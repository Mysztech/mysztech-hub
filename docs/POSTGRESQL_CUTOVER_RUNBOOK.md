# PostgreSQL Cutover Runbook — Production

## Scripted checks

Two tools do most of what this runbook describes by hand — use them instead of eyeballing output:

- **`php artisan db:preflight [--post-load]`** — read-only readiness gate. Checks connections, scans `app/` for MySQL-only SQL, checks the test config, migration status, schema parity, the pgloader auth plugin, and (`--post-load`) sequences and constraint state. Non-zero exit on any blocking issue.
- **`scripts/pg-migrate.sh [--yes] [--verify-only]`** — runs the whole load pipeline (schema → dump constraints → drop → pgloader → restore → verify → post-load preflight) and **aborts on the first failed step**. `--verify-only` runs just the checks against whatever is already loaded, changing nothing. Exit codes: `0` load verified and app preflight-clean, `1` a step failed (data-level problem, do not proceed), `3` the load itself is verified but the app is not yet cutover-ready (Phase 3 / test config) — see §0 below.

Run `db:preflight` on its own, often, throughout Phase 3 to track progress. Run `pg-migrate.sh --verify-only` any time to re-check an already-loaded database without touching it.

Step-by-step procedure for migrating **live** production data from MySQL 8.0 to PostgreSQL 16.

Companion to [POSTGRESQL_MIGRATION.md](POSTGRESQL_MIGRATION.md), which records what was already done locally (Stage A).

**Assumptions confirmed for this environment:**
- Production MySQL and the new PostgreSQL are reachable from the same network/VPC — pgloader runs once, directly, with no dump file carrying customer data between hosts.
- A short scheduled maintenance window is acceptable (the POS is offline during it).

**Measured baseline:** the local rehearsal loaded 967,446 rows in 17 seconds. Production is larger, but this is a minutes-scale operation, not hours. **The rehearsal in §2 gives you the real number — do not announce a window before then.**

---

## 0. Prerequisite gate — DO NOT SCHEDULE A CUTOVER UNTIL ALL OF THIS IS TRUE

The data migration is solved and rehearsed. The application on top of it is not. As of this writing **37 MySQL-only SQL sites and 21 `LIKE` sites remain unrewritten**.

Cutting over before these are done means: every sales report throws, and **every search box silently returns nothing** — no error, just wrong results.

- [ ] `php artisan db:preflight` exits 0 (this is the automated form of the two checks below plus the tooling/schema/sequence/constraint checks)
- [ ] Phase 3 code rewrites complete (§9.1 of the migration doc) — JSON operators, `EXTRACT`, `GROUP BY` expressions, `string_agg`, `ILIKE`, `information_schema`
- [ ] Test suite switched from SQLite to PostgreSQL and green
- [ ] Every report diffed side by side, MySQL vs PostgreSQL, same date ranges, **identical numbers**
- [ ] **Delete flows exercised.** 92 `ON DELETE CASCADE` constraints will now actually cascade and 42 `RESTRICT` will now actually throw. This has never happened in this app's history and will not show up in any report diff.
- [ ] Every search field manually exercised (the `LIKE`→`ILIKE` regression is silent)
- [ ] Staff notified of the window; POS operators know the system will be down

---

## 1. Provisioning (ahead of time, no downtime)

### 1.1 Create the database

> **The collation is fixed at `initdb` and cannot be changed later without a full reindex.** It must match what Stage A used, or dev and production will sort lists differently and you will chase phantom bugs.

```sql
CREATE DATABASE mts_pos
  LC_COLLATE = '<same as staging>'
  LC_CTYPE   = '<same as staging>'
  TEMPLATE   = template0;
```

### 1.2 Application role — not a superuser

The local `mts` user is the container's bootstrap superuser. **Production must not copy that.**

```sql
CREATE ROLE mts_app LOGIN PASSWORD '<generated at provisioning, stored in secret store>';
GRANT CONNECT ON DATABASE mts_pos TO mts_app;
GRANT USAGE ON SCHEMA public TO mts_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO mts_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO mts_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public
  GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO mts_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public
  GRANT USAGE, SELECT ON SEQUENCES TO mts_app;

REVOKE CREATE ON SCHEMA public FROM PUBLIC;
```

A separate, temporary elevated role runs the migration (it needs DDL for the schema and constraints). **Drop it after cutover.**

### 1.3 TLS and network

- `DB_SSLMODE=verify-full` with a pinned CA bundle. `prefer` and `require` both accept a MITM.
- Database port never published publicly — private subnet, IP allowlist.

### 1.4 Connection pooling — required, not optional

This project runs **Laravel Octane**, which holds persistent connections. PostgreSQL uses a process per connection and will exhaust `max_connections` far sooner than MySQL did.

- PgBouncer in **transaction** mode.
- Verify nothing depends on session-level state (`LOCK`s held across requests, session variables, advisory locks).
- `StockAdjustmentForm.php:143` uses `lockForUpdate()` — confirm it behaves under transaction pooling.

### 1.5 Backups before go-live

PITR / WAL archiving configured **and a restore proven** before cutover, not after.

---

## 2. Rehearsal — run this at least twice

This is the step that produces your real downtime number. Do not skip it, and do not rehearse against your local dataset — production has more data and **more orphans**.

1. Restore a recent production MySQL dump into a scratch MySQL on the same network.
2. Audit it:
   ```bash
   php artisan db:audit-integrity --connection=mysql
   ```
   **Expect more than the 55 constraints found locally.** Record the number; it is the count you should see again at cutover.
3. Time the full load:
   ```bash
   time ./scripts/pg-migrate.sh --yes
   ```
   This runs §3.4–§3.8 in one shot and aborts on the first failed step — a non-zero exit here means do not proceed, not "investigate and continue." Exit code `3` (data verified, app not preflight-clean) is expected until Phase 3 is done; exit `1` means a real data-level failure.
4. Point a staging app at the result and smoke test properly (§3.9).
5. Repeat. The second run should match the first — if timings or counts move, find out why before proceeding.

**Announce the maintenance window as the measured time × 3**, to leave room for verification and an unhurried decision to roll back.

---

## 3. Cutover

Times are indicative; substitute your measured values from §2.

### 3.1 Stop writes — T+0

```bash
php artisan down --render="errors::503"
```

Then stop everything else that writes:

```bash
# supervisor / systemd names will differ
supervisorctl stop octane queue-worker scheduler reverb
```

**Confirm writes have actually stopped** — do not trust the commands:

```sql
SELECT MAX(created_at) FROM receipts;   -- run twice, 30s apart; must not change
SHOW PROCESSLIST;                       -- no application connections doing writes
```

> POS devices may buffer offline and sync later. Confirm with operations that no terminal is mid-transaction.

### 3.2 Final MySQL backup — this is your rollback point

```bash
mysqldump -h <prod-mysql> -u <user> -p \
  --single-transaction --routines --triggers --hex-blob \
  mts_pos > mts_pos_cutover_$(date +%Y%m%d_%H%M).sql
```

Verify it is non-empty and the tail contains `Dump completed`. **Do not proceed on an unverified backup.**

### 3.3 Read-only source user for pgloader

Production MySQL almost certainly defaults to `caching_sha2_password`, which pgloader's driver cannot negotiate. Create a least-privilege user with the native plugin:

```sql
CREATE USER 'pgloader'@'%' IDENTIFIED WITH mysql_native_password BY '<generated>';
GRANT SELECT, SHOW VIEW ON mts_pos.* TO 'pgloader'@'%';
FLUSH PRIVILEGES;
```

> If the production server has `mysql_native_password` disabled entirely, it must be enabled for the window (`--default-authentication-plugin=mysql_native_password` requires a restart — do this **before** the window, not during it).

**Drop this user immediately after cutover.**

### 3.4–3.8 Build, load and verify — run the script

Update `docker/pgloader/mts_pos.load` with production hosts and credentials first (see §5 — do not commit them), with `.env` already pointing at the new PostgreSQL, then run as the elevated migration role:

```bash
./scripts/pg-migrate.sh --yes
```

This performs, in order, and **aborts on the first failed step** (`set -e` under the hood — nothing is skipped or continued past silently):

1. `php artisan migrate:fresh --force` — build the schema. (`db:preflight` runs first too, non-fatally, so you see Phase 3/test-config status even though it doesn't block a load.)
2. `php artisan db:pg-constraints dump` — record all 153 definitions. **Hard prerequisite**: nothing proceeds without this, because dropping constraints without a record is unrecoverable.
3. `php artisan db:pg-constraints drop`
4. pgloader, via Docker on the same network as the target container.
5. `php artisan db:pg-constraints restore` — re-add as `NOT VALID`, auto-promote the clean ones. **Existing rows are kept, new writes are enforced. Nothing is deleted.**
6. `php artisan db:verify-migration` — row counts and financial totals, MySQL vs PostgreSQL.
7. `php artisan db:preflight --post-load` — sequences and constraint state.

**Exit codes:** `0` = fully verified and cutover-ready. `3` = data verified but the app is not preflight-clean (expected until Phase 3 is complete — do not proceed to §3.9). `1` = **a step failed. STOP. Do not flip the application. Go to §4.**

> Never trust pgloader's own summary line alone. A per-table error count of 1 can mean *every row in that table was rejected* — this is exactly how `print_receipt_cache` (3,051 rows) and `notifications` (175 rows) were silently lost during the local rehearsal. The script treats any reported pgloader error as fatal and fails the whole run before verification even runs.

**Manually, the same checks look like:**

```bash
php artisan migrate:status | grep -i pending    # must be empty
```
```sql
SELECT count(*) FROM information_schema.tables
  WHERE table_schema='public' AND table_type='BASE TABLE';   -- expect 109
```
```sql
-- sequence sanity, in addition to db:verify-migration's row/total checks
BEGIN;
INSERT INTO permissions (name, guard_name, created_at, updated_at)
VALUES ('cutover_probe','web',now(),now()) RETURNING id;
ROLLBACK;
```

> Sequence desync is the most common post-migration production failure — non-ULID tables (`permissions`, `imports`, `exports`, the Spatie tables) throw duplicate-key errors on first write. `db:preflight --post-load` checks every sequence against its column maximum; the script runs it automatically at the end.

Compare the reported `NOT VALID` constraint count against the §2 rehearsal number. A significant difference means the data changed since the rehearsal — investigate before continuing to §3.9.

### 3.9 Switch the application over

```bash
# .env
DB_CONNECTION=pgsql
DB_HOST=<prod-pg-host>
DB_PORT=5432
DB_DATABASE=mts_pos
DB_USERNAME=mts_app
DB_PASSWORD=<from secret store>
DB_SSLMODE=verify-full
```

```bash
php artisan config:clear && php artisan config:cache
supervisorctl start octane queue-worker scheduler reverb
```

Smoke test **before** lifting maintenance mode:

- [ ] Log in (admin panel and customer panel)
- [ ] Open a shift, take a sale, complete payment, print/preview a receipt
- [ ] Open every report: sales summary, by tax, by payment type, by outlet, by employee, by category
- [ ] Use a **search box** — item, customer, inventory (this is where the silent `ILIKE` regression shows)
- [ ] **Delete something** with children (a category with items) — confirm cascade/restrict behaves as intended
- [ ] Notifications bell loads (this was the `text ->> unknown` failure)
- [ ] Trigger a queued job and confirm it processes

### 3.10 Go live

```bash
php artisan up
```

Drop the temporary elevated PostgreSQL role and the MySQL `pgloader` user.

---

## 4. Rollback

**Before §3.9** — free. Nothing has been written to PostgreSQL by the app. Restart MySQL services, `php artisan up`, investigate offline.

**After §3.9** — costly. This is a full cut with no dual-driver fallback, so rollback requires reverting the deploy **and** replaying every write made to PostgreSQL since go-live.

- Decide the rollback deadline **in advance** — after N hours of production writes, fixing forward is cheaper than rolling back.
- Keep production MySQL running **read-only** for a defined period afterwards.
- Do not delete the §3.2 dump until you are confident.

---

## 5. Handling credentials

`docker/pgloader/mts_pos.load` contains database credentials in plaintext.

- The committed copy holds **local dev credentials only**.
- For production, copy it outside the repo, fill in real credentials, and delete it after the window.
- Never commit production credentials. `/docker` is currently gitignored, which conveniently means a modified copy will not be staged — but **do not rely on that**; verify with `git status` before every commit.
- Rotate the PostgreSQL app password at provisioning; do not reuse the MySQL password or any Stage A password.

---

## 6. Post-cutover monitoring

For at least a week:

- **FK violations on new writes.** The `NOT VALID` constraints now enforce inserts and updates. Code paths that MySQL silently permitted will start throwing — this is the constraint doing its job, but expect bug reports.
- **Delete-flow errors.** `RESTRICT` violations from admin screens deleting parents with children.
- **Connection-count saturation.** Watch `max_connections` against Octane workers and PgBouncer pool size.
- **Slow queries.** PostgreSQL's planner differs and there is no MySQL query cache. `EXPLAIN ANALYZE` the receipt and report queries against production-sized data; expect to add indexes PostgreSQL wants that MySQL did not need.
- **Sort order complaints.** Collation differences change list ordering — user-visible, not data-damaging.

### Promoting NOT VALID constraints later

The orphans are preserved, not fixed. When the business is ready to clean up a given set:

```bash
php artisan db:audit-integrity --connection=<mysql archive>   # or query PG directly
```

Once a constraint's orphans are resolved:

```sql
ALTER TABLE <table> VALIDATE CONSTRAINT <constraint>;
```

This runs online, takes a lock only briefly, and can be done one constraint at a time with no migration pressure.

---

## 7. Decommissioning MySQL

Only after a defined stability period:

- [ ] Remove the `mysql` and `mariadb` blocks from `config/database.php`
- [ ] Remove the `DB_MYSQL_*` keys from `.env` and `.env.example`
- [ ] Remove the `mysql` service, `mysql_data` volume and `depends_on` from `docker-compose.yml`
- [ ] Remove `--default-authentication-plugin=mysql_native_password` (it goes with the service)
- [ ] Decide the fate of `SQLSeeder` + `database/seeders/default_data/` (§9.4 of the migration doc — most likely delete; they carry real customer data in the repo)
- [ ] Archive the final MySQL dump per your data-retention policy
