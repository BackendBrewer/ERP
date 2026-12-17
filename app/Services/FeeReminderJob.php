<?php

namespace App\Services;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class FeeReminderJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $reminder) {}

    public function handle(FeeReminderDelivery $delivery): void
    {
        $delivery->deliver($this->reminder);
    }
}

