<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\OtpVerification;
use App\Services\PhoneNormalizer;
use App\Services\SiteSettingService;
use App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OtpController extends Controller
{
    public function __construct(private readonly SmsService $smsService)
    {
    }

    public function send(Request $request, SiteSettingService $settings): JsonResponse
    {
        $smsPublic = $settings->getResolvedSmsPublic();
        $smsEnabled = (bool) ($smsPublic['otp_enabled'] ?? true);
        $whatsappEnabled = (bool) ($smsPublic['whatsapp_enabled'] ?? false);

        if (!$smsEnabled && !$whatsappEnabled) {
            return response()->json([
                'message' => 'OTP verification is currently disabled.',
            ], 422);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'channel' => ['nullable', 'in:sms,whatsapp,SMS,WhatsApp'],
        ]);

        $phone = PhoneNormalizer::normalize($validated['phone']);
        if (!PhoneNormalizer::isValidBangladeshMobile($phone)) {
            throw ValidationException::withMessages([
                'phone' => ['Please enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).'],
            ]);
        }

        $defaultChannel = $smsEnabled ? 'sms' : 'whatsapp';
        $channel = strtolower($validated['channel'] ?? $defaultChannel);

        if ($channel === 'sms' && !$smsEnabled) {
            return response()->json([
                'message' => 'SMS OTP is currently disabled. Please verify via WhatsApp OTP.',
            ], 422);
        }

        if ($channel === 'whatsapp' && !$whatsappEnabled) {
            return response()->json([
                'message' => 'WhatsApp OTP is currently disabled. Please verify via SMS OTP.',
            ], 422);
        }
        $cooldown = (int) config('drymunch.otp.cooldown_seconds', 30);
        $maxHourly = (int) config('drymunch.otp.max_hourly_requests', 5);
        $ttlMinutes = (int) config('drymunch.otp.ttl_minutes', 5);

        $latest = OtpVerification::where('phone', $phone)->latest('id')->first();
        if ($latest && $latest->created_at->gt(now()->subSeconds($cooldown))) {
            $retryAfter = max(1, (int) $cooldown - (int) $latest->created_at->diffInSeconds(now()));
            return response()->json([
                'message' => "Please wait {$retryAfter}s before requesting another OTP.",
                'retry_after' => $retryAfter,
            ], 429);
        }

        $hourlyCount = OtpVerification::where('phone', $phone)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($hourlyCount >= $maxHourly) {
            return response()->json([
                'message' => 'Too many OTP requests for this number. Please try again later.',
            ], 429);
        }

        $code = (string) random_int(100000, 999999);

        $otpRecord = OtpVerification::create([
            'phone' => $phone,
            'channel' => $channel,
            'otp_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'ip_address' => $request->ip(),
        ]);

        $delivery = $this->smsService->sendOtpWithResult($phone, $code, $channel);

        if (!($delivery['sent'] ?? false)) {
            $otpRecord->delete();

            return response()->json([
                'message' => 'WhatsApp/SMS delivery failed: ' . ($delivery['error'] ?? 'Check gateway credentials or Meta recipient list.'),
            ], 422);
        }

        $payload = [
            'message' => ($delivery['live_delivered'] ?? false)
                ? 'Verification code sent to your ' . strtoupper($channel) . '.'
                : 'Verification code sent via ' . strtoupper($channel) . '.',
            'phone' => $phone,
            'channel' => $channel,
            'live_delivered' => (bool) ($delivery['live_delivered'] ?? false),
            'expires_in_seconds' => $ttlMinutes * 60,
        ];

        if (!($delivery['live_delivered'] ?? false) && (app()->environment('testing') || (app()->environment('local') && config('drymunch.otp.expose_dev_code')))) {
            $payload['dev_otp'] = $code;
        }

        return response()->json($payload);
    }

    public function verify(Request $request, SiteSettingService $settings): JsonResponse
    {
        if (!$settings->isOtpVerificationEnabled()) {
            return response()->json([
                'message' => 'OTP verification is currently disabled.',
            ], 422);
        }
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'code' => ['required', 'string', 'min:4', 'max:8'],
        ]);

        $phone = PhoneNormalizer::normalize($validated['phone']);
        if (!PhoneNormalizer::isValidBangladeshMobile($phone)) {
            throw ValidationException::withMessages([
                'phone' => ['Invalid Bangladeshi mobile number.'],
            ]);
        }

        $record = OtpVerification::where('phone', $phone)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if (!$record) {
            return response()->json([
                'message' => 'No active OTP found. Please request a new code.',
            ], 422);
        }

        if ($record->expires_at->isPast()) {
            return response()->json([
                'message' => 'OTP code has expired. Please request a new one.',
            ], 422);
        }

        $maxAttempts = (int) config('drymunch.otp.max_attempts', 5);
        if ($record->attempts >= $maxAttempts) {
            return response()->json([
                'message' => 'Maximum verification attempts exceeded. Please request a new OTP.',
            ], 429);
        }

        if (!Hash::check(trim($validated['code']), $record->otp_hash)) {
            $record->increment('attempts');
            return response()->json([
                'message' => 'Invalid verification code.',
                'attempts_remaining' => max(0, $maxAttempts - $record->attempts),
            ], 422);
        }

        $verificationToken = Str::random(48);
        $record->update([
            'verified_at' => now(),
            'verification_token' => $verificationToken,
        ]);

        return response()->json([
            'verified' => true,
            'message' => 'Phone number verified successfully.',
            'phone' => $phone,
            'verification_token' => $verificationToken,
        ]);
    }
}
