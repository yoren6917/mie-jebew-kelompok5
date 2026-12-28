<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class QrisGatewayService
{
    /**
     * @return array{
     *     provider: string,
     *     is_live_api: bool,
     *     merchant_id: ?string,
     *     api_url: ?string,
     *     has_credentials: bool
     * }
     */
    public function config(): array
    {
        $settings = BusinessSetting::allCached();

        $provider = trim((string) ($settings['qris_gateway_provider'] ?? config('services.qris.provider', 'midtrans')));
        $merchantId = trim((string) ($settings['qris_merchant_id'] ?? config('services.qris.merchant_id', '')));
        $apiUrl = trim((string) ($settings['qris_api_url'] ?? config('services.qris.api_url', '')));
        $apiKey = trim((string) ($settings['qris_api_key'] ?? config('services.qris.api_key', '')));

        if ($provider === 'midtrans' && $apiUrl === '') {
            $apiUrl = config('services.qris.is_production')
                ? 'https://api.midtrans.com/v2/charge'
                : 'https://api.sandbox.midtrans.com/v2/charge';
        }

        $hasCredentials = $provider !== '' && $apiUrl !== '' && $apiKey !== '';

        return [
            'provider' => $provider !== '' ? $provider : 'midtrans',
            'is_live_api' => $hasCredentials,
            'merchant_id' => $merchantId !== '' ? $merchantId : null,
            'api_url' => $apiUrl !== '' ? $apiUrl : null,
            'has_credentials' => $hasCredentials,
        ];
    }

    /**
     * Request dynamic QRIS from the configured API Gateway, or prepare the gateway container record.
     */
    public function createOrAttachQris(Order $order, Payment $payment): Payment
    {
        $cfg = $this->config();
        $apiKey = $this->resolveApiKey();

        $gatewayReference = $payment->gateway_reference ?: 'QRIS-'.$order->order_number.'-'.strtoupper(Str::random(4));
        $qrisImageUrl = $payment->qris_image_url;
        $qrisPayload = $payment->qris_payload;
        $expiresAt = $payment->qris_expires_at ?: now()->addMinutes(30);

        if ($cfg['is_live_api'] && $cfg['api_url'] !== null && $apiKey !== '') {
            try {
                if ($cfg['provider'] === 'midtrans') {
                    $response = Http::timeout(10)
                        ->withBasicAuth($apiKey, '')
                        ->acceptJson()
                        ->post($cfg['api_url'], [
                            'payment_type' => 'qris',
                            'transaction_details' => [
                                'order_id' => $order->order_number,
                                'gross_amount' => (int) round((float) $order->total_amount),
                            ],
                            'customer_details' => [
                                'first_name' => $order->customer_name,
                                'phone' => $order->customer_whatsapp,
                            ],
                        ]);

                    if ($response->successful()) {
                        $body = $response->json();
                        $gatewayReference = (string) ($body['transaction_id'] ?? $gatewayReference);
                        $qrisPayload = isset($body['qr_string']) ? (string) $body['qr_string'] : $qrisPayload;

                        $actions = is_array($body['actions'] ?? null) ? $body['actions'] : [];
                        foreach ($actions as $action) {
                            if (($action['name'] ?? '') === 'generate-qr-code' && ! empty($action['url'])) {
                                $qrisImageUrl = (string) $action['url'];
                                break;
                            }
                        }

                        if (! empty($body['expiry_time'])) {
                            $expiresAt = \Carbon\Carbon::parse((string) $body['expiry_time']);
                        }
                    } else {
                        Log::warning('Midtrans QRIS charge gagal', [
                            'order_number' => $order->order_number,
                            'status' => $response->status(),
                            'body' => $response->json(),
                        ]);
                    }
                } else {
                    $response = Http::timeout(10)
                        ->withToken($apiKey)
                        ->acceptJson()
                        ->post($cfg['api_url'], [
                            'merchant_id' => $cfg['merchant_id'],
                            'order_number' => $order->order_number,
                            'amount' => (int) round((float) $order->total_amount),
                            'customer_name' => $order->customer_name,
                            'customer_whatsapp' => $order->customer_whatsapp,
                        ]);

                    if ($response->successful()) {
                        $body = $response->json();
                        $gatewayReference = (string) ($body['reference'] ?? $body['transaction_id'] ?? $gatewayReference);
                        $qrisPayload = isset($body['qr_string']) ? (string) $body['qr_string'] : $qrisPayload;
                        $qrisImageUrl = isset($body['qr_image_url']) ? (string) $body['qr_image_url'] : $qrisImageUrl;
                    } else {
                        Log::warning('QRIS Gateway charge gagal', [
                            'provider' => $cfg['provider'],
                            'order_number' => $order->order_number,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('QRIS Gateway request exception', [
                    'provider' => $cfg['provider'],
                    'order_number' => $order->order_number,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $payment->update([
            'gateway_provider' => $cfg['provider'],
            'gateway_reference' => $gatewayReference,
            'qris_payload' => $qrisPayload,
            'qris_image_url' => $qrisImageUrl,
            'qris_expires_at' => $expiresAt,
        ]);

        return $payment->fresh();
    }

    /**
     * Verify webhook signature for Midtrans (SHA-512 signature_key) or custom HMAC header.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhook(string $rawBody, array $payload, ?string $hmacHeader): bool
    {
        if (isset($payload['signature_key'], $payload['order_id'], $payload['status_code'], $payload['gross_amount'])) {
            $serverKey = $this->resolveWebhookServerKey();
            if ($serverKey === '') {
                return false;
            }

            $expected = hash(
                'sha512',
                (string) $payload['order_id']
                .(string) $payload['status_code']
                .(string) $payload['gross_amount']
                .$serverKey
            );

            return hash_equals($expected, (string) $payload['signature_key']);
        }

        $settings = BusinessSetting::allCached();
        $secret = trim((string) ($settings['qris_webhook_secret'] ?? config('services.qris.webhook_secret', '')));
        if ($secret === '' || $hmacHeader === null || $hmacHeader === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $secret), $hmacHeader);
    }

    private function resolveApiKey(): string
    {
        $settings = BusinessSetting::allCached();
        $key = trim((string) ($settings['qris_api_key'] ?? config('services.qris.api_key', '')));
        if ($key !== '') {
            return $key;
        }

        return trim((string) config('services.qris.server_key', ''));
    }

    private function resolveWebhookServerKey(): string
    {
        $settings = BusinessSetting::allCached();
        $apiKey = trim((string) ($settings['qris_api_key'] ?? ''));
        if ($apiKey !== '') {
            return $apiKey;
        }

        $webhookSecret = trim((string) ($settings['qris_webhook_secret'] ?? ''));
        if ($webhookSecret !== '') {
            return $webhookSecret;
        }

        $envServer = trim((string) config('services.qris.server_key', ''));
        if ($envServer !== '') {
            return $envServer;
        }

        return trim((string) config('services.qris.api_key', ''));
    }
}
