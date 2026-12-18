<x-app-layout title="Communication">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="portal-heading">Communication</h1>
            @can('send sms')
                <a class="portal-action portal-action-secondary px-3 py-2 text-sm" href="{{ route('communication.whatsapp.web.index') }}">WhatsApp</a>
            @endcan
        </div>
    </x-slot>
    @include('communication.feedback')
    @php
        $sendingNotice = $notices && (!$sms || old('channel', request('channel')) === 'notice');
        $channel = $sendingNotice ? 'notice' : 'sms';
        $audiences = ['section' => 'Section-wise'];
        $otherAudiences = [];

        if ($sendingNotice) {
            if ($global) $audiences['staff'] = 'All staff';
        } elseif ($sms) {
            if ($global) {
                $audiences += ['class' => 'Class-wise', 'active_roster' => 'On-roll students', 'pass_out' => 'Pass-out students', 'struck_off' => 'Struck-off students'];
                $otherAudiences += ['staff' => 'All staff', 'academy' => 'All active students'];
            }
            if ($sheetAllowed) $otherAudiences['sheet'] = 'Excel / CSV student list';
            if ($inquiryAllowed) $otherAudiences['inquiries'] = 'Pending admission inquiries';
        }

        $requested = old('audience', request('audience'));
        $audience = is_string($requested) && isset(($audiences + $otherAudiences)[$requested]) ? $requested : 'section';
        $enabledTemplates = $templates->where('enabled', true);
    @endphp

    @if($sms || $notices)
        <section class="portal-panel mb-4 p-4 sm:p-6" id="compose">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold">{{ $sendingNotice ? 'Send a staff notice' : 'Send SMS' }}</h2>
                    @if(!$sendingNotice && !$gatewayReady)<p class="mt-1 text-sm">Preview is available. SMS sending is not set up yet.</p>@endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($sms && $sendingNotice)
                        <a class="portal-action portal-action-secondary px-3 py-2 text-sm" href="{{ route('communication.index') }}">Back to SMS</a>
                    @elseif($sms)
                        <a class="portal-action portal-action-secondary px-3 py-2 text-sm" href="{{ route('communication.sms.report', 'summary') }}">SMS reports</a>
                    @endif
                    <a class="portal-action portal-action-secondary px-3 py-2 text-sm" href="{{ route('communication.history') }}">Campaign history</a>
                </div>
            </div>
            <form method="POST" action="{{ route('communication.preview') }}" enctype="multipart/form-data" class="max-w-4xl space-y-5"
                  x-data="smsComposer(@js($audience), @js($channel), @js((array) old('roster_ids', [])))"
                  data-roster-url="{{ route('communication.sms.roster') }}">
                @csrf
                <input type="hidden" name="channel" value="{{ $channel }}">
                <fieldset class="min-w-0">
                    <legend class="mb-2 font-semibold">1. Choose recipients</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label>Send to
                            <select name="audience" class="mt-1 block w-full" x-model="audience" @change="switchAudience">
                                @foreach($audiences as $value => $label)
                                    <option value="{{ $value }}" @selected($audience === $value)>{{ $label }}</option>
                                @endforeach
                                @if($otherAudiences)
                                    <optgroup label="Other recipients">
                                        @foreach($otherAudiences as $value => $label)
                                            <option value="{{ $value }}" @selected($audience === $value)>{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </label>
                        @if(!$sendingNotice && $global)
                            <label x-show="audience === 'class' || audience === 'inquiries'" x-cloak>Class
                                <select name="class_id" class="mt-1 block w-full" :required="audience === 'class'">
                                    <option value="" x-text="audience === 'inquiries' ? 'All classes' : 'Select class'">Select class</option>
                                    @foreach($classes as $class)<option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->name }}</option>@endforeach
                                </select>
                            </label>
                        @endif
                        <label x-show="audience === 'section'" x-cloak>Section
                            <select name="section_id" class="mt-1 block w-full" :required="audience === 'section'">
                                <option value="">Select section</option>
                                @foreach($sections as $section)<option value="{{ $section->id }}" @selected((string) old('section_id') === (string) $section->id)>{{ $section->class_name }} / {{ $section->name }}</option>@endforeach
                            </select>
                        </label>
                    </div>
                    @if(!$sendingNotice && $global)
                        <div class="mt-3" x-show="isRoster" x-cloak>@include('communication.roster-picker')</div>
                    @endif
                    @if(!$sendingNotice && $sheetAllowed)
                        <div class="mt-3" x-show="audience === 'sheet'" x-cloak>
                            <label>Excel or CSV file
                                <input type="file" name="sheet" accept=".xlsx,.csv" class="mt-1 block w-full" :required="audience === 'sheet'">
                            </label>
                            <p class="mt-2 text-sm">Add ERP Student IDs in the first column, headed <code>student_id</code>.</p>
                            <a class="text-sm underline" href="{{ route('communication.sheet.sample') }}">Download sample file</a>
                        </div>
                    @endif
                </fieldset>
                <fieldset class="min-w-0">
                    <legend class="mb-2 font-semibold">2. Write your message</legend>
                    @if($enabledTemplates->isNotEmpty())
                        <label class="mb-3 block max-w-sm">Use a saved template (optional)
                            <select class="mt-1 block w-full" name="template_id" @change="useTemplate($event.target.selectedOptions[0])">
                                <option value="">Choose template</option>
                                @foreach($enabledTemplates as $template)<option value="{{ $template->id }}" data-body="{{ $template->body }}" @selected((string) old('template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach
                            </select>
                        </label>
                    @endif
                    <label>Message
                        <textarea name="body" x-ref="message" @input="message = $event.target.value" :dir="urdu ? 'rtl' : 'auto'" dir="auto" class="mt-1 block w-full" rows="4" maxlength="2000" placeholder="Type your message here">{{ old('template_form_key') ? '' : old('body') }}</textarea>
                    </label>
                    @if(!$sendingNotice)
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <label><input type="checkbox" x-model="urdu"> Urdu typing</label>
                            <span x-show="message" x-cloak x-text="lengthLabel"></span>
                        </div>
                        @if(auth()->user()->canManageAcademyAttendance())
                            <label class="mt-3 block max-w-xs" x-show="needsAttendanceDate" x-cloak>Attendance date
                                <input type="date" name="attendance_date" class="mt-1 block w-full" value="{{ old('attendance_date') }}" :required="needsAttendanceDate">
                            </label>
                        @endif
                    @endif
                    <details class="mt-3 text-sm" @if($errors->has('title')) open @endif>
                        <summary class="cursor-pointer underline">More message options</summary>
                        <label class="mt-2 block max-w-sm">Title for your records (optional)
                            <input name="title" class="mt-1 block w-full" value="{{ old('title') }}" maxlength="100">
                        </label>
                        <p class="mt-2">Personalize with: @foreach($variables as $variable)<code class="mr-2">{{ '{'.'{'.$variable.'}'.'}' }}</code>@endforeach</p>
                    </details>
                </fieldset>
                <button type="submit" class="portal-action portal-action-primary px-4 py-2">Review {{ $sendingNotice ? 'notice' : 'SMS' }}</button>
            </form>
        </section>
    @endif
    <details class="portal-panel mb-4 p-4">
        <summary class="mb-2 cursor-pointer font-semibold">Other communication tools</summary>
        @if($sms && $notices && !$sendingNotice)
            <a class="mb-2 inline-block underline" href="{{ route('communication.index', ['channel' => 'notice']) }}">Send a staff notice</a>
        @endif
    <nav class="portal-tools mb-4 flex flex-wrap" aria-label="Communication tools">
        @if(app()->environment('local', 'testing') && auth()->user()->can('send sms'))
            <a class="underline" href="{{ route('communication.whatsapp.sandbox') }}">WhatsApp sandbox</a>
        @endif
        @if($sms)
            <a class="underline" href="{{ route('communication.sms.report', 'details') }}">Sent SMS details</a>
        @endif
        @if($global && $sms)<a class="underline" href="{{ route('communication.sms.balance') }}">SMS balance</a>@endif
        @if(auth()->user()->hasAnyRole(['Principal', 'Vice Principal']) || (auth()->user()->hasRole('Teacher') && \App\Support\TeachingAssignments::for(auth()->user())->exists()))
            <a class="underline" href="{{ route('announcements.index') }}">Existing class announcements</a>
        @endif
        @if(auth()->user()->canManageAcademyAttendance())
            <a class="underline" href="{{ route('attendance.proofread') }}">Attendance and absence SMS</a>
        @endif
        @if(\App\Support\ExaminationAccess::canManage(auth()->user()))
            <a class="underline" href="{{ route('examinations.sms') }}">Result SMS</a>
        @endif
        @if(\Illuminate\Support\Facades\Route::has('fees.reminders.history') && auth()->user()->can('view fee') && auth()->user()->can('send sms'))
            <a class="underline" href="{{ route('fees.reminders.history') }}">Fee SMS history</a>
            <a class="underline" href="{{ route('fees.index', ['overdue' => 1]) }}#cashier">WhatsApp fee drafts</a>
        @endif
    </nav>
    </details>
    <details class="portal-panel mb-4 p-4" id="inbox" @if(!$sms || $sendingNotice) open @endif>
        <summary class="mb-2 cursor-pointer font-semibold">Staff notice inbox</summary>
        <div class="space-y-3">
            @forelse($inbox as $notice)
                <article class="portal-inset break-words p-3">
                    <h3 class="font-semibold">{{ $notice->title }} @if(!$notice->read_at)<small>Unread</small>@endif</h3>
                    <p class="text-sm">{{ $notice->created_at }}</p>
                    <p class="mt-2 whitespace-pre-wrap">{{ \Illuminate\Support\Facades\Crypt::decryptString($notice->body_encrypted) }}</p>
                    @if(!$notice->read_at)
                        <form method="POST" class="mt-2" action="{{ route('communication.read', $notice->id) }}">
                            @csrf
                            <button class="underline" type="submit">Mark as read</button>
                        </form>
                    @endif
                </article>
            @empty
                <p>No notices for your account yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $inbox->links() }}</div>
    </details>
    @if($global)
        <details class="portal-panel p-4" @if(old('template_form_key')) open @endif>
            <summary class="cursor-pointer font-semibold">SMS templates</summary>
            <p class="mt-3 text-sm">Variables: @foreach($variables as $variable)<code class="mr-2">{{ '{'.'{'.$variable.'}'.'}' }}</code>@endforeach</p>
            <div class="mt-3 space-y-4">
                @include('communication.template-form', ['template' => null])
                @foreach($templates as $template)
                    @include('communication.template-form', ['template' => $template])
                @endforeach
            </div>
        </details>
    @endif
</x-app-layout>
