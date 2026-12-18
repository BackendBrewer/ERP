<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class DeliverWhatsAppTest implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public const QUEUE = 'communication-whatsapp-test';

    // Use a deliberately low rate for the single test recipient, not for bypassing provider enforcement.
    public const INTERVAL_SECONDS = 15;

    public int $timeout = 20;

    private readonly string $reference;
    private readonly int $expiresAt;

    public function __construct(private readonly string $approvedSettings)
    {
        $this->reference = (string) Str::uuid();
        $this->expiresAt = now()->addMinutes(10)->timestamp;
    }

    public function retryUntil(): DateTimeInterface
    {
        return new DateTimeImmutable('@'.$this->expiresAt);
    }

    public function handle(WhatsAppCloudApi $api): void
    {
        if (! app()->environment('local', 'testing') || ! $api->configured()
            || now()->timestamp >= $this->expiresAt
            || ! hash_equals($this->approvedSettings, $api->testSettingsFingerprint())) {
            return;
        }

        // Database cache coordinates workers even when the application's default cache is local.
        $cache = Cache::store('database');
        $attempt = 'whatsapp-test:attempt:'.$this->reference;
        if ($cache->has($attempt)) {
            return;
        }

        if (! $cache->add('whatsapp-test:send-slot', true, self::INTERVAL_SECONDS)) {
            $this->release(self::INTERVAL_SECONDS);

            return;
        }

        // Claim before HTTP. If the worker dies after POST, a redelivery must not resend it.
        if (! $cache->add($attempt, true, now()->addMinutes(30))) {
            return;
        }

        $outcome = $api->testTemplate();
        if ($outcome === 'rate_limited') {
            // Pause the pilot on upstream throttling. Do not resend the original automatically.
            $cache->put('whatsapp-test:send-slot', true, now()->addMinutes(10));
        }

        Log::info('Queued WhatsApp test processed.', ['test_id' => $this->reference, 'outcome' => $outcome]);
    }
}
