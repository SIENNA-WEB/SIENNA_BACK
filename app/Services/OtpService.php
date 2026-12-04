<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OtpService
{
    public function configured(): bool
    {
        return filled(config('services.twilio.account_sid'))
            && filled(config('services.twilio.auth_token'))
            && filled(config('services.twilio.verify_service_sid'));
    }

    public function send(string $phone, string $channel): bool
    {
        $response = $this->client()->post(
            $this->endpoint() . '/Verifications',
            [
                'To' => $phone,
                'Channel' => $channel,
            ]
        )->throw();

        return $response->json('status') === 'pending';
    }

    public function verify(string $phone, string $code): bool
    {
        $response = $this->client()->post(
            $this->endpoint() . '/VerificationCheck',
            [
                'To' => $phone,
                'Code' => $code,
            ]
        );

        if (in_array($response->status(), [400, 404], true)) {
            return false;
        }

        $response->throw();

        return $response->json('status') === 'approved';
    }

    private function client()
    {
        if (!$this->configured()) {
            throw new RuntimeException(
                'Proveedor OTP no configurado.'
            );
        }

        return Http::asForm()
            ->acceptJson()
            ->withBasicAuth(
                config('services.twilio.account_sid'),
                config('services.twilio.auth_token')
            )
            ->connectTimeout(5)
            ->timeout(15);
    }

    private function endpoint(): string
    {
        return 'https://verify.twilio.com/v2/Services/'
            . config('services.twilio.verify_service_sid');
    }
}