<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OtpWebhookService
{
    protected ?string $webhookUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->webhookUrl = config('services.n8n.webhook_url');
        $this->timeout = config('services.n8n.timeout', 30);
    }

    /**
     * Send OTP via webhook to n8n
     */
    public function sendOtp(string $email, string $otp, string $token): bool
    {
        try {
            $payload = [
                'type' => 'forgot_password_otp',
                'email' => $email,
                'otp' => $otp,
                'token' => $token,
                'timestamp' => now()->toISOString(),
                'app_name' => config('app.name'),
            ];

            Log::info('Sending OTP webhook', [
                'email' => $email,
                'webhook_url' => $this->webhookUrl,
                'timestamp' => $payload['timestamp'],
            ]);

            $response = Http::timeout($this->timeout)
                ->post($this->webhookUrl, $payload);

            if ($response->successful()) {
                Log::info('OTP webhook sent successfully', [
                    'email' => $email,
                    'status' => $response->status(),
                ]);

                return true;
            }

            Log::error('OTP webhook failed', [
                'email' => $email,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('OTP webhook exception', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Generate OTP code
     */
    public function generateOtp(int $length = 6): string
    {
        $max = (int) str_repeat('9', $length);
        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    /**
     * Validate webhook configuration
     */
    public function isConfigured(): bool
    {
        return ! empty($this->webhookUrl);
    }
}
