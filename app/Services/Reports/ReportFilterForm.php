<?php

namespace App\Services\Reports;

use App\Enums\ReportTypeEnum;
use App\Models\Category;
use App\Models\Customer;
use App\Models\OrderOption;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;

/**
 * The Create New Report form: a report type, then that report's own filters.
 *
 * Each type's filters live under `filters.<type>` so fields of different reports (several share
 * names such as `filterOutlet`) never overwrite each other. The sales reports use the same filter
 * names as the dashboard pages, so their values feed the pages' own `generateQuery()`.
 */
class ReportFilterForm
{
    /**
     * @return array<int, Component>
     */
    public static function schema(User $user): array
    {
        $types = ReportBuilder::availableTypes($user);

        return [
            Select::make('type')
                ->label('Report')
                ->options(static::typeOptions($types))
                ->required()
                ->live()
                ->native(false)
                ->placeholder('Choose a report'),

            ...array_map(
                fn (ReportTypeEnum $type): Group => Group::make(static::fieldsFor($type))
                    ->statePath("filters.{$type->value}")
                    ->visible(fn (Get $get): bool => $get('type') === $type->value)
                    ->columns(2),
                $types,
            ),
        ];
    }

    /**
     * Report types grouped by section, for the picker.
     *
     * @param  array<int, ReportTypeEnum>  $types
     * @return array<string, array<string, string>>
     */
    private static function typeOptions(array $types): array
    {
        $options = [];

        foreach ($types as $type) {
            $options[$type->group()][$type->value] = $type->label();
        }

        return $options;
    }

    /**
     * @return array<int, Component>
     */
    private static function fieldsFor(ReportTypeEnum $type): array
    {
        return match ($type) {
            ReportTypeEnum::ItemsExport => static::itemFilters(),
            ReportTypeEnum::Shifts => static::salesFilters(staff: false, orderOption: false, posDevice: false),
            ReportTypeEnum::Customers => [static::note('Every customer is included.')],
            ReportTypeEnum::Inventory => [static::note('Every enabled inventory item is included, with its current stock.')],
            ReportTypeEnum::InventoryHistory => static::inventoryHistoryFilters(),
            default => static::salesFilters(),
        };
    }

    private static function note(string $text): Text
    {
        return Text::make($text)->columnSpanFull();
    }

