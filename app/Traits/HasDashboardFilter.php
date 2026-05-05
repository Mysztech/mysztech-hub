<?php

namespace App\Traits;

use Filament\Schemas\Components\Grid;
use Filament\Actions\Action;
use App\Models\Customer;
use App\Models\OrderOption;
use App\Models\Outlet;
use App\Models\PosDevice;
use App\Models\Staff;
use Carbon\Carbon;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Pages\Dashboard\Actions\FilterAction;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;

trait HasDashboardFilter
{
    public static bool $hasStaffFilter = true;
    public static bool $hasOrderOptionFilter = true;
    public static bool $hasPosDeviceFilter = true;

    public string $filterLabel = "";

    /**
     * Get shared session key for all dashboard filters
     */
    public static function getSharedFiltersSessionKey(): string
    {
        return 'dashboard_shared_filters';
    }

    /**
     * Initialize filters with session persistence
     */
    protected function initializeFilters(?callable $appendLabel = null): void
    {
        $filtersSessionKey = static::getSharedFiltersSessionKey();

        // Load from session first if available, otherwise use defaults
        if (session()->has($filtersSessionKey)) {
            $this->filters = session()->get($filtersSessionKey);
        } elseif (empty($this->filters)) {
            $this->filters = $this->getDefaultFilters();
        }

        // Normalize table filter values from query string if filters exist
        if ($this->filters && method_exists($this, 'normalizeTableFilterValuesFromQueryString')) {
            $this->normalizeTableFilterValuesFromQueryString($this->filters);
        }

        // Save to session
        session()->put(
            $filtersSessionKey,
            $this->filters,
        );

        // Set the label based on current filters
        $this->filterLabel = $this->getLabel($this->filters);
        if ($appendLabel && is_callable($appendLabel)) {
            $this->filterLabel = $this->filterLabel . $appendLabel($this->filters);
        }
    }

    public static function getDefaultFilters(): array
    {
        $today = Carbon::now();
        return [
            'filterYear' => null,
            'filterPeriod' => $today->startOfDay()->format('d/m/Y - d/m/Y'),
            'filterFromHour' => null,
            'filterToHour' => null,
            'filterOutlet' => null,
            'filterStaff' => null,
            'filterCustomer' => null,
        ];
    }

