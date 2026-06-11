<?php

namespace App\Filament\Customer\Resources\ReceiptSettings\Pages;

use App\Filament\Customer\Resources\ReceiptSettings\ReceiptSettingResource;
use App\Models\Outlet;
use App\Models\ReceiptSetting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Drivers\Gd\Driver as GDDriver;
use Intervention\Image\ImageManager;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use Intervention\Image\Format;

class ReceiptSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = ReceiptSettingResource::class;

    protected string $view = 'filament.customer.resources.receipt-setting-resource.pages.receipt-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $rs = auth()->user()->staff->outlets()->whereHas('receiptSetting')->first()?->receiptSetting;
        if ($rs) {
            $this->form->fill($rs->toArray());
        } else {
            $this->form->fill([
                'outlet_id' => auth()->user()->staff->outlets()->first()?->id,
            ]);
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        Select::make('outlet_id')
                            ->label('Choose Outlet')
                            ->columnSpanFull()
                            ->native(false)
                            ->options(Outlet::pluck('name', 'id'))
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    $settings = ReceiptSetting::where('outlet_id', $state)->first();

                                    $this->form->fill([
                                        'outlet_id' => $state,
                                    ]);

                                    if ($settings) {
                                        $this->form->fill($settings->toArray());
                                    }
                                }
                            }),

                        FileUpload::make('printed_logo')
                            ->required()
                            ->nullable()
                            ->image()
                            ->maxSize(10024)
                            ->disk('receipt')
                            ->downloadable()
                            ->openable()
                            ->visibility('public')
                            ->storeFileNamesIn('printed_logo_name')
                            ->directory(auth()->user()->staff->company_id . '/receipt-setting')
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageEditorViewportWidth('1080')
                            ->imageEditorViewportHeight('1080')
                            ->imageResizeTargetWidth('1080')
                            ->imageResizeTargetHeight('1080')
                            ->imageCropAspectRatio('1:1')
                            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, $get): ?string {
                                $directory = auth()->user()->staff->company_id . '/receipt-setting';
                                $filename = uniqid() . '.jpg';
                                $path = $directory . '/' . $filename;

                                if(app()->environment('local')) {
                                    $manager = new ImageManager(GDDriver::class);
                                    $contents = $file;
                                } else {
                                    $manager = new ImageManager(Driver::class);
                                    $contents = file_get_contents($file->getRealPath());
                                }

                                // Load and manipulate image - read from file path
                                $image = $manager->decode($contents)
                                    ->scale(width: 200, height: 200)
                                    ->grayscale()
                                    ->encodeUsingFormat(Format::JPEG, progressive: true, quality: 85);

                                // Save to storage
                                Storage::disk('receipt')->put($path, (string) $image);

                                return $path;
                            })
                            ->hint('Allowed file: jpg, jpeg, png (max 10MB). Will be compressed and converted to grayscale for optimal printing.'),

                        FileUpload::make('emailed_logo')
                            ->required()
                            ->nullable()
                            ->moveFiles()
                            ->image()
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageEditorViewportWidth('1080')
                            ->imageEditorViewportHeight('1080')
                            ->imageResizeTargetWidth('1080')
                            ->imageResizeTargetHeight('1080')
                            ->imageCropAspectRatio('1:1')
                            ->maxSize(10024)
                            ->disk('receipt')
                            ->downloadable()
                            ->openable()
                            ->visibility('public')
                            ->storeFileNamesIn('emailed_logo_name')
                            ->directory(auth()->user()->staff->company_id . '/receipt-setting')
                            ->hint('Allowed file: jpg, jpeg, png')
                            ->key('emailed_logo'),

                        Textarea::make('header')
                            ->columnSpanFull()
                            ->required()
                            ->label('Header')
                            ->minLength(2)
                            ->maxLength(500)
                            ->hint(fn($state, $component) => strlen($state) . '/' . $component->getMaxLength())
                            ->placeholder('Receipt Header')
                            ->autosize()
                            ->live(),

                        Textarea::make('footer')
                            ->label('Footer')
                            ->columnSpanFull()
                            ->required()
                            ->minLength(2)
                            ->maxLength(500)
                            ->hint(fn($state, $component) => strlen($state) . '/' . $component->getMaxLength())
                            ->placeholder('Receipt Footer')
                            ->autosize()
                            ->live(),

                    ]),
            ])
            ->statePath('data');
    }

    public function submit()
    {
        // dd($this->data);
        $data = $this->form->getState();

        try {
            ReceiptSetting::updateOrCreate(
                ['outlet_id' => $this->data['outlet_id']],
                $data
            );

            Notification::make()
                ->title('Receipt Settings saved successfully')
                ->success()
                ->send();
        } catch (Throwable $th) {

            Notification::make()
                ->title('Receipt Settings failed to save')
                ->danger()
                ->send();
        }
    }
}
