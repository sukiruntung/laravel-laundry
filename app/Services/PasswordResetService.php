<?php

namespace App\Services;

use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordResetService
{
    protected OtpWebhookService $otpService;

    public function __construct(OtpWebhookService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Send forgot password OTP
     */
    public function sendForgotPasswordOtp(string $email): array
    {
        $user = User::where('email', $email)->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => 'Email tidak terdaftar dalam sistem.',
            ];
        }

        if (! $user->is_active) {
            return [
                'success' => false,
                'message' => 'Akun tidak aktif.',
            ];
        }

        // Generate token and OTP
        $token = Str::random(64);
        $otp = $this->otpService->generateOtp();

        // Create or update password reset token
        PasswordResetToken::updateOrCreate(
            ['email' => $email],
            [
                'token' => Hash::make($token),
                'otp' => $otp,
                'otp_sent_at' => now(),
                'otp_verified' => false,
                'created_at' => now(),
            ]
        );

        // Send OTP via webhook
        $webhookSent = $this->otpService->sendOtp($email, $otp, $token);

        if (! $webhookSent) {
            return [
                'success' => false,
                'message' => 'Gagal mengirim OTP. Silakan coba lagi.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Kode OTP telah dikirim ke email Anda.',
            'data' => [
                'token' => $token,
                'otp_expires_in' => 600, // 10 minutes in seconds
            ],
        ];
    }

    /**
     * Reset password with OTP verification
     */
    public function resetPasswordWithOtp(string $email, string $token, string $otp, string $password): array
    {
        $resetToken = PasswordResetToken::where('email', $email)->first();

        if (! $resetToken) {
            return [
                'success' => false,
                'message' => 'Token reset password tidak valid.',
            ];
        }

        // Verify token
        if (! Hash::check($token, $resetToken->token)) {
            return [
                'success' => false,
                'message' => 'Token reset password tidak valid.',
            ];
        }

        // Check if token is not expired
        if (! $resetToken->isTokenValid()) {
            $resetToken->delete();

            return [
                'success' => false,
                'message' => 'Token reset password telah kadaluarsa.',
            ];
        }

        // Verify OTP
        if (! $resetToken->isOtpValid($otp)) {
            return [
                'success' => false,
                'message' => 'Kode OTP tidak valid atau telah kadaluarsa.',
            ];
        }

        // Update user password
        $user = User::where('email', $email)->first();
        if (! $user) {
            return [
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ];
        }

        $user->update([
            'password' => Hash::make($password),
        ]);

        // Delete the reset token
        $resetToken->delete();

        // Log activity
        activity()
            ->causedBy($user)
            ->log('password_reset');

        return [
            'success' => true,
            'message' => 'Password berhasil direset.',
        ];
    }

    /**
     * Verify OTP without resetting password
     */
    public function verifyOtp(string $email, string $token, string $otp): array
    {
        $resetToken = PasswordResetToken::where('email', $email)->first();

        if (! $resetToken) {
            return [
                'success' => false,
                'message' => 'Token reset password tidak valid.',
            ];
        }

        // Verify token
        if (! Hash::check($token, $resetToken->token)) {
            return [
                'success' => false,
                'message' => 'Token reset password tidak valid.',
            ];
        }

        // Check if token is not expired
        if (! $resetToken->isTokenValid()) {
            $resetToken->delete();

            return [
                'success' => false,
                'message' => 'Token reset password telah kadaluarsa.',
            ];
        }

        // Verify OTP
        if (! $resetToken->isOtpValid($otp)) {
            return [
                'success' => false,
                'message' => 'Kode OTP tidak valid atau telah kadaluarsa.',
            ];
        }

        // Mark OTP as verified
        $resetToken->markOtpAsVerified();

        return [
            'success' => true,
            'message' => 'Kode OTP berhasil diverifikasi.',
        ];
    }
}
