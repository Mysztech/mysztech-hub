<?php

use App\Models\Company;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Services\CompanyCapacityService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    foreach (['pos_devices', 'outlets', 'companies'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('companies', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name')->nullable();
        $table->unsignedInteger('outlet_limit')->nullable();
        $table->unsignedInteger('pos_device_limit')->nullable();
        $table->timestamps();
    });

    Schema::create('outlets', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('company_id')->nullable();
        $table->timestamps();
    });

    Schema::create('pos_devices', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
        $table->string('outlet_id')->nullable();
        $table->timestamps();
    });
});

afterEach(function () {
    foreach (['pos_devices', 'outlets', 'companies'] as $table) {
        Schema::dropIfExists($table);
    }
});

function capacityCompany(string $id, ?int $outletLimit = null, ?int $posDeviceLimit = null): Company
{
    DB::table('companies')->insert([
        'id' => $id,
        'name' => 'Company '.$id,
        'outlet_limit' => $outletLimit,
        'pos_device_limit' => $posDeviceLimit,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return Company::withoutGlobalScopes()->findOrFail($id);
}

function capacityOutlet(string $id, Company $company): Outlet
{
    return Outlet::create([
        'id' => $id,
        'name' => 'Outlet '.$id,
        'company_id' => $company->id,
    ]);
}

function capacityPosDevice(string $id, Outlet $outlet): PosDevice
{
    return PosDevice::create([
        'id' => $id,
        'name' => 'Device '.$id,
        'outlet_id' => $outlet->id,
    ]);
}

test('existing companies remain unlimited until a limit is configured', function () {
    $company = capacityCompany('company-unlimited');

    capacityOutlet('outlet-1', $company);
    capacityOutlet('outlet-2', $company);

    expect(app(CompanyCapacityService::class)->remainingOutlets($company))->toBeNull()
        ->and(Outlet::withoutGlobalScopes()->count())->toBe(2);
});

test('it rejects outlet creation once the company outlet limit is reached', function () {
    $company = capacityCompany('company-outlet-limit', outletLimit: 1);

    capacityOutlet('outlet-1', $company);

    expect(fn () => capacityOutlet('outlet-2', $company))
        ->toThrow(ValidationException::class, 'Outlet limit reached');
});

test('it applies the POS device limit across all company outlets', function () {
    $company = capacityCompany('company-device-limit', posDeviceLimit: 2);
    $firstOutlet = capacityOutlet('outlet-1', $company);
    $secondOutlet = capacityOutlet('outlet-2', $company);

    capacityPosDevice('device-1', $firstOutlet);
    capacityPosDevice('device-2', $secondOutlet);

    expect(fn () => capacityPosDevice('device-3', $firstOutlet))
        ->toThrow(ValidationException::class, 'POS device limit reached');
});

test('a lowered limit preserves records but prevents later creation', function () {
    $company = capacityCompany('company-lowered-limit');

    capacityOutlet('outlet-1', $company);
    capacityOutlet('outlet-2', $company);
    DB::table('companies')->where('id', $company->id)->update(['outlet_limit' => 1]);
    $company->refresh();

    expect(Outlet::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(2)
        ->and(app(CompanyCapacityService::class)->remainingOutlets($company))->toBe(0)
        ->and(fn () => capacityOutlet('outlet-3', $company))
        ->toThrow(ValidationException::class, 'Outlet limit reached');
});

test('restore preflight rejects additions that exceed a configured limit', function () {
    $company = capacityCompany('company-restore-limit', outletLimit: 1, posDeviceLimit: 1);
    DB::table('outlets')->insert([
        'id' => 'existing-outlet',
        'name' => 'Existing outlet',
        'company_id' => $company->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => app(CompanyCapacityService::class)->assertCanRestore($company, outlets: 1, posDevices: 0))
        ->toThrow(ValidationException::class, 'Outlet limit reached');
});
