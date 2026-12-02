<?php

namespace App\Mail;

use App\Models\WholesaleOrder;
use App\Support\MailConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Confirmation sent to the wholesaler after placing a wholesale order. */
class WholesaleOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public WholesaleOrder $order)
    {
        $this->order->loadMissing('items', 'user');
    }

    /** Send the confirmation; a mail failure is logged and never breaks checkout. */
    public static function notify(WholesaleOrder $order): void
    {
        $email = $order->email ?: $order->user?->email;
        if (blank($email)) {
            return;
        }

        MailConfig::apply();

        try {
            Mail::to($email)->send(new self($order));
        } catch (\Throwable $e) {
            Log::warning('Wholesale order email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Wholesale order received — '.$this->order->order_number.' | '.config('app.name', 'Sattwik Foods'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.wholesale-notice',
            with: [
                'heading' => 'Thank you for your wholesale order',
                'lines' => [
                    'Hello '.$this->order->name.',',
                    'We received your wholesale order '.$this->order->order_number.'. Our wholesale team will call you soon to confirm delivery and payment.',
                ],
                'button' => ['View your order', route('wholesale.orders.show', $this->order)],
                'order' => $this->order,
            ],
        );
    }
}
