<?php

use App\Enums\PermissionEnum;
use App\Filament\Customer\Resources\Staff\Pages\ListStaff;
use App\Filament\Customer\Resources\Timecards\Pages\ListTimecards;
use App\Models\Company;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StaffSession;
use App\Models\Timecard;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $continentId = DB::table('world_continents')->insertGetId([
        'name' => 'Test Continent',
        'code' => 'TC',
    ]);
    $countryId = DB::table('world_countries')->insertGetId([
        'continent_id' => $continentId,
        'name' => 'Testland',
        'has_division' => false,
    ]);
    $divisionId = DB::table('world_divisions')->insertGetId([
        'country_id' => $countryId,
        'name' => 'Test Division',
        'has_city' => false,
    ]);
    $cityId = DB::table('world_cities')->insertGetId([
        'country_id' => $countryId,
        'division_id' => $divisionId,
        'name' => 'Test City',
    ]);

    $this->company = Company::withoutGlobalScopes()->create([
        'world_country_id' => $countryId,
        'name' => 'Staff Session Test Co',
        'license_key' => 'STAFF-SESSION-TEST',
    ]);
    $this->outlet = Outlet::withoutGlobalScopes()->create([
        'company_id' => $this->company->id,
        'name' => 'Test Outlet',
        'address' => '1 Test Street',
        'postcode' => '10000',
        'world_country_id' => $countryId,
        'world_division_id' => $divisionId,
        'world_city_id' => $cityId,
    ]);
    $this->deviceA = PosDevice::withoutGlobalScopes()->create([
        'outlet_id' => $this->outlet->id,
        'name' => 'Device A',
        'is_active' => true,
    ]);
    $this->deviceB = PosDevice::withoutGlobalScopes()->create([
        'outlet_id' => $this->outlet->id,
        'name' => 'Device B',
        'is_active' => true,
    ]);

    $this->owner = User::factory()->create();
    $this->ownerToken = $this->owner->createToken('owner-session');
    $this->staffUser = User::factory()->create();
    $this->staff = Staff::withoutGlobalScopes()->create([
        'user_id' => $this->staffUser->id,
        'company_id' => $this->company->id,
        'pin' => '2468',
    ]);

    $permission = Permission::findOrCreate(PermissionEnum::AccessPOS()->value, 'web');
    $this->staffUser->givePermissionTo($permission);

    Filament::setCurrentPanel(Filament::getPanel('customer'));
});

function pinLogin(object $test, PosDevice $device)
{
    return $test->withHeaders([
        'Authorization' => 'Bearer '.$test->ownerToken->plainTextToken,
        'pos-device-id' => $device->id,
    ])->postJson('/api/v2/login-pin', ['pin' => '2468']);
}

test('attendance clock-out releases the POS session and lets the staff log in elsewhere', function () {
    $shift = Shift::withoutGlobalScopes()->create([
        'outlet_id' => $this->outlet->id,
        'pos_device_id' => $this->deviceA->id,
        'pos_device_name' => $this->deviceA->name,
        'opened_by' => $this->staff->id,
        'starting_cash' => 100,
    ]);
    $this->staff->update(['current_shift_id' => $shift->id]);

    $timecard = Timecard::withoutGlobalScopes()->create([
        'staff_id' => $this->staff->id,
        'outlet_id' => $this->outlet->id,
        'shift_id' => $shift->id,
        'clock_in' => now()->subHours(2),
    ]);

    pinLogin($this, $this->deviceA)->assertOk();

    $permission = Permission::findOrCreate(PermissionEnum::ManageEmployee()->value, 'web');
    $this->staffUser->givePermissionTo($permission);

    $future = now()->addMinute();

    Livewire::actingAs($this->staffUser)
        ->test(ListTimecards::class)
        ->callTableAction('clock_out', $timecard, [
            'clock_out_date' => $future->toDateString(),
            'clock_out_time' => $future->format('H:i'),
        ])
        ->assertHasTableActionErrors(['clock_out_time']);

    $clockOut = now()->subHour();

    Livewire::actingAs($this->staffUser)
        ->test(ListTimecards::class)
        ->callTableAction('clock_out', $timecard, [
            'clock_out_date' => $clockOut->toDateString(),
            'clock_out_time' => $clockOut->format('H:i'),
        ])
        ->assertHasNoTableActionErrors();

    expect($timecard->fresh()->clock_out)->toStartWith($clockOut->format('Y-m-d H:i'))
        ->and($this->staff->fresh()->current_shift_id)->toBeNull()
        ->and(StaffSession::query()->where('pos_device_id', $this->deviceA->id)->firstOrFail()->released_at)->not->toBeNull();

    pinLogin($this, $this->deviceB)->assertOk();
});

