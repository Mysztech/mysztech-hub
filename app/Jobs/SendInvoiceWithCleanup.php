<?php

namespace App\Jobs;

use Exception;
use Throwable;
use App\Mail\SendInvoice;
use App\Models\Receipt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SendInvoiceWithCleanup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $receipt;
    public $email;
    public $pdfPath;

    /**
     * Create a new job instance.
     */
    public function __construct(Receipt $receipt, string $email, string $pdfPath)
    {
        $this->receipt = $receipt;
        $this->email = $email;
        $this->pdfPath = $pdfPath;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Verify PDF exists before sending
            if (!Storage::exists($this->pdfPath)) {
                Log::error('PDF file not found in storage', [
                    'path' => $this->pdfPath,
                    'receipt_id' => $this->receipt->id
                ]);
                throw new Exception("PDF file not found: {$this->pdfPath}");
            }

            // Log::info('Sending invoice email', [
            //     'path' => $this->pdfPath,
            //     'email' => $this->email,
            //     'receipt_id' => $this->receipt->id
            // ]);

            // Send the email with PDF attachment
            Mail::to($this->email)->send(new SendInvoice($this->receipt, $this->pdfPath));

            // Clean up the temporary PDF file after sending
            if (Storage::exists($this->pdfPath)) {
                Storage::delete($this->pdfPath);
            }
        } catch (Exception $e) {
            Log::error('Failed to send invoice email', [
                'error' => $e->getMessage(),
                'path' => $this->pdfPath
            ]);

            // Clean up on failure too
            if (Storage::exists($this->pdfPath)) {
                Storage::delete($this->pdfPath);
            }
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Throwable $exception): void
    {
        // Clean up temporary PDF file on failure
        if (Storage::exists($this->pdfPath)) {
            Storage::delete($this->pdfPath);
        }
    }
}
