<?php

namespace App\Console\Commands;

use App\Services\DeliverWhatsAppTest;
use App\Services\WhatsAppCloudApi;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Console\Command;

final class WhatsAppTest extends Command
{
    protected $signature = 'whatsapp:test {--send : Send one approved template to the configured test recipient}
        {--queue : Queue one approved template to the configured test recipient}';

    protected $description = 'Check official WhatsApp Cloud API configuration, or send one explicitly confirmed test';

    public function handle(WhatsAppCloudApi $api, Dispatcher $bus): int
    {
        if (app()->environment('production') || ! $api->configured()) {
            $this->error('WhatsApp test disabled in production or configuration is missing/invalid.');

            return self::FAILURE;
        }

        $queued = $this->option('queue');
        if ($queued && ($this->option('send') || ! app()->environment('local', 'testing'))) {
            $this->error('Use --queue on its own, in a local test environment.');

            return self::FAILURE;
        }

        $lastFour = substr((string) config('services.whatsapp.test_recipient'), -4);
        if (! $this->option('send') && ! $queued) {
            $this->info("Configuration is valid for test recipient ending in {$lastFour}. No message sent.");

            return self::SUCCESS;
        }

        if (! $this->input->isInteractive() || ! $this->confirm("Send one approved test template to your opted-in test number ending in {$lastFour}?")) {
            $this->info('Cancelled. No message sent.');

            return self::FAILURE;
        }

        if ($queued) {
            $bus->dispatch((new DeliverWhatsAppTest($api->testSettingsFingerprint()))
                ->onConnection('database')->onQueue(DeliverWhatsAppTest::QUEUE));
            $this->info('One WhatsApp test queued. Nothing sent by this command.');

            return self::SUCCESS;
        }

        return match ($api->testTemplate()) {
            'accepted' => $this->report('Accepted by Meta. Delivery is not verified.', self::SUCCESS),
            'rate_limited' => $this->report('Meta rate limit reached. Do not send again until the limit clears.', self::FAILURE),
            'rejected' => $this->report('Rejected by Meta. Check the test sender, recipient, and approved template in Meta.', self::FAILURE),
            default => $this->report('No verified response. Check Meta before retrying to avoid duplicate messages.', self::FAILURE),
        };
    }

    private function report(string $message, int $code): int
    {
        $this->line($message);

        return $code;
    }
}
