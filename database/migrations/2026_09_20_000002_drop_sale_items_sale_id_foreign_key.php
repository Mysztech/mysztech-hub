<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A POS device syncs offline, so a sale's items can reach the server before
     * the sale itself. With sale_items.sale_id referencing sales.id the
     * database rejected such an item ("Key (sale_id)=(...) is not present in
     * table sales"); the change stayed queued, and any update to the same item
     * that arrived meanwhile found "row not found" and was dropped.
     *
     * The foreign key is removed so items can be created in any order. It was
     * ON DELETE CASCADE, so nothing cascades from a sale to its items any
     * more: Sale::deleting() and the mass-delete paths (OutletObserver,
     * OutletSalesResetService) now delete the items themselves.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Look the constraint up instead of trusting its generated name.
        foreach ($this->saleIdForeignKeys() as $constraint) {
            DB::statement('ALTER TABLE sale_items DROP CONSTRAINT IF EXISTS "'.str_replace('"', '""', $constraint).'"');
        }
    }

    /**
     * Restores the key as it was (cascading). NOT VALID so it does not fail on
     * items that were created without a sale in the meantime; it is enforced
     * for new rows from here on.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || $this->saleIdForeignKeys() !== []) {
            return;
        }

        DB::statement(
            'ALTER TABLE sale_items ADD CONSTRAINT sale_items_sale_id_foreign '
            .'FOREIGN KEY (sale_id) REFERENCES sales (id) ON DELETE CASCADE ON UPDATE CASCADE NOT VALID'
        );
    }

    /**
     * @return array<int, string>
     */
    private function saleIdForeignKeys(): array
    {
        return array_map(
            fn (object $row): string => $row->conname,
            DB::select(<<<'SQL'
                SELECT c.conname
                FROM pg_constraint c
                JOIN pg_class child ON child.oid = c.conrelid
                JOIN pg_class parent ON parent.oid = c.confrelid
                JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = ANY (c.conkey)
                WHERE c.contype = 'f'
                  AND child.relname = 'sale_items'
                  AND parent.relname = 'sales'
                  AND a.attname = 'sale_id'
                  AND child.relnamespace = current_schema()::regnamespace
            SQL),
        );
    }
};
