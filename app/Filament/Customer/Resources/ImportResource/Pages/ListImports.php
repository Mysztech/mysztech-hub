<?php

namespace App\Filament\Customer\Resources\ImportResource\Pages;

use App\Filament\Customer\Resources\ImportResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions\Imports\Models\Import;

class ListImports extends ListRecords
{
    protected static string $resource = ImportResource::class;

    protected static ?string $pollingInterval = null;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(fn() => $this->dispatch('$refresh')),
        ];
    }

    public function mount(): void
    {
        parent::mount();

        // Enable polling if there are active imports (not yet completed)
        $hasActiveImports = Import::whereNull('completed_at')->exists();

        if ($hasActiveImports) {
            static::$pollingInterval = '2s';
        }
    }
}
