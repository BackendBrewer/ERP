<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

final class CommunicationDelivery
{
    public function __construct(private readonly CommunicationAudience $audience) {}

    public function configured(): bool
    {
        $url = (string) config('services.communication.url');
        return parse_url($url, PHP_URL_SCHEME) === 'https' && filled(parse_url($url, PHP_URL_HOST)) && filled(config('services.communication.token'));
    }

    public function balanceEnabled(User $user): bool
    {
        $send = parse_url((string) config('services.communication.url'));
        $balance = parse_url((string) config('services.communication.balance_url'));
        return $this->configured() && $user->academy_id !== null
            && (int) $user->academy_id === (int) config('services.communication.balance_academy_id')
            && ($balance['scheme'] ?? null) === 'https' && isset($balance['host'], $send['host'])
            && strcasecmp($balance['host'], $send['host']) === 0
            && ($balance['port'] ?? 443) === ($send['port'] ?? 443)
            && ! isset($balance['user']) && ! isset($balance['pass']);
    }

    public function availableCredits(User $user): ?int
    {
        if (! $this->balanceEnabled($user)) {
            return null;
        }
        try {
            $response = Http::withToken(config('services.communication.token'))->acceptJson()->withoutRedirecting()
                ->connectTimeout(2)->timeout(4)->get(config('services.communication.balance_url'));
            $credits = $response->successful() ? $response->json('available_credits') : null;
            return is_int($credits) && $credits >= 0 ? $credits : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function requireGateway(): void
    {
        if (! $this->configured()) {
            throw ValidationException::withMessages(['channel' => 'Configure the Communication SMS gateway before queueing messages.']);
        }
    }

    public function dispatch(int $id): void
    {
        try {
            CommunicationSmsJob::dispatch($id)->onConnection(config('services.communication.queue_connection'))->onQueue('communication-sms');
        } catch (Throwable) {
            // Confirmed recipients remain queued and can be requeued from history.
        }
    }

    public function retry(object $recipient, User $actor): void
    {
        $this->requireGateway();
        $queue = DB::transaction(function () use ($recipient, $actor) {
            $query = DB::table('communication_recipients')->where('id', $recipient->id);
            $row = (clone $query)->lockForUpdate()->firstOrFail();
            if ($row->attempts >= 3 || ! in_array($row->status, ['rejected', 'queued'], true)) {
                return false;
            }
            $query->update(['status' => 'queued', 'updated_at' => now()]);
            $this->event($row->id, 'queued', $actor->id, 'Manual requeue');
            return true;
        }, 3);
        if ($queue) {
            $this->dispatch($recipient->id);
        }
    }

    public function deliver(int $id): void
    {
        $row = DB::transaction(function () use ($id) {
            $query = DB::table('communication_recipients')->where('id', $id)->where('status', 'queued')->where('attempts', '<', 3);
            if ($query->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]) !== 1) {
                return null;
            }
            $this->event($id, 'sending');
            return DB::table('communication_recipients')->where('id', $id)->firstOrFail();
        }, 3);
        if (! $row) {
            return;
        }

        $campaign = DB::table('communication_campaigns')->where('id', $row->campaign_id)->firstOrFail();
        $actor = User::find($campaign->created_by);
        if ($campaign->created_at < now()->subDay()->toDateTimeString()) {
            $this->finish($id, 'skipped', 'Campaign older than 24 hours');
            return;
        }
        try {
            $contact = Crypt::decryptString($row->contact_encrypted);
            $message = Crypt::decryptString($row->body_encrypted);
        } catch (DecryptException) {
            $this->finish($id, 'skipped', 'Approved payload is unavailable');
            return;
        }
        if (! $actor || (int) $actor->academy_id !== (int) $campaign->academy_id || ! $actor->canAccessAcademy()
            || ! $actor->can('send communication sms')
            || ! hash_equals($contact, (string) $this->audience->existingContact($actor, (array) $campaign, (int) $row->source_id))) {
            $this->finish($id, 'skipped', 'Contact, access or eligibility changed');
            return;
        }
        if (! $this->configured()) {
            $this->finish($id, 'rejected', 'Gateway is not configured');
            return;
        }
        try {
            $response = Http::withToken(config('services.communication.token'))->acceptJson()->withoutRedirecting()
                ->connectTimeout(3)->timeout(8)->withHeaders(['Idempotency-Key' => $row->reference])
                ->post(config('services.communication.url'), [
                    'to' => $contact,
                    'message' => $message,
                    'client_reference' => $row->reference,
                ]);
        } catch (Throwable) {
            $this->finish($id, 'unknown', 'Request outcome unclear');
            return;
        }
        if ($response->successful()) {
            $providerId = $response->json('id');
            $provider = is_string($providerId) || is_int($providerId) ? substr((string) $providerId, 0, 128) : null;
            $this->finish($id, 'accepted', 'Accepted by gateway', $provider);
            return;
        }
        $status = in_array($response->status(), [400, 401, 403, 404, 422, 429], true) ? 'rejected' : 'unknown';
        $this->finish($id, $status, 'Gateway HTTP '.$response->status());
    }

    public function applyReceipt(string $reference, string $providerId, string $status): void
    {
        DB::transaction(function () use ($reference, $providerId, $status) {
            $q = DB::table('communication_recipients')->where('reference', $reference);
            $row = (clone $q)->lockForUpdate()->firstOrFail();
            abort_unless($row->provider_id !== null && hash_equals($row->provider_id, $providerId), 409);
            if ($row->status === $status) {
                return;
            }
            // A delivery confirmation can arrive after an earlier unsuccessful delivery report.
            if ($row->status !== 'accepted' && ! ($row->status === 'undelivered' && $status === 'delivered')) {
                return;
            }
            $q->update(['status' => $status, 'delivered_at' => $status === 'delivered' ? now() : null, 'updated_at' => now()]);
            $this->event($row->id, $status, detail: 'Verified gateway receipt');
        }, 3);
    }

    private function finish(int $id, string $status, string $detail, ?string $provider = null): void
    {
        DB::transaction(function () use ($id, $status, $detail, $provider) {
            if (DB::table('communication_recipients')->where('id', $id)->where('status', 'sending')->update([
                'status' => $status, 'provider_id' => $provider, 'accepted_at' => $status === 'accepted' ? now() : null, 'updated_at' => now(),
            ])) {
                $this->event($id, $status, detail: $detail);
            }
        }, 3);
    }

    public function event(int $id, string $status, ?int $actor = null, ?string $detail = null): void
    {
        DB::table('communication_events')->insert([
            'recipient_id' => $id, 'actor_id' => $actor, 'status' => $status, 'detail' => $detail, 'created_at' => now(),
        ]);
    }
}
