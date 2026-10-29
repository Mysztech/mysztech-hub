<?php

use App\Models\Company;
use App\Models\DepartmentPrinter;
use App\Models\KitchenDisplay;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('pairing admin endpoints persist and return the fixed POS LAN port', function () {
    $continentId = DB::table('world_continents')->insertGetId(['name' => 'Test Continent', 'code' => 'TC']);
    $countryId = DB::table('world_countries')->insertGetId([
        'continent_id' => $continentId, 'name' => 'Testland', 'has_division' => false,
    ]);
    $divisionId = DB::table('world_divisions')->insertGetId([
        'country_id' => $countryId, 'name' => 'Test Division', 'has_city' => false,
    ]);
    $cityId = DB::table('world_cities')->insertGetId([
        'country_id' => $countryId, 'division_id' => $divisionId, 'name' => 'Test City',
    ]);

    $company = Company::withoutGlobalScopes()->create([
        'world_country_id' => $countryId, 'name' => 'Kitchen Display Test Co', 'license_key' => 'KDS-PORT-TEST',
    ]);
    $outlet = Outlet::withoutGlobalScopes()->create([
        'company_id' => $company->id, 'name' => 'Test Outlet', 'address' => '1 Test Street',
        'postcode' => '10000', 'world_country_id' => $countryId,
        'world_division_id' => $divisionId, 'world_city_id' => $cityId,
    ]);
    $posDevice = PosDevice::withoutGlobalScopes()->create([
        'outlet_id' => $outlet->id, 'name' => 'Main POS', 'is_active' => true,
    ]);
    $department = DepartmentPrinter::withoutGlobalScopes()->create([
        'company_id' => $company->id, 'name' => 'Kitchen', 'categories' => [],
    ]);
    $user = User::factory()->create();
    $staff = Staff::withoutGlobalScopes()->create(['user_id' => $user->id, 'company_id' => $company->id]);
    $staff->outlets()->attach($outlet->id);
    Sanctum::actingAs($user);

    $headers = ['pos-device-id' => $posDevice->id];
    $response = $this->withHeaders($headers)->postJson('/api/v2/kitchen-displays/pair/start', [
        'display_id' => (string) Str::uuid(),
        'name' => 'Kitchen Display',
        'host' => '192.168.1.15',
        'port' => 8080,
        'outlet_id' => $outlet->id,
        'department_ids' => [$department->id],
        'nonce' => 'test-pairing-nonce',
        'code' => '123456',
    ])->assertCreated()
        ->assertJsonPath('data.host', '192.168.1.15')
        ->assertJsonPath('data.port', 8080);

    $displayId = $response->json('data.id');
    $this->assertDatabaseHas('kitchen_displays', [
        'id' => $displayId, 'host' => '192.168.1.15', 'port' => 8080,
    ]);

    $this->getJson('/api/v2/kitchen-displays?outlet_id='.$outlet->id)
        ->assertOk()
        ->assertJsonPath('data.0.host', '192.168.1.15')
        ->assertJsonPath('data.0.port', 8080);

    $this->patchJson("/api/v2/kitchen-displays/{$displayId}", [
        'host' => '192.168.1.20',
        'port' => 8080,
    ])->assertOk()
        ->assertJsonPath('data.host', '192.168.1.20')
        ->assertJsonPath('data.port', 8080);

    $this->assertDatabaseHas('kitchen_displays', [
        'id' => $displayId, 'host' => '192.168.1.20', 'port' => 8080,
    ]);
});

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
