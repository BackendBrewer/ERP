<?php

namespace App\Services;

use App\Models\Academy;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FeeLedger
{
    public static function minor(string $amount): int
    {
        [$whole, $decimals] = array_pad(explode('.', $amount, 2), 2, '');
        return ((int) $whole * 100) + (int) str_pad($decimals, 2, '0');
    }

    public static function display(int $minor): string
    {
        return 'PKR '.number_format($minor / 100, 2);
    }

    public static function invoiceNumber(int $id): string
    {
        return sprintf('INV-%08d', $id);
    }

    public static function receiptNumber(int $id): string
    {
        return sprintf('RCPT-%08d', $id);
    }

    public function dashboardTotals(int $academy, string $date): array
    {
        $collected = DB::table('fee_payments as p')
            ->join('fee_invoices as i', 'i.id', '=', 'p.fee_invoice_id')
            ->where('i.academy_id', $academy)->where('p.received_on', $date)->sum('p.amount_minor');

        $overdue = DB::query()->fromSub($this->invoices($academy)->where('i.due_on', '<', $date), 'overdue_fees')
            ->whereRaw('amount_minor > paid_minor + credit_minor')->count();

        return [(int) $collected, $overdue];
    }

    public function invoices(int $academy): Builder
    {
        return DB::table('fee_invoices as i')->where('i.academy_id', $academy)
            ->join('student_enrollments as e', 'e.id', '=', 'i.student_enrollment_id')
            ->join('academic_sessions as s', 's.id', '=', 'i.academic_session_id')
            ->select('i.*', 'e.student_name', 'e.roll_number', 'e.class_name', 'e.section_name', 's.name as session_name')
            ->selectSub(DB::table('fee_payments as p')->whereColumn('p.fee_invoice_id', 'i.id')->selectRaw('COALESCE(SUM(p.amount_minor), 0)'), 'paid_minor')
            ->selectSub(DB::table('fee_credit_adjustments as c')->whereColumn('c.fee_invoice_id', 'i.id')->whereNotNull('c.approved_at')->selectRaw('COALESCE(SUM(c.amount_minor), 0)'), 'credit_minor');
    }

    public function issue(User $actor, array $input): array
    {
        $academy = (int) $actor->academy_id;
        return DB::transaction(function () use ($actor, $academy, $input) {
            Academy::query()->whereKey($academy)->lockForUpdate()->firstOrFail();
            $session = DB::table('academic_sessions')->where('academy_id', $academy)->where('active_slot', 1)->first();
            abort_unless($session, 409, 'Open an academic session before issuing bills.');
            $period = $input['month'].'-01';
            $periodEnd = \Illuminate\Support\Carbon::parse($period)->endOfMonth()->toDateString();
            if ($period > $session->ends_on || $periodEnd < $session->starts_on || $input['due_on'] < $period) {
                throw ValidationException::withMessages(['month' => 'Select a billing month in the active session, with a due date on or after that month begins.']);
            }

            $rows = DB::table('student_enrollments as e')->join('students as st', 'st.id', '=', 'e.student_id')
                ->where('e.academic_session_id', $session->id)->where('e.active_slot', 1)
                ->where('e.academic_class_id', $input['academic_class_id'])
                ->when($input['section_id'] ?? null, fn ($q, $id) => $q->where('e.section_id', $id))
                ->where('st.academy_id', $academy)->where('st.status', 'Active')->whereNull('st.deleted_at')
                ->where('st.admission_date', '<=', $periodEnd)
                ->whereNotExists(fn ($q) => $q->from('fee_invoices as old')->whereColumn('old.student_id', 'st.id')
                    ->where('old.academy_id', $academy)->where('old.period', $period))
                ->select('e.id as placement_id', 'st.id as student_id', 'st.tuition_fee');
            $headIds = $input['fee_heads'] ?? [];
            $heads = DB::table('fee_heads')->where('academy_id', $academy)->where('enabled', true)
                ->whereIn('id', $headIds)->get(['name', 'amount_minor']);
            if ($heads->count() !== count($headIds)) {
                throw ValidationException::withMessages(['fee_heads' => 'Select active fee heads from this academy.']);
            }
            $count = 0;
            $zero = 0;
            $now = now();
            $extra = (int) $heads->sum('amount_minor');
            $rows->chunkById(90, function ($students) use ($session, $actor, $input, $academy, $period, $now, $heads, $extra, &$count, &$zero) {
                $invoices = [];
                $tuitionByStudent = [];
                foreach ($students as $student) {
                    $tuition = max(0, self::minor((string) $student->tuition_fee));
                    $amount = $tuition + $extra;
                    if ($amount <= 0) {
                        $zero++;
                        continue;
                    }
                    $tuitionByStudent[$student->student_id] = $tuition;
                    $invoices[] = [
                        'academy_id' => $academy, 'academic_session_id' => $session->id,
                        'student_enrollment_id' => $student->placement_id, 'student_id' => $student->student_id,
                        'issued_by' => $actor->id, 'period' => $period, 'due_on' => $input['due_on'],
                        'amount_minor' => $amount, 'created_at' => $now, 'updated_at' => $now,
                    ];
                }
                if (! $invoices) {
                    return;
                }
                DB::table('fee_invoices')->insert($invoices);
                $ids = DB::table('fee_invoices')->where('academy_id', $academy)->where('period', $period)
                    ->whereIntegerInRaw('student_id', array_keys($tuitionByStudent))->pluck('id', 'student_id');
                $snapshots = [];
                foreach ($tuitionByStudent as $student => $tuition) {
                    $id = $ids[$student];
                    if ($tuition > 0) {
                        $snapshots[] = ['fee_invoice_id' => $id, 'name' => 'Tuition', 'amount_minor' => $tuition];
                    }
                    foreach ($heads as $head) {
                        $snapshots[] = ['fee_invoice_id' => $id, 'name' => $head->name, 'amount_minor' => $head->amount_minor];
                    }
                }
                foreach (array_chunk($snapshots, 250) as $batch) {
                    DB::table('fee_invoice_lines')->insert($batch);
                }
                $count += count($invoices);
            }, 'e.id', 'placement_id');
            return [$count, $zero];
        }, 3);
    }

    public function pay(User $actor, int $id, array $input): int
    {
        return DB::transaction(function () use ($actor, $id, $input) {
            $invoice = $this->lock((int) $actor->academy_id, $id);
            $amount = self::minor($input['amount']);
            $payments = DB::table('fee_payments')->where('fee_invoice_id', $id);
            $previous = (clone $payments)->where('request_id', $input['request_id'])->first();
            if ($previous) {
                if ((int) $previous->amount_minor !== $amount || $previous->method !== $input['method']
                    || $previous->reference !== ($input['reference'] ?? null)) {
                    throw ValidationException::withMessages(['amount' => 'This payment was already submitted with different details. Reload the invoice.']);
                }
                return (int) $previous->id;
            }
            $this->requireAvailableBalance($invoice, $amount);
            $now = now();
            return DB::table('fee_payments')->insertGetId([
                'fee_invoice_id' => $id, 'recorded_by' => $actor->id,
                'request_id' => $input['request_id'], 'amount_minor' => $amount, 'method' => $input['method'],
                'reference' => $input['reference'] ?? null, 'received_on' => now(config('app.report_timezone'))->toDateString(),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }, 3);
    }

    public function requestCredit(User $actor, int $id, array $input): void
    {
        DB::transaction(function () use ($actor, $id, $input) {
            $invoice = $this->lock((int) $actor->academy_id, $id);
            $amount = self::minor($input['amount']);
            $this->requireAvailableBalance($invoice, $amount);
            $now = now();
            DB::table('fee_credit_adjustments')->insert([
                'fee_invoice_id' => $id, 'requested_by' => $actor->id, 'amount_minor' => $amount,
                'reason' => $input['reason'], 'created_at' => $now, 'updated_at' => $now,
            ]);
        }, 3);
    }

    public function approveCredit(User $actor, int $id, int $credit): void
    {
        DB::transaction(function () use ($actor, $id, $credit) {
            $invoice = $this->lock((int) $actor->academy_id, $id);
            $query = DB::table('fee_credit_adjustments')->where('fee_invoice_id', $id)->where('id', $credit);
            $entry = (clone $query)->first();
            abort_unless($entry, 404);
            if ($entry->approved_at) {
                return;
            }
            if ((int) $entry->requested_by === $actor->id) {
                throw ValidationException::withMessages(['credit' => 'A different authorized staff member must approve this credit.']);
            }
            $this->requireAvailableBalance($invoice, (int) $entry->amount_minor);
            $query->update(['approved_by' => $actor->id, 'approved_at' => now(), 'updated_at' => now()]);
        }, 3);
    }

    private function lock(int $academy, int $id): object
    {
        return DB::table('fee_invoices')->where('academy_id', $academy)->where('id', $id)->lockForUpdate()->firstOrFail();
    }

    private function requireAvailableBalance(object $invoice, int $amount): void
    {
        $paid = DB::table('fee_payments')->where('fee_invoice_id', $invoice->id)->sum('amount_minor');
        $credited = DB::table('fee_credit_adjustments')->where('fee_invoice_id', $invoice->id)->whereNotNull('approved_at')->sum('amount_minor');
        if ($amount <= 0 || $amount > (int) $invoice->amount_minor - $paid - $credited) {
            throw ValidationException::withMessages(['amount' => 'Enter a positive amount no greater than the outstanding balance.']);
        }
    }
}
