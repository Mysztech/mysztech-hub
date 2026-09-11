<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The original create_page_items_table migration never defined a primary
 * key column, so `page_items` has no `id` column in the database even
 * though the PageItem model uses HasUlids and every query/observer/sync
 * path assumes one exists (e.g. `where('id', ...)`). This was silently
 * broken until a Postgres query surfaced it: SQLSTATE[42703] column "id"
 * does not exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The backfill below addresses existing rows via Postgres's ctid,
        // which has no MySQL equivalent. Production runs on the pgsql
        // connection (see config/database.php); skip elsewhere, matching
        // the convention used by other pgsql-only migrations in this repo.
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('page_items', function (Blueprint $table) {
            $table->ulid('id')->nullable();
        });

        // No other table has a foreign key into page_items.id (it never existed
        // until now), so the specific value backfilled onto each pre-existing
        // row is arbitrary -- it only needs to be unique. ctid addresses each
        // physical row exactly once, regardless of duplicate column values.
        DB::table('page_items')->whereNull('id')->select('ctid')->orderBy('ctid')->cursor()
            ->each(function ($row) {
                DB::update('update page_items set id = ? where ctid = ?::tid', [(string) Str::ulid(), $row->ctid]);
            });

        Schema::table('page_items', function (Blueprint $table) {
            $table->ulid('id')->nullable(false)->change();
            $table->primary('id');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('page_items', function (Blueprint $table) {
            $table->dropPrimary(['id']);
            $table->dropColumn('id');
        });
    }
};
