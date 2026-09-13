<?php

namespace App\Filament\Customer\Resources\OnlineOrderingSettings;

use App\Filament\Customer\Resources\OnlineOrderingSettings\Pages\CreateOnlineOrderingSetting;
use App\Filament\Customer\Resources\OnlineOrderingSettings\Pages\EditOnlineOrderingSetting;
use App\Filament\Customer\Resources\OnlineOrderingSettings\Pages\ListOnlineOrderingSettings;
use App\Models\Category;
use App\Models\Item;
use App\Models\OnlineOrderingSetting;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class OnlineOrderingSettingResource extends Resource
{
    protected static ?string $model = OnlineOrderingSetting::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationLabel = 'Online Ordering';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Storefront')->columns(2)->schema([
                Select::make('outlet_id')->relationship('outlet', 'name')->required()->searchable()->preload()->unique(ignoreRecord: true),
                TextInput::make('slug')
                    ->label('Store URL path')
                    ->required()
                    ->alphaDash()
                    ->unique(ignoreRecord: true)
                    ->helperText(fn ($state) => $state ? 'Storefront URL: ' . url('/order/' . $state) : 'Storefront URL: /order/{slug}')
                    ->suffixAction(
                        \Filament\Actions\Action::make('copy')
                            ->icon('heroicon-m-clipboard')
                            ->tooltip('Copy URL')
                            ->action(function ($livewire, $state) {
                                if ($state) {
                                    $livewire->js('window.navigator.clipboard.writeText("'.url('/order/' . $state).'")');
                                    \Filament\Notifications\Notification::make()->title('Copied')->success()->send();
                                }
                            })
                    ),
                Toggle::make('is_enabled')->label('Publish storefront')->default(false),
                Toggle::make('accepting_orders')->label('Accept new orders')->default(false),
            ]),
            Section::make('Pickup rules')->columns(2)->schema([
                CheckboxList::make('fulfillment_modes')->label('Collection methods')->options(['pickup' => 'Pickup'])->default(['pickup'])->required(),
                TextInput::make('minimum_order_amount')->numeric()->minValue(0)->required()->default(0)->prefix('RM'),
            ]),
            Section::make('Menu Filtering')->columns(2)->schema([
                Select::make('categories')
                    ->label('Visible Categories')
                    ->multiple()
                    ->options(fn () => Category::all()->pluck('name', 'id'))
                    ->searchable()
                    ->helperText('Leave empty to show all categories.'),
                Select::make('items')
                    ->label('Specific Items')
                    ->multiple()
                    ->options(fn () => Item::all()->pluck('name', 'id'))
                    ->searchable()
                    ->helperText('Select specific items to show.'),
            ]),
            Section::make('Payment Information')->schema([
                FileUpload::make('qr_payment_image')
                    ->image()
                    ->downloadable()
                    ->panelLayout('grid')
                    ->openable()
                    ->imageEditor()
                    ->visibility('public')
                    ->directory(fn () => auth()->user()->staff->company_id . '/online-ordering-qr')
                    ->imageResizeMode('cover')
                    ->imageEditorViewportWidth('1080')
                    ->imageEditorViewportHeight('1080')
                    ->imageResizeTargetWidth('1080')
                    ->imageResizeTargetHeight('1080')
                    ->imageCropAspectRatio('1:1')
                    ->disk('online_ordering')
                    ->label('Payment QR Code Image')
                    ->helperText('Upload a QR code (e.g. DuitNow) for customers to scan and pay before placing their order.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('outlet.name')->label('Outlet')->searchable()->sortable(),
            TextColumn::make('slug')->copyable()->prefix('/order/'),
            ToggleColumn::make('is_enabled')->label('Published'),
            ToggleColumn::make('accepting_orders')->label('Accepting orders'),
        ])->recordActions([EditAction::make()])->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOnlineOrderingSettings::route('/'),
            'create' => CreateOnlineOrderingSetting::route('/create'),
            'edit' => EditOnlineOrderingSetting::route('/{record}/edit'),
        ];
    }
}
