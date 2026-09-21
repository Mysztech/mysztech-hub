<?php

namespace App\Filament\Customer\Resources\Reports\Pages;

use App\Enums\ReportTypeEnum;
use App\Filament\Customer\Resources\Reports\ReportResource;
use App\Services\Reports\ReportBuilder;
use App\Services\Reports\ReportFilterForm;
use App\Services\Reports\ReportRequestException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->createReportAction(),

            Action::make('refresh')
                ->label('Refresh')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(fn () => $this->resetTable()),
        ];
    }

    /**
     * Pick a report and its filters here, without visiting the page the data comes from.
     */
    protected function createReportAction(): Action
    {
        return Action::make('createReport')
            ->label('Create New Report')
            ->icon('heroicon-o-sparkles')
            ->modalHeading('Create New Report')
            ->modalDescription('Choose a report and its filters. It is generated in the background and appears in the list below when it is ready, ready to download as XLSX or CSV.')
            ->modalSubmitActionLabel('Generate report')
            ->modalWidth(Width::ThreeExtraLarge)
            ->visible(fn (): bool => ReportBuilder::availableTypes(Auth::user()) !== [])
            ->schema(fn (): array => ReportFilterForm::schema(Auth::user()))
            ->action(function (array $data, Action $action): void {
                $type = ReportTypeEnum::from($data['type']);

                try {
                    ReportBuilder::create($type, Auth::user(), $data['filters'][$type->value] ?? []);
                } catch (ReportRequestException $exception) {
                    Notification::make()
                        ->title('Cannot create this report')
                        ->body($exception->getMessage())
                        ->danger()
                        ->send();

                    // Keep the form open so the filters can be changed.
                    $action->halt();

                    return;
                }

                Notification::make()
                    ->title('Report is being generated')
                    ->body("{$type->label()} will appear in the list below when it is ready.")
                    ->success()
                    ->send();
            });
    }
}
