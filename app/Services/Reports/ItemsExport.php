<?php

namespace App\Services\Reports;

use App\Enums\ReportStatusEnum;
use App\Enums\ReportTypeEnum;
use App\Filament\Imports\ItemImporter;
use App\Jobs\GenerateItemsExportReport;
use App\Models\Item;
use App\Models\Outlet;
use App\Models\Report;
use App\Models\Staff;
use App\Models\User;
use Filament\Actions\Imports\ImportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Writes items as a CSV in the layout of the items import template (see ItemImporter), so the
 * file can be edited and uploaded again to update items in bulk.
 *
 * The importer reads one row per plain item, or one row per variant with the item's own columns
 * repeated; the export writes exactly that. Columns and their headers are taken from the importer
 * itself so the two cannot drift apart.
 */
class ItemsExport
{
    /** Rows are fetched in batches of this many items. */
    private const CHUNK_SIZE = 200;

    /** @var array<int, string> */
    private array $outletIds;

    private int $companyOutletCount;

    /**
     * @param  array<string, mixed>  $filters  optional `category_ids` and `outlet_ids`
     */
    public function __construct(
        private readonly int|string $companyId,
        private readonly int|string $userId,
        private readonly array $filters = [],
    ) {}

    /**
     * Create the report and queue its generation.
     *
     * @param  array<string, mixed>  $filters  optional `category_ids` and `outlet_ids`
     */
    public static function request(User $user, array $filters = []): Report
    {
        $filters = [
            'category_ids' => array_values(array_filter($filters['category_ids'] ?? [])),
            'outlet_ids' => array_values(array_filter($filters['outlet_ids'] ?? [])),
        ];

        $report = Report::create([
            'company_id' => $user->staff->company_id,
            'user_id' => $user->getKey(),
            'type' => ReportTypeEnum::ItemsExport,
            'status' => ReportStatusEnum::Generating,
            'filename' => 'items-export-'.now()->format('Y-m-d-His').'.csv',
            'filters' => $filters,
        ]);

        GenerateItemsExportReport::dispatch($report->getKey());

        return $report;
    }

    /**
     * CSV column name => header, in the importer's order.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        return collect(ItemImporter::getColumns())
            ->mapWithKeys(fn (ImportColumn $column): array => [$column->getName() => $column->getExampleHeader()])
            ->all();
    }

    /**
     * Write the CSV (with a UTF-8 byte order mark, like the template, so Excel reads it as UTF-8)
     * to an open stream and return how many rows were written, header excluded.
     *
     * @param  resource  $stream
     */
    public function write($stream): int
    {
        fwrite($stream, "\xEF\xBB\xBF");
        $this->writeRow($stream, array_values(self::columns()));

        $names = array_keys(self::columns());
        $written = 0;

        $this->query()->chunk(self::CHUNK_SIZE, function (Collection $items) use ($stream, $names, &$written): void {
            foreach ($items as $item) {
                foreach ($this->rowsFor($item) as $row) {
                    $this->writeRow($stream, array_map(fn (string $name): string => $row[$name] ?? '', $names));
                    $written++;
                }
            }
        });

        return $written;
    }

    /**
     * The rows one item produces, keyed by column name: one, or one per variant.
     *
     * @return array<int, array<string, string>>
     */
    public function rowsFor(Item $item): array
    {
        $outlets = $item->outlets;

        $shared = [
            'item_name' => (string) $item->name,
            'category' => (string) $item->category?->name,
            'barcode' => (string) $item->barcode,
            'sku' => (string) $item->sku,
            'sold_by' => (string) $item->sold_by,
            'description' => (string) $item->description,
            'outlets' => $this->companyOutletCount() > 0 && $outlets->count() === $this->companyOutletCount()
                ? 'All Outlets'
                : $this->names($outlets),
            'taxes' => $this->names($item->taxes),
            'modifiers' => $this->names($item->modifiers),
            'required_modifier_num' => $this->requiredModifierNum($item),
            'enable_inventory' => $item->tracking_enabled ? '1' : '0',
        ];

        $variants = $item->variants_enabled ? array_values($item->variant_option_json ?? []) : [];

        if ($variants === []) {
            return [[
                ...$shared,
                'selling_price' => $this->money($item->price),
                'cost_price' => $this->money($item->cost),
            ]];
        }

        // Variants carry their own price and cost; the item-level ones do not apply.
        return array_map(fn (array $variant): array => [
            ...$shared,
            'variant_name' => (string) ($variant['name'] ?? ''),
            'variant_price' => $this->money($variant['price'] ?? null),
            'variant_cost' => $this->money($variant['cost'] ?? null),
            'variant_sku' => (string) ($variant['sku'] ?? ''),
            'variant_barcode' => (string) ($variant['barcode'] ?? ''),
        ], $variants);
    }

    /**
     * The items the report's user may see (the outlets they work in, like the Items list) that match the filters.
     */
    private function query(): Builder
    {
        $outletIds = $this->outletIds();

        $inOutlets = fn ($query) => $query->withoutGlobalScopes()->whereIn('outlets.id', $outletIds);

        return Item::withoutGlobalScopes()
            ->whereHas('outlets', $inOutlets)
            ->when(
                filled($this->filters['category_ids'] ?? null),
                fn ($query) => $query->whereIn('category_id', $this->filters['category_ids'])
            )
            ->with([
                'category' => fn ($query) => $query->withoutGlobalScopes(),
                'outlets' => $inOutlets,
                'taxes' => fn ($query) => $query->withoutGlobalScopes(),
                'modifiers' => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * Outlets to export from: those the user works in, narrowed to the outlet filter when one was chosen.
     * Global scopes are skipped throughout because the queue worker has no logged-in user for them to use.
     *
     * @return array<int, int|string>
     */
    private function outletIds(): array
    {
        if (isset($this->outletIds)) {
            return $this->outletIds;
        }

        $staff = Staff::withoutGlobalScopes()->where('user_id', $this->userId)->first();

        $allowed = $staff
            ? $staff->outlets()->withoutGlobalScopes()->where('outlets.company_id', $this->companyId)->pluck('outlets.id')->all()
            : [];

        $chosen = array_filter($this->filters['outlet_ids'] ?? []);

        return $this->outletIds = $chosen === [] ? $allowed : array_values(array_intersect($allowed, $chosen));
    }

    private function companyOutletCount(): int
    {
        return $this->companyOutletCount ??= Outlet::withoutGlobalScopes()->where('company_id', $this->companyId)->count();
    }

    /**
     * Names in the importer's "A | B" list format.
     */
    private function names(Collection $records): string
    {
        return $records->pluck('name')->filter()->sort(SORT_NATURAL | SORT_FLAG_CASE)->implode(' | ');
    }

    /**
     * The importer applies one required count to every modifier on a row, so it is only written when
     * all of the item's modifiers share one; otherwise it is left empty and the importer changes nothing.
     */
    private function requiredModifierNum(Item $item): string
    {
        $required = $item->modifiers
            ->map(fn ($modifier) => $modifier->pivot?->required_num)
            ->filter(fn ($value): bool => $value !== null)
            ->unique();

        return $required->count() === 1 ? (string) $required->first() : '';
    }

    private function money(mixed $value): string
    {
        return $value === null || $value === '' ? '' : number_format((float) $value, 2, '.', '');
    }

    /**
     * @param  resource  $stream
     * @param  array<int, string>  $row
     */
    private function writeRow($stream, array $row): void
    {
        // An empty escape character keeps to plain RFC 4180 quoting, which is what the importer reads.
        fputcsv($stream, $row, ',', '"', '');
    }
}
