<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CommunicationAudience;
use App\Services\CommunicationDelivery;
use App\Services\CommunicationSheet;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CommunicationController extends Controller
{
    public function __construct(private readonly CommunicationAudience $audience, private readonly CommunicationDelivery $delivery) {}

    public function index(Request $request)
    {
        $user = $request->user();
        if ($request->boolean('edit') && ($preview = $this->currentPreview($request, $user))) {
            $request->session()->flashInput(\Illuminate\Support\Arr::except($preview['draft'], ['student_ids']));
        }
        $inbox = $this->inbox($user)->orderByDesc('r.id')->paginate(15, [
            'r.id', 'r.body_encrypted', 'r.read_at', 'c.title', 'c.created_at',
        ]);
        return response()->view('communication.index', [
            'inbox' => $inbox, 'global' => $this->audience->global($user),
            'sms' => $user->can('send communication sms'), 'notices' => $user->can('publish communication notices'),
            'sheetAllowed' => $this->audience->canTargetSpecialAudience($user, 'sheet'),
            'inquiryAllowed' => $this->audience->canTargetSpecialAudience($user, 'inquiries'),
            'gatewayReady' => $this->delivery->configured(), 'variables' => CommunicationAudience::VARIABLES,
            'groups' => DB::table('subject_groups')->where('academy_id', $user->academy_id)->orderBy('name')->get(['id', 'name', 'academic_class_id']),
            'sections' => $this->audience->sections($user)->orderBy('c.name')->orderBy('s.name')->get(['s.id', 's.name', 'c.id as class_id', 'c.name as class_name']),
            'classes' => DB::table('academic_classes')->where('academy_id', $user->academy_id)->orderBy('name')->get(['id', 'name']),
            'templates' => DB::table('communication_templates')->where('academy_id', $user->academy_id)->orderBy('name')
                ->when(! $this->audience->global($user), fn ($q) => $q->where('enabled', true))->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function roster(Request $request)
    {
        $user = $request->user();
        $this->authorizeChannel($user, 'sms');
        $filters = $request->validate([
            'audience' => 'required|in:active_roster,pass_out,struck_off', 'q' => 'nullable|string|max:80',
            'class_id' => 'nullable|integer|min:1', 'section_id' => 'nullable|integer|min:1', 'group_id' => 'nullable|integer|min:1',
            'status_month' => 'nullable|date_format:Y-m', 'page' => 'nullable|integer|min:1|max:10000', 'all' => 'nullable|boolean',
        ]);

        if (isset($filters['status_month']) && $filters['audience'] !== 'active_roster') {
            $start = \Carbon\CarbonImmutable::createFromFormat('!Y-m', $filters['status_month'], config('app.report_timezone'));
            $filters['status_from'] = $this->dayBoundary($start->toDateString());
            $filters['status_until'] = $this->dayBoundary($start->addMonth()->toDateString());
        }

        $roster = $this->audience->roster($user, $filters);
        if ($request->boolean('all')) {
            $ids = $roster->limit(251)->pluck('st.id');
            if ($ids->count() > 250) {
                throw ValidationException::withMessages(['audience' => 'More than 250 students match. Narrow the filters or select individual rows.']);
            }
            return response()->json(['ids' => $ids])->header('Cache-Control', 'private, no-store');
        }

        return response()->json($roster->paginate(25))
            ->header('Cache-Control', 'private, no-store');
    }

    public function sample(Request $request)
    {
        $user = $request->user();
        $this->authorizeChannel($user, 'sms');
        abort_unless($this->audience->canTargetSpecialAudience($user, 'sheet'), 403);
        return response("student_id\r\n123456\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sms-student-ids-example.csv"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function balance(Request $request)
    {
        $user = $request->user();
        $this->authorizeChannel($user, 'sms');
        abort_unless($this->audience->global($user), 403);
        $configured = $this->delivery->balanceEnabled($user);
        $credits = $configured ? $this->delivery->availableCredits($user) : null;
        return response()->view('communication.balance', compact('credits', 'configured'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $notice)
    {
        $row = $this->inbox($request->user())->where('r.id', $notice)->firstOrFail(['r.id']);
        DB::transaction(function () use ($row, $request) {
            if (DB::table('communication_recipients')->where('id', $row->id)->whereNull('read_at')->update(['read_at' => now()])) {
                $this->delivery->event($row->id, 'read', $request->user()->id);
            }
        }, 3);
        return back()->with('success', 'Notice marked read.');
    }

    public function preview(Request $request, CommunicationSheet $sheet)
    {
        $input = $request->validate([
            'title' => 'nullable|string|max:100',
            'channel' => 'required|in:sms,notice',
            'audience' => 'required|in:academy,class,section,staff,sheet,inquiries,active_roster,pass_out,struck_off',
            'class_id' => 'nullable|integer|min:1',
            'section_id' => 'nullable|integer|min:1',
            'template_id' => 'nullable|integer|min:1',
            'attendance_date' => 'nullable|date_format:Y-m-d',
            'roster_ids' => 'exclude_unless:audience,active_roster,pass_out,struck_off|required|array|min:1|max:250',
            'roster_ids.*' => 'required|integer|min:1|distinct',
            'sheet' => 'exclude_unless:audience,sheet|required|file|extensions:csv,xlsx|max:512',
            'body' => 'nullable|string|required_without:template_id|max:2000',
        ]);
        $user = $request->user();
        $this->authorizeChannel($user, $input['channel']);
        $input['title'] = $input['title'] ?? (($input['channel'] === 'sms' ? 'SMS' : 'Staff notice')
            . ' - ' . now(config('app.report_timezone'))->format('d M Y, H:i'));
        if ($input['audience'] === 'inquiries' && isset($input['class_id'])) {
            abort_unless(DB::table('academic_classes')->where('academy_id', $user->academy_id)->where('id', $input['class_id'])->exists(), 404);
        }
        if ($input['audience'] === 'sheet') {
            abort_unless($this->audience->canTargetSpecialAudience($user, 'sheet'), 403);
            if ($input['channel'] !== 'sms') {
                throw ValidationException::withMessages(['audience' => 'Sheet imports are available for SMS only.']);
            }
            $input['student_ids'] = $sheet->studentIds($input['sheet']);
            unset($input['sheet']);
        }
        if (blank($input['body'] ?? null)) {
            $input['body'] = DB::table('communication_templates')->where('academy_id', $user->academy_id)
                ->where('id', $input['template_id'])->where('enabled', true)->firstOrFail()->body;
        }
        $input['class_id'] = in_array($input['audience'], ['class', 'inquiries'], true) ? ($input['class_id'] ?? null) : null;
        $input['section_id'] = $input['audience'] === 'section' ? ($input['section_id'] ?? null) : null;
        unset($input['template_id']);
        [$recipients] = $this->audience->preview($user, $input);
        $token = (string) Str::uuid();
        $request->session()->put('communication.preview', [
            'owner' => $user->id, 'academy' => $user->academy_id, 'token' => $token, 'date' => now()->addMinutes(15)->timestamp,
            'digest' => $this->digest($recipients), 'draft' => $input,
        ]);

        return redirect()->route('communication.preview.show', [], 303);
    }

    public function showPreview(Request $request)
    {
        $user = $request->user();
        $preview = $this->currentPreview($request, $user);
        if (! $preview) {
            return redirect()->route('communication.index')
                ->withErrors(['token' => 'Create a new preview before confirming.']);
        }

        $draft = $preview['draft'];
        $this->authorizeChannel($user, $draft['channel']);
        [$recipients, $skipped, $missing] = $this->audience->preview($user, $draft);
        if (! hash_equals($preview['digest'], $this->digest($recipients))) {
            $request->session()->forget('communication.preview');

            return redirect()->route('communication.index')
                ->withErrors(['audience' => 'Recipients or rendered content changed. Preview again before sending.']);
        }

        return response()->view('communication.preview', [
            'draft' => $draft, 'recipients' => $recipients, 'skipped' => $skipped, 'missing' => $missing,
            'token' => $preview['token'], 'gatewayReady' => $this->delivery->configured(),
            'segments' => $draft['channel'] === 'sms' ? array_sum(array_map(fn ($recipient) => \App\Services\SmsLength::measure($recipient['message'])['segments'], $recipients)) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    private function currentPreview(Request $request, User $user): ?array
    {
        $preview = $request->session()->get('communication.preview');

        return $preview && $preview['owner'] === $user->id && $preview['academy'] === $user->academy_id
            && $preview['date'] >= now()->timestamp ? $preview : null;
    }

    public function confirm(Request $request)
    {
        $input = $request->validate(['token' => 'required|uuid']);
        $user = $request->user();
        $existing = DB::table('communication_campaigns')->where('request_key', $input['token'])
            ->where('academy_id', $user->academy_id)->where('created_by', $user->id)->first();
        if ($existing) {
            return redirect()->route('communication.show', $existing->id);
        }
        $preview = $this->currentPreview($request, $user);
        if (! $preview || ! hash_equals($preview['token'], $input['token'])) {
            throw ValidationException::withMessages(['token' => 'Preview again before confirming. The previous preview is no longer current.']);
        }
        $draft = $preview['draft'];
        $this->authorizeChannel($user, $draft['channel']);
        [$recipients] = $this->audience->preview($user, $draft);
        if ($recipients === [] || ! hash_equals($preview['digest'], $this->digest($recipients))) {
            throw ValidationException::withMessages(['audience' => 'Recipients or rendered content changed. Preview again before sending.']);
        }
        if ($draft['channel'] === 'sms') {
            $this->delivery->requireGateway();
        }

        [$campaign, $ids] = DB::transaction(function () use ($user, $input, $draft, $recipients) {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->firstOrFail();
            $existing = DB::table('communication_campaigns')->where('request_key', $input['token'])
                ->where('academy_id', $user->academy_id)->where('created_by', $user->id)->first();
            if ($existing) {
                return [$existing->id, []];
            }
            $now = now();
            $campaign = DB::table('communication_campaigns')->insertGetId([
                'academy_id' => $user->academy_id, 'created_by' => $user->id, 'request_key' => $input['token'],
                'title' => $draft['title'], 'channel' => $draft['channel'], 'audience' => $draft['audience'],
                'class_id' => $draft['class_id'], 'section_id' => $draft['section_id'], 'created_at' => $now, 'updated_at' => $now,
            ]);
            $status = $draft['channel'] === 'sms' ? 'queued' : 'published';
            $rows = array_map(fn ($r) => [
                'campaign_id' => $campaign, 'reference' => (string) Str::uuid(), 'source_kind' => $r['kind'], 'source_id' => $r['id'],
                'last_four' => $r['contact'] === null ? null : substr($r['contact'], -4),
                'contact_encrypted' => $r['contact'] === null ? null : Crypt::encryptString($r['contact']),
                'body_encrypted' => Crypt::encryptString($r['message']), 'status' => $status, 'created_at' => $now, 'updated_at' => $now,
            ], $recipients);
            foreach (array_chunk($rows, 75) as $batch) {
                DB::table('communication_recipients')->insert($batch);
            }
            $ids = DB::table('communication_recipients')->where('campaign_id', $campaign)->pluck('id')->all();
            foreach (array_chunk($ids, 150) as $batch) {
                DB::table('communication_events')->insert(array_map(fn ($id) => [
                    'recipient_id' => $id, 'actor_id' => $user->id, 'status' => $status, 'created_at' => $now,
                ], $batch));
            }
            return [$campaign, $draft['channel'] === 'sms' ? $ids : []];
        }, 3);

        $request->session()->forget('communication.preview');
        foreach ($ids as $id) {
            $this->delivery->dispatch($id);
        }
        return redirect()->route('communication.show', $campaign)->with('success', $draft['channel'] === 'sms' ? 'SMS campaign queued.' : 'Staff notice published.');
    }

    public function smsReport(Request $request, string $mode)
    {
        $user = $request->user();
        $this->authorizeChannel($user, 'sms');
        abort_unless(in_array($mode, ['summary', 'details'], true), 404);
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
            'source' => 'nullable|in:student,inquiry,staff', 'q' => 'nullable|string|max:80',
        ]);
        $tz = config('app.report_timezone');
        $from = $filters['from'] ?? today($tz)->toDateString();
        $to = $filters['to'] ?? $from;
        if ($to < $from || \Carbon\CarbonImmutable::parse($from, $tz)->diffInDays(\Carbon\CarbonImmutable::parse($to, $tz)) > 30) {
            return redirect()->route('communication.sms.report', $mode)->withErrors(['to' => 'Select a range of up to 31 days in chronological order.']);
        }
        $query = DB::table('communication_recipients as r')
            ->joinSub($this->campaigns($user)->where('c.channel', 'sms')->select('c.id', 'c.title', 'c.academy_id'), 'campaign', 'r.campaign_id', '=', 'campaign.id')
            ->leftJoin('students as st', fn ($join) => $join->on('st.id', '=', 'r.source_id')->on('st.academy_id', '=', 'campaign.academy_id')
                ->where('r.source_kind', 'student')->whereNull('st.deleted_at'))
            ->leftJoin('admission_inquiries as i', fn ($join) => $join->on('i.id', '=', 'r.source_id')->on('i.academy_id', '=', 'campaign.academy_id')->where('r.source_kind', 'inquiry'))
            ->leftJoin('users as u', fn ($join) => $join->on('u.id', '=', 'r.source_id')->on('u.academy_id', '=', 'campaign.academy_id')->where('r.source_kind', 'staff'))
            ->leftJoin('academic_classes as cl', fn ($join) => $join->on('cl.id', '=', 'st.academic_class_id')->on('cl.academy_id', '=', 'campaign.academy_id'))
            ->leftJoin('sections as sec', fn ($join) => $join->on('sec.id', '=', 'st.section_id')->on('sec.academic_class_id', '=', 'cl.id'))
            ->where('r.accepted_at', '>=', $this->dayBoundary($from))->where('r.accepted_at', '<', $this->dayBoundary($to, true))
            ->when($filters['source'] ?? null, fn ($q, $source) => $q->where('r.source_kind', $source))
            ->when($filters['q'] ?? null, fn ($q, $keyword) => $q->where(fn ($search) => $search->whereLike('campaign.title', '%'.$keyword.'%')
                ->orWhereLike('st.name', '%'.$keyword.'%')->orWhereLike('i.name', '%'.$keyword.'%')->orWhereLike('u.name', '%'.$keyword.'%')
                ->orWhere('st.roll_number', $keyword)));
        $rows = null;
        $days = [];
        if ($mode === 'details') {
            $rows = $query->select('r.id', 'r.source_kind', 'r.last_four', 'r.status', 'r.accepted_at', 'r.body_encrypted',
                'campaign.title', 'st.roll_number', 'cl.name as class_name', 'sec.name as section_name')
                ->selectRaw('COALESCE(st.name, i.name, u.name) as recipient_name')
                ->orderByDesc('r.accepted_at')->orderByDesc('r.id')->paginate(25)->withQueryString();
        } else {
            foreach ($query->select('r.id', 'r.accepted_at', 'r.status')->lazyById(500, 'r.id', 'id') as $row) {
                $day = \Carbon\CarbonImmutable::parse($row->accepted_at, config('app.timezone'))->setTimezone($tz)->toDateString();
                $days[$day] ??= ['accepted' => 0, 'delivered' => 0, 'undelivered' => 0];
                $days[$day]['accepted']++;
                if (in_array($row->status, ['delivered', 'undelivered'], true)) {
                    $days[$day][$row->status]++;
                }
            }
            krsort($days);
        }

        return response()->view('communication.sms-report', compact('mode', 'from', 'to', 'rows', 'days', 'filters', 'tz'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function history(Request $request)
    {
        $input = $request->validate([
            'q' => 'nullable|string|max:100', 'channel' => 'nullable|in:sms,notice',
            'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d',
        ]);
        if (isset($input['from'], $input['to']) && $input['to'] < $input['from']) {
            return redirect()->route('communication.history')->withErrors(['to' => 'End date must be on or after the start date.']);
        }
        $query = $this->campaigns($request->user())
            ->when($input['from'] ?? null, fn ($q, $start) => $q->where('c.created_at', '>=', $this->dayBoundary($start)))
            ->when($input['to'] ?? null, fn ($q, $end) => $q->where('c.created_at', '<', $this->dayBoundary($end, true)));
        $campaigns = (clone $query)
            ->when($input['q'] ?? null, fn ($q, $keyword) => $q->whereLike('c.title', '%'.$keyword.'%'))
            ->when($input['channel'] ?? null, fn ($q, $channel) => $q->where('c.channel', $channel))
            ->select('c.*', 'u.name as creator')
            ->selectSub(DB::table('communication_recipients as r')->whereColumn('r.campaign_id', 'c.id')->selectRaw('COUNT(*)'), 'recipient_count')
            ->orderByDesc('c.id')->paginate(20)->withQueryString();
        $smsCampaigns = (clone $query)->where('c.channel', 'sms')
            ->when($input['q'] ?? null, fn ($q, $keyword) => $q->whereLike('c.title', '%'.$keyword.'%'));
        $totals = ($input['channel'] ?? null) === 'notice' ? collect() : DB::table('communication_recipients')
            ->whereIn('campaign_id', $smsCampaigns->select('c.id'))->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')->pluck('count', 'status');
        return response()->view('communication.history', compact('campaigns', 'totals'))->header('Cache-Control', 'private, no-store');
    }

    private function dayBoundary(string $day, bool $next = false): string
    {
        return \Carbon\CarbonImmutable::parse($day, config('app.report_timezone'))->addDays((int) $next)
            ->startOfDay()->setTimezone(config('app.timezone'))->toDateTimeString();
    }

    public function show(Request $request, int $campaign)
    {
        $filters = $request->validate([
            'status' => 'nullable|in:queued,sending,accepted,delivered,undelivered,rejected,skipped,unknown,published',
            'audit' => 'nullable|integer|min:1',
        ]);
        $entry = $this->campaigns($request->user())->where('c.id', $campaign)->firstOrFail(['c.*', 'u.name as creator']);
        $query = DB::table('communication_recipients')->where('campaign_id', $entry->id);
        $totals = (clone $query)->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');
        $recipients = (clone $query)->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('id')->paginate(30)->withQueryString();
        $audit = null;
        if (isset($filters['audit'])) {
            $recipient = (clone $query)->where('id', $filters['audit'])->firstOrFail();
            $audit = DB::table('communication_events as e')->leftJoin('users as u', 'u.id', '=', 'e.actor_id')
                ->where('e.recipient_id', $recipient->id)->orderBy('e.id')->get(['e.*', 'u.name as actor']);
        }
        return response()->view('communication.show', compact('entry', 'recipients', 'totals', 'audit'))->header('Cache-Control', 'private, no-store');
    }

    public function retry(Request $request, int $campaign, int $recipient)
    {
        $user = $request->user();
        $this->authorizeChannel($user, 'sms');
        $entry = $this->campaigns($user)->where('c.id', $campaign)->where('c.channel', 'sms')->firstOrFail(['c.*']);
        abort_unless($entry->created_by === $user->id || $this->audience->global($user), 403);
        $row = DB::table('communication_recipients')->where('campaign_id', $entry->id)->where('id', $recipient)->firstOrFail();
        $this->delivery->retry($row, $user);
        return back()->with('success', 'Eligible recipient queued again.');
    }

    public function saveTemplate(Request $request, ?int $template = null)
    {
        $user = $request->user();
        abort_unless($this->audience->global($user), 403);
        $query = DB::table('communication_templates')->where('academy_id', $user->academy_id)->where('id', $template);
        $unique = Rule::unique('communication_templates', 'name')->where('academy_id', $user->academy_id);
        if ($template !== null) {
            (clone $query)->firstOrFail();
            $unique->ignore($template);
        }
        $input = $request->validate([
            'name' => ['required', 'string', 'max:80', $unique],
            'body' => 'required|string|max:2000', 'enabled' => 'required|boolean',
        ]);
        $this->audience->validateTemplate($input['body']);
        if ($template === null) {
            DB::table('communication_templates')->insert([...$input, 'academy_id' => $user->academy_id,
                'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $query->update([...$input, 'updated_at' => now()]);
        }
        return back()->with('success', 'Template saved. Existing campaigns were not changed.');
    }

    private function campaigns(User $user): Builder
    {
        $query = DB::table('communication_campaigns as c')->leftJoin('users as u', fn ($j) => $j
            ->on('u.id', '=', 'c.created_by')->on('u.academy_id', '=', 'c.academy_id'))->where('c.academy_id', $user->academy_id);
        if (! $this->audience->global($user)) {
            abort_unless($user->can('send communication sms') || $user->can('publish communication notices'), 403);
            $ids = $this->audience->sections($user)->select('s.id');
            return $query->where('c.created_by', $user->id)->where('c.audience', 'section')->whereIn('c.section_id', $ids)
                ->when(! $user->can('send communication sms'), fn ($q) => $q->where('c.channel', 'notice'))
                ->when(! $user->can('publish communication notices'), fn ($q) => $q->where('c.channel', 'sms'));
        }
        return $query;
    }

    private function inbox(User $user): Builder
    {
        return DB::table('communication_recipients as r')->join('communication_campaigns as c', 'c.id', '=', 'r.campaign_id')
            ->where('c.academy_id', $user->academy_id)->where('c.channel', 'notice')->where('r.status', 'published')
            ->where('r.source_kind', 'staff')->where('r.source_id', $user->id);
    }

    private function authorizeChannel(User $user, string $channel): void
    {
        abort_unless($user->can($channel === 'sms' ? 'send communication sms' : 'publish communication notices'), 403);
    }

    private function digest(array $recipients): string
    {
        return hash_hmac('sha256', json_encode($recipients, JSON_THROW_ON_ERROR), (string) config('app.key'));
    }
}
