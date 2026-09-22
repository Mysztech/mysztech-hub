<?php

namespace App\Filament\Imports;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\ItemRepresentation;
use App\Models\Modifier;
use App\Models\Outlet;
use App\Models\Staff;
use App\Models\Tax;
use App\Rules\UniqueBarcodeInCompany;
use App\Services\DataChangeEventService;
use Filament\Actions\Action;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Uid\Ulid;

/**
 * Imports one CSV row at a time (Filament queues the file in chunks), so a row is
 * either a plain item or one variant of an item. Every row must repeat the item name;
 * rows for the same item are merged: a variant row adds or updates that variant and
 * never removes the item's other variants.
 */
class ItemImporter extends Importer
{
    protected static ?string $model = Item::class;

    protected ?Staff $staff = null;

    /** @var array<string, mixed> */
    protected array $itemAttributes = [];

    /** @var array<int, array<string, mixed>> */
    protected array $originalVariantOptions = [];

    protected bool $originalVariantsEnabled = false;

    protected ?string $originalInventoryId = null;

    /** @var array<int, int|string> */
    protected array $outletIds = [];

    /** @var array<int, int|string> */
    protected array $taxIds = [];

    /** @var array<int, int|string> */
    protected array $modifierIds = [];

    protected ?int $requiredModifierNum = null;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('item_name')
                ->label('Item Name')
                ->requiredMapping()
                ->rules(['required', 'string', 'max:255'])
                ->guess(['Name'])
                ->exampleHeader('Item Name')
                ->example('Coffee'),

            ImportColumn::make('category')
                ->label('Category')
                ->rules(['nullable', 'string', 'max:255'])
                ->exampleHeader('Category')
                ->example('Beverages'),

            ImportColumn::make('barcode')
                ->label('Barcode')
                ->rules(['nullable', 'string', 'max:255'])
                ->exampleHeader('Barcode')
                ->example('9550001112223'),

            ImportColumn::make('sku')
                ->label('SKU')
                ->rules(['nullable', 'string', 'max:255'])
                ->exampleHeader('SKU')
                ->example('BEV-COF'),

            ImportColumn::make('selling_price')
                ->label('Selling Price')
                ->rules(['nullable', 'numeric', 'min:0'])
                ->guess(['Price'])
                ->exampleHeader('Selling Price')
                ->example('12.50'),

            ImportColumn::make('cost_price')
                ->label('Cost Price')
                ->rules(['nullable', 'numeric', 'min:0'])
                ->guess(['Cost'])
                ->exampleHeader('Cost Price')
                ->example('6.00'),

            ImportColumn::make('sold_by')
                ->label('Sold By')
                ->rules(['nullable', 'in:1,2'])
                ->exampleHeader('Sold By')
                ->example('1'),

            ImportColumn::make('description')
                ->label('Description')
                ->rules(['nullable', 'string'])
                ->exampleHeader('Description')
                ->example('Brewed coffee'),

            ImportColumn::make('variant_name')
                ->label('Variant Name')
                ->rules(['nullable', 'string', 'max:255'])
                ->exampleHeader('Variant Name')
                ->example('Small'),

            ImportColumn::make('variant_price')
                ->label('Variant Price')
                ->rules(['nullable', 'numeric', 'min:0'])
                ->exampleHeader('Variant Price')
                ->example('3.00'),

            ImportColumn::make('variant_cost')
                ->label('Variant Cost')
                ->rules(['nullable', 'numeric', 'min:0'])
                ->exampleHeader('Variant Cost')
                ->example('1.20'),

            ImportColumn::make('variant_sku')
                ->label('Variant SKU')
                ->rules(['nullable', 'string', 'max:255'])
                ->exampleHeader('Variant SKU')
                ->example('BEV-COF-S'),

            ImportColumn::make('variant_barcode')
                ->label('Variant Barcode')
                ->rules(['nullable', 'string', 'max:255'])
                ->exampleHeader('Variant Barcode')
                ->example('500456'),

