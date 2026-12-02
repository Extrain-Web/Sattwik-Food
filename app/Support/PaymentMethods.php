<?php

namespace App\Support;

use App\Models\SiteSetting;
use App\Services\PipraPayService;

/**
 * Checkout payment methods, all admin-managed (Admin → Settings → Payment Methods):
 * Cash on Delivery, manual mobile banking (bKash / Nagad / Rocket "Send Money" with a
 * Transaction ID the shop verifies by hand) and the PipraPay online gateway.
 */
class PaymentMethods
{
    /** Manual send-money wallets, in display order. */
    public const MANUAL = ['bkash', 'nagad', 'rocket'];

    /** Every checkout method, in display order. */
    public const ALL = ['cod', 'bkash', 'nagad', 'rocket', 'piprapay'];

    public const ACCOUNT_TYPES = ['personal' => 'Personal', 'merchant' => 'Merchant', 'agent' => 'Agent'];

    /** How much a manual (bKash / Nagad / Rocket) order pays up front. */
    public const AMOUNT_MODES = ['full' => 'Full amount', 'delivery' => 'Delivery charge only (rest Cash on Delivery)'];

    private const WALLETS = [
        'bkash' => ['label' => 'bKash', 'ussd' => '*247#', 'badge' => 'bK', 'color' => '#e2136e'],
        'nagad' => ['label' => 'Nagad', 'ussd' => '*167#', 'badge' => 'N', 'color' => '#ec1c24'],
        'rocket' => ['label' => 'Rocket', 'ussd' => '*322#', 'badge' => 'R', 'color' => '#8c3494'],
    ];

    public static function label(?string $method): string
    {
        return match ($method) {
            'cod' => 'Cash on Delivery',
            'piprapay' => 'Online Payment',
            'manual' => 'Manual',
            'bkash', 'nagad', 'rocket' => self::WALLETS[$method]['label'],
            default => strtoupper((string) $method),
        };
    }

    public static function isManual(?string $method): bool
    {
        return in_array($method, self::MANUAL, true);
    }

    public static function wallet(string $method): array
    {
        return self::WALLETS[$method];
    }

    public static function amountMode(): string
    {
        return SiteSetting::get('payment_manual_amount') === 'delivery' ? 'delivery' : 'full';
    }

    /**
     * What a manual-wallet order sends now. "Delivery charge only" falls back to the
     * full amount when delivery is free, so the shopper never sends ৳0.
     */
    public static function amountToPay(float $total, float $shippingFee): float
    {
        return self::amountMode() === 'delivery' && $shippingFee > 0 ? $shippingFee : $total;
    }

    public static function defaultInstructions(string $method): string
    {
        $w = self::WALLETS[$method];

        return "১. {$w['label']} অ্যাপ খুলুন অথবা {$w['ussd']} ডায়াল করুন।\n"
            ."২. \"Send Money\" অপশন থেকে {number} নম্বরে {amount} পাঠান।\n"
            ."৩. পেমেন্ট শেষে SMS-এ পাওয়া Transaction ID (TrxID) নিচের ঘরে লিখুন।\n"
            ."Open the {$w['label']} app or dial {$w['ussd']}, Send Money {amount} to {number}, then enter the Transaction ID below.";
    }

    /** The saved settings for one method (defaults applied). */
    public static function config(string $method): array
    {
        $s = SiteSetting::getAll();

        if ($method === 'cod') {
            return [
                'enabled' => ($s['payment_cod_enabled'] ?? '1') === '1',
                'note' => (string) ($s['payment_cod_note'] ?? 'Pay the rider when you receive the parcel. / পণ্য হাতে পেয়ে ডেলিভারি ম্যানকে টাকা দিন।'),
            ];
        }

        if ($method === 'piprapay') {
            // Older installs set PipraPay up in .env only; it stays on until switched off here.
            return [
                'enabled' => ($s['payment_piprapay_enabled'] ?? '1') === '1',
                'configured' => app(PipraPayService::class)->isConfigured(),
            ];
        }

        $type = $s["payment_{$method}_type"] ?? 'personal';

        return self::WALLETS[$method] + [
            'enabled' => ($s["payment_{$method}_enabled"] ?? '0') === '1',
            'number' => trim((string) ($s["payment_{$method}_number"] ?? '')),
            'type' => array_key_exists($type, self::ACCOUNT_TYPES) ? $type : 'personal',
            'instructions' => filled($s["payment_{$method}_instructions"] ?? null)
                ? (string) $s["payment_{$method}_instructions"]
                : self::defaultInstructions($method),
        ];
    }

    /** Whether shoppers can pick this method right now (switched on and fully set up). */
    public static function isAvailable(string $method): bool
    {
        if (! in_array($method, self::ALL, true)) {
            return false;
        }

        $c = self::config($method);

        return match (true) {
            $method === 'cod' => $c['enabled'],
            $method === 'piprapay' => $c['enabled'] && $c['configured'],
            default => $c['enabled'] && $c['number'] !== '',
        };
    }

    /** [method => config] for every method shown at checkout, in display order. */
    public static function available(): array
    {
        $methods = [];
        foreach (self::ALL as $method) {
            if (self::isAvailable($method)) {
                $methods[$method] = self::config($method);
            }
        }

        // Never leave the checkout without a way to pay.
        return $methods ?: ['cod' => ['enabled' => true] + self::config('cod')];
    }

    /** Instructions as safe HTML, with {number} and {amount} filled in. */
    public static function instructionsHtml(string $method, string $amountHtml): string
    {
        $c = self::config($method);

        return nl2br(strtr(e($c['instructions']), [
            '{number}' => '<b class="font-mono">'.e($c['number']).'</b>',
            '{amount}' => $amountHtml,
        ]));
    }
}
