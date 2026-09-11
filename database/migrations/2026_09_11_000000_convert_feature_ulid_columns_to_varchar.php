<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * ULID columns are created by Laravel as char(26). MySQL trims trailing
     * spaces from CHAR on retrieval, but PostgreSQL keeps the blank padding,
     * so after the MySQL -> PostgreSQL migration feature_id values come back
     * padded to 26 characters. Convert them to varchar(26) and trim the data.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE company_feature DROP CONSTRAINT IF EXISTS company_feature_feature_id_foreign');

        DB::statement('ALTER TABLE features ALTER COLUMN id TYPE varchar(26)');
        DB::statement('ALTER TABLE company_feature ALTER COLUMN feature_id TYPE varchar(26)');

        DB::statement('UPDATE features SET id = TRIM(id)');
        DB::statement('UPDATE company_feature SET feature_id = TRIM(feature_id) WHERE feature_id IS NOT NULL');

        DB::statement('ALTER TABLE company_feature ADD CONSTRAINT company_feature_feature_id_foreign FOREIGN KEY (feature_id) REFERENCES features(id) ON DELETE CASCADE ON UPDATE CASCADE');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE company_feature DROP CONSTRAINT IF EXISTS company_feature_feature_id_foreign');

        DB::statement('ALTER TABLE features ALTER COLUMN id TYPE char(26)');
        DB::statement('ALTER TABLE company_feature ALTER COLUMN feature_id TYPE char(26)');

        DB::statement('ALTER TABLE company_feature ADD CONSTRAINT company_feature_feature_id_foreign FOREIGN KEY (feature_id) REFERENCES features(id) ON DELETE CASCADE ON UPDATE CASCADE');
    }
};
