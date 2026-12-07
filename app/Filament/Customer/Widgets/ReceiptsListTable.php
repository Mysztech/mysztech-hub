<?php

namespace App\Filament\Customer\Widgets;

use App\Enums\ReceiptStatusEnum;
use App\Jobs\SendInvoiceWithCleanup;
use App\Jobs\SendReceiptWithCleanup;
use App\Models\Customer;
use App\Models\Receipt;
use App\Services\PdfGeneratorService;
use App\Support\HourWindow;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;
use Throwable;

class ReceiptsListTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected int|string|array $columnSpan = 'full';

    public static function generateQuery($filterData)
    {

        $query = Receipt::query();
        $year = $filterData['filterYear'] ?? Carbon::now()->year;

        if (isset($filterData['filterPeriod']) && $filterData['filterPeriod'] != $year) {
            // Handle when filterPeriod is an array (from DateRangePicker)
            if (is_array($filterData['filterPeriod']) && isset($filterData['filterPeriod']['start']) && isset($filterData['filterPeriod']['end'])) {
                $periodStart = $filterData['filterPeriod']['start'];
                $periodEnd = $filterData['filterPeriod']['end'];
            } else {
                // Handle when filterPeriod is a string (legacy format)
                $period = explode(' - ', $filterData['filterPeriod']);
                $periodStart = str_replace('/', '-', $period[0]);
                $periodEnd = str_replace('/', '-', $period[1]);
            }

            $windowStart = Carbon::parse($periodStart);
            $windowEnd = Carbon::parse($periodEnd);
        } else {
            $windowStart = Carbon::createFromDate((int) $year, 1, 1);
            $windowEnd = Carbon::createFromDate((int) $year, 12, 31);
        }

        $query = HourWindow::apply(
            $query,
            'created_at',
            $windowStart,
            $windowEnd,
            $filterData['filterFromHour'] ?? null,
            $filterData['filterToHour'] ?? null,
        );

        if (isset($filterData['filterOutlet']) && count($filterData['filterOutlet']) > 0) {
            $query = $query->whereIn('outlet_id', $filterData['filterOutlet']);
        }

        if (isset($filterData['filterStaff']) && count($filterData['filterStaff']) > 0) {
            $query = $query->whereIn('staff_id', $filterData['filterStaff']);
        }

        if (isset($filterData['filterOrderOption']) && count($filterData['filterOrderOption']) > 0) {
            $query = $query->whereIn('order_option_id', $filterData['filterOrderOption']);
        }

        if (isset($filterData['filterPosDevice']) && count($filterData['filterPosDevice']) > 0) {
            $query = $query->whereIn('pos_device_id', $filterData['filterPosDevice']);
        }

        if (isset($filterData['filterCustomer']) && count($filterData['filterCustomer']) > 0) {
            $query = $query->whereIn('customer_id', $filterData['filterCustomer']);
        }

        if (! empty($filterData['filterPaymentType'])) {
            $query->where('payment_type', $filterData['filterPaymentType']);
        }

        return $query->orderBy('created_at', 'desc');
    }

    private function queryData()
    {
        // Use filters from page
        $filterData = $this->pageFilters ?? [];

        return self::generateQuery($filterData);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('')
            ->recordActions([
                ViewAction::make()
                    ->slideOver()
                    ->modalHeading('Receipt Details')
                    ->modalWidth(Width::Medium)
                    ->modalContent(function ($record) {
                        $cust = Customer::where('name', $record->customer_name)->first();
                        if ($cust && $cust->email) {
                            $this->customerEmail = $cust->email;
                        } else {
                            $this->customerEmail = null;
                        }
                        $this->sendReceipt = $record;

                        // Eager load receiptItems for discount and tax breakdown
                        $record->load('receiptItems');

                        return
                            view(
                                'filament.customer.actions.receipt-detail',
                                ['record' => $record],
                            );
                    }),

                Action::make('cancel_receipt')
                    ->label('Cancel Receipt')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Receipt $record) => $record->receipt_status != ReceiptStatusEnum::Cancelled()->value)
                    ->action(function (Receipt $record) {
                        // Cast to string: receipt_status is varchar on Postgres.
                        $record->update(['receipt_status' => (string) ReceiptStatusEnum::Cancelled()->value]);
                        Notification::make()
                            ->title('Receipt cancelled successfully')
                            ->success()
                            ->send();
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Cancel Receipt')
                    ->modalDescription('Are you sure you want to cancel this receipt? This action cannot be undone')
                    ->modalSubmitActionLabel('Yes, Cancel receipt'),
            ])
            ->query(fn () => $this->queryData())
            // ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No receipts')
            // ->poll('5s')
            ->columns([
                TextColumn::make('show_uuid')
                    ->searchable()
                    ->label('Receipt no.'),

                TextColumn::make('created_at')
                    ->searchable()
                    ->label('Date')
                    ->date('d/m/Y'),

                TextColumn::make('outlet.name')
                    ->searchable()
                    ->toggleable()
                    ->wrap()
                    ->label('Outlet'),

                TextColumn::make('staff.user.name')
                    ->searchable()
                    ->label('Cashier')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('staff.user.name')
                    ->searchable()
                    ->label('Cashier')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('orderedBy.user.name')
                    ->searchable()
                    ->label('Ordered by')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('customer_name')
                    ->searchable()
                    ->label('Customer')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('receipt_status')
                    ->label('Type')
                    ->formatStateUsing(fn ($state) => ReceiptStatusEnum::from($state)->label)
                    ->searchable(query: function ($query, string $search) {
                        // Search through enum labels and match to values
                        // Cast to string: receipt_status is varchar on Postgres.
                        $matchingValues = collect(ReceiptStatusEnum::cases())
                            ->filter(fn ($case) => str_contains(strtolower($case->label), strtolower($search)))
                            ->map(fn ($case) => (string) $case->value)
                            ->toArray();

                        if (! empty($matchingValues)) {
                            $query->whereIn('receipt_status', $matchingValues);
                        }
                    })
                    ->toggleable(),

                TextColumn::make('payment_type')
                    ->label('Payment type')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('payable_amount')
                    ->label('Total')
                    ->prefix('RM ')
                    ->numeric(
                        decimalPlaces: 2,
                        decimalSeparator: '.',
                        thousandsSeparator: ','
                    )
                    ->toggleable(),

            ]);
    }

    public $customerEmail = null;

    public $sendReceipt = null;

    public function sendEmail()
    {
        if ($this->customerEmail) {
            try {
                // Generate PDF receipt using service
                $pdfGenerator = app(PdfGeneratorService::class);
                $pdfPath = $pdfGenerator->generateReceiptPdf($this->sendReceipt);

                // Queue job to send email with PDF attachment and auto-cleanup
                SendReceiptWithCleanup::dispatch($this->sendReceipt, $this->customerEmail, $pdfPath);

                Notification::make()
                    ->success()
                    ->title('Receipt sent successfully.')
                    ->send();
            } catch (Throwable $th) {
                Notification::make()
                    ->danger()
                    ->title('Something went wrong while trying to send receipt. Please contact administrator.'.$th->getMessage())
                    ->send();
            }
        } else {
            Notification::make()
                ->warning()
                ->title('Invalid email.')
                ->send();
        }
    }

    public function sendInvoice()
    {
        if ($this->customerEmail) {
            try {
                // Generate PDF invoice using service
                $pdfGenerator = app(PdfGeneratorService::class);
                $pdfPath = $pdfGenerator->generateInvoicePdf($this->sendReceipt);

                // Queue job to send email with PDF attachment and auto-cleanup
                SendInvoiceWithCleanup::dispatch($this->sendReceipt, $this->customerEmail, $pdfPath);

                Notification::make()
                    ->success()
                    ->title('Invoice sent successfully.')
                    ->send();
            } catch (Throwable $th) {
                Notification::make()
                    ->danger()
                    ->title('Something went wrong while trying to send invoice. Please contact administrator.'.$th->getMessage())
                    ->send();
            }
        } else {
            Notification::make()
                ->warning()
                ->title('Invalid email.')
                ->send();
        }
    }

    public function previewInvoice()
    {
        // Generate URL to preview the invoice PDF
        $url = url('/test-invoice-pdf/'.$this->sendReceipt->id);

        // Use JavaScript to open in new tab
        $this->js("window.open('$url', '_blank')");
    }

    public function previewReceipt()
    {
        // Generate URL to preview the receipt PDF
        $url = url('/test-receipt-pdf/'.$this->sendReceipt->id);

        // Use JavaScript to open in new tab
        $this->js("window.open('$url', '_blank')");
    }
}
