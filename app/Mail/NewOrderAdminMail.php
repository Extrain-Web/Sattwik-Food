<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Short "new order" alert for the shop owner (Admin → SMTP Settings → Order emails). */
class NewOrderAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    /** How many earlier orders this phone number has placed (0 = new customer). */
    public int $previousOrders;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items');

        $this->previousOrders = Order::query()
            ->where('phone', $order->phone)
            ->whereKeyNot($order->getKey())
            ->count();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New order '.$this->order->order_number.' — ৳'.number_format((float) $this->order->total)
                .' — '.$this->order->name.($this->previousOrders === 0 ? ' (new customer)' : ''),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-order-admin');
    }
}
