<?php

namespace App\Http\Controllers\api\v2;

use App\Http\Controllers\Controller;
use App\Models\DepartmentPrinter;
use App\Models\KitchenDisplay;
use App\Models\KitchenDisplayToken;
use App\Models\PosDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class KitchenDisplayController extends Controller
{
    private const PAIRING_MINUTES = 10;

    public function startPairing(Request $request)
    {
        $user = $this->staffUser($request);
        $data = $request->validate([
            'display_id' => ['required', 'string', 'max:128'],
            'name' => ['required', 'string', 'max:120'],
            'host' => ['required', 'ip'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'outlet_id' => ['required', 'string', 'exists:outlets,id'],
            'department_ids' => ['required', 'array', 'min:1'],
            'department_ids.*' => ['string', 'exists:department_printers,id'],
            'nonce' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'min:4', 'max:32'],
            'capabilities' => ['nullable', 'array'],
        ]);
        $this->assertOutletAccess($user, $data['outlet_id']);
        $this->assertDepartmentsBelongToCompany($user, $data['department_ids']);
        $posDevice = $this->pairingPosDevice($request, $data['outlet_id']);

        // A device identifier is globally unique; do not let a staff member in
        // another outlet re-pair and take over an existing display.
        $existing = KitchenDisplay::query()->where('device_id', $data['display_id'])->first();
        if ($existing) {
            $this->assertOutletAccess($user, $existing->outlet_id);
        }

        $display = KitchenDisplay::query()->updateOrCreate(
            ['device_id' => $data['display_id']],
            [
                'outlet_id' => $data['outlet_id'], 'pos_device_id' => $posDevice->id, 'paired_by_user_id' => $user->id,
                'name' => $data['name'], 'host' => $data['host'], 'port' => $data['port'],
                'department_ids' => array_values(array_unique($data['department_ids'])),
                'pairing_status' => 'pending', 'pairing_nonce_hash' => hash('sha256', $data['nonce']),
                'pairing_code_hash' => Hash::make($data['code']), 'pairing_expires_at' => now()->addMinutes(self::PAIRING_MINUTES),
                'paired_at' => null, 'is_enabled' => true, 'capabilities' => $data['capabilities'] ?? null,
            ]
        );

        return $this->return_api(true, Response::HTTP_CREATED, null, [
            'id' => $display->id, 'pairing_status' => $display->pairing_status,
            'host' => $display->host, 'port' => $display->port,
            'expires_at' => $display->pairing_expires_at,
        ], null);
    }

    public function confirmPairing(Request $request, KitchenDisplay $kitchenDisplay)
    {
        $user = $this->staffUser($request);
        $this->assertOutletAccess($user, $kitchenDisplay->outlet_id);
        abort_unless($this->pairingPosDevice($request, $kitchenDisplay->outlet_id)->is($kitchenDisplay->posDevice), 403, 'Pairing must be confirmed by the originating POS device.');
        $data = $request->validate(['code' => ['required', 'string'], 'nonce' => ['required', 'string']]);
        if ($kitchenDisplay->pairing_status !== 'pending' || $kitchenDisplay->pairing_expires_at->isPast()
            || ! Hash::check($data['code'], $kitchenDisplay->pairing_code_hash)
            || ! hash_equals($kitchenDisplay->pairing_nonce_hash, hash('sha256', $data['nonce']))) {
            return $this->return_api(false, Response::HTTP_UNPROCESSABLE_ENTITY, 'The pairing challenge is invalid or expired.', null, null);
        }

        // Revoke tokens issued by the retired cloud-ticket flow.
        $kitchenDisplay->tokens()->whereNull('revoked_at')->each(function (KitchenDisplayToken $token): void {
            $token->personalAccessToken?->delete();
            $token->update(['revoked_at' => now()]);
        });
        $kitchenDisplay->update(['pairing_status' => 'paired', 'paired_at' => now()]);

        return $this->return_api(true, Response::HTTP_OK, null, [
            'display_id' => $kitchenDisplay->id,
            'pairing_status' => 'paired',
            'delivery' => [
                'transport' => 'pos-lan',
                'direction' => 'kds-connects-to-pos',
                'protocol' => 'kitchen-order.v1',
            ],
        ], null);
    }

    public function index(Request $request)
    {
        $user = $this->staffUser($request);
        $outletId = $request->query('outlet_id');
        if ($outletId) {
            $this->assertOutletAccess($user, $outletId);
        }
        $displays = KitchenDisplay::query()->when($outletId, fn ($query) => $query->where('outlet_id', $outletId))
            ->whereIn('outlet_id', $this->outletIds($user))->orderBy('name')->get();
        return $this->return_api(true, Response::HTTP_OK, null, $displays, null);
    }

    public function update(Request $request, KitchenDisplay $kitchenDisplay)
    {
        $user = $this->staffUser($request);
        $this->assertOutletAccess($user, $kitchenDisplay->outlet_id);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'], 'host' => ['sometimes', 'ip'],
            'port' => ['sometimes', 'integer', 'between:1,65535'], 'is_enabled' => ['sometimes', 'boolean'],
            'department_ids' => ['sometimes', 'array', 'min:1'], 'department_ids.*' => ['string', 'exists:department_printers,id'],
        ]);
        if (isset($data['department_ids'])) $this->assertDepartmentsBelongToCompany($user, $data['department_ids']);
        $kitchenDisplay->update($data);
        return $this->return_api(true, Response::HTTP_OK, null, $kitchenDisplay->fresh(), null);
    }

    public function destroy(Request $request, KitchenDisplay $kitchenDisplay)
    {
        $user = $this->staffUser($request);
        $this->assertOutletAccess($user, $kitchenDisplay->outlet_id);
        $kitchenDisplay->deletePermanently();
        return $this->return_api(true, Response::HTTP_OK, null, null, null);
    }

    private function staffUser(Request $request)
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $isDisplayToken = $token && in_array('kitchen-display:access', $token->abilities ?? [], true)
            && KitchenDisplayToken::query()->where('personal_access_token_id', $token->id)->exists();
        if (! $user || $isDisplayToken || ! $user->staff()->withoutGlobalScopes()->exists()) abort(403);
        return $user;
    }
    private function outletIds($user): array { return $user->staff()->withoutGlobalScopes()->first()->outlets()->pluck('outlets.id')->all(); }
    private function assertOutletAccess($user, string $outletId): void { abort_unless($user->isAdmin() || in_array($outletId, $this->outletIds($user), true), 403); }
    private function assertDepartmentsBelongToCompany($user, array $ids): void
    {
        $companyId = $user->staff()->withoutGlobalScopes()->value('company_id');
        abort_unless(DepartmentPrinter::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('id', $ids)->count() === count(array_unique($ids)), 422, 'A selected department is not available to this company.');
    }

    private function pairingPosDevice(Request $request, string $outletId): PosDevice
    {
        $id = $request->header('pos-device-id') ?: $request->input('pos_device_id');
        abort_unless(is_string($id) && $id !== '', 422, 'The pos-device-id header is required for pairing.');

        $device = PosDevice::withoutGlobalScopes()->whereKey($id)->where('outlet_id', $outletId)
            ->where('is_active', true)->first();
        abort_unless($device, 422, 'The POS device is inactive or does not belong to the selected outlet.');
        return $device;
    }

}
