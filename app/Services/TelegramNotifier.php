<?php

namespace App\Services;

use App\Mail\NewOrderAdminMail;
use App\Mail\OrderConfirmation;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Support\MailConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends instant Telegram notifications (new orders, contact messages) using the
 * bot token + chat id the admin saves under Admin → Telegram Settings.
 */
class TelegramNotifier
{
    public function isConfigured(): bool
    {
        return filled(SiteSetting::get('telegram_bot_token')) && filled(SiteSetting::get('telegram_chat_id'));
    }

    /** Low-level send. Returns [ok, message] so the admin "test" button can report back. */
    public function send(string $text): array
    {
        $token = SiteSetting::get('telegram_bot_token');
        $chatId = SiteSetting::get('telegram_chat_id');

        if (! $token || ! $chatId) {
            return [false, 'Bot Token and Chat ID must be saved first.'];
        }

        try {
            $response = Http::timeout(10)->withoutVerifying()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

            if ($response->successful() && ($response->json('ok') === true)) {
                return [true, 'Message sent successfully.'];
            }

            return [false, $response->json('description') ?? 'Telegram rejected the request.'];
        } catch (\Throwable $e) {
            Log::warning('Telegram send failed', ['error' => $e->getMessage()]);

            return [false, $e->getMessage()];
        }
    }

    /**
     * Everything that should happen the moment an order lands: Telegram alert to
     * the shop, confirmation email to the customer. Never throws — a failed
     * notification must not break checkout.
     */
    public function orderPlaced(Order $order, bool $placedByAdmin = false): void
    {
        $this->newOrder($order);

        // Emails go out after the page has been sent, so a slow SMTP server
        // never makes the customer wait on "Place order".
        app()->terminating(function () use ($order, $placedByAdmin) {
            $this->emailCustomer($order);
            if (! $placedByAdmin) {
                $this->emailAdmin($order);
            }
        });
    }

