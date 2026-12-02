<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;

class PipraPayService
{
    private string $baseUrl;

    private string $apiKey;

    private string $currency;

    public function __construct()
    {
        // Admin → Settings → Payment Methods first, then .env (config/services.php).
        $this->baseUrl = rtrim(trim((string) (SiteSetting::get('piprapay_base_url') ?: config('services.piprapay.base_url'))), '/');
        $this->apiKey = trim((string) (SiteSetting::get('piprapay_api_key') ?: config('services.piprapay.api_key')));
        $this->currency = config('services.piprapay.currency', 'BDT');
    }

    public function isConfigured(): bool
    {
        return filled($this->apiKey) && filled($this->baseUrl);
    }

    /** Configured and switched on in Admin → Settings → Payment Methods: new orders may use it. */
    public function isEnabled(): bool
    {
        return $this->isConfigured() && SiteSetting::get('payment_piprapay_enabled', '1') === '1';
    }

    /**
     * Create a payment charge and return the response array from PipraPay.
     */
    public function createCharge(array $data): array
    {
        return $this->post('/api/checkout/redirect', [
            'full_name' => $data['full_name'],
            'email_address' => $data['email_address'],
            'mobile_number' => $data['mobile_number'],
            'amount' => (string) $data['amount'],
            'currency' => $this->currency,
            'metadata' => json_encode($data['metadata'] ?? []),
            'return_url' => $data['return_url'],
            'webhook_url' => $data['webhook_url'],
        ]);
    }

    /**
     * Verify a payment by its pp_id. Always re-check with the gateway rather than
     * trusting the webhook/redirect payload, since PipraPay does not sign requests.
     */
    public function verifyPayment(string $ppId): array
    {
        return $this->post('/api/verify-payment', [
            'pp_id' => $ppId,
        ]);
    }

    /**
     * Refund a payment.
     */
    public function refundPayment(string $ppId): array
    {
        return $this->post('/api/refund-payment', [
            'pp_id' => $ppId,
        ]);
    }

    /**
     * POST to the gateway. A missing configuration or an unreachable gateway comes
     * back as ['status' => false, 'unreachable' => true] instead of an exception.
     */
    private function post(string $path, array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['status' => false, 'unreachable' => true, 'message' => 'Payment gateway is not configured.'];
        }

        try {
            $response = Http::withoutVerifying()->timeout(15)->withHeaders([
                'MHS-PIPRAPAY-API-KEY' => $this->apiKey,
            ])->post($this->baseUrl.$path, $payload);
        } catch (\Throwable $e) {
            report($e);

            return ['status' => false, 'unreachable' => true, 'message' => 'Payment gateway unreachable.'];
        }

        $json = $response->json();

        return is_array($json) ? $json : ['status' => false, 'message' => 'Invalid response from payment gateway.'];
    }
}
