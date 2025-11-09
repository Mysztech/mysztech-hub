<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use App\Models\Item;
use App\Models\Variant;
use App\Models\VariantOption;
use Illuminate\Support\Facades\DB;

class UniqueBarcodeInCompany implements Rule
{
    protected $ignoreId;
    protected $ignoreTable;
    protected $companyId;

    public function __construct($companyId, $ignoreId = null, $ignoreTable = null)
    {
        $this->companyId = $companyId;
        $this->ignoreId = $ignoreId;
        $this->ignoreTable = $ignoreTable;
    }

    public function passes($attribute, $value)
    {
        // Check in items table (barcode column)
        $existsInItems = Item::where('barcode', $value)
            ->when($this->ignoreId && $this->ignoreTable === 'items', function ($query) {
                $query->where('id', '!=', $this->ignoreId);
            })
            ->whereHas('outlets', function ($query) {
                $query->where('company_id', $this->companyId);
            })
            ->exists();

        // Check in variant_option_json column in items table
        $existsInVariantOptions = $this->checkVariantOptionJson($value);

        return !($existsInItems || $existsInVariantOptions);
    }

    private function checkVariantOptionJson($barcode)
    {
        // Get all outlet IDs for the company first
        $outletIds = DB::table('outlets')
            ->where('company_id', $this->companyId)
            ->pluck('id')
            ->toArray();

        //if variant is selected then ignore too
        if (empty($outletIds)) {
            return false;
        }

        // Use raw SQL to check JSON column for barcode
        $exists = DB::table('items')
            ->join('item_outlet', 'items.id', '=', 'item_outlet.item_id')
            ->whereIn('item_outlet.outlet_id', $outletIds)
            ->where('variant_option_json', 'LIKE', '%"barcode":"' . $barcode . '"%')
            ->when($this->ignoreId && $this->ignoreTable === 'items', function ($query) {
                $query->where('items.id', '!=', $this->ignoreId);
            })
            ->exists();

        return $exists;
    }

    public function message()
    {
        return 'This barcode already exists in your company.';
    }
}