    /** Confirmation email, only when we have an address and SMTP is set up. */
    private function emailCustomer(Order $order): void
    {
        if (blank($order->email) || ! MailConfig::isConfigured() || SiteSetting::get('order_mail_customer', '1') !== '1') {
            return;
        }

        try {
            MailConfig::apply();
            Mail::to($order->email)->send(new OrderConfirmation($order));
        } catch (\Throwable $e) {
            Log::warning('Order confirmation email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    /** Short "new order" alert to the shop's own inbox(es). */
    private function emailAdmin(Order $order): void
    {
        $to = self::adminOrderEmails();
        if ($to === [] || ! MailConfig::isConfigured() || SiteSetting::get('order_mail_admin', '1') !== '1') {
            return;
        }

        try {
            MailConfig::apply();
            Mail::to($to)->send(new NewOrderAdminMail($order));
        } catch (\Throwable $e) {
            Log::warning('New-order admin email failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Where new-order alerts go: Admin → SMTP Settings → "Admin email(s)"
     * (comma separated), falling back to the store's contact email.
     */
    public static function adminOrderEmails(): array
    {
        $raw = SiteSetting::get('order_admin_emails') ?: SiteSetting::get('contact_email', '');

        return array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[,;\s]+/', (string) $raw)),
            fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)
        )));
    }

    /** Fired when a new order is placed. Never throws — a failed notify must not break checkout. */
    public function newOrder(Order $order): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $order->loadMissing('items');

        $lines = [
            '🛒 <b>New Order</b> — '.e($order->order_number),
            '',
            '<b>Customer:</b> '.e($order->name),
            '<b>Phone:</b> '.e($order->phone),
        ];

        if ($order->email) {
            $lines[] = '<b>Email:</b> '.e($order->email);
        }

        $addressParts = array_filter([$order->address, $order->area, $order->thana, $order->city]);
        $lines[] = '<b>Address:</b> '.e(implode(', ', $addressParts));
        $lines[] = '';
        $lines[] = '<b>Items:</b>';

        foreach ($order->items as $item) {
            $lines[] = '• '.e($item->product_name).' × '.$item->quantity.' — ৳'.number_format((float) $item->subtotal);
        }

        $lines[] = '';
        $lines[] = '<b>Subtotal:</b> ৳'.number_format((float) $order->subtotal);
        $lines[] = '<b>Shipping:</b> ৳'.number_format((float) $order->shipping_fee).($order->delivery_type === 'same_day' ? ' (⚡ Same Day Delivery)' : '');
        $lines[] = '<b>Total:</b> ৳'.number_format((float) $order->total);
        $lines[] = '<b>Payment:</b> '.e($order->payment_method_name).' ('.$order->payment_status.')';
        if ($manualPay = $order->manualPayment()) {
            $lines[] = '<b>TrxID:</b> <code>'.e($manualPay->transaction_id).'</code> from '.e($manualPay->raw_response['sender_number'] ?? '?').' — ৳'.number_format((float) $manualPay->amount).' (verify before shipping)';
        }

        if ($order->notes) {
            $lines[] = '';
            $lines[] = '<b>Note:</b> '.e($order->notes);
        }

        $this->send(implode("\n", $lines));
    }

    /** Fired when someone sends a wholesale request. */
    public function wholesaleRequest(\App\Models\WholesaleRequest $r): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $lines = [
            '📦 <b>New Wholesale Request</b>',
            '',
            '<b>Name:</b> '.e($r->name),
            '<b>Company:</b> '.e($r->company_name),
            '<b>Phone:</b> '.e($r->phone),
        ];
        if ($r->whatsapp) {
            $lines[] = '<b>WhatsApp:</b> '.e($r->whatsapp);
        }
        if ($r->email) {
            $lines[] = '<b>Email:</b> '.e($r->email);
        }
        if ($r->website) {
            $lines[] = '<b>Website:</b> '.e($r->website);
        }
        if ($r->city) {
            $lines[] = '<b>City:</b> '.e($r->city);
        }
        $lines[] = '<b>Trade licence:</b> '.($r->has_license ? 'attached ✅' : 'not provided');
        if ($r->message) {
            $lines[] = '';
            $lines[] = e($r->message);
        }

        $this->send(implode("\n", $lines));
    }

    /** Fired when a verified wholesaler places a wholesale order. */
    public function wholesaleOrder(\App\Models\WholesaleOrder $o): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $lines = [
            '🧾 <b>New Wholesale Order '.e($o->order_number).'</b>',
            '',
            '<b>Name:</b> '.e($o->name),
            '<b>Company:</b> '.e($o->company_name),
            '<b>Phone:</b> '.e($o->phone),
            '<b>Address:</b> '.e($o->address.($o->city ? ', '.$o->city : '')),
            '',
        ];
        foreach ($o->items as $item) {
            $lines[] = '• '.e($item->product_name).' — '.$item->cases.' case(s) / '.$item->units.' '.e($item->sales_unit).' = ৳'.number_format((float) $item->subtotal, 2);
        }
        $lines[] = '';
        $lines[] = '<b>Total:</b> ৳'.number_format((float) $o->total, 2).' ('.$o->total_cases.' cases)';
        if ($o->note) {
            $lines[] = '';
            $lines[] = e($o->note);
        }

        $this->send(implode("\n", $lines));
    }

    /** Fired when someone submits the contact form. */
    public function contactMessage(ContactMessage $message): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $lines = [
            '✉️ <b>New Contact Message</b>',
            '',
            '<b>Name:</b> '.e($message->name),
        ];

        if ($message->email) {
            $lines[] = '<b>Email:</b> '.e($message->email);
        }
        if ($message->phone) {
            $lines[] = '<b>Phone:</b> '.e($message->phone);
        }
        if ($message->subject) {
            $lines[] = '<b>Subject:</b> '.e($message->subject);
        }

        $lines[] = '';
        $lines[] = e($message->message);

        $this->send(implode("\n", $lines));
    }
}
