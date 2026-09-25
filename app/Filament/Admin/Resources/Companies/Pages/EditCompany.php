<?php

namespace App\Filament\Admin\Resources\Companies\Pages;

use App\Filament\Admin\Resources\Companies\CompanyResource;
use App\Mail\AccountBannedNotification;
use App\Models\PosDevice;
use App\Support\DeletionImpact;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Mail;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Auto-create access control record if it doesn't exist
        if (! $this->record->accessControl) {
            $this->record->accessControl()->create([
                'is_active' => false,
            ]);
            $this->record->refresh();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('accessControl')
                ->label('Access Control')
                ->icon('heroicon-o-shield-check')
                ->fillForm(fn (): array => $this->record->accessControl?->toArray() ?? [])
                ->form([
                    Section::make('Access Control Settings')
                        ->schema([
                            Toggle::make('is_banned')
                                ->label('Banned')
                                ->helperText('Enable to ban this company from accessing the system')
                                ->default(false)
                                ->live()
                                ->afterStateUpdated(function (Set $set, $state) {
                                    if ($state) {
                                        $set('is_active', false);
                                    }
                                }),

                            Toggle::make('is_active')
                                ->label('Active')
                                ->helperText('Enable to enforce access control expiry')
                                ->default(false)
                                ->disabled(fn ($get) => $get('is_banned'))
                                ->live(),

                            TextInput::make('duration')
                                ->label('Duration (days)')
                                ->numeric()
                                ->minValue(1)
                                ->placeholder('Ex: 30')
                                ->visible(fn ($get) => $get('is_active') && ! $get('is_banned'))
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Set $set, $state, $get) {
                                    $startDate = $get('start_date');
                                    if ($state && $startDate) {
                                        $set('end_date', Carbon::parse($startDate)->addDays((int) $state)->format('Y-m-d'));
                                    }
                                }),

                            Grid::make(2)
                                ->schema([
                                    DatePicker::make('start_date')
                                        ->label('Start Date')
                                        ->native(false)
                                        ->live()
                                        ->placeholder('dd/mm/yyyy')
                                        ->afterStateUpdated(function (Set $set, $state, $get) {
                                            $duration = $get('duration');
                                            if ($state && $duration) {
                                                $set('end_date', Carbon::parse($state)->addDays((int) $duration)->format('Y-m-d'));
                                            }
                                        }),

                                    DatePicker::make('end_date')
                                        ->label('End Date')
                                        ->placeholder('dd/mm/yyyy')
                                        ->native(false)
                                        ->disabled()
                                        ->dehydrated(),
                                ])
                                ->visible(fn ($get) => $get('is_active') && ! $get('is_banned')),

                            Actions::make([
                                Action::make('sendBanEmail')
                                    ->label('Send Ban Email')
                                    ->icon('heroicon-o-envelope')
                                    ->color('danger')
                                    ->requiresConfirmation()
                                    ->modalHeading('Send Ban Notification Email')
                                    ->modalDescription('Are you sure you want to send the ban notification email to all company owners?')
                                    ->modalSubmitActionLabel('Send Email')
                                    ->action(function () {
                                        $this->sendBanNotificationEmail();
                                        $this->record->accessControl->update(['is_ban_email_sent' => true]);

                                        Notification::make()
                                            ->title('Ban Email Sent')
                                            ->body('Ban notification email has been sent to company owners.')
                                            ->success()
                                            ->send();
                                    }),
                            ])->visible(fn ($get) => $get('is_banned') && $this->record->accessControl?->is_ban_email_sent),
                        ]),
                ])
                ->action(function (array $data): void {
                    $accessControl = $this->record->accessControl;
                    $wasBanned = $accessControl->is_banned;
                    $isBanned = $data['is_banned'] ?? false;

                    // Force is_active to false if banned
                    if ($isBanned) {
                        $data['is_active'] = false;

                        // Deactivate all POS devices related to this company (individually to trigger model events)
                        $company = $this->record;
                        $outletIds = $company->outlets()->pluck('id');

                        if ($outletIds->isNotEmpty()) {
                            $posDevices = PosDevice::whereIn('outlet_id', $outletIds)->get();
                            foreach ($posDevices as $device) {
                                $device->update(['is_active' => false]);
                            }
                        }
                    }

                    $accessControl->update($data);

                    // Send ban email if newly banned and email not sent yet
                    if ($isBanned && (! $wasBanned || ! $accessControl->is_ban_email_sent)) {
                        $this->sendBanNotificationEmail();
                        $accessControl->update(['is_ban_email_sent' => true]);

                        Notification::make()
                            ->title('Company Banned')
                            ->body('Ban notification email has been sent to company owners.')
                            ->warning()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Access Control Updated')
                            ->success()
                            ->send();
                    }
                }),

            DeleteAction::make()
                ->modalContent(fn ($record) => DeletionImpact::view($record, [
                    'g0' => [
                        'label' => 'Company data',
                        'relations' => [
                            'Outlets' => 'outlets',
                            'Staff' => 'staffs',
                            'Categories' => 'categories',
                            'Role groups' => 'roleGroups',
                            'Department printers' => 'departmentPrinters',
                            'Cash drawer logs' => 'cashDrawerLogs',
                            'Printing logs' => 'printingLogs',
                            'Deleted sale items' => 'deletedSaleItems',
                            'Access control' => 'accessControl',
                        ],
                    ],
                ]))
                ->icon('heroicon-o-trash'),
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getTitle(): string|Htmlable
    {
        $text = 'Edit '.$this->record->name;

        return $text;
    }

    /**
     * Send ban notification email to company owners.
     */
    protected function sendBanNotificationEmail(): void
    {
        $company = $this->record;
        $company->load(['staffs.user', 'staffs.roleGroup']);

        $owners = $company->staffs->filter(function ($staff) {
            return $staff->roleGroup?->name === 'Owner'
                && ! empty($staff->user?->email);
        });

        foreach ($owners as $staff) {
            Mail::to($staff->user->email)->queue(
                new AccountBannedNotification($company, 'Your account has been suspended by an administrator.')
            );
        }
    }
}
