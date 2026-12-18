<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class WhatsAppWebBridge
{
    public function configured(): bool
    {
        $port = filter_var(config('services.whatsapp_bridge.port'), FILTER_VALIDATE_INT);

        return $port >= 1024 && $port <= 65535
            && preg_match('/\A[a-f0-9]{64}\z/', (string) config('services.whatsapp_bridge.token')) === 1;
    }

    public function request(int $academyId, string $action, array $data = []): array
    {
        if (! $this->configured()) {
            return ['state' => 'disabled'];
        }

        $port = (int) config('services.whatsapp_bridge.port');
        $client = Http::acceptJson()->withToken(config('services.whatsapp_bridge.token'))
            ->withOptions(['proxy' => ''])
            ->withoutRedirecting()->connectTimeout(1)->timeout($action === 'status' ? 3 : 25);
        $url = "http://127.0.0.1:{$port}/sessions/academy-{$academyId}/{$action}";

        try {
            $response = $action === 'status' ? $client->get($url) : $client->post($url, $data);
        } catch (ConnectionException) {
            return ['state' => $action === 'send' ? 'unknown' : 'offline'];
        }

        $result = $response->json();

        return is_array($result) && isset($result['state'])
            ? $result
            : ['state' => $action === 'send' ? 'unknown' : 'offline'];
    }
}
