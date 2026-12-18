<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class WhatsAppCloudApi
{
    public function configured(): bool
    {
        return preg_match('/\Av[1-9][0-9]*\.0\z/', (string) config('services.whatsapp.version')) === 1
            && preg_match('/\A[0-9]{1,32}\z/', (string) config('services.whatsapp.phone_number_id')) === 1
            && filled(config('services.whatsapp.token'))
            && preg_match('/\A[1-9][0-9]{7,14}\z/', (string) config('services.whatsapp.test_recipient')) === 1
            && preg_match('/\A[a-z0-9_]{1,128}\z/', (string) config('services.whatsapp.test_template')) === 1
            && preg_match('/\A[a-z]{2,3}(?:_[A-Z]{2})?\z/', (string) config('services.whatsapp.test_language')) === 1;
    }

    public function testSettingsFingerprint(): string
    {
        return hash_hmac('sha256', json_encode([
            config('services.whatsapp.version'),
            config('services.whatsapp.phone_number_id'),
            config('services.whatsapp.test_recipient'),
            config('services.whatsapp.test_template'),
            config('services.whatsapp.test_language'),
        ], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public function testTemplate(): string
    {
        if (! $this->configured() || app()->environment('production')) {
            return 'disabled';
        }

        $version = config('services.whatsapp.version');
        $sender = config('services.whatsapp.phone_number_id');
        try {
            $response = Http::withToken(config('services.whatsapp.token'))->acceptJson()->asJson()
                ->withoutRedirecting()->connectTimeout(3)->timeout(10)
                ->post("https://graph.facebook.com/{$version}/{$sender}/messages", [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => (string) config('services.whatsapp.test_recipient'),
                    'type' => 'template',
                    'template' => [
                        'name' => config('services.whatsapp.test_template'),
                        'language' => ['code' => config('services.whatsapp.test_language')],
                    ],
                ]);
        } catch (ConnectionException) {
            return 'unknown';
        }

        $id = $response->json('messages.0.id');
        if ($response->successful() && is_string($id) && str_starts_with($id, 'wamid.')) {
            return 'accepted';
        }

        if ($response->status() === 429 || in_array((int) $response->json('error.code'), [130429, 131056], true)) {
            return 'rate_limited';
        }

        return $response->clientError() && $response->status() !== 408 ? 'rejected' : 'unknown';
    }
}
