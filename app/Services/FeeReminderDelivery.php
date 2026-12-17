<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

final class FeeReminderDelivery
{
    public function __construct(private readonly FeeLedger $ledger) {}

    public function candidate(int $academy, int $invoice): ?array
    {
        $bill = $this->ledger->invoices($academy)->where('i.id', $invoice)
            ->join('students as st', fn ($join) => $join->on('st.id', '=', 'i.student_id')->on('st.academy_id', '=', 'i.academy_id'))
            ->addSelect('st.mobile', 'st.deleted_at as student_deleted')->first();
        if (! $bill) {
            return null;
        }
        $balance = (int) ($bill->amount_minor - $bill->paid_minor - $bill->credit_minor);
        $recipient = preg_replace('/[\s()-]+/', '', (string) $bill->mobile);
        $message = 'Fee reminder: '.$bill->student_name.' has '.FeeLedger::display($balance)
            .' outstanding for '.substr($bill->period, 0, 7).'. Please contact the academy office.';
        $reason = match (true) {
            $balance <= 0 => 'Paid',
            $bill->due_on >= $this->today() => 'Not overdue',
            $bill->student_deleted !== null => 'Archived student',
            ! preg_match('/\A\+?[0-9]{10,15}\z/', $recipient) => 'No valid phone number',
            default => null,
        };

        return [
            'invoice' => $invoice, 'student' => $bill->student_name, 'number' => $bill->roll_number, 'period' => substr($bill->period, 0, 7),
            'recipient' => $recipient, 'message' => $message, 'eligible' => $reason === null, 'reason' => $reason,
            'fingerprint' => hash_hmac('sha256', $recipient."\n".$message, (string) config('app.key')),
        ];
    }

    public function requireGateway(): void
    {
        if (! $this->gatewayConfigured()) {
            throw ValidationException::withMessages(['sms' => 'Configure the fee SMS gateway before sending reminders.']);
        }
    }

    public function enqueue(User $actor, array $approved): int
    {
        $count = 0;
        $academy = (int) $actor->academy_id;
        foreach ($approved as $invoice => $fingerprint) {
            $row = $this->candidate($academy, $invoice);
            if (! $row || ! $row['eligible'] || ! hash_equals($fingerprint, $row['fingerprint'])) {
                continue;
            }
            $key = ['fee_invoice_id' => $invoice, 'reminder_on' => $this->today()];
            if (! DB::table('fee_reminders')->insertOrIgnore([
                ...$key, 'academy_id' => $academy, 'created_by' => $actor->id, 'status' => 'queued',
                'fingerprint' => $fingerprint, 'created_at' => now(), 'updated_at' => now(),
            ])) {
                continue;
            }
            $id = (int) DB::table('fee_reminders')->where($key)->value('id');
            $this->dispatch($id);
            $count++;
        }

        return $count;
    }

    public function retry(int $academy, int $id): void
    {
        $row = DB::table('fee_reminders')->where('academy_id', $academy)->where('id', $id)->firstOrFail();
        $query = DB::table('fee_reminders')->where('academy_id', $academy)->where('id', $id)
            ->where('reminder_on', $this->today())->where('attempts', '<', 3);
        if ($row->status === 'queued') {
            // Requeue a dropped job. A database compare-and-set prevents duplicate delivery attempts.
            $this->dispatch($id);
        } elseif ($query->where('status', 'failed')->update(['status' => 'queued', 'updated_at' => now()])) {
            $this->dispatch($id);
        }
    }

    public function deliver(int $id): void
    {
        $query = DB::table('fee_reminders')->where('id', $id);
        if ((clone $query)->where('status', 'queued')->where('attempts', '<', 3)
            ->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]) !== 1) {
            return;
        }
        $row = (clone $query)->firstOrFail();
        $candidate = $this->candidate($row->academy_id, $row->fee_invoice_id);
        if ($row->reminder_on !== $this->today() || ! $candidate || ! $candidate['eligible']
            || ! hash_equals($row->fingerprint, $candidate['fingerprint'])) {
            $query->update(['status' => 'skipped', 'updated_at' => now()]);
            return;
        }
        if (! $this->gatewayConfigured()) {
            $query->update(['status' => 'failed', 'updated_at' => now()]);
            return;
        }
        try {
            $response = Http::withToken(config('services.fee_sms.token'))->acceptJson()->withoutRedirecting()
                ->connectTimeout(3)->timeout(8)
                ->withHeaders(['Idempotency-Key' => hash_hmac('sha256', 'msz-fee-reminder:'.$id, (string) config('app.key'))])
                ->post(config('services.fee_sms.url'), ['to' => $candidate['recipient'], 'message' => $candidate['message']]);
            $status = $response->successful() ? 'accepted'
                : (in_array($response->status(), [400, 401, 403, 404, 422, 429], true) ? 'failed' : 'unknown');
        } catch (Throwable) {
            $status = 'unknown';
        }
        $query->update(['status' => $status, 'accepted_at' => $status === 'accepted' ? now() : null, 'updated_at' => now()]);
    }

    private function dispatch(int $id): void
    {
        // Keep a durable pending row even if the queue cannot accept the job.
        try {
            FeeReminderJob::dispatch($id)->onConnection(config('services.fee_sms.queue_connection', 'database'))->onQueue('fee-reminders');
        } catch (Throwable) {
            // A queued row can be re-enqueued from history.
        }
    }

    private function gatewayConfigured(): bool
    {
        return parse_url((string) config('services.fee_sms.url'), PHP_URL_SCHEME) === 'https'
            && filled(config('services.fee_sms.token'));
    }

    private function today(): string
    {
        return now(config('app.report_timezone'))->toDateString();
    }
}

