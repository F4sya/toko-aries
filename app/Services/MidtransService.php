<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;

class MidtransService
{
    public function isConfigured(): bool
    {
        $serverKey = config('services.midtrans.server_key');

        return is_string($serverKey) && trim($serverKey) !== '';
    }

    public function createSnapRedirect(Transaction $transaction): string
    {
        $serverKey = $this->serverKey();
        $baseUrl = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->post($baseUrl.'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $transaction->invoice_no,
                    'gross_amount' => $transaction->total,
                ],
                'callbacks' => [
                    'finish' => route('cashier.index', [
                        'order_id' => $transaction->invoice_no,
                    ], absolute: true),
                ],
            ])
            ->throw()
            ->json();

        $redirectUrl = is_array($response) ? ($response['redirect_url'] ?? null) : null;
        $redirectHost = is_string($redirectUrl) ? parse_url($redirectUrl, PHP_URL_HOST) : null;
        $expectedHost = parse_url($baseUrl, PHP_URL_HOST);

        if (
            ! is_string($redirectUrl)
            || parse_url($redirectUrl, PHP_URL_SCHEME) !== 'https'
            || ! is_string($redirectHost)
            || $redirectHost !== $expectedHost
        ) {
            throw new UnexpectedValueException('Midtrans returned an invalid Snap redirect URL.');
        }

        return $redirectUrl;
    }

    /**
     * @param  array<string, mixed>  $notification
     */
    public function verifyNotification(array $notification): bool
    {
        $orderId = $notification['order_id'] ?? null;
        $statusCode = $notification['status_code'] ?? null;
        $grossAmount = $notification['gross_amount'] ?? null;
        $signature = $notification['signature_key'] ?? null;

        if (
            ! is_string($orderId)
            || ! is_string($statusCode)
            || (! is_string($grossAmount) && ! is_int($grossAmount))
            || ! is_string($signature)
        ) {
            return false;
        }

        $expectedSignature = hash(
            'sha512',
            $orderId.$statusCode.(string) $grossAmount.$this->signatureKey(),
        );

        return hash_equals($expectedSignature, $signature);
    }

    public function grossAmountMatches(string|int $grossAmount, int $expectedAmount): bool
    {
        if ($expectedAmount < 0 || ! preg_match('/\A\d+(?:\.\d{1,2})?\z/', (string) $grossAmount)) {
            return false;
        }

        [$wholeAmount, $fraction] = array_pad(explode('.', (string) $grossAmount, 2), 2, '');

        if (rtrim($fraction, '0') !== '') {
            return false;
        }

        $normalizedAmount = ltrim($wholeAmount, '0');
        $normalizedAmount = $normalizedAmount === '' ? '0' : $normalizedAmount;

        return $normalizedAmount === (string) $expectedAmount;
    }

    private function serverKey(): string
    {
        $serverKey = config('services.midtrans.server_key');

        if (! is_string($serverKey) || trim($serverKey) === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY is not configured.');
        }

        return $serverKey;
    }

    private function signatureKey(): string
    {
        $signatureKey = config('services.midtrans.signature_key');

        if (! is_string($signatureKey) || trim($signatureKey) === '') {
            return $this->serverKey();
        }

        return $signatureKey;
    }
}