    /**
     * @return array<int, Component>
     */
    private static function itemFilters(): array
    {
        return [
            Select::make('category_ids')
                ->label('Categories')
                ->options(fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple()
                ->searchable()
                ->preload()
                ->native(false)
                ->placeholder('All categories'),

            Select::make('outlet_ids')
                ->label('Outlets')
                ->options(fn (): array => Outlet::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple()
                ->searchable()
                ->preload()
                ->native(false)
                ->placeholder('All outlets'),

            static::note('One row per item, or one row per variant, in the same layout as the import template. To update items in bulk, edit the file and upload it with Import Items, ticking "Update existing items". Items are matched by SKU, then barcode, then name, so give an item a SKU or barcode before renaming it in the file. Importing only adds or updates outlets, taxes, modifiers and variants; it never removes them.'),
        ];
    }

    /**
     * The same filters the dashboard pages offer, so the sales reports can be made without visiting them.
     *
     * @return array<int, Component>
     */
    private static function salesFilters(bool $staff = true, bool $orderOption = true, bool $posDevice = true): array
    {
        $years = range(now()->year, 2020);

        return [
            Select::make('filterYear')
                ->label('Year')
                ->options(array_combine($years, $years))
                ->live()
                ->afterStateUpdated(function ($set, $state): void {
                    if (filled($state)) {
                        $set('filterPeriod', null);
                    }
                })
                ->helperText('The period is ignored when a year is chosen.')
                ->native(false),

            DateRangePicker::make('filterPeriod')
                ->label('Period')
                ->maxSpan(['years' => 1])
                ->format('d/m/Y')
                ->default(fn (): string => Carbon::now()->startOfMonth()->format('d/m/Y').' - '.Carbon::now()->format('d/m/Y'))
                ->showDropdowns()
                ->useRangeLabels()
                ->placeholder('Select period')
                ->required(fn (Get $get): bool => blank($get('filterYear')))
                ->live()
                ->afterStateUpdated(function ($state, $set): void {
                    if (filled($state)) {
                        $set('filterYear', null);
                    }
                })
                ->helperText('Choose a period of up to one year, or a whole year.'),

            TimePicker::make('filterFromHour')->label('From time'),

            TimePicker::make('filterToHour')->label('To time'),

            Select::make('filterOutlet')
                ->label('Outlets')
                ->options(fn (): array => Outlet::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple()
                ->live()
                ->native(false)
                ->placeholder('All outlets'),

            Select::make('filterStaff')
                ->label('Staffs')
                ->visible($staff)
                ->options(function (Get $get): array {
                    $outlets = $get('filterOutlet');

                    return Staff::query()
                        ->when(filled($outlets), fn ($query) => $query->whereHas('outlets', fn ($outletQuery) => $outletQuery->whereIn('outlets.id', $outlets)))
                        ->with('user')
                        ->get()
                        ->pluck('user.name', 'id')
                        ->all();
                })
                ->multiple()
                ->native(false)
                ->placeholder('All staffs'),

            Select::make('filterOrderOption')
                ->label('Order option')
                ->visible($orderOption)
                ->options(function (Get $get): array {
                    $outlets = $get('filterOutlet');

                    return OrderOption::query()
                        ->when(filled($outlets), fn ($query) => $query->whereIn('outlet_id', $outlets))
                        ->pluck('name', 'id')
                        ->all();
                })
                ->multiple()
                ->native(false)
                ->placeholder('All order options'),

            Select::make('filterPosDevice')
                ->label('POS device')
                ->visible($posDevice)
                ->options(function (Get $get): array {
                    $outlets = $get('filterOutlet');

                    return PosDevice::query()
                        ->when(filled($outlets), fn ($query) => $query->whereIn('outlet_id', $outlets))
                        ->pluck('name', 'id')
                        ->all();
                })
                ->multiple()
                ->native(false)
                ->placeholder('All POS devices'),

            Select::make('filterCustomer')
                ->label('Customer')
                ->options(fn (): array => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple()
                ->searchable()
                ->native(false)
                ->placeholder('All customers'),
        ];
    }

    /**
     * The Inventory History list's filters.
     *
     * @return array<int, Component>
     */
    private static function inventoryHistoryFilters(): array
    {
        return [
            Select::make('type')
                ->label('Transaction type')
                ->options(['in' => 'Stock In', 'out' => 'Stock Out', 'adjustment' => 'Stock Adjustment'])
                ->native(false)
                ->placeholder('All types'),

            Select::make('reason')
                ->label('Reason')
                ->options(array_combine(
                    $reasons = ['Stock Count', 'Receiving Item', 'Damage', 'Lost', 'Return', 'Expired', 'Internal Use'],
                    $reasons,
                ))
                ->native(false)
                ->placeholder('All reasons'),

            Select::make('outlet_ids')
                ->label('Outlets')
                ->options(fn (): array => Outlet::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple()
                ->native(false)
                ->placeholder('All outlets'),

            Select::make('supplier_ids')
                ->label('Suppliers')
                ->options(fn (): array => Supplier::query()->orderBy('name')->pluck('name', 'id')->all())
                ->multiple()
                ->native(false)
                ->placeholder('All suppliers'),

            Select::make('performed_by_ids')
                ->label('Employees')
                ->options(fn (): array => Staff::query()->with('user')->get()->pluck('user.name', 'id')->all())
                ->multiple()
                ->searchable()
                ->native(false)
                ->placeholder('All employees'),

            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    DatePicker::make('performed_from')->label('From'),
                    DatePicker::make('performed_until')->label('To'),
                ]),
        ];
    }
}
