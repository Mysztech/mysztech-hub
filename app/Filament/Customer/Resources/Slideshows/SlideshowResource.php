<?php

namespace App\Filament\Customer\Resources\Slideshows;

use App\Filament\Customer\Resources\Slideshows\Pages\CreateSlideshow;
use App\Filament\Customer\Resources\Slideshows\Pages\EditSlideshow;
use App\Filament\Customer\Resources\Slideshows\Pages\ListSlideshows;
use App\Models\Slideshow;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SlideshowResource extends Resource
{
    protected static ?string $model = Slideshow::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 70;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        Select::make('outlet_id')
                            ->label('Choose Outlet')
                            ->relationship('outlet', 'name')
                            ->native(false)
                            ->unique(column: 'outlet_id', ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'The slideshow for selected outlet is already exists.',
                            ])
                            ->required(),

                        TextInput::make('title')
                            ->label('Title')
                            ->placeholder('Ex: Welcome')
                            ->required(),
                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Ex: Description')
                            ->autosize(),

                        TextInput::make('greetings')
                            ->label('Greetings')
                            ->placeholder('Ex: Greetings')
                            ->required(),

                        Textarea::make('feedback_description')
                            ->label('Feedback Description')
                            ->placeholder('Ex: Feedback Description')
                            ->autosize(),

                        TextInput::make('promotion_link')
                            ->placeholder('Ex: Promotion Link')
                            ->label('Promotion Link'),

                        FileUpload::make('images')
                            ->image()
                            ->downloadable()
                            ->panelLayout('grid')
                            ->openable()
                            ->visibility('public')
                            ->storeFileNamesIn('image_names')
                            ->directory(auth()->user()->staff->company_id.'/slideshow')
                            ->disk('slideshow')
                            ->label('Images')
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageEditorViewportWidth('1920')
                            ->imageEditorViewportHeight('1080')
                            ->imageResizeTargetWidth('1920')
                            ->imageResizeTargetHeight('1080')
                            ->imageCropAspectRatio('16:9')
                            ->multiple(),

                        FileUpload::make('qr_payment_path')
                            ->image()
                            ->downloadable()
                            ->panelLayout('grid')
                            ->openable()
                            ->imageEditor()
                            ->visibility('public')
                            ->directory(auth()->user()->staff->company_id.'/slideshow')
                            ->imageResizeMode('cover')
                            ->imageEditorViewportWidth('1080')
                            ->imageEditorViewportHeight('1080')
                            ->imageResizeTargetWidth('1080')
                            ->imageResizeTargetHeight('1080')
                            ->imageCropAspectRatio('1:1')
                            ->disk('slideshow')
                            ->label('Payment Page Image'),
                    ]),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('outlet.name')->label('Outlet')->searchable()->sortable(),
                TextColumn::make('title')->label('Title')->searchable()->sortable(),
                TextColumn::make('greetings')->label('Greetings')->searchable()->sortable(),
                TextColumn::make('promotion_link')->label('Promotion Link')->searchable()->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSlideshows::route('/'),
            'create' => CreateSlideshow::route('/create'),
            'edit' => EditSlideshow::route('/{record}/edit'),
        ];
    }
}
