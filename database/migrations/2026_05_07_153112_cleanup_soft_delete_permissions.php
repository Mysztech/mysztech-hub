<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Remove soft delete related permissions
        DB::table('permissions')
            ->where('name', 'like', '%restore%')
            ->orWhere('name', 'like', '%force_delete%')
            ->delete();
        
        // Also remove from role_has_permissions pivot
        DB::table('role_has_permissions')
            ->whereNotIn('permission_id', function ($query) {
                $query->select('id')->from('permissions');
            })
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Cannot restore deleted permissions
    }
};
