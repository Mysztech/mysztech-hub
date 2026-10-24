<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Seed dormant outlet-price rows from existing item prices without changing
     * the active pricing mode. Existing override rows are never overwritten.
     */
    public function up(): void
    {
        $rows = [];
        $skippedPrices = 0;

        $insertRows = static function () use (&$rows): void {
            if ($rows === []) {
                return;
            }

            DB::table('item_outlet_prices')->insertOrIgnore($rows);
            $rows = [];
        };

        DB::table('item_outlet')
            ->join('items', 'items.id', '=', 'item_outlet.item_id')
            ->select([
                'item_outlet.item_id',
                'item_outlet.outlet_id',
                'items.price',
                'items.variants_enabled',
                'items.variant_option_json',
            ])
            ->orderBy('item_outlet.item_id')
            ->cursor()
            ->each(function (object $itemOutlet) use (&$rows, &$skippedPrices, $insertRows): void {
                $prices = $this->pricesForItemOutlet($itemOutlet);

                foreach ($prices as $price) {
                    if (! $this->priceFitsOutletPriceColumn($price['selling_price'])) {
                        $skippedPrices++;

                        continue;
                    }

                    $rows[] = [
                        'id' => (string) Str::ulid(),
                        'item_id' => $itemOutlet->item_id,
                        'outlet_id' => $itemOutlet->outlet_id,
                        'variant_key' => $price['variant_key'],
                        'selling_price' => $price['selling_price'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                if (count($rows) >= 500) {
                    $insertRows();
                }
            });

        $insertRows();

        if ($skippedPrices > 0) {
            Log::warning('Skipped legacy item prices that cannot fit the outlet-price column.', [
                'skipped_price_count' => $skippedPrices,
            ]);
        }
    }

    /**
     * @return array<int, array{variant_key: string, selling_price: mixed}>
     */
    private function pricesForItemOutlet(object $itemOutlet): array
    {
        if (! $itemOutlet->variants_enabled) {
            return $itemOutlet->price === null
                ? []
                : [['variant_key' => '', 'selling_price' => $itemOutlet->price]];
        }

        $variants = json_decode((string) $itemOutlet->variant_option_json, true);

        if (! is_array($variants)) {
            return [];
        }

        return collect($variants)
            ->filter(fn (mixed $variant): bool => is_array($variant)
                && filled($variant['id'] ?? null)
                && array_key_exists('price', $variant)
                && $variant['price'] !== null)
            ->map(fn (array $variant): array => [
                'variant_key' => (string) $variant['id'],
                'selling_price' => $variant['price'],
            ])
            ->values()
            ->all();
    }

    /**
     * PostgreSQL rounds a numeric(16, 4) value before validating it. Keep only
     * decimal values whose rounded absolute value remains below 10^12.
     */
    private function priceFitsOutletPriceColumn(mixed $price): bool
    {
        if (! is_int($price) && ! is_float($price) && ! is_string($price)) {
            return false;
        }

        $price = trim((string) $price);

        if (! preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/', $price)) {
            return false;
        }

        $unsignedPrice = ltrim($price, '+-');
        [$whole, $fraction] = array_pad(explode('.', $unsignedPrice, 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;

        if (strlen($whole) < 12) {
            return true;
        }

        if (strlen($whole) > 12 || $whole !== '999999999999') {
            return false;
        }

        // The maximum stored value is 999999999999.9999. A fifth fractional
        // digit of 5 or more would round this boundary up and overflow.
        return strlen($fraction) <= 4 || $fraction[4] < '5';
    }

    public function down(): void
    {
        // Existing and backfilled overrides cannot be distinguished safely.
    }
};