    protected function dashboardFilters(?string $model = null, ?array $extraFilters = [], ?callable $appendLabel = null, ?bool $updateSession = true): array
    {
        try {
            // The filters are already initialized in the mount method
            // Ensure filters are initialized for subsequent requests (like polling)
            if (empty($this->filters)) {
                $this->filters = static::getDefaultFilters();
            }
            
            if (empty($this->filterLabel)) {
                $this->filterLabel = $this->getLabel($this->filters);
            }

            $oldestYear = null;
            $currentYear = now()->year;

            if ($model == null) {
                $years = range(Carbon::now()->year, 2020);
                $yearOptions = array_combine($years, $years);
            } else {
                $modelClass = str_replace('/', '\\', $model);
                $modelInstance = new $modelClass;

                // Get the oldest year from table model or set as current if no data
                $oldestReceipt = $modelInstance::oldest('created_at')->first();
                $oldestYear = $oldestReceipt ? Carbon::parse($oldestReceipt->created_at)->year : now()->year;

                $years = range($oldestYear, $currentYear);
                $yearOptions = array_combine($years, $years);
            }

        return [
            FilterAction::make()
                ->label(fn() => $this->filterLabel)
                ->after(function ($data) use ($appendLabel, $updateSession) {
                    try {
                        // Ensure data is an array
                        if (!is_array($data)) {
                            $data = static::getDefaultFilters();
                        }

                        if (($data['filterYear'] ?? null) == null && ($data['filterPeriod'] ?? null) == null) {
                            //default to this year
                            $this->filters['filterYear'] = Carbon::now()->year;
                            $data['filterYear'] = $this->filters['filterYear'];
                        }

                        if ($updateSession) {
                            $this->filters = $data;
                            //update session for classes that were unable to update automatically
                            session()->put(
                                static::getSharedFiltersSessionKey(),
                                $this->filters,
                            );
                            //update table
                            if (method_exists($this, 'resetTable')) {
                                $this->resetTable();
                            }
                        }

                        $this->filterLabel = $this->getLabel($data);
                        if ($appendLabel && is_array($data)) {
                            $this->filterLabel = $this->filterLabel . $appendLabel($data);
                        }
                    } catch (\Throwable $e) {
                        logger()->error('Filter after callback error: ' . $e->getMessage());
                    }
                })
                ->schema([
                    Select::make('filterYear')
                        ->label('Year')
                        ->options($yearOptions)
                        ->afterStateUpdated(function ($set, $state) {
                            if ($state != null) {
                                $set('filterPeriod', null);
                            }
                        })
                        ->live()
                        ->helperText("Period filter will be ignored if using Year filter")
                        ->native(false),

                    DateRangePicker::make('filterPeriod')
                        ->label('Period')
                        ->maxSpan(['years' => 1])
                        ->format('d/m/Y')
                        ->default(function () {
                            return Carbon::now()->startOfDay()->format('d/m/Y - d/m/Y');
                        })
                        ->icon('heroicon-o-backspace')
                        ->showDropdowns()
                        ->minYear($oldestYear ?? null)
                        ->maxYear($currentYear ?? null)
                        ->useRangeLabels()
                        ->disableClear(false)
                        ->helperText('Default is set to today (from start of day until end of day).')
                        ->placeholder('Select period')
                        ->afterStateUpdated(function ($state, $set) {
                            if ($state != null) {
                                $set('filterYear', null);
                            }
                        })
                        ->live(),

                    Grid::make(2)
                        ->schema([
                            TimePicker::make('filterFromHour')
                                ->hintAction(Action::make('Clear')
                                    ->hiddenLabel()
                                    ->icon('heroicon-o-backspace')
                                    ->action(fn($set) => $set('filterFromHour', null)))
                                ->live()
                                ->label('From'),
                            TimePicker::make('filterToHour')
                                ->hintAction(Action::make('Clear')
                                    ->hiddenLabel()
                                    ->icon('heroicon-o-backspace')
                                    ->action(fn($set) => $set('filterToHour', null)))
                                ->label('To'),
                        ]),

                    Select::make('filterOutlet')
                        ->label('Outlets')
                        ->options(Outlet::pluck('name', 'id'))
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->live()
                        ->afterStateUpdated(function ($state, $old, $set, $get) {
                            if (empty($state)) {
                                return;
                            }

                            if ($state != $old) {
                                $staffs =  $get('filterStaff') ?? [];
                                $orderOptions =  $get('filterOrderOption') ?? [];
                                $posDevice = $get('filterPosDevice') ?? [];

                                $selectStaff  = Staff::whereHas('outlets', fn($q) => $q->whereIn('outlets.id', $state))
                                    ->get()
                                    ->filter(fn($r) => collect($staffs)->contains($r->id))
                                    ->pluck('id')
                                    ->toArray();
                                $selectOrderOption = OrderOption::whereIn('outlet_id', $state)
                                    ->get()
                                    ->filter(fn($r) => collect($orderOptions)->contains($r->id))
                                    ->pluck('id')
                                    ->toArray();
                                $selectPosDevice = PosDevice::whereIn('outlet_id', $state)
                                    ->get()
                                    ->filter(fn($r) => collect($posDevice)->contains($r->id))
                                    ->pluck('id')
                                    ->toArray();

                                $set('filterStaff', $selectStaff);
                                $set('filterOrderOption', $selectOrderOption);
                                $set('filterPosDevice', $selectPosDevice);
                            }
                        })
                        ->native(false),

                    Select::make('filterStaff')
                        ->label('Staffs')
                        ->visible(static::$hasStaffFilter)
                        ->live()
                        ->options(function ($get,) {
                            $outlets = $get('filterOutlet');

                            if ($outlets && !empty($outlets)) {
                                return Staff::whereHas('outlets', fn($q) => $q->whereIn('outlets.id', $outlets))
                                    ->with('user')->get()->pluck('user.name', 'id');
                            }
                            return Staff::with('user')->get()->pluck('user.name', 'id');
                        })
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->native(false),

                    Select::make('filterOrderOption')
                        ->label('Order Option')
                        ->visible(static::$hasOrderOptionFilter)
                        ->live()
                        ->options(function ($get) {
                            $outlets = $get('filterOutlet');
                            if ($outlets && !empty($outlets)) {
                                $orderOptions = OrderOption::whereIn('outlet_id', $outlets)->with('outlet')->get();
                            } else {
                                $orderOptions = OrderOption::with('outlet')->get();
                            }
                            return $orderOptions->mapWithKeys(fn($o) => [$o->id => "<div class='flex justify-between'> <span class='mr-2'>{$o->name}</span> <span class='text-gray-400'>{$o->outlet->name}</span></div>"]);
                        })
                        ->allowHtml()
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->native(false),

                    Select::make('filterPosDevice')
                        ->label('Pos Device')
                        ->visible(static::$hasPosDeviceFilter)
                        ->live()
                        ->options(function ($get) {
                            $outlets = $get('filterOutlet');
                            if ($outlets && !empty($outlets)) {
                                return PosDevice::whereHas('outlet', fn($q) => $q->whereIn(
                                    'id',
                                    $outlets
                                ))->pluck('name', 'id');
                            }
                            
                            // Safely get user's outlets with null checks
                            $user = auth()->user();
                            if ($user && $user->staff) {
                                return PosDevice::whereHas('outlet', fn($q) => $q->whereIn(
                                    'id',
                                    $user->staff->outlets()->pluck('outlets.id')
                                ))->pluck('name', 'id');
                            }
                            
                            return [];
                        })
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->native(false),

                    Select::make('filterCustomer')
                        ->label('Customer')
                        ->options(Customer::pluck('name', 'id'))
                        ->live()
                        ->multiple()
                        ->native(false),

                    ...$extraFilters,
                ]),
        ];
        } catch (\Throwable $e) {
            // Log the error and return empty array to prevent page crash
            logger()->error('Dashboard filter error: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString()
            ]);
            return [];
        }
    }

    public function getLabel($data): string
    {
        // Ensure data is an array
        if (!is_array($data)) {
            $data = static::getDefaultFilters();
        }

        // Format period display
        $period = Carbon::now()->format('d/m/Y');
        if (!empty($data['filterPeriod']) && is_string($data['filterPeriod']) && str_contains($data['filterPeriod'], '-')) {
            // Handle date range value from DateRangePicker
            $parts = explode('-', $data['filterPeriod']);
            if (count($parts) >= 2) {
                $start = trim($parts[0]);
                $end = trim($parts[1]);
                $isToday = $start == $period && $end == $period;
                if ($isToday) {
                    $period = 'Today';
                } else {
                    $period = $data['filterPeriod'];
                }
            }
        } elseif (!empty($data['filterYear'])) {
            //if period is not set, use year filter
            $period = $data['filterYear'];
            if ($data['filterYear'] == Carbon::now()->year) {
                $period = 'This Year';
            }
        }

        // Format time display
        $time = 'All Day';
        $fromHour = $data['filterFromHour'] ?? null;
        $toHour = $data['filterToHour'] ?? null;

        if ($fromHour && $toHour) {
            $from = Carbon::parse($fromHour)->format('h:i A');
            $to = Carbon::parse($toHour)->format('h:i A');
            $time = $from . ' - ' . $to;
        } elseif ($fromHour) {
            $from = Carbon::parse($fromHour)->format('h:i A');
            $time = 'From ' . $from;
        } elseif ($toHour) {
            $to = Carbon::parse($toHour)->format('h:i A');
            $time = 'Until ' . $to;
        }

        // Format outlets display
        $outlets = 'All Outlets';
        if (!empty($data['filterOutlet'])) {
            $outletIds = array_values($data['filterOutlet']);
            $outletCount = count($outletIds);

            if ($outletCount > 0) {
                // Fetch outlets in a single query to improve performance
                $outletNames = Outlet::whereIn('id', $outletIds)->pluck('name', 'id')->toArray();

                if ($outletCount > 1) {
                    $firstOutletName = $outletNames[$outletIds[0]] ?? 'Unknown';
                    $outlets = $firstOutletName . ', +' . ($outletCount - 1);
                } else {
                    $outlets = $outletNames[$outletIds[0]] ?? 'Unknown';
                }
            }
        }

        $customers = 'All Customers';
        if (!empty($data['filterCustomer'])) {
            $cIds = array_values($data['filterCustomer']);
            $cCounts = count($cIds);

            if ($cCounts > 0) {
                // Fetch outlets in a single query to improve performance
                $cNames = Customer::whereIn('id', $cIds)->pluck('name', 'id')->toArray();

                if ($cCounts > 1) {
                    $firstCname = $cNames[$cIds[0]] ?? 'Unknown';
                    $customers = $firstCname . ', +' . ($cCounts - 1);
                } else {
                    $customers = $cNames[$cIds[0]] ?? 'Unknown';
                }
            }
        }

        if (static::$hasStaffFilter) {
            // Format staff display
            $staffs = 'All Staffs';
            if (!empty($data['filterStaff'])) {
                $staffIds = array_values($data['filterStaff']);
                $staffCount = count($staffIds);

                if ($staffCount > 0) {
                    // Fetch staff names in a single query to improve performance
                    $staffData = Staff::with('user')->whereIn('id', $staffIds)->get();
                    $staffNames = $staffData->pluck('user.name', 'id')->toArray();

                    if ($staffCount > 2) {
                        $firstStaffName = $staffNames[$staffIds[0]] ?? 'Unknown';
                        $secondStaffName = $staffNames[$staffIds[1]] ?? 'Unknown';
                        $staffs = $firstStaffName . ', ' . $secondStaffName . ', +' . ($staffCount - 2);
                    } else {
                        $staffNamesList = [];
                        foreach ($staffIds as $id) {
                            $staffNamesList[] = $staffNames[$id] ?? 'Unknown';
                        }
                        $staffs = implode(', ', $staffNamesList);
                    }
                }
            }
        }

        // Format order options display
        $orderOptionLabel = 'All Order Options';
        if (!empty($data['filterOrderOption'])) {
            $orderOptions = array_values($data['filterOrderOption']);
            $count = count($orderOptions);

            if ($count > 0) {
                // Fetch orderOptions in a single query to improve performance
                $orderOptionNames = OrderOption::whereIn('id', $orderOptions)->pluck('name', 'id')->toArray();

                if ($count > 1) {
                    $first = $orderOptionNames[$orderOptions[0]] ?? 'Unknown';
                    $orderOptionLabel = $first . ', +' . ($count - 1);
                } else {
                    $orderOptionLabel = $orderOptionNames[$orderOptions[0]] ?? 'Unknown';
                }
            }
        }

        // Format pos devices display
        $posDeviceLabel = 'All Pos Device';
        if (!empty($data['filterPosDevice'])) {
            $pds = array_values($data['filterPosDevice']);
            $count = count($pds);

            if ($count > 0) {
                // Fetch orderOptions in a single query to improve performance
                $pdNames = PosDevice::whereIn('id', $pds)->pluck('name', 'id')->toArray();

                if ($count > 1) {
                    $first = $pdNames[$pds[0]] ?? 'Unknown';
                    $posDeviceLabel = $first . ', +' . ($count - 1);
                } else {
                    $posDeviceLabel = $pdNames[$pds[0]] ?? 'Unknown';
                }
            }
        }

        $label = "{$period} | {$time} | {$outlets}";

        // Combine all parts into a label
        if (static::$hasStaffFilter) {
            $label = $label . " | {$staffs}";
        }

        if (static::$hasOrderOptionFilter) {
            $label = $label . " | {$orderOptionLabel}";
        }

        if (static::$hasPosDeviceFilter) {
            $label = $label . " | {$posDeviceLabel}";
        }

        $label = $label . " | {$customers}";

        return $label;
    }
}
