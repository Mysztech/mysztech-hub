<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Outlet;
use App\Models\PosDevice;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CompanyCapacityService
{
    public function remainingOutlets(Company $company): ?int
    {
        return $this->remaining($company, 'outlet_limit', $this->outletUsage($company));
    }

    public function remainingPosDevices(Company $company): ?int
    {
        return $this->remaining($company, 'pos_device_limit', $this->posDeviceUsage($company));
    }

    public function canCreateOutlet(Company $company): bool
    {
        return ($this->remainingOutlets($company) ?? 1) > 0;
    }

    public function canCreatePosDevice(Outlet $outlet): bool
    {
        $company = $this->companyForOutlet($outlet);

        return $company ? ($this->remainingPosDevices($company) ?? 1) > 0 : false;
    }

    public function assertCanCreateOutlet(Company $company): void
    {
        $used = $this->outletUsage($company);
        $limit = $this->limit($company, 'outlet_limit');

        $this->assertAvailable(
            remaining: $limit === null ? null : max(0, $limit - $used),
            used: $used,
            limit: $limit,
            field: 'name',
            resource: 'Outlet',
        );
    }

    public function assertCanCreatePosDevice(Outlet $outlet): void
    {
        $company = $this->companyForOutlet($outlet);

        if (! $company) {
            throw ValidationException::withMessages([
                'outlet_id' => 'The selected outlet does not belong to an active company.',
            ]);
        }

        $used = $this->posDeviceUsage($company);
        $limit = $this->limit($company, 'pos_device_limit');

        $this->assertAvailable(
            remaining: $limit === null ? null : max(0, $limit - $used),
            used: $used,
            limit: $limit,
            field: 'outlet_id',
            resource: 'POS device',
        );
    }

    public function assertCanRestore(Company $company, int $outlets, int $posDevices): void
    {
        $outletLimit = $this->limit($company, 'outlet_limit');
        $deviceLimit = $this->limit($company, 'pos_device_limit');
        $outletUsage = $this->outletUsage($company);
        $posDeviceUsage = $this->posDeviceUsage($company);

        if ($outletLimit !== null && $outletUsage + $outlets > $outletLimit) {
            throw ValidationException::withMessages([
                'restore' => "Outlet limit reached: this company uses {$outletUsage} of {$outletLimit} outlets.",
            ]);
        }

        if ($deviceLimit !== null && $posDeviceUsage + $posDevices > $deviceLimit) {
            throw ValidationException::withMessages([
                'restore' => "POS device limit reached: this company uses {$posDeviceUsage} of {$deviceLimit} devices.",
            ]);
        }
    }

    public function outletUsage(Company $company): int
    {
        return Outlet::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->getKey())
            ->count();
    }

    public function posDeviceUsage(Company $company): int
    {
        return PosDevice::query()
            ->withoutGlobalScopes()
            ->whereIn('outlet_id', Outlet::query()
                ->withoutGlobalScopes()
                ->where('company_id', $company->getKey())
                ->select('id'))
            ->count();
    }

    private function companyForOutlet(Outlet $outlet): ?Company
    {
        if (! $outlet->company_id) {
            return null;
        }

        return Company::query()->withoutGlobalScopes()->find($outlet->company_id);
    }

    private function remaining(Company $company, string $column, int $used): ?int
    {
        $limit = $this->limit($company, $column);

        return $limit === null ? null : max(0, $limit - $used);
    }

    private function limit(Company $company, string $column): ?int
    {
        if (! $this->hasCapacityColumns()) {
            return null;
        }

        $limit = $company->getAttribute($column);

        return $limit === null ? null : (int) $limit;
    }

    private function hasCapacityColumns(): bool
    {
        return Schema::hasColumn('companies', 'outlet_limit')
            && Schema::hasColumn('companies', 'pos_device_limit');
    }

    private function assertAvailable(?int $remaining, int $used, ?int $limit, string $field, string $resource): void
    {
        if ($remaining !== 0 || $limit === null) {
            return;
        }

        throw ValidationException::withMessages([
            $field => "{$resource} limit reached: this company already uses {$used} of {$limit}.",
        ]);
    }
}
