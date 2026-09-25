<?php

namespace App\Livewire\Admin\DeveloperTools;

use App\Jobs\SendReceiptWithCleanup;
use App\Livewire\Admin\DeveloperTools\Concerns\IsDeveloperTool;
use App\Mail\SendReceipt;
use App\Models\Receipt;
use App\Services\PdfGeneratorService;
use App\Support\LogTail;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Sends a real receipt email (directly or through the queue) to verify the
 * mail setup end to end, and shows the tail of the application log.
 */
class EmailTool extends Component
{
    use IsDeveloperTool;

    /** @var array<int, int> */
    public const LOG_LINE_OPTIONS = [50, 100, 200, 500];

    public string $email = '';

    public string $receiptId = '';

    public string $method = 'direct';

    public int $logLines = 100;

    /**
     * Newest first. Null until the admin asks to view them.
     *
     * @var array<int, string>|null
     */
    #[Locked]
    public ?array $logs = null;

    #[Locked]
    public ?string $logError = null;

    public function sendEmail(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'receiptId' => ['required', 'exists:receipts,id'],
            'method' => ['required', 'in:direct,queue'],
        ]);

        try {
            // Unscoped: the receipt belongs to some company and this user is a
            // super admin, not that company's staff.
            $receipt = Receipt::withoutGlobalScopes()
                ->with(['receiptItems.item', 'outlet.receiptSetting', 'staff'])
                ->findOrFail($this->receiptId);

            Log::info('Email test initiated', [
                'email' => $this->email,
                'receipt_id' => $receipt->id,
                'method' => $this->method,
            ]);

            $pdfPath = app(PdfGeneratorService::class)->generateReceiptPdf($receipt);

            if ($this->method === 'direct') {
                Mail::to($this->email)->send(new SendReceipt($receipt, $pdfPath));
                $body = 'Sent directly to '.$this->email.'.';
            } else {
                SendReceiptWithCleanup::dispatch($receipt, $this->email, $pdfPath);
                $body = 'Queued for '.$this->email.' — a worker must be running to send it.';
            }

            Notification::make()->success()->title('Test email '.($this->method === 'direct' ? 'sent' : 'queued'))->body($body)->send();
        } catch (Throwable $e) {
            Log::error('Email test failed', [
                'email' => $this->email,
                'receipt_id' => $this->receiptId,
                'error' => $e->getMessage(),
            ]);

            Notification::make()->danger()->title('Failed to send email')->body($e->getMessage())->send();
        }
    }

    public function viewLogs(): void
    {
        $lines = in_array($this->logLines, self::LOG_LINE_OPTIONS, true) ? $this->logLines : 100;

        $tail = LogTail::lines($this->logPath(), $lines);

        $this->logs = $tail ?? [];
        $this->logError = $tail === null ? 'Log file not found (the app may be logging elsewhere).' : null;
    }

    public function clearLogs(): void
    {
        $path = $this->logPath();

        if (! is_file($path)) {
            Notification::make()->warning()->title('Log file not found')->send();

            return;
        }

        try {
            file_put_contents($path, '');

            $this->logs = [];
            $this->logError = null;

            Notification::make()->success()->title('Log file cleared')->send();
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Could not clear the log file')->body($e->getMessage())->send();
        }
    }

    public function render(): View
    {
        return view('filament.admin.developer-tools.email-tool', [
            'mailConfig' => [
                'Default mailer' => config('mail.default'),
                'SMTP host' => config('mail.mailers.smtp.host'),
                'SMTP port' => config('mail.mailers.smtp.port'),
                'SMTP scheme' => config('mail.mailers.smtp.scheme') ?? config('mail.mailers.smtp.encryption'),
                'SMTP username' => config('mail.mailers.smtp.username'),
                'From address' => config('mail.from.address'),
                'From name' => config('mail.from.name'),
            ],
            'recentReceipts' => Receipt::withoutGlobalScopes()
                ->with('outlet')
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    protected function logPath(): string
    {
        return storage_path('logs/laravel.log');
    }
}
