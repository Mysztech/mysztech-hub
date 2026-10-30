<?php

namespace App\Http\Controllers\api\v2\Internal;

use App\Enums\ReceiptStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Receipt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Khsing\World\Models\Country;
use Khsing\World\Models\Division;

class HqController extends Controller
{
    public function divisions(Request $request): JsonResponse
    {
        $perPage = $this->directoryPerPage($request);
        $countryIds = Country::query()->where('code', 'my')->pluck('id');
        $divisions = Division::query()
            ->whereIn('country_id', $countryIds)
            ->orderBy('name')
            ->paginate($perPage);

        return $this->paginated($divisions, fn (Division $division) => [
            'id' => $division->id,
            'name' => $division->name,
            'code' => $division->code,
        ]);
    }

    public function companies(Request $request): JsonResponse
    {
        $perPage = $this->directoryPerPage($request);
        $companies = Company::query()
            ->when($request->query('updated_since'), fn (Builder $query, string $updatedSince) => $query->where('updated_at', '>', $updatedSince))
            ->orderBy('id')
            ->paginate($perPage);

        return $this->paginated($companies, fn (Company $company) => [
            'id' => $company->id,
            'name' => $company->name,
            'is_active' => ! (bool) ($company->accessControl?->is_banned),
            'updated_at' => $company->updated_at?->toIso8601String(),
        ]);
    }

    public function outlets(Request $request): JsonResponse
    {
        $perPage = $this->directoryPerPage($request);
        $outlets = Outlet::query()
            ->with([
                'division:id,name',
                'city:id,name',
            ])
            ->when($request->query('updated_since'), fn (Builder $query, string $updatedSince) => $query->where('updated_at', '>', $updatedSince))
            ->orderBy('id')
            ->paginate($perPage);

        return $this->paginated($outlets, fn (Outlet $outlet) => [
            'id' => $outlet->id,
            'company_id' => $outlet->company_id,
            'name' => $outlet->name,
            'address' => $outlet->address,
            'postcode' => $outlet->postcode,
            'world_division_id' => $outlet->world_division_id,
            'world_division_name' => $outlet->division?->name,
            'world_city_id' => $outlet->world_city_id,
            'world_city_name' => $outlet->city?->name,
            'is_active' => true,
            'updated_at' => $outlet->updated_at?->toIso8601String(),
        ]);
    }

    public function overview(Request $request): JsonResponse
    {
        $summary = $this->receipts($request)->selectRaw(
            'COUNT(*) as transaction_count, COALESCE(SUM(gross_sale), 0) as gross_sales, COALESCE(SUM(net_sale), 0) as net_sales, COALESCE(SUM(total_collected), 0) as collected, COALESCE(SUM(total_discount), 0) as discounts'
        )->first();

        return $this->response(['data' => [
            'transaction_count' => (int) $summary->transaction_count,
            'gross_sales' => (float) $summary->gross_sales,
            'net_sales' => (float) $summary->net_sales,
            'collected' => (float) $summary->collected,
            'discounts' => (float) $summary->discounts,
        ]], $request);
    }

    public function salesTrend(Request $request): JsonResponse
    {
        $rows = $this->receipts($request)
            ->selectRaw('DATE(receipts.created_at) as date, COUNT(*) as transaction_count, COALESCE(SUM(receipts.net_sale), 0) as net_sales')
            ->groupBy(DB::raw('DATE(receipts.created_at)'))
            ->orderBy('date')
            ->get();

        return $this->response(['data' => $rows], $request);
    }

    public function rankings(Request $request): JsonResponse
    {
        $rows = $this->receipts($request)
            ->join('outlets', 'outlets.id', '=', 'receipts.outlet_id')
            ->selectRaw('receipts.outlet_id, outlets.name as outlet_name, COUNT(*) as transaction_count, COALESCE(SUM(receipts.net_sale), 0) as net_sales')
            ->groupBy('receipts.outlet_id', 'outlets.name')
            ->orderByDesc('net_sales')
            ->limit($request->integer('limit', 10))
            ->get();

        return $this->response(['data' => $rows], $request);
    }

    public function transactions(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 50);
        abort_unless($perPage >= 1 && $perPage <= 100, 422, 'per_page must be between 1 and 100.');

        $transactions = $this->receipts($request)
            ->orderByDesc('receipts.created_at')
            ->paginate($perPage)
            ->through(fn (Receipt $receipt) => [
                'id' => $receipt->id,
                'outlet_id' => $receipt->outlet_id,
                'receipt_status' => $receipt->receipt_status,
                'net_sale' => $receipt->net_sale,
                'gross_sale' => $receipt->gross_sale,
                'total_collected' => $receipt->total_collected,
                'created_at' => $receipt->created_at?->toIso8601String(),
            ]);

        return $this->paginated($transactions);
    }

    public function outlet(Request $request, string $outletId): JsonResponse
    {
        $this->validateOutletAccess($request, $outletId);
        $outlet = Outlet::query()->findOrFail($outletId);

        return $this->response(['data' => [
            'id' => $outlet->id,
            'name' => $outlet->name,
            'company_id' => $outlet->company_id,
            'summary' => $this->overviewData($request, $outletId),
        ]], $request);
    }

    public function health(Request $request, string $outletId): JsonResponse
    {
        $this->validateOutletAccess($request, $outletId);

        return $this->response(['data' => PosDevice::query()->where('outlet_id', $outletId)->get(['id', 'name', 'is_active', 'updated_at'])], $request);
    }

    private function receipts(Request $request): Builder
    {
        $validated = $request->validate([
            'outlet_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'outlet_ids.*' => ['string', 'distinct', 'exists:outlets,id'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        return Receipt::query()
            ->whereIn('outlet_id', $validated['outlet_ids'])
            ->where('receipts.receipt_status', '!=', ReceiptStatusEnum::Cancelled()->value)
            ->when($validated['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('receipts.created_at', '>=', $date))
            ->when($validated['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('receipts.created_at', '<=', $date));
    }

    private function overviewData(Request $request, ?string $outletId = null): array
    {
        $summary = $this->receipts($request)
            ->when($outletId, fn (Builder $query, string $id) => $query->where('outlet_id', $id))
            ->selectRaw('COUNT(*) as transaction_count, COALESCE(SUM(net_sale), 0) as net_sales')
            ->first();

        return ['transaction_count' => (int) $summary->transaction_count, 'net_sales' => (float) $summary->net_sales];
    }

    private function validateOutletAccess(Request $request, string $outletId): void
    {
        $outletIds = $request->validate(['outlet_ids' => ['required', 'array', 'min:1'], 'outlet_ids.*' => ['string']])['outlet_ids'];
        abort_unless(in_array($outletId, $outletIds, true), 403, 'Outlet is outside the requested HQ scope.');
    }

    private function directoryPerPage(Request $request): int
    {
        $perPage = $request->integer('per_page', 100);
        abort_unless($perPage >= 1 && $perPage <= 1000, 422, 'per_page must be between 1 and 1000.');

        return $perPage;
    }

    private function paginated($paginator, ?callable $transform = null): JsonResponse
    {
        $data = $transform ? $paginator->getCollection()->map($transform)->values() : $paginator->items();

        return response()->json([
            'data' => $data,
            'pagination' => ['current_page' => $paginator->currentPage(), 'last_page' => $paginator->lastPage(), 'per_page' => $paginator->perPage(), 'total' => $paginator->total()],
            'source_as_of' => now()->toIso8601String(),
        ]);
    }

    private function response(array $payload, Request $request): JsonResponse
    {
        return response()->json([...$payload, 'source_as_of' => now()->toIso8601String()]);
    }
}