test('staff clock-out releases the staff token and clears its current shift assignment', function () {
    $shift = Shift::withoutGlobalScopes()->create([
        'outlet_id' => $this->outlet->id,
        'pos_device_id' => $this->deviceA->id,
        'pos_device_name' => $this->deviceA->name,
        'opened_by' => $this->staff->id,
        'starting_cash' => 100,
    ]);
    $this->staff->update(['current_shift_id' => $shift->id]);

    $staffToken = pinLogin($this, $this->deviceA)
        ->assertOk()
        ->json('data.access_token');

    $this->withHeaders([
        'Authorization' => 'Bearer '.$staffToken,
        'pos-device-id' => $this->deviceA->id,
    ])->postJson('/api/v2/staff-session/logout')
        ->assertOk()
        ->assertJsonPath('is_success', true)
        ->assertJsonPath('message', 'Staff session released.');

    // A network retry with the just-expired staff bearer remains a successful no-op.
    $this->withHeaders([
        'Authorization' => 'Bearer '.$staffToken,
        'pos-device-id' => $this->deviceA->id,
    ])->postJson('/api/v2/staff-session/logout')
        ->assertOk()
        ->assertJsonPath('is_success', true)
        ->assertJsonPath('message', 'Staff session already released.');

    $session = StaffSession::query()->firstOrFail();
    expect($session->released_at)->not->toBeNull()
        ->and($session->personal_access_token_id)->not->toBeNull()
        ->and($this->ownerToken->accessToken->fresh()->expires_at)->toBeNull()
        ->and($this->deviceA->fresh()->is_active)->toBeTrue()
        ->and($shift->fresh()->closed_at)->toBeNull()
        ->and($this->staff->fresh()->current_shift_id)->toBeNull();
});

test('a released staff can immediately PIN-login on another device while the shift stays open', function () {
    $shift = Shift::withoutGlobalScopes()->create([
        'outlet_id' => $this->outlet->id,
        'pos_device_id' => $this->deviceA->id,
        'pos_device_name' => $this->deviceA->name,
        'opened_by' => $this->staff->id,
        'starting_cash' => 100,
    ]);
    $this->staff->update(['current_shift_id' => $shift->id]);

    $staffToken = pinLogin($this, $this->deviceA)->assertOk()->json('data.access_token');

    $this->withHeaders([
        'Authorization' => 'Bearer '.$staffToken,
        'pos-device-id' => $this->deviceA->id,
    ])->postJson('/api/v2/staff-session/logout')->assertOk();

    pinLogin($this, $this->deviceB)
        ->assertOk()
        ->assertJsonPath('is_success', true)
        ->assertJsonPath('data.id', $this->staffUser->id);

    expect($shift->fresh()->closed_at)->toBeNull()
        ->and($this->deviceA->fresh()->is_active)->toBeTrue()
        ->and(StaffSession::query()->where('pos_device_id', $this->deviceA->id)->firstOrFail()->released_at)->not->toBeNull()
        ->and(StaffSession::query()->where('pos_device_id', $this->deviceB->id)->firstOrFail()->released_at)->toBeNull();
});

test('removing a shift releases only that staff session and keeps the POS device active', function () {
    $shift = Shift::withoutGlobalScopes()->create([
        'outlet_id' => $this->outlet->id,
        'pos_device_id' => $this->deviceA->id,
        'pos_device_name' => $this->deviceA->name,
        'opened_by' => $this->staff->id,
        'starting_cash' => 100,
    ]);
    $this->staff->update(['current_shift_id' => $shift->id]);

    pinLogin($this, $this->deviceA)->assertOk();

    $otherUser = User::factory()->create();
    $otherStaff = Staff::withoutGlobalScopes()->create([
        'user_id' => $otherUser->id,
        'company_id' => $this->company->id,
        'pin' => '1357',
        'current_shift_id' => $shift->id,
    ]);
    $otherToken = $otherUser->createToken('staff-pin-session');
    $otherSession = StaffSession::withoutGlobalScopes()->create([
        'staff_id' => $otherStaff->id,
        'pos_device_id' => $this->deviceA->id,
        'personal_access_token_id' => $otherToken->accessToken->id,
    ]);

    $permission = Permission::findOrCreate(PermissionEnum::ManageEmployee()->value, 'web');
    $this->staffUser->givePermissionTo($permission);

    Livewire::actingAs($this->staffUser)
        ->test(ListStaff::class)
        ->callTableAction('remove_shift', $this->staff)
        ->assertHasNoTableActionErrors();

    $session = StaffSession::query()->where('pos_device_id', $this->deviceA->id)->firstOrFail();

    expect($this->staff->fresh()->current_shift_id)->toBeNull()
        ->and($session->released_at)->not->toBeNull()
        ->and(PersonalAccessToken::findOrFail($session->personal_access_token_id)->expires_at)->not->toBeNull()
        ->and($otherStaff->fresh()->current_shift_id)->toBe($shift->id)
        ->and($otherSession->fresh()->released_at)->toBeNull()
        ->and($otherToken->accessToken->fresh()->expires_at)->toBeNull()
        ->and($this->deviceA->fresh()->is_active)->toBeTrue()
        ->and($shift->fresh()->closed_at)->toBeNull();
});

test('an active staff PIN session still blocks login on another device', function () {
    pinLogin($this, $this->deviceA)->assertOk();

    pinLogin($this, $this->deviceB)
        ->assertUnauthorized()
        ->assertJsonPath('is_success', false)
        ->assertJsonPath('message', 'This staff already logged in on another device or outlet.');
});

test('a staff token cannot release a session for a different POS device', function () {
    $staffToken = pinLogin($this, $this->deviceA)->assertOk()->json('data.access_token');

    $this->withHeaders([
        'Authorization' => 'Bearer '.$staffToken,
        'pos-device-id' => $this->deviceB->id,
    ])->postJson('/api/v2/staff-session/logout')
        ->assertForbidden()
        ->assertJsonPath('is_success', false);

    $session = StaffSession::query()->firstOrFail();
    expect($session->released_at)->toBeNull()
        ->and(PersonalAccessToken::findOrFail($session->personal_access_token_id)->expires_at)->toBeNull();
});
