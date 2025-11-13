<?php

namespace Tests\Unit;

use App\Services\OtpWebhookService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OtpWebhookServiceTest extends TestCase
{
    protected OtpWebhookService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new OtpWebhookService();
    }

    public function test_generate_otp_returns_six_digit_string(): void
    {
        $otp = $this->service->generateOtp();

        $this->assertIsString($otp);
        $this->assertEquals(6, strlen($otp));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);
    }

    public function test_generate_otp_with_custom_length(): void
    {
        $otp = $this->service->generateOtp(4);

        $this->assertIsString($otp);
        $this->assertEquals(4, strlen($otp));
        $this->assertMatchesRegularExpression('/^\d{4}$/', $otp);
    }

    public function test_is_configured_returns_false_when_no_webhook_url(): void
    {
        Config::set('services.n8n.webhook_url', null);
        $service = new OtpWebhookService();

        $this->assertFalse($service->isConfigured());
    }

    public function test_is_configured_returns_true_when_webhook_url_exists(): void
    {
        Config::set('services.n8n.webhook_url', 'https://example.com/webhook');
        $service = new OtpWebhookService();

        $this->assertTrue($service->isConfigured());
    }

    public function test_send_otp_returns_true_on_success(): void
    {
        Config::set('services.n8n.webhook_url', 'https://example.com/webhook');

        Http::fake([
            'https://example.com/webhook' => Http::response(['success' => true], 200)
        ]);

        $service = new OtpWebhookService();
        $result = $service->sendOtp('test@example.com', '123456', 'token123');

        $this->assertTrue($result);
    }

    public function test_send_otp_returns_false_on_http_error(): void
    {
        Config::set('services.n8n.webhook_url', 'https://example.com/webhook');

        Http::fake([
            'https://example.com/webhook' => Http::response(['error' => 'Server error'], 500)
        ]);

        $service = new OtpWebhookService();
        $result = $service->sendOtp('test@example.com', '123456', 'token123');

        $this->assertFalse($result);
    }

    public function test_send_otp_sends_correct_payload(): void
    {
        Config::set('services.n8n.webhook_url', 'https://example.com/webhook');
        Config::set('app.name', 'Test App');

        Http::fake();

        $service = new OtpWebhookService();
        $service->sendOtp('test@example.com', '123456', 'token123');

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === 'https://example.com/webhook' &&
                $body['type'] === 'forgot_password_otp' &&
                $body['email'] === 'test@example.com' &&
                $body['otp'] === '123456' &&
                $body['token'] === 'token123' &&
                $body['app_name'] === 'Test App' &&
                isset($body['timestamp']);
        });
    }

    public function test_generate_otp_produces_different_values(): void
    {
        $otp1 = $this->service->generateOtp();
        $otp2 = $this->service->generateOtp();

        // While theoretically these could be the same, the probability is very low
        // This test might occasionally fail, but it's good for checking randomness
        $this->assertNotEquals($otp1, $otp2);
    }
}
