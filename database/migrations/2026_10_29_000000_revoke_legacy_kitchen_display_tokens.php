<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kitchen_display_tokens') || ! Schema::hasTable('personal_access_tokens')) {
            return;
        }

        DB::transaction(function (): void {
            $tokenIds = DB::table('kitchen_display_tokens')
                ->whereNull('revoked_at')
                ->whereNotNull('personal_access_token_id')
                ->pluck('personal_access_token_id');

            DB::table('personal_access_tokens')->whereIn('id', $tokenIds)->delete();
            DB::table('kitchen_display_tokens')->whereNull('revoked_at')->update([
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        // Revoked credentials cannot be restored safely.
    }
};
