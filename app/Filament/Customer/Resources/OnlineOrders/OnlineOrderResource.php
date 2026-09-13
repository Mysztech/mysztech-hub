<?php
//M
namespace App\Filament\Customer\Resources\OnlineOrders;

use App\Filament\Customer\Resources\OnlineOrders\Pages\ListOnlineOrders;
use App\Models\OnlineOrder;
use App\Services\OnlineOrdering\OnlineOrderWorkflow;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class OnlineOrderResource extends Resource
{
    protected static ?string $model = OnlineOrder::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Dashboard';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Online Orders';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order Details')->schema([
                    TextEntry::make('order_number'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('fulfillment_type'),
                    TextEntry::make('total_amount')->money('MYR'),
                    TextEntry::make('remarks'),
                ])->columns(2),
                Section::make('Customer Details')->schema([
                    TextEntry::make('customer_name'),
                    TextEntry::make('customer_phone'),
                    TextEntry::make('customer_email'),
                ])->columns(3),
                Section::make('Items')->schema([
                    RepeatableEntry::make('items')->schema([
                        TextEntry::make('item_name')->label('Item'),
                        TextEntry::make('quantity'),
                        TextEntry::make('price')->money('MYR'),
                    ])->columns(3)
                ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')->columns([
            TextColumn::make('order_number')->searchable()->copyable(),
            TextColumn::make('outlet.name')->sortable(),
            TextColumn::make('customer_name')->label('Customer')->searchable(),
            TextColumn::make('customer_phone')->label('Phone'),
            TextColumn::make('total_amount')->money('MYR')->label('Total'),
            TextColumn::make('status')->badge(),
            TextColumn::make('created_at')->dateTime('d/m/Y H:i'),
        ])->filters([
            SelectFilter::make('status')->options(array_combine([
                OnlineOrder::SUBMITTED, OnlineOrder::ACCEPTED, OnlineOrder::PREPARING,
                OnlineOrder::READY, OnlineOrder::COMPLETED, OnlineOrder::CANCELLED,
            ], ['Submitted', 'Accepted', 'Preparing', 'Ready', 'Completed', 'Cancelled'])),
        ])->recordActions([
            ViewAction::make(),
            self::transitionAction('accept', 'Accept', OnlineOrder::ACCEPTED, 'success'),
            self::transitionAction('prepare', 'Preparing', OnlineOrder::PREPARING, 'warning'),
            self::transitionAction('ready', 'Ready', OnlineOrder::READY, 'info'),
            self::transitionAction('complete', 'Collected', OnlineOrder::COMPLETED, 'success'),
            self::transitionAction('cancel', 'Cancel', OnlineOrder::CANCELLED, 'danger')->requiresConfirmation(),
            Action::make('view_receipt')
                ->label('View Receipt')
                ->icon('heroicon-o-document-text')
                ->color('info')
                ->visible(fn (OnlineOrder $record) => !empty($record->payment_receipt))
                ->modalHeading('Payment Receipt')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(function (OnlineOrder $record) {
                    /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
                    $disk = Storage::disk('online_ordering');
                    return new HtmlString('<img src="'.$disk->url((string) $record->payment_receipt).'" alt="Receipt" class="w-full rounded-lg">');
                }),
        ])->toolbarActions([]);
    }

    private static function transitionAction(string $name, string $label, string $status, string $color): Action
    {
        return Action::make($name)->label($label)->color($color)
            ->visible(fn (OnlineOrder $record) => $record->canTransitionTo($status))
            ->action(fn (OnlineOrder $record) => app(OnlineOrderWorkflow::class)->transition($record, $status));
    }

    public static function getPages(): array
    {
        return ['index' => ListOnlineOrders::route('/')];
    }
}
