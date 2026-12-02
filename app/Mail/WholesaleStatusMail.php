<?php

namespace App\Mail;

use App\Models\WholesaleRequest;
use App\Support\MailConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Short notice to a wholesale applicant: application received, approved or rejected. */
class WholesaleStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    private const SUBJECTS = [
        'received' => 'We received your wholesale application',
        'approved' => 'Your wholesale account is approved',
        'rejected' => 'About your wholesale application',
    ];

    public function __construct(public WholesaleRequest $wholesale, public string $kind) {}

    /** Send the notice; a mail failure is logged and never breaks the page. */
    public static function notify(WholesaleRequest $wholesale, string $kind): void
    {
        if (blank($wholesale->email)) {
            return;
        }

        MailConfig::apply();

        try {
            Mail::to($wholesale->email)->send(new self($wholesale, $kind));
        } catch (\Throwable $e) {
            Log::warning('Wholesale '.$kind.' email failed', ['request' => $wholesale->id, 'error' => $e->getMessage()]);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: self::SUBJECTS[$this->kind].' | '.config('app.name', 'Sattwik Foods'),
        );
    }

    public function content(): Content
    {
        $name = $this->wholesale->name;

        [$heading, $lines, $button] = match ($this->kind) {
            'approved' => [
                'Welcome to Sattwik Foods Wholesale!',
                [
                    "Hello {$name},",
                    'Good news: your wholesale application for '.$this->wholesale->company_name.' has been approved.',
                    'Sign in with this email address ('.$this->wholesale->email.') and the password you chose when applying to see wholesale prices and order by the case.',
                ],
                ['Wholesale sign in', route('wholesale.login')],
            ],
            'rejected' => [
                'About your wholesale application',
                [
                    "Hello {$name},",
                    'Thank you for your interest in Sattwik Foods Wholesale. We are unable to approve your application at this time.',
                    'If you think this is a mistake or your details have changed, please contact us and we will be happy to take another look.',
                ],
                ['Contact us', route('contact')],
            ],
            default => [
                'Application received',
                [
                    "Hello {$name},",
                    'Thank you for applying for a Sattwik Foods wholesale account for '.$this->wholesale->company_name.'.',
                    'Our wholesale team will review your application, usually within 24 hours. We will email you as soon as it is approved.',
                ],
                ['Browse the wholesale catalog', route('wholesale')],
            ],
        };

        return new Content(
            view: 'emails.wholesale-notice',
            with: compact('heading', 'lines', 'button') + ['order' => null],
        );
    }
}