            ImportColumn::make('outlets')
                ->label('Outlets')
                ->rules(['nullable', 'string'])
                ->exampleHeader('Outlets')
                ->example('All Outlets'),

            ImportColumn::make('taxes')
                ->label('Taxes')
                ->rules(['nullable', 'string'])
                ->exampleHeader('Taxes')
                ->example('Service Charge (6%)'),

            ImportColumn::make('modifiers')
                ->label('Modifiers')
                ->rules(['nullable', 'string'])
                ->exampleHeader('Modifiers')
                ->example(''),

            ImportColumn::make('required_modifier_num')
                ->label('Required Modifier Num')
                ->rules(['nullable', 'integer', 'min:0'])
                ->guess(['Required Num'])
                ->exampleHeader('Required Modifier Num')
                ->example(''),

            ImportColumn::make('enable_inventory')
                ->label('Enable Inventory')
                ->castStateUsing(fn (mixed $state): ?string => filled($state) ? strtolower(trim((string) $state)) : null)
                ->rules(['nullable', 'in:1,0,true,false,yes,no'])
                ->guess(['Enable Inventory Tracking', 'Tracking Enabled'])
                ->exampleHeader('Enable Inventory')
                ->example('0'),
        ];
    }

    public static function getOptionsFormComponents(): array
    {
        return [
            Checkbox::make('updateExisting')
                ->label('Update existing items')
                ->helperText('An item is matched by SKU, then barcode, then name (within your company). Leave unticked to reject rows for items that already exist.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationMessages(): array
    {
        return [
            'item_name.required' => 'Item Name is required on every row (repeat it on each variant row).',
            'sold_by.in' => 'Sold By must be 1 (item) or 2 (measurement).',
            'enable_inventory.in' => 'Enable Inventory must be 1/0, yes/no, or true/false.',
        ];
    }

    /**
     * Deliberately NOT overridden to return null. Filament's base Importer serializes every
     * chunk of one import through a shared WithoutOverlapping("import{id}") lock, so with more
     * than one chunk (or more than one queue worker), a chunk waiting for its turn is released
     * and re-queued before it has processed a single row. On a worker started with a low
     * --tries (this project's dev script uses --tries=1), a re-queued job is attempt #2, which
     * immediately exceeds tries=1 and gets discarded -- silently, before it reaches any of our
     * code, so it produces no failed-row entry either. Only the chunk that wins the lock on its
     * very first attempt survives; every other chunk's rows are dropped. Filament's own default
     * (now()->addDay()) keeps a released chunk retryable regardless of --tries, which is what
     * lets every chunk eventually get its turn. See ImportHistoryTest for a regression test.
     */
    public static function getCompletedNotificationBody(Import $import): string
    {
        $failedRows = $import->getFailedRowsCount();

        $body = 'Import finished: '.number_format($import->successful_rows).' of '.number_format($import->total_rows).' rows imported';
        $body .= $failedRows > 0
            ? ', '.number_format($failedRows).' failed. Open the import to see the reason for each failed row.'
            : '.';

        return $body.' Imported items are not pushed to POS devices in real time - tap "Sync" on each device to pull them.';
    }

    public static function modifyCompletedNotification(Notification $notification, Import $import): Notification
    {
        return $notification->actions([
            ...$notification->getActions(),
            Action::make('view')
                ->label('View Details')
                ->url(route('filament.customer.resources.imports.view', ['record' => $import->getKey()]))
                ->markAsRead(),
        ]);
    }

    /**
     * Filament's job only records the reason for a ValidationException; anything else is
     * logged as a failed row with no reason. Turn every failure into a readable message,
     * and run each row in its own savepoint so a row that fails half way leaves no
     * partial writes behind (the chunk's outer transaction is still committed).
     *
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data): void
    {
        // Trailing empty lines exported by spreadsheets are not real rows.
        if (collect($data)->every(fn (mixed $value): bool => blank($value))) {
            return;
        }

        try {
            // Imported items are not broadcast to POS devices one by one; see the completed notification.
            DataChangeEventService::withoutSync(function () use ($data): void {
                DB::transaction(fn () => parent::__invoke($data));
            });
        } catch (ValidationException|RowImportFailedException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'import' => $this->formatErrorMessage($exception),
            ]);
        }
    }

    public function resolveRecord(): ?Item
    {
        $companyId = $this->getCompanyId();
        $name = (string) ($this->data['item_name'] ?? '');
        $sku = (string) ($this->data['sku'] ?? '');
        $barcode = (string) ($this->data['barcode'] ?? '');

        if ($name === '') {
            return new Item;
        }

        $inCompany = fn ($query) => $query->whereHas('outlets', fn ($outlets) => $outlets->where('company_id', $companyId));

        // Most specific identifier first: SKU, then barcode, then name.
        $existing = null;
        $matchedBy = null;

        if ($sku !== '') {
            $existing = $inCompany(Item::query()->where('sku', $sku))->first();
            $matchedBy = "SKU '{$sku}'";
        }

        if (! $existing && $barcode !== '') {
            $existing = $inCompany(Item::query()->where('barcode', $barcode))->first();
            $matchedBy = "barcode '{$barcode}'";
        }

        if (! $existing) {
            $existing = $inCompany(Item::query()->where('name', $name))->first();
            $matchedBy = "name '{$name}'";
        }

        if (! $existing) {
            return new Item;
        }

        if (! $this->shouldUpdate($existing)) {
            throw ValidationException::withMessages([
                'item_name' => "An item with this {$matchedBy} already exists ('{$existing->name}'). Tick \"Update existing items\" when importing to update it.",
            ]);
        }

        return $existing;
    }

    /**
     * Existing items are only updated when the user ticked the option, except for items this
     * very import created earlier: the rows of one item (its parent row and each variant row)
     * all resolve to the same record and must merge into it.
     */
    protected function shouldUpdate(Item $existing): bool
    {
        if ($this->options['updateExisting'] ?? false) {
            return true;
        }

        return $existing->created_at !== null
            && $this->import->created_at !== null
            && $existing->created_at->greaterThanOrEqualTo($this->import->created_at);
    }

    /**
     * Build the attributes and resolve every reference without writing anything, so a bad
     * row is rejected with its reason before it touches the database.
     */
    public function fillRecord(): void
    {
        $item = $this->record;
        $companyId = $this->getCompanyId();
        $data = $this->data;

        $this->originalVariantOptions = $item->variant_option_json ?? [];
        $this->originalVariantsEnabled = (bool) $item->variants_enabled;
        $this->originalInventoryId = $item->inventory_id;

        // Empty cells deliberately do not overwrite existing values.
        $attributes = ['name' => $data['item_name']];

        foreach (['barcode', 'sku', 'description'] as $field) {
            if (filled($data[$field] ?? null)) {
                $attributes[$field] = $data[$field];
            }
        }

        if (filled($data['sold_by'] ?? null)) {
            $attributes['sold_by'] = (int) $data['sold_by'];
        }

        $trackingEnabled = $this->parseTrackingEnabled($data);
        if ($trackingEnabled !== null) {
            $attributes['tracking_enabled'] = $trackingEnabled;
        }

        $rowVariant = null;
        $variants = [];

        if (filled($data['variant_name'] ?? null)) {
            $rowVariant = $this->buildVariant($data, $this->originalVariantOptions);
            $variants = $this->mergeVariant($this->originalVariantOptions, $rowVariant);
            $attributes['variant_option_json'] = $variants;
            $attributes['variants_enabled'] = true;
        } else {
            $this->assertNoOrphanVariantColumns($data);

            if (! $item->exists) {
                $attributes['variants_enabled'] = false;
            }
        }

        // Price/cost only apply to items without variants; variants carry their own.
        if ($rowVariant === null && ! $item->variants_enabled) {
            if (filled($data['selling_price'] ?? null)) {
                $attributes['price'] = (float) $data['selling_price'];
            }
            if (filled($data['cost_price'] ?? null)) {
                $attributes['cost'] = (float) $data['cost_price'];
            }
        }

        $this->validateBarcodes($attributes['barcode'] ?? null, $rowVariant, $variants, $item, $companyId);

        $companyOutlets = Outlet::where('company_id', $companyId)->pluck('id', 'name');

        $this->outletIds = $this->resolveOutletIds($companyOutlets, $data['outlets'] ?? null);
        $this->taxIds = [];
        $this->modifierIds = [];
        $this->requiredModifierNum = null;

        if (filled($data['taxes'] ?? null)) {
            $availableTaxes = Tax::whereHas('outlets', fn ($query) => $query->whereIn('outlets.id', $companyOutlets->values()))
                ->pluck('id', 'name');

            $this->taxIds = $this->matchNames(
                $availableTaxes, $data['taxes'], 'taxes', 'Taxes',
                ' (a tax must exist and be assigned to at least one outlet)',
            );
        }

        if (filled($data['modifiers'] ?? null)) {
            $availableModifiers = Modifier::whereHas('outlets', fn ($query) => $query->whereIn('outlets.id', $companyOutlets->values()))
                ->pluck('id', 'name');

            $this->modifierIds = $this->matchNames($availableModifiers, $data['modifiers'], 'modifiers', 'Modifiers');

            if (filled($data['required_modifier_num'] ?? null)) {
                $this->requiredModifierNum = (int) $data['required_modifier_num'];
            }
        }

        $this->itemAttributes = $attributes;
    }

    public function saveRecord(): void
    {
        $item = $this->record;
        $companyId = $this->getCompanyId();

        if (filled($categoryName = $this->data['category'] ?? null)) {
            $this->itemAttributes['category_id'] = Category::firstOrCreate(
                ['company_id' => $companyId, 'name' => $categoryName],
                ['color' => '#6B7280'],
            )->id;
        }

        $item->fill($this->itemAttributes)->save();

        $item->outlets()->syncWithoutDetaching($this->outletIds);

        if ($this->taxIds !== []) {
            $item->taxes()->syncWithoutDetaching($this->taxIds);
        }

        if ($this->modifierIds !== []) {
            if ($this->requiredModifierNum === null) {
                $item->modifiers()->syncWithoutDetaching($this->modifierIds);
            } else {
                $item->modifiers()->syncWithoutDetaching(
                    array_fill_keys($this->modifierIds, ['required_num' => $this->requiredModifierNum])
                );
            }
        }

        if (! $item->item_representation_id) {
            $representation = ItemRepresentation::create([
                'color' => '#cccccc',
                'shape' => 1,
                'use_image' => false,
            ]);
            $item->update(['item_representation_id' => $representation->id]);
        }

        // Keep inventories aligned with imported variants and tracking state.
        if ($item->tracking_enabled) {
            $item->enableTracking($this->originalVariantOptions);
            $this->disableReplacedSimpleInventory($item);
        } elseif (array_key_exists('tracking_enabled', $this->itemAttributes)) {
            $this->disableItemInventories($item);
        }
    }

    protected function getStaff(): Staff
    {
        if ($this->staff) {
            return $this->staff;
        }

        $staff = $this->import->user?->staff;

        if (! $staff?->company_id) {
            throw ValidationException::withMessages([
                'import' => 'The importing user is not linked to a company, so items cannot be imported.',
            ]);
        }

        return $this->staff = $staff;
    }

    protected function getCompanyId(): int|string
    {
        return $this->getStaff()->company_id;
    }

    /**
     * @return array<int, int|string>
     */
    protected function resolveOutletIds(Collection $companyOutlets, ?string $names): array
    {
        if (blank($names) || in_array(strtolower($names), ['all', 'all outlets'], true)) {
            return $companyOutlets->values()->all();
        }

        return $this->matchNames($companyOutlets, $names, 'outlets', 'Outlets');
    }

    /**
     * Match a pipe-separated list of names against the available records, ignoring case.
     * Any name that cannot be matched rejects the row, listing every missing name.
     *
     * @param  Collection<string, int|string>  $available  name => id
     * @return array<int, int|string>
     */
    protected function matchNames(Collection $available, string $list, string $field, string $label, string $hint = ''): array
    {
        $idsByName = $available->mapWithKeys(fn ($id, $name): array => [mb_strtolower(trim((string) $name)) => $id]);

        $ids = [];
        $missing = [];

        foreach (array_filter(array_map('trim', explode('|', $list)), fn (string $name): bool => $name !== '') as $requested) {
            $id = $idsByName->get(mb_strtolower($requested));

            if ($id === null) {
                $missing[] = $requested;
            } else {
                $ids[] = $id;
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                $field => "{$label} not found: ".implode(', ', $missing).$hint.'.',
            ]);
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function assertNoOrphanVariantColumns(array $data): void
    {
        foreach (['variant_price', 'variant_cost', 'variant_sku', 'variant_barcode'] as $field) {
            if (filled($data[$field] ?? null)) {
                throw ValidationException::withMessages([
                    'variant_name' => 'Variant Name is required when a variant price, cost, SKU or barcode is given.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function parseTrackingEnabled(array $row): ?bool
    {
        $value = $row['enable_inventory'] ?? null;

        if (blank($value)) {
            return null;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes'], true);
    }

    /**
     * Build the variant described by one row, keeping the identity (id, inventory) of the
     * existing variant it matches by SKU, barcode or name.
     *
     * @param  array<string, mixed>  $row
     * @param  array<int, array<string, mixed>>  $existingVariants
     * @return array<string, mixed>
     */
    protected function buildVariant(array $row, array $existingVariants): array
    {
        $name = trim((string) $row['variant_name']);
        $sku = trim((string) ($row['variant_sku'] ?? ''));
        $barcode = trim((string) ($row['variant_barcode'] ?? ''));
        $matched = $this->findMatchingVariant($existingVariants, $sku, $barcode, $name);

        return [
            'id' => $matched['id'] ?? Ulid::generate(),
            'name' => $name,
            'price' => filled($row['variant_price'] ?? null) ? (float) $row['variant_price'] : (float) ($matched['price'] ?? 0),
            'cost' => filled($row['variant_cost'] ?? null) ? (float) $row['variant_cost'] : (float) ($matched['cost'] ?? 0),
            'sku' => $sku !== '' ? $sku : ($matched['sku'] ?? ''),
            'barcode' => $barcode !== '' ? $barcode : ($matched['barcode'] ?? ''),
            'inventory_id' => $matched['inventory_id'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $existingVariants
     * @return array<string, mixed>|null
     */
    protected function findMatchingVariant(array $existingVariants, string $sku, string $barcode, string $name): ?array
    {
        foreach (['sku' => $sku, 'barcode' => $barcode, 'name' => $name] as $field => $needle) {
            if ($needle === '') {
                continue;
            }

            foreach ($existingVariants as $variant) {
                if (trim((string) ($variant[$field] ?? '')) === $needle) {
                    return $variant;
                }
            }
        }

        return null;
    }

    /**
     * Replace the variant with the same id, or append it.
     *
     * @param  array<int, array<string, mixed>>  $variants
     * @param  array<string, mixed>  $variant
     * @return array<int, array<string, mixed>>
     */
    protected function mergeVariant(array $variants, array $variant): array
    {
        foreach ($variants as $index => $existing) {
            if (($existing['id'] ?? null) === $variant['id']) {
                $variants[$index] = $variant;

                return $variants;
            }
        }

        $variants[] = $variant;

        return $variants;
    }

    /**
     * Barcodes must be unique across the company, and must not repeat within the item.
     *
     * @param  array<string, mixed>|null  $rowVariant  the variant this row adds or updates
     * @param  array<int, array<string, mixed>>  $variants  all of the item's variants after this row
     */
    protected function validateBarcodes(?string $mainBarcode, ?array $rowVariant, array $variants, Item $item, int|string $companyId): void
    {
        $errors = [];
        $ignoreItemId = $item->exists ? $item->getKey() : null;

        $isTaken = fn (string $barcode): bool => Validator::make(
            ['barcode' => $barcode],
            ['barcode' => [new UniqueBarcodeInCompany($companyId, $ignoreItemId, 'items')]],
        )->fails();

        if (filled($mainBarcode)) {
            if ($isTaken($mainBarcode)) {
                $errors[] = "Item barcode '{$mainBarcode}': This barcode already exists in your company.";
            }

            foreach ($variants as $variant) {
                if (($variant['barcode'] ?? '') === $mainBarcode) {
                    $errors[] = "Item barcode '{$mainBarcode}' cannot be the same as variant barcode (variant: {$variant['name']}).";
                    break;
                }
            }
        }

        if ($rowVariant !== null && filled($variantBarcode = $rowVariant['barcode'] ?? null)) {
            if ($isTaken($variantBarcode)) {
                $errors[] = "Variant barcode '{$variantBarcode}' (variant: {$rowVariant['name']}): This barcode already exists in your company.";
            }

            foreach ($variants as $variant) {
                if ($variant['id'] !== $rowVariant['id'] && ($variant['barcode'] ?? '') === $variantBarcode) {
                    $errors[] = "Variant barcode '{$variantBarcode}' is already used by another variant of this item (variant: {$variant['name']}).";
                    break;
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'barcode' => "Barcode validation failed:\n".implode("\n", $errors),
            ]);
        }
    }

    protected function disableReplacedSimpleInventory(Item $item): void
    {
        if (! $item->variants_enabled || $this->originalVariantsEnabled || ! $this->originalInventoryId) {
            return;
        }

        Inventory::whereKey($this->originalInventoryId)->update(['is_enabled' => false]);

        if ($item->inventory_id === $this->originalInventoryId) {
            $item->update(['inventory_id' => null]);
        }
    }

    protected function disableItemInventories(Item $item): void
    {
        $inventoryIds = array_filter([
            $item->inventory_id,
            ...array_column($item->variant_option_json ?? [], 'inventory_id'),
            ...array_column($this->originalVariantOptions, 'inventory_id'),
        ]);

        if ($inventoryIds !== []) {
            Inventory::whereIn('id', array_unique($inventoryIds))->update(['is_enabled' => false]);
        }
    }

    /**
     * Turn a database error into something a person can act on.
     */
    protected function formatErrorMessage(\Throwable $exception): string
    {
        $message = $exception->getMessage();

        // MySQL: Duplicate entry 'X' for key 'items_sku_unique'
        if (preg_match("/Duplicate entry '(.+)' for key '(.+)'/", $message, $matches)) {
            return match (true) {
                str_contains($matches[2], 'sku') => "SKU '{$matches[1]}' already exists",
                str_contains($matches[2], 'barcode') => "Barcode '{$matches[1]}' already exists",
                default => "Duplicate value '{$matches[1]}' for {$matches[2]}",
            };
        }

        // PostgreSQL: duplicate key value violates unique constraint "items_sku_unique" ... Key (sku)=(X) already exists.
        if (str_contains($message, 'duplicate key value violates unique constraint')) {
            if (preg_match('/Key \((.+?)\)=\((.+?)\) already exists/', $message, $matches)) {
                return "Duplicate value '{$matches[2]}' for {$matches[1]}";
            }

            return 'A value that must be unique already exists';
        }

        if (preg_match('/Column \'(.+?)\' cannot be null|null value in column "(.+?)"/', $message, $matches)) {
            return "Required field '".($matches[1] ?: $matches[2])."' is missing";
        }

        if (preg_match("/Data truncated for column '(.+?)'/", $message, $matches)) {
            return "Invalid value for field '{$matches[1]}'";
        }

        if (str_contains($message, 'value too long for type')) {
            return 'A value is too long for its column';
        }

        if (str_contains($message, 'invalid input syntax for type')) {
            return 'A value has the wrong format for its column';
        }

        if (str_contains($message, 'foreign key constraint')) {
            return 'Invalid reference - related record not found';
        }

        return str_replace(['SQLSTATE[', ']'], '', substr($message, 0, 200)) ?: class_basename($exception);
    }
}
