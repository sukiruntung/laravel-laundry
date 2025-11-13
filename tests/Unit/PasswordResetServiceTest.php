<?php

namespace Tests\Unit;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\OtpWebhookService;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasswordResetServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PasswordResetService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Set a test webhook URL to make OtpWebhookService configured
        Config::set('services.n8n.webhook_url', 'https://test.webhook.com');

        $this->service = new PasswordResetService(new OtpWebhookService());
    }

    public function test_send_forgot_password_otp_success(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com', 'is_active' => true]);

        // Mock HTTP response
        Http::fake([
            'https://test.webhook.com' => Http::response(['success' => true], 200)
        ]);

        $result = $this->service->sendForgotPasswordOtp('test@example.com');

        $this->assertTrue($result['success']);
        $this->assertEquals('Kode OTP telah dikirim ke email Anda.', $result['message']);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('token', $result['data']);
        $this->assertArrayHasKey('otp_expires_in', $result['data']);
        $this->assertEquals(600, $result['data']['otp_expires_in']);

        // Verify password reset token was created
        $resetToken = PasswordResetToken::where('email', 'test@example.com')->first();
        $this->assertNotNull($resetToken);
        $this->assertNotNull($resetToken->otp);
        $this->assertFalse($resetToken->otp_verified);
    }

    public function test_send_forgot_password_otp_user_not_found(): void
    {
        $result = $this->service->sendForgotPasswordOtp('nonexistent@example.com');

        $this->assertFalse($result['success']);
        $this->assertEquals('Email tidak terdaftar dalam sistem.', $result['message']);
    }

    public function test_send_forgot_password_otp_inactive_user(): void
    {
        User::factory()->create(['email' => 'inactive@example.com', 'is_active' => false]);

        $result = $this->service->sendForgotPasswordOtp('inactive@example.com');

        $this->assertFalse($result['success']);
        $this->assertEquals('Akun tidak aktif.', $result['message']);
    }

    public function test_send_forgot_password_otp_webhook_failed(): void
    {
        User::factory()->create(['email' => 'test@example.com', 'is_active' => true]);

        // Mock HTTP error response
        Http::fake([
            'https://test.webhook.com' => Http::response(['error' => 'Server error'], 500)
        ]);

        $result = $this->service->sendForgotPasswordOtp('test@example.com');

        $this->assertFalse($result['success']);
        $this->assertEquals('Gagal mengirim OTP. Silakan coba lagi.', $result['message']);
    }

    public function test_verify_otp_success(): void
    {
        $token = 'test_token';
        $otp = '123456';

        PasswordResetToken::create([
            'email' => 'test@example.com',
            'token' => Hash::make($token),
            'otp' => $otp,
            'otp_sent_at' => now(),
            'otp_verified' => false,
            'created_at' => now(),
        ]);

        $result = $this->service->verifyOtp('test@example.com', $token, $otp);

        $this->assertTrue($result['success']);
        $this->assertEquals('Kode OTP berhasil diverifikasi.', $result['message']);

        // Verify OTP was marked as verified
        $resetToken = PasswordResetToken::where('email', 'test@example.com')->first();
        $this->assertTrue($resetToken->otp_verified);
    }

    public function test_verify_otp_invalid_token(): void
    {
        $result = $this->service->verifyOtp('test@example.com', 'invalid_token', '123456');

        $this->assertFalse($result['success']);
        $this->assertEquals('Token reset password tidak valid.', $result['message']);
    }

    public function test_verify_otp_token_not_found(): void
    {
        $result = $this->service->verifyOtp('nonexistent@example.com', 'token', '123456');

        $this->assertFalse($result['success']);
        $this->assertEquals('Token reset password tidak valid.', $result['message']);
    }

    public function test_verify_otp_invalid_otp(): void
    {
        $token = 'test_token';

        PasswordResetToken::create([
            'email' => 'test@example.com',
            'token' => Hash::make($token),
            'otp' => '123456',
            'otp_sent_at' => now(),
            'otp_verified' => false,
            'created_at' => now(),
        ]);

        $result = $this->service->verifyOtp('test@example.com', $token, '654321');

        $this->assertFalse($result['success']);
        $this->assertEquals('Kode OTP tidak valid atau telah kadaluarsa.', $result['message']);
    }

    public function test_verify_otp_expired_otp(): void
    {
        $token = 'test_token';
        $otp = '123456';

        PasswordResetToken::create([
            'email' => 'test@example.com',
            'token' => Hash::make($token),
            'otp' => $otp,
            'otp_sent_at' => now()->subMinutes(15), // Expired (>10 minutes)
            'otp_verified' => false,
            'created_at' => now(),
        ]);

        $result = $this->service->verifyOtp('test@example.com', $token, $otp);

        $this->assertFalse($result['success']);
        $this->assertEquals('Kode OTP tidak valid atau telah kadaluarsa.', $result['message']);
    }

    public function test_verify_otp_expired_token(): void
    {
        $token = 'test_token';
        $otp = '123456';

        PasswordResetToken::create([
            'email' => 'test@example.com',
            'token' => Hash::make($token),
            'otp' => $otp,
            'otp_sent_at' => now(),
            'otp_verified' => false,
            'created_at' => now()->subMinutes(70), // Expired (>60 minutes)
        ]);

        $result = $this->service->verifyOtp('test@example.com', $token, $otp);

        $this->assertFalse($result['success']);
        $this->assertEquals('Token reset password telah kadaluarsa.', $result['message']);

        // Verify token was deleted
        $resetToken = PasswordResetToken::where('email', 'test@example.com')->first();
        $this->assertNull($resetToken);
    }

    public function test_reset_password_with_otp_success(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('old_password')
        ]);

        $token = 'test_token';
        $otp = '123456';
        $newPassword = 'new_password';

        PasswordResetToken::create([
            'email' => 'test@example.com',
            'token' => Hash::make($token),
            'otp' => $otp,
            'otp_sent_at' => now(),
            'otp_verified' => false,
            'created_at' => now(),
        ]);

        $result = $this->service->resetPasswordWithOtp('test@example.com', $token, $otp, $newPassword);

        $this->assertTrue($result['success']);
        $this->assertEquals('Password berhasil direset.', $result['message']);

        // Verify password was updated
        $user->refresh();
        $this->assertTrue(Hash::check($newPassword, $user->password));

        // Verify token was deleted
        $resetToken = PasswordResetToken::where('email', 'test@example.com')->first();
        $this->assertNull($resetToken);
    }

    public function test_reset_password_with_otp_user_not_found(): void
    {
        $token = 'test_token';
        $otp = '123456';

        PasswordResetToken::create([
            'email' => 'nonexistent@example.com',
            'token' => Hash::make($token),
            'otp' => $otp,
            'otp_sent_at' => now(),
            'otp_verified' => false,
            'created_at' => now(),
        ]);

        $result = $this->service->resetPasswordWithOtp('nonexistent@example.com', $token, $otp, 'new_password');

        $this->assertFalse($result['success']);
        $this->assertEquals('Pengguna tidak ditemukan.', $result['message']);
    }
}
