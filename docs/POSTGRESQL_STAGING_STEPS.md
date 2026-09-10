# Staging Migration — Simple Steps (Laravel Cloud)

For running the MySQL → PostgreSQL migration on **staging-v3**, where you only have the Commands console (`php artisan ...`) — no Docker, no pgloader.

Uses `db:copy-mysql-to-pgsql` instead of pgloader — a pure-PHP replacement, tested locally to produce an identical result (see [POSTGRESQL_MIGRATION.md](POSTGRESQL_MIGRATION.md) §8a).

**Every command below goes in the Commands box, one at a time. Read the output before running the next one.**

---

## Step 0 — Deploy the code

Deploy branch `dian-md/migrate-postgresql` to staging-v3. None of the commands below exist there until this is done.

## Step 1 — Check the environment variables

In staging-v3 → Settings → Environment Variables, confirm **both** of these are set:

**PostgreSQL (the app's main connection):**
```
DB_CONNECTION=pgsql
DB_HOST=<staging postgres host>
DB_PORT=5432
DB_DATABASE=<staging postgres db>
DB_USERNAME=<staging postgres user>
DB_PASSWORD=<staging postgres password>
```

**MySQL (the source — only needed during the migration):**
```
DB_MYSQL_HOST=<staging mysql host>
DB_MYSQL_PORT=3306
DB_MYSQL_DATABASE=<staging mysql db>
DB_MYSQL_USERNAME=<staging mysql user>
DB_MYSQL_PASSWORD=<staging mysql password>
```

If `DB_MYSQL_*` is missing, add it and redeploy before continuing — the verify and audit steps can't reach the source without it.

## Step 2 — Check readiness

```
php artisan db:preflight
```

This will report Phase 3 issues (MySQL-only SQL still in the app, `LIKE` sites, tests on SQLite) — **expected right now, not blocking.** It's just visibility. Confirm the "Connections" and "Schema" sections show both databases reachable.

## Step 3 — Build the schema

```
php artisan migrate --force
```

Check the output ends cleanly — no `FAIL`.

## Step 4 — Record and drop foreign keys

```
php artisan db:pg-constraints dump
```

Wait for it to say `153 foreign key(s) written` (or however many staging has) before continuing — this step is a hard prerequisite.

```
php artisan db:pg-constraints drop
```

## Step 5 — Copy the data

```
php artisan db:copy-mysql-to-pgsql
```

This is the pgloader replacement. It will print one line per table as it copies, then a summary line like:

```
Done: 967446 row(s) across 108 table(s) in 76.2s.
```

**If it says `FAILED on table [...]` instead — stop.** It aborts on the first failure by design, so nothing is half-copied. Copy the error message and check it against known issues in [POSTGRESQL_MIGRATION.md](POSTGRESQL_MIGRATION.md) §5, or come back with the exact message.

## Step 6 — Restore foreign keys

```
php artisan db:pg-constraints restore
```

Expect a message like `98 constraint(s) fully validated` and a list of ones that stayed `NOT VALID` — **that's expected**, not an error. It means existing data with old orphaned references is kept as-is, while all new writes are now checked. Nothing is deleted.

## Step 7 — Verify

```
php artisan db:verify-migration
```

This is the pass/fail gate. You want to see:

```
All tables match. <N> rows total.
...
Verified: row counts and financial totals are identical across both databases.
```

**If it reports any table with fewer rows in PostgreSQL, or any financial total that differs — stop and do not proceed.** That's data loss, not a warning.

## Step 8 — Final check

```
php artisan db:preflight --post-load
```

Same as Step 2, plus sequence and constraint checks. Still expected to flag Phase 3 issues at this point — that's the reminder that the **data** is migrated but the **app** isn't cutover-ready yet (see the gate in [POSTGRESQL_CUTOVER_RUNBOOK.md](POSTGRESQL_CUTOVER_RUNBOOK.md) §0).

---

## If something goes wrong

- **A step fails partway** — the database is left in an intermediate state. Just start again from Step 3 (`migrate:fresh --force` if you want a truly clean rebuild, or `migrate --force` if the schema step already succeeded).
- **`db:copy-mysql-to-pgsql` fails on one specific table** — it stops immediately rather than continuing with a partial copy. Nothing after that table was touched; tables before it were already copied. Re-run from Step 3 for a clean result once the cause is fixed.
- **Not sure if something actually finished** — run `php artisan db:verify-migration` again any time. It's read-only and safe to run repeatedly.

## After this works on staging

This is **not** a production cutover — it's a rehearsal. Before touching production:

1. Finish Phase 3 (the ~37 MySQL-only SQL sites — `db:preflight` lists them by file).
2. Switch the test suite from SQLite to PostgreSQL.
3. Diff every report page, MySQL vs PostgreSQL, on staging.
4. Exercise delete flows (foreign keys now actually cascade/restrict — untested territory, see §9.3 of the migration doc).
5. Only then follow [POSTGRESQL_CUTOVER_RUNBOOK.md](POSTGRESQL_CUTOVER_RUNBOOK.md) for the real production window.

## Stale unique indexes dropped during the migration

`migrate` re-creates unique indexes from stale `->unique()` declarations that were dropped by hand on MySQL production, so the copy hits `23505 unique_violation`. Each is dropped again with a migration:

- **`customers_phone_no_unique`** — `2026_09_08_000001_drop_customers_phone_no_unique.php`. `phone_no` holds free text with repeats; it was never really a unique field. This is a permanent schema correction that finishes what `2025_11_15_180528` did for `users.phone_no` — not a temporary drop. See §9.6 of [POSTGRESQL_MIGRATION.md](POSTGRESQL_MIGRATION.md). `email` is a genuine unique field and is kept.

If the copy aborts on another table with `unique constraint`, check whether that index still exists on the MySQL source. If it was dropped there (`SHOW INDEX FROM <table>`) and the duplicates are real, add a matching drop migration and note it here.
