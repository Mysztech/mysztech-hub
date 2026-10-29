<?php

use App\Models\KitchenDisplay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('deleting a kitchen display removes its legacy delivery data', function () {
    $displayId = (string) Str::ulid();
    $ticketId = (string) Str::ulid();
    $now = now();

    DB::table('kitchen_displays')->insert([
        'id' => $displayId,
        'outlet_id' => (string) Str::ulid(),
        'pos_device_id' => (string) Str::ulid(),
        'device_id' => (string) Str::uuid(),
        'name' => 'Deletion Test Display',
        'host' => '127.0.0.1',
        'port' => 34059,
        'department_ids' => json_encode([(string) Str::ulid()], JSON_THROW_ON_ERROR),
        'pairing_status' => 'paired',
        'pairing_nonce_hash' => hash('sha256', 'nonce'),
        'pairing_code_hash' => password_hash('123456', PASSWORD_BCRYPT),
        'pairing_expires_at' => $now->copy()->addMinutes(10),
        'is_enabled' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $personalTokenId = DB::table('personal_access_tokens')->insertGetId([
        'tokenable_type' => 'App\\Models\\User',
        'tokenable_id' => 1,
        'name' => 'legacy-kds-test',
        'token' => hash('sha256', 'legacy-kds-test-token'),
        'abilities' => '["kitchen-display:access"]',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('kitchen_display_tokens')->insert([
        'kitchen_display_id' => $displayId,
        'personal_access_token_id' => $personalTokenId,
        'token_hash' => hash('sha256', 'legacy-kds-mapping'),
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('kitchen_tickets')->insert([
        'id' => $ticketId,
        'kitchen_display_id' => $displayId,
        'sale_id' => (string) Str::ulid(),
        'department_id' => (string) Str::ulid(),
        'revision' => 1,
        'payload_hash' => hash('sha256', '{}'),
        'payload' => '{}',
        'status' => 'queued',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    DB::table('kitchen_ticket_events')->insert([
        'kitchen_ticket_id' => $ticketId,
        'event' => 'created',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    KitchenDisplay::query()->findOrFail($displayId)->deletePermanently();

    expect(DB::table('kitchen_displays')->where('id', $displayId)->exists())->toBeFalse()
        ->and(DB::table('kitchen_display_tokens')->where('kitchen_display_id', $displayId)->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->where('id', $personalTokenId)->exists())->toBeFalse()
        ->and(DB::table('kitchen_tickets')->where('id', $ticketId)->exists())->toBeFalse()
        ->and(DB::table('kitchen_ticket_events')->where('kitchen_ticket_id', $ticketId)->exists())->toBeFalse();
});
