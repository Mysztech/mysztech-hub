<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The `type` column was created via $table->enum('type', ['in', 'out',
 * 'adjustment']), which on Postgres compiles to a varchar column plus a
 * CHECK constraint restricted to those three string literals.
 *
 * But TransactionTypeEnum (Spatie\Enum) is backed by integers (In=1, Out=2,
 * Adjustment=3), and its Eloquent cast writes ->value on save -- i.e. the
 * app has only ever written the raw integer, never the string label. Both
 * app code (InventoryTransactionObserver's "raw value from POS sync"
 * handling) and the POS sync payloads themselves treat 1/2/3 as the wire
 * format, so that's the true contract -- not the migration's string labels.
 *
 * On MySQL this worked by accident: MySQL's ENUM column accepts an integer
 * as a 1-based positional index and silently stores/returns the matching
 * string, so inserting 2 became 'out' with no error. Postgres has no such
 * behavior -- it just casts the integer to text ('2') and the CHECK
 * constraint rejects it since '2' isn't in ('in','out','adjustment').
 *
 * Fix: broaden the check constraint to also accept the stringified integer
 * values actually being written, rather than rewriting the enum (which
 * would break the established POS sync wire format) or touching existing
 * rows (unknown whether any were bulk-copied in with the string form).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE inventory_transactions DROP CONSTRAINT inventory_transactions_type_check');
        DB::statement("ALTER TABLE inventory_transactions ADD CONSTRAINT inventory_transactions_type_check CHECK (type IN ('in', 'out', 'adjustment', '1', '2', '3'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE inventory_transactions DROP CONSTRAINT inventory_transactions_type_check');
        DB::statement("ALTER TABLE inventory_transactions ADD CONSTRAINT inventory_transactions_type_check CHECK (type IN ('in', 'out', 'adjustment'))");
    }
};
