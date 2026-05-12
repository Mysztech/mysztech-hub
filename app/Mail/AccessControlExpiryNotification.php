<?php

namespace App\Mail;

use App\Models\AccessControl;
use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccessControlExpiryNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Company $company;
    public AccessControl $accessControl;
    public int $daysRemaining;

    /**
     * Create a new message instance.
     */
    public function __construct(Company $company, AccessControl $accessControl, int $daysRemaining)
    {
        $this->company = $company;
        $this->accessControl = $accessControl;
        $this->daysRemaining = $daysRemaining;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->daysRemaining === 1
            ? 'URGENT: Your access expires tomorrow!'
            : "Access Control Expiring in {$this->daysRemaining} Days";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.access-control-expiry',
            with: [
                'company' => $this->company,
                'accessControl' => $this->accessControl,
                'daysRemaining' => $this->daysRemaining,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
