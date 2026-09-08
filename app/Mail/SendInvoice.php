<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SendInvoice extends Mailable
{
    use Queueable, SerializesModels;

    public $receipt;
    public $pdfPath;

    /**
     * Create a new message instance.
     */
    public function __construct($receipt, $pdfPath = null)
    {
        $this->receipt = $receipt;
        $this->pdfPath = $pdfPath;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invoice #' . ($this->receipt->show_uuid ?? 'N/A') . ' - Payment Confirmation',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.send-invoice',
            with: ['receipt' => $this->receipt]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        if ($this->pdfPath) {
            // Log::info('Attempting to attach PDF', [
            //     'path' => $this->pdfPath,
            //     'exists' => Storage::exists($this->pdfPath)
            // ]);

            if (Storage::exists($this->pdfPath)) {
                $filename = 'invoice_' . $this->receipt->id . '.pdf';
                
                // Get PDF content from cloud storage
                $pdfContent = Storage::get($this->pdfPath);
                
                // Log::info('PDF content retrieved', [
                //     'size' => strlen($pdfContent),
                //     'filename' => $filename
                // ]);
                
                // Attach from data (in-memory)
                $attachments[] = Attachment::fromData(fn () => $pdfContent, $filename)
                    ->withMime('application/pdf');
            } else {
                Log::warning('PDF file does not exist in storage', [
                    'path' => $this->pdfPath
                ]);
            }
        } else {
            Log::warning('No PDF path provided for invoice email');
        }

        return $attachments;
    }
}
