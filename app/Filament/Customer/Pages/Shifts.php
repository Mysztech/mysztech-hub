<?php

namespace App\Filament\Customer\Pages;

use App\Enums\PermissionEnum;
use App\Filament\Customer\Widgets\ShiftsListTable;
use App\Filament\Exports\ShiftExporter;
use App\Models\PosDevice;
use App\Models\Staff;
use App\Traits\HasDashboardFilter;
use App\Filament\Actions\ReportExportAction;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard\Concerns\HasFiltersAction;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Url;

class Shifts extends BaseDashboard
{
    use HasDashboardFilter;
    use HasFiltersAction;

    protected static string | \BackedEnum | null $navigationIcon = null;

    protected static string | \UnitEnum | null $navigationGroup = 'Dashboard';

    #[Url]
    public ?array $filters = null;
    protected static ?string $title = "Shifts";
    protected static ?int $navigationSort = 4;

    protected static string $routePath = 'shifts';

    public function __construct()
    {
        static::$hasStaffFilter = false; // override trait var
        static::$hasOrderOptionFilter = false;
        static::$hasPosDeviceFilter = false;
    }

    // Default filter values
    protected function getDefaultFilters(): array
    {
        return [
            ...HasDashboardFilter::getDefaultFilters(),
            'filterPosDevice' => null,
            'filterOpenedBy' => null,
            'filterClosedBy' => null,
        ];
    }

    public static function getNavigationIcon(): string|Htmlable|null
    {
        return null;
    }

    public static function canAccess(): bool
    {
        return auth()->user()->can(PermissionEnum::ViewSalesReport()->value);
    }

    public function mount(): void
    {
        // Initialize filters with session persistence
        $this->initializeFilters([$this, 'appendLabel']);
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->dashboardFilters(
                extraFilters: [
                    Select::make('filterPosDevice')
                        ->label('POS Devices')
                        ->options(PosDevice::pluck('name', 'id'))
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->native(false),

                    Select::make('filterOpenedBy')
                        ->label('Opened By')
                        ->options(function () {
                            return Staff::with('user')->get()->pluck('user.name', 'id');
                        })
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->native(false),

                    Select::make('filterClosedBy')
                        ->label('Closed By')
                        ->options(function () {
                            return Staff::with('user')->get()->pluck('user.name', 'id');
                        })
                        ->multiple()
                        ->selectablePlaceholder(false)
                        ->native(false),
                ],
                appendLabel: [$this, 'appendLabel']
            ),

            ReportExportAction::make()
                ->exporter(ShiftExporter::class)
                ->label('Export')
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->maxRows(100000)
        ];
    }

    public function appendLabel(array $data): string
    {
        // Format POS devices display
        $posDevices = 'All POS Devices';
        if (!empty($data['filterPosDevice'])) {
            $deviceIds = array_values($data['filterPosDevice']);
            $deviceCount = count($deviceIds);

            if ($deviceCount > 0) {
                // Fetch POS device names in a single query to improve performance
                $deviceNames = PosDevice::whereIn('id', $deviceIds)->pluck('name', 'id')->toArray();

                if ($deviceCount > 1) {
                    $firstDeviceName = $deviceNames[$deviceIds[0]] ?? 'Unknown';
                    $posDevices = $firstDeviceName . ', +' . ($deviceCount - 1);
                } else {
                    $posDevices = $deviceNames[$deviceIds[0]] ?? 'Unknown';
                }
            }
        }

        // Format opened by staff display
        $openedByStaff = 'All Staffs';
        if (!empty($data['filterOpenedBy'])) {
            $staffIds = array_values($data['filterOpenedBy']);
            $staffCount = count($staffIds);

            if ($staffCount > 0) {
                // Fetch staff names in a single query to improve performance
                $staffData = Staff::with('user')->whereIn('id', $staffIds)->get();
                $staffNames = $staffData->pluck('user.name', 'id')->toArray();

                if ($staffCount > 2) {
                    $firstStaffName = $staffNames[$staffIds[0]] ?? 'Unknown';
                    $secondStaffName = $staffNames[$staffIds[1]] ?? 'Unknown';
                    $openedByStaff = $firstStaffName . ', ' . $secondStaffName . ', +' . ($staffCount - 2);
                } else {
                    $staffNamesList = [];
                    foreach ($staffIds as $id) {
                        $staffNamesList[] = $staffNames[$id] ?? 'Unknown';
                    }
                    $openedByStaff = implode(', ', $staffNamesList);
                }
            }
        }

        // Format closed by staff display
        $closedByStaff = 'All Staffs';
        if (!empty($data['filterClosedBy'])) {
            $staffIds = array_values($data['filterClosedBy']);
            $staffCount = count($staffIds);

            if ($staffCount > 0) {
                // Fetch staff names in a single query to improve performance
                $staffData = Staff::with('user')->whereIn('id', $staffIds)->get();
                $staffNames = $staffData->pluck('user.name', 'id')->toArray();

                if ($staffCount > 2) {
                    $firstStaffName = $staffNames[$staffIds[0]] ?? 'Unknown';
                    $secondStaffName = $staffNames[$staffIds[1]] ?? 'Unknown';
                    $closedByStaff = $firstStaffName . ', ' . $secondStaffName . ', +' . ($staffCount - 2);
                } else {
                    $staffNamesList = [];
                    foreach ($staffIds as $id) {
                        $staffNamesList[] = $staffNames[$id] ?? 'Unknown';
                    }
                    $closedByStaff = implode(', ', $staffNamesList);
                }
            }
        }

        // Combine all parts into a label
        return " | {$posDevices} | {$openedByStaff} | {$closedByStaff}";
    }

    public function getColumns(): int|array
    {
        return 6;
    }

    public function getWidgets(): array
    {
        return [
            ShiftsListTable::class,
        ];
    }
}
