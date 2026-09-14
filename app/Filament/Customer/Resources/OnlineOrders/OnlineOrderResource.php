<?php
//M
namespace App\Filament\Customer\Resources\OnlineOrders;

use App\Filament\Customer\Resources\OnlineOrders\Pages\ListOnlineOrders;
use App\Models\OnlineOrder;
use App\Services\OnlineOrdering\OnlineOrderWorkflow;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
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
                Grid::make(['default' => 1, 'sm' => 2])->columnSpanFull()->schema([
                    Section::make('Order overview')->schema([
                        TextEntry::make('order_number')->label('Order number')->copyable(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('payment_status')->label('Payment')->badge(),
                        TextEntry::make('fulfillment_type')->label('Collection'),
                        TextEntry::make('total_amount')->label('Total')->money('MYR')->weight('bold'),
                        TextEntry::make('created_at')->label('Placed')->dateTime('d M Y, h:i A'),
                        TextEntry::make('remarks')->columnSpanFull()->visible(fn (OnlineOrder $record) => filled($record->remarks)),
                    ])->columns(2),
                    Section::make('Customer')->schema([
                        TextEntry::make('customer_name')->label('Name'),
                        TextEntry::make('customer_phone')->label('Phone')->copyable(),
                        TextEntry::make('customer_email')->label('Email')->copyable()->placeholder('Not provided'),
                    ])->columns(1),
                    Section::make('Items')->schema([
                        RepeatableEntry::make('items')->hiddenLabel()->schema([
                            TextEntry::make('item_name')->label('Item'),
                            TextEntry::make('quantity')->formatStateUsing(fn ($state) => rtrim(rtrim(number_format((float) $state, 3), '0'), '.')),
                            TextEntry::make('unit_price')->label('Unit price')->money('MYR'),
                            TextEntry::make('line_total')->label('Total')->money('MYR')->weight('bold'),
                        ])->columns(['default' => 2, 'sm' => 4]),
                    ])->columnSpanFull(),
                ]),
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
            TextColumn::make('payment_status')->badge()->label('Payment'),
            TextColumn::make('created_at')->dateTime('d/m/Y H:i'),
        ])->filters([
            SelectFilter::make('status')->options(array_combine([
                OnlineOrder::SUBMITTED, OnlineOrder::ACCEPTED, OnlineOrder::PREPARING,
                OnlineOrder::READY, OnlineOrder::COMPLETED, OnlineOrder::CANCELLED,
            ], ['Submitted', 'Accepted', 'Preparing', 'Ready', 'Completed', 'Cancelled'])),
        ])->recordActions([
            ViewAction::make()
                ->modalHeading(fn (OnlineOrder $record) => "Order {$record->order_number}")
                ->modalDescription('Review customer, payment, and item details before managing the order.')
                ->modalWidth('4xl')
                ->modalCancelActionLabel('Close'),
            ActionGroup::make([
                self::transitionAction('accept', 'Accept order', OnlineOrder::ACCEPTED, 'success'),
                self::transitionAction('prepare', 'Start preparing', OnlineOrder::PREPARING, 'warning'),
                self::transitionAction('ready', 'Mark ready', OnlineOrder::READY, 'info'),
                self::transitionAction('complete', 'Mark collected', OnlineOrder::COMPLETED, 'success'),
                self::transitionAction('cancel', 'Cancel order', OnlineOrder::CANCELLED, 'danger')->requiresConfirmation(),
                self::paymentAction('mark_paid', 'Approve payment', OnlineOrder::PAYMENT_PAID, 'success'),
                self::paymentAction('reject_payment', 'Reject payment', OnlineOrder::PAYMENT_REJECTED, 'danger')->requiresConfirmation(),
                Action::make('view_receipt')
                    ->label('View payment receipt')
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
            ])
                ->label('Manage')
                ->icon('heroicon-m-ellipsis-vertical')
                ->button()
                ->color('gray')
                ->tooltip('Manage order'),
        ])->toolbarActions([]);
    }

    private static function transitionAction(string $name, string $label, string $status, string $color): Action
    {
        return Action::make($name)->label($label)->color($color)
            ->visible(fn (OnlineOrder $record) => $record->canTransitionTo($status))
            ->action(fn (OnlineOrder $record) => app(OnlineOrderWorkflow::class)->transition($record, $status));
    }

    private static function paymentAction(string $name, string $label, string $paymentStatus, string $color): Action
    {
        return Action::make($name)->label($label)->color($color)
            ->visible(fn (OnlineOrder $record) => $record->payment_status !== $paymentStatus)
            ->action(fn (OnlineOrder $record) => app(OnlineOrderWorkflow::class)->recordPayment($record, $paymentStatus));
    }

    public static function getPages(): array
    {
        return ['index' => ListOnlineOrders::route('/')];
    }
}
