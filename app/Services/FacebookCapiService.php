<?php

namespace App\Services;

use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookCapiService
{
    /**
     * Determine if Meta CAPI is enabled and credentials are configured.
     */
    public function isConfigured(): bool
    {
        $enabled = (SiteSetting::get('fb_pixel_enabled', '1')) === '1';
        $pixelId = trim((string) SiteSetting::get('fb_pixel_id', ''));
        $token = trim((string) SiteSetting::get('fb_capi_token', ''));

        return $enabled && !empty($pixelId) && !empty($token);
    }

    /**
     * Send a server-side Purchase event to Meta Conversions API.
     */
    public function sendPurchase(Order $order, ?Request $request = null): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $trackPurchase = (SiteSetting::get('pixel_track_purchase', '1')) === '1';
        if (! $trackPurchase) {
            return false;
        }

        $order->loadMissing('items.product');

        $request = $request ?? request();

        // Customer user data (hashed per Meta specifications)
        $userData = [
            'client_ip_address' => $request?->ip(),
            'client_user_agent' => $request?->userAgent(),
        ];

        // Advanced Matching hashes
        if (!empty($order->email)) {
            $userData['em'] = [hash('sha256', strtolower(trim($order->email)))];
        }

        if (!empty($order->phone)) {
            $cleanPhone = preg_replace('/\D+/', '', $order->phone);
            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '88' . $cleanPhone;
            } elseif (!str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 10) {
                $cleanPhone = '880' . $cleanPhone;
            }
            $userData['ph'] = [hash('sha256', $cleanPhone)];
        }

        if (!empty($order->name)) {
            $parts = explode(' ', trim($order->name));
            $userData['fn'] = [hash('sha256', strtolower($parts[0]))];
            if (count($parts) > 1) {
                $userData['ln'] = [hash('sha256', strtolower(end($parts)))];
            }
        }

        if (!empty($order->city)) {
            $userData['ct'] = [hash('sha256', strtolower(trim($order->city)))];
        }

        $userData['country'] = [hash('sha256', 'bd')];

        // Capture Meta click ID & browser ID cookies if present
        if ($fbp = $request?->cookie('_fbp')) {
            $userData['fbp'] = $fbp;
        }
        if ($fbc = $request?->cookie('_fbc')) {
            $userData['fbc'] = $fbc;
        }

        // Custom e-commerce data
        $contents = [];
        foreach ($order->items as $item) {
            $contents[] = [
                'id' => (string) $item->product_id,
                'quantity' => (int) $item->quantity,
                'item_price' => (float) $item->price,
            ];
        }

        $customData = [
            'currency' => 'BDT',
            'value' => round((float) $order->total, 2),
            'content_type' => 'product',
            'contents' => $contents,
            'num_items' => (int) $order->items->sum('quantity'),
            'order_id' => $order->order_number,
        ];

        return $this->sendEvent(
            eventName: 'Purchase',
            customData: $customData,
            userData: $userData,
            eventId: $order->order_number,
            eventSourceUrl: url('/checkout/confirmation/' . $order->order_number)
        );
    }

    /** Admin toggle (Pixel settings) that switches each browsing event on/off. */
    private const EVENT_SETTINGS = [
        'ViewContent' => 'pixel_track_view_content',
        'AddToCart' => 'pixel_track_add_to_cart',
        'InitiateCheckout' => 'pixel_track_initiate_checkout',
    ];

    /**
     * Server-side copy of a browser Pixel event (ViewContent, AddToCart,
     * InitiateCheckout). The browser fires the same event with the same
     * $eventId, so Meta keeps one and drops the duplicate. Sent after the
     * response is delivered, so the visitor never waits on Meta.
     */
    public function trackBrowserEvent(string $eventName, array $customData, string $eventId, ?Request $request = null): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $settingKey = self::EVENT_SETTINGS[$eventName] ?? null;
        if ($settingKey && SiteSetting::get($settingKey, '1') !== '1') {
            return;
        }

        $request = $request ?? request();
        if (! $request || self::isBot($request->userAgent())) {
            return;
        }

        $userData = $this->visitorUserData($request);
        // AJAX calls (add to cart) report the page the shopper was on.
        $sourceUrl = $request->expectsJson() || $request->isMethod('post')
            ? ($request->headers->get('referer') ?: url('/'))
            : $request->fullUrl();

        defer(fn () => $this->sendEvent($eventName, $customData, $userData, $eventId, $sourceUrl));
    }

    /** New unique event id shared by the browser and server copies of an event. */
    public static function newEventId(string $prefix): string
    {
        return $prefix.'-'.\Illuminate\Support\Str::uuid()->toString();
    }

    public static function isBot(?string $userAgent): bool
    {
        if (! $userAgent) {
            return true;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse|pingdom|curl|wget|python|httpclient/i', $userAgent);
    }

    /** Identify the visitor for Meta: IP, browser, Meta cookies and (if logged in) hashed contact details. */
    private function visitorUserData(Request $request): array
    {
        $userData = [
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'fbp' => $request->cookie('_fbp'),
            'fbc' => $request->cookie('_fbc'),
        ];

        // Visitor arrived from an ad click but the Pixel hasn't set _fbc yet.
        if (! $userData['fbc'] && ($fbclid = $request->query('fbclid'))) {
            $userData['fbc'] = 'fb.1.'.round(microtime(true) * 1000).'.'.$fbclid;
        }

        if (SiteSetting::get('pixel_advanced_matching', '1') === '1' && ($user = $request->user())) {
            $userData['external_id'] = [hash('sha256', (string) $user->id)];
            if (! empty($user->email)) {
                $userData['em'] = [hash('sha256', strtolower(trim($user->email)))];
            }
            if (! empty($user->phone)) {
                $phone = preg_replace('/\D+/', '', $user->phone);
                if (str_starts_with($phone, '0')) {
                    $phone = '88'.$phone;
                }
                $userData['ph'] = [hash('sha256', $phone)];
            }
        }

        $userData['country'] = [hash('sha256', 'bd')];

        return $userData;
    }

    /**
     * Send arbitrary event to Meta Conversions API Graph Endpoint.
     */
    public function sendEvent(
        string $eventName,
        array $customData,
        array $userData,
        ?string $eventId = null,
        ?string $eventSourceUrl = null
    ): bool {
        $pixelId = trim((string) SiteSetting::get('fb_pixel_id', ''));
        $token = trim((string) SiteSetting::get('fb_capi_token', ''));
        $testCode = trim((string) SiteSetting::get('fb_test_event_code', ''));

        if (empty($pixelId) || empty($token)) {
            return false;
        }

        $eventPayload = [
            'event_name' => $eventName,
            'event_time' => time(),
            'event_source_url' => $eventSourceUrl ?: url('/'),
            'action_source' => 'website',
            'user_data' => array_filter($userData, fn ($v) => $v !== null && $v !== []),
            'custom_data' => $customData,
        ];

        if (!empty($eventId)) {
            $eventPayload['event_id'] = (string) $eventId;
        }

        $body = [
            'data' => [$eventPayload],
            'access_token' => $token,
        ];

        if (!empty($testCode) && $testCode !== '0') {
            $body['test_event_code'] = $testCode;
        }

        try {
            $response = Http::timeout(5)->post("https://graph.facebook.com/v19.0/{$pixelId}/events", $body);

            if ($response->successful()) {
                // Purchases are worth a log line; browsing events would flood the log.
                Log::log($eventName === 'Purchase' ? 'info' : 'debug', "Meta CAPI event '{$eventName}' sent successfully", [
                    'event_id' => $eventId,
                    'result' => $response->json(),
                ]);
                return true;
            }

            Log::warning("Meta CAPI event '{$eventName}' failed", [
                'status' => $response->status(),
                'error' => $response->json(),
            ]);
            return false;
        } catch (\Throwable $e) {
            Log::warning("Meta CAPI exception for '{$eventName}': " . $e->getMessage());
            return false;
        }
    }
}
