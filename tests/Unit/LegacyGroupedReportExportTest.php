<?php

use App\Models\Customer;
use App\Models\Report;
use App\Models\User;
use App\Services\Reports\DataExportWriter;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Collection;

class GroupedRowsTestExporter extends Exporter
{
    protected static ?string $model = Customer::class;

    public static function reportRecords(array $options): Collection
    {
        return collect([
            (new Customer)->forceFill(['name' => 'Small']),
            (new Customer)->forceFill(['name' => 'Large']),
        ]);
    }

    public static function getColumns(): array
    {
        return [ExportColumn::make('name')->label('Name')];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return '';
    }
}

test('a legacy query report exports every grouped row instead of its old master item count', function () {
    $report = (new Report)->forceFill([
        'payload' => 'legacy-query',
        'filters' => [
            'exporter' => GroupedRowsTestExporter::class,
            'column_map' => ['name' => 'Name'],
            'options' => [],
            'total_rows' => 1,
        ],
    ]);
    $report->setRelation('user', new User);

    $files = (new DataExportWriter($report))->write();

    try {
        expect($files['rows'])->toBe(2)->and($files['failed'])->toBe(0);
    } finally {
        unlink($files['csv']);
        unlink($files['xlsx']);
    }
});
