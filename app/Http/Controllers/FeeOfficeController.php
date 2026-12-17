<?php

namespace App\Http\Controllers;

use App\Services\FeeLedger;
use App\Services\FeeReminderDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class FeeOfficeController extends Controller
{
    public function bulkPrint(Request $request, FeeLedger $ledger)
    {
        $academyId = (int) $request->user()->academy_id;
        $input = $request->validate([
            'month' => 'required|date_format:Y-m',
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academyId)],
            'section_id' => ['required', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $request->integer('academic_class_id'))],
        ]);
        $bills = $ledger->invoices($academyId)->where('i.period', $input['month'].'-01')
            ->where('e.academic_class_id', $input['academic_class_id'])->where('e.section_id', $input['section_id'])
            ->orderBy('e.roll_number')->orderBy('i.id')->limit(251)->get();
        if ($bills->count() > 250) {
            throw ValidationException::withMessages(['bulk_print' => 'Print a section with at most 250 bills at a time.']);
        }
        $lines = DB::table('fee_invoice_lines')->whereIntegerInRaw('fee_invoice_id', $bills->pluck('id'))
            ->orderBy('id')->get()->groupBy('fee_invoice_id');
        return response()->view('fees.bulk-print', ['bills' => $bills, 'lines' => $lines, 'academy' => $request->user()->academy])
            ->header('Cache-Control', 'private, no-store');
    }

    public function saveHead(Request $request, ?int $head = null)
    {
        $academyId = (int) $request->user()->academy_id;
        $existing = DB::table('fee_heads')->where('academy_id', $academyId)->where('id', $head);
        if ($head !== null) {
            (clone $existing)->firstOrFail();
        }
        $unique = Rule::unique('fee_heads', 'name')->where('academy_id', $academyId);
        if ($head !== null) {
            $unique->ignore($head);
        }
        $data = $request->validate([
            'head_name' => ['required', 'string', 'max:80', 'not_regex:/\Atuition\z/i', $unique],
            'head_amount' => ['required', 'regex:/\A\d{1,8}(?:\.\d{1,2})?\z/'],
            'enabled' => 'required|boolean',
        ]);
        $amount = FeeLedger::minor($data['head_amount']);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['head_amount' => 'Enter a positive charge.']);
        }
        $values = ['name' => $data['head_name'], 'amount_minor' => $amount, 'enabled' => $data['enabled'], 'updated_at' => now()];
        if ($head === null) {
            DB::table('fee_heads')->insert([...$values, 'academy_id' => $academyId, 'created_at' => now()]);
        } else {
            $existing->update($values);
        }
        return back()->with('success', 'Fee head saved. Already-issued bills were not changed.');
    }

    public function reminderPreview(Request $request, FeeReminderDelivery $delivery)
    {
        $data = $request->validate(['invoice_ids' => 'required|array|list|min:1|max:30', 'invoice_ids.*' => 'required|integer|distinct|min:1']);
        $academyId = (int) $request->user()->academy_id;
        $ids = array_map('intval', $data['invoice_ids']);
        $rows = collect($ids)->map(fn ($id) => $delivery->candidate($academyId, $id))->filter()->values();
        abort_if($rows->count() !== count($ids), 404);
        $token = (string) Str::uuid();
        $request->session()->put('fee_reminder_preview', [
            'token' => $token, 'academy' => $academyId, 'actor' => $request->user()->id, 'expires' => now()->addMinutes(15)->timestamp,
            'approved' => $rows->filter(fn ($row) => $row['eligible'])->mapWithKeys(fn ($row) => [$row['invoice'] => $row['fingerprint']])->all(),
        ]);
        return response()->view('fees.reminder-preview', compact('rows', 'token'))->header('Cache-Control', 'private, no-store');
    }

    public function whatsAppPreview(Request $request, FeeReminderDelivery $delivery)
    {
        $data = $request->validate(['invoice_ids' => 'required|array|list|min:1|max:30', 'invoice_ids.*' => 'required|integer|distinct|min:1']);
        $academyId = (int) $request->user()->academy_id;
        $expires = now()->addMinutes(15);
        $rows = collect($data['invoice_ids'])->map(function ($invoice) use ($academyId, $request, $expires, $delivery) {
            $row = $delivery->candidate($academyId, (int) $invoice);
            abort_if($row === null, 404);
            $contact = $this->whatsAppNumber($row['recipient']);
            $row['draft'] = $this->whatsAppText($row['period']);
            $row['reason'] ??= $contact === null ? 'Use a valid Pakistani mobile number or include the international country code.' : null;
            $row['open_url'] = $row['reason'] === null ? URL::temporarySignedRoute('fees.reminders.whatsapp.open', $expires, [
                'invoice' => $invoice, 'actor' => $request->user()->id, 'snapshot' => $row['fingerprint'],
            ]) : null;

            return $row;
        });

        return response()->view('fees.whatsapp-preview', compact('rows'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function openWhatsApp(Request $request, FeeReminderDelivery $delivery, int $invoice)
    {
        abort_unless($request->query('actor') === (string) $request->user()->id, 403);
        $row = $delivery->candidate((int) $request->user()->academy_id, $invoice);
        abort_if($row === null, 404);
        $contact = $this->whatsAppNumber($row['recipient']);
        if (! $row['eligible'] || $contact === null || ! hash_equals($row['fingerprint'], (string) $request->query('snapshot'))) {
            return redirect()->route('fees.index', ['overdue' => 1])
                ->withErrors(['whatsapp' => 'This bill or phone number changed. Select the bill and preview the draft again.']);
        }

        return redirect()->away('https://wa.me/'.$contact.'?text='.rawurlencode($this->whatsAppText($row['period'])))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    private function whatsAppNumber(string $phone): ?string
    {
        if (preg_match('/\A03[0-9]{9}\z/', $phone)) {
            return '92'.substr($phone, 1);
        }
        if (preg_match('/\A923[0-9]{9}\z/', $phone)) {
            return $phone;
        }

        return preg_match('/\A(?:\+|00)([1-9][0-9]{9,14})\z/', $phone, $matches) ? $matches[1] : null;
    }

    private function whatsAppText(string $period): string
    {
        return 'Assalam o alaikum, a fee reminder for '.$period.'. Please contact the academy office if you have questions. Thank you.';
    }

    public function sendReminders(Request $request, FeeReminderDelivery $delivery)
    {
        $data = $request->validate(['preview' => 'required|uuid']);
        $preview = $request->session()->get('fee_reminder_preview');
        $academyId = (int) $request->user()->academy_id;
        if (! $preview || ! hash_equals($preview['token'], $data['preview']) || $preview['academy'] !== $academyId
            || $preview['actor'] !== $request->user()->id || $preview['expires'] < now()->timestamp) {
            throw ValidationException::withMessages(['preview' => 'The preview expired. Select and preview recipients again.']);
        }
        $delivery->requireGateway();
        $request->session()->forget('fee_reminder_preview');
        $queued = $delivery->enqueue($request->user(), $preview['approved']);
        return redirect()->route('fees.reminders.history')->with('success', "$queued reminder(s) queued. Paid, changed or duplicate selections were skipped.");
    }

    public function reminderHistory(Request $request)
    {
        $rows = DB::table('fee_reminders as r')->join('fee_invoices as i', 'i.id', '=', 'r.fee_invoice_id')
            ->join('student_enrollments as e', 'e.id', '=', 'i.student_enrollment_id')
            ->where('r.academy_id', $request->user()->academy_id)
            ->select('r.id', 'r.status', 'r.attempts', 'r.reminder_on', 'r.accepted_at', 'i.period', 'e.student_name', 'e.roll_number')
            ->orderByDesc('r.id')->paginate(30);
        return response()->view('fees.reminder-history', compact('rows'))->header('Cache-Control', 'private, no-store');
    }

    public function retryReminder(Request $request, FeeReminderDelivery $delivery, int $reminder)
    {
        $delivery->requireGateway();
        $delivery->retry((int) $request->user()->academy_id, $reminder);
        return back()->with('success', 'Reminder queued for retry if it was still eligible.');
    }
}

