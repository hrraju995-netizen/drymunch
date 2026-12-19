<?php

namespace Tests;

use App\Models\OtpVerification;
use App\Services\PhoneNormalizer;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function issueVerifiedOtpToken(string $phone, string $channel = 'sms'): string
    {
        $normalized = PhoneNormalizer::normalize($phone) ?? $phone;
        $token = Str::random(48);

        OtpVerification::create([
            'phone' => $normalized,
            'channel' => $channel,
            'otp_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
            'verification_token' => $token,
        ]);

        return $token;
    }
}
