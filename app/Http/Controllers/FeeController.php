<?php

namespace App\Http\Controllers;

use App\Services\AcademicSessions;
use App\Services\FeeLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class FeeController extends Controller
{
    private const AMOUNT = ['required', 'string', 'regex:/\A\d{1,8}(?:\.\d{1,2})?\z/'];

    public function sessions(Request $request)
    {
        $academy = $this->academy($request);
        $sessions = DB::table('academic_sessions')->where('academy_id', $academy)->latest('starts_on')->paginate(20);
        return view('fees.sessions', compact('sessions'));
    }

    public function openSession(Request $request, AcademicSessions $sessions)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80', 'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after:starts_on',
        ]);
        $sessions->open($this->academy($request), $data);
        return back()->with('success', 'Academic session opened and active students enrolled.');
    }

    public function index(Request $request, FeeLedger $ledger)
    {
        $academy = $this->academy($request);
        $data = $request->validate([
            'month' => 'nullable|date_format:Y-m', 'q' => 'nullable|string|max:100',
            'dues' => 'sometimes|boolean', 'overdue' => 'sometimes|boolean', 'closing_on' => 'nullable|date_format:Y-m-d',
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where(fn ($q) =>
                $q->whereIn('academic_class_id', DB::table('academic_classes')->where('academy_id', $academy)->select('id')))],
            'student' => ['nullable', 'integer', Rule::exists('students', 'id')->where('academy_id', $academy)],
        ]);
        $session = DB::table('academic_sessions')->where('academy_id', $academy)->where('active_slot', 1)->first();
        $classes = DB::table('academic_classes')->where('academy_id', $academy)->orderBy('name')->get(['id', 'name']);
        $sections = DB::table('sections')->whereIn('academic_class_id', $classes->pluck('id'))->orderBy('name')
            ->get(['id', 'name', 'academic_class_id'])->groupBy('academic_class_id');
        $query = $ledger->invoices($academy)
            ->when($data['month'] ?? null, fn ($q, $month) => $q->where('i.period', $month.'-01'))
            ->when($data['section_id'] ?? null, fn ($q, $section) => $q->where('e.section_id', $section))
            ->when($data['student'] ?? null, fn ($q, $student) => $q->where('i.student_id', $student))
            ->when($request->boolean('overdue'), fn ($q) => $q->where('i.due_on', '<', now(config('app.report_timezone'))->toDateString()))
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where(fn ($match) => $match
                ->where('e.roll_number', $term)->orWhereLike('e.student_name', '%'.$term.'%')));
        $balances = DB::query()->fromSub($query, 'fee_summary')
            ->when($request->boolean('dues') || $request->boolean('overdue'), fn ($q) => $q->whereRaw('amount_minor > paid_minor + credit_minor'));
        $summary = (clone $balances)->selectRaw('COALESCE(SUM(amount_minor), 0) as billed, COALESCE(SUM(paid_minor), 0) as paid, COALESCE(SUM(credit_minor), 0) as credits')->first();
        $invoices = $balances->latest('period')->orderByDesc('id')->paginate(30)->withQueryString();
        $closingOn = $data['closing_on'] ?? now(config('app.report_timezone'))->toDateString();
        $closing = DB::table('fee_payments as p')->join('fee_invoices as i', 'i.id', '=', 'p.fee_invoice_id')
            ->where('i.academy_id', $academy)->where('p.received_on', $closingOn)->groupBy('p.method')
            ->select('p.method')->selectRaw('COUNT(*) as payments, SUM(p.amount_minor) as total')->get();
        $heads = $request->user()->can('generate fee bills')
            ? DB::table('fee_heads')->where('academy_id', $academy)->orderBy('name')->get() : collect();
        return response()->view('fees.index', compact('session', 'classes', 'sections', 'invoices', 'summary', 'closingOn', 'closing', 'heads'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function issue(Request $request, FeeLedger $ledger)
    {
        $academy = $this->academy($request);
        $input = $request->validate([
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('academy_id', $academy)],
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('academic_class_id', $request->integer('academic_class_id'))],
            'month' => 'required|date_format:Y-m', 'due_on' => 'required|date_format:Y-m-d',
            'fee_heads' => 'sometimes|array|list|max:10', 'fee_heads.*' => 'required|integer|distinct',
        ]);
        [$issued, $zero] = $ledger->issue($request->user(), $input);
        return redirect()->route('fees.index', ['month' => $input['month']])
            ->with('success', "$issued bill(s) issued; $zero active student(s) skipped because their total charge was zero. Already-issued bills were unchanged.");
    }

    public function show(Request $request, FeeLedger $ledger, int $invoice)
    {
        $bill = $this->bill($request, $ledger, $invoice);
        $payments = DB::table('fee_payments')->where('fee_invoice_id', $invoice)->orderBy('id')->get();
        $credits = DB::table('fee_credit_adjustments')->where('fee_invoice_id', $invoice)->orderBy('id')->get();
        $requestId = (string) Str::uuid();
        $monthly = $ledger->invoices($this->academy($request))->where('i.student_id', $bill->student_id);
        $previous = DB::query()->fromSub((clone $monthly)->where('i.period', '<', $bill->period), 'prior_bills')
            ->selectRaw('COALESCE(SUM(amount_minor - paid_minor - credit_minor), 0) as total')->first()->total;
        $recent = $monthly->where('i.id', '!=', $bill->id)->latest('i.period')->limit(8)->get();
        $lines = DB::table('fee_invoice_lines')->where('fee_invoice_id', $bill->id)->orderBy('id')->get();
        return response()->view('fees.show', compact('bill', 'payments', 'credits', 'requestId', 'previous', 'recent', 'lines'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function pay(Request $request, FeeLedger $ledger, int $invoice)
    {
        $this->academy($request);
        $data = $request->validate([
            'request_id' => 'required|uuid', 'amount' => self::AMOUNT, 'print_now' => 'sometimes|boolean',
            'method' => ['required', Rule::in(['cash', 'bank', 'mobile'])],
            'reference' => 'nullable|required_unless:method,cash|string|max:100',
        ]);
        $payment = $ledger->pay($request->user(), $invoice, $data);
        return redirect()->route('fees.receipt', [$invoice, $payment])->with([
            'success' => 'Payment recorded.', 'print_now' => $request->boolean('print_now'),
        ]);
    }

    public function requestCredit(Request $request, FeeLedger $ledger, int $invoice)
    {
        $this->academy($request);
        $data = $request->validate(['amount' => self::AMOUNT, 'reason' => 'required|string|max:255']);
        $ledger->requestCredit($request->user(), $invoice, $data);
        return back()->with('success', 'Credit requested. The balance changes only after approval.');
    }

    public function approveCredit(Request $request, FeeLedger $ledger, int $invoice, int $credit)
    {
        $this->academy($request);
        $ledger->approveCredit($request->user(), $invoice, $credit);
        return back()->with('success', 'Credit approved.');
    }

    public function receipt(Request $request, FeeLedger $ledger, int $invoice, int $payment)
    {
        $bill = $this->bill($request, $ledger, $invoice);
        $receipt = DB::table('fee_payments')->where('fee_invoice_id', $bill->id)->where('id', $payment)->firstOrFail();
        return response()->view('fees.print', ['bill' => $bill, 'receipt' => $receipt, 'academy' => $request->user()->academy])
            ->header('Cache-Control', 'private, no-store');
    }

    public function printInvoice(Request $request, FeeLedger $ledger, int $invoice)
    {
        $bill = $this->bill($request, $ledger, $invoice);
        $lines = DB::table('fee_invoice_lines')->where('fee_invoice_id', $bill->id)->orderBy('id')->get();
        return response()->view('fees.print', ['bill' => $bill, 'receipt' => null, 'academy' => $request->user()->academy, 'lines' => $lines])
            ->header('Cache-Control', 'private, no-store');
    }

    private function bill(Request $request, FeeLedger $ledger, int $id): object
    {
        return $ledger->invoices($this->academy($request))->where('i.id', $id)->firstOrFail();
    }

    private function academy(Request $request): int
    {
        $user = $request->user();
        abort_unless($user->academy_id && ! $user->hasRole('Superadmin'), 403);
        return (int) $user->academy_id;
    }
}
