<?php

namespace App\Services;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CommunicationSmsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $recipient) {}

    public function handle(CommunicationDelivery $delivery): void
    {
        $delivery->deliver($this->recipient);
    }
}
