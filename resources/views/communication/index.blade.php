<x-app-layout title="Communication">
    <x-slot name="header"><h1 class="portal-heading">Communication</h1></x-slot>
    @include('communication.feedback')
    <nav class="portal-tools mb-4 flex flex-wrap" aria-label="Communication tools">
        @if($sms || $notices)<a class="underline" href="#compose">Compose</a>@endif
        <a class="underline" href="#inbox">Staff notice inbox</a>
        @if(app()->environment('local', 'testing') && auth()->user()->can('send sms'))
            <a class="underline" href="{{ route('communication.whatsapp.sandbox') }}">WhatsApp sandbox</a>
        @endif
        @if($global || $sms || $notices)<a class="underline" href="{{ route('communication.history') }}">Campaign history</a>@endif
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
    @if($sms || $notices)
        <section class="portal-panel mb-4 p-5" id="compose">
            <h2 class="mb-3 text-lg font-semibold">Compose a message</h2>
            @if($sms && !$gatewayReady)
                <p class="mb-3">SMS previews are enabled, but sending requires a configured gateway.</p>
            @endif
            <form method="POST" action="{{ route('communication.preview') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <label class="sm:col-span-2">Internal title <input name="title" class="mt-1 block w-full" value="{{ old('title') }}" maxlength="100" required></label>
                <label>Channel <select class="mt-1 block w-full" name="channel">
                    @if($notices)<option value="notice" @selected(old('channel') === 'notice')>In-app staff notice</option>@endif
                    @if($sms)<option value="sms" @selected(old('channel') === 'sms')>SMS</option>@endif
                </select></label>
                <label>Audience <select class="mt-1 block w-full" name="audience">
                    <option value="section" @selected(old('audience') === 'section')>One section</option>
                    @if($global)
                        <option value="staff" @selected(old('audience') === 'staff')>All staff</option>
                        <option value="class" @selected(old('audience') === 'class')>One class (SMS only)</option>
                        <option value="academy" @selected(old('audience') === 'academy')>All active student contacts (SMS only)</option>
                    @endif
                </select></label>
                @if($global)
                    <label>Class (if targeting a class) <select class="mt-1 block w-full" name="class_id">
                        <option value="">Select class</option>
                        @foreach($classes as $class)<option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->name }}</option>@endforeach
                    </select></label>
                @endif
                <label>Section (if targeting a section) <select class="mt-1 block w-full" name="section_id">
                    <option value="">Select section</option>
                    @foreach($sections as $section)<option value="{{ $section->id }}" @selected((string) old('section_id') === (string) $section->id)>{{ $section->class_name }} / {{ $section->name }}</option>@endforeach
                </select></label>
                <label class="sm:col-span-2">Saved template (optional) <select class="mt-1 block w-full" name="template_id">
                    <option value="">No template</option>
                    @foreach($templates->where('enabled', true) as $template)<option value="{{ $template->id }}" @selected((string) old('template_id') === (string) $template->id)>{{ $template->name }}</option>@endforeach
                </select></label>
                <label class="sm:col-span-2">Message <textarea name="body" class="mt-1 block w-full" rows="4" maxlength="2000" placeholder="Leave blank to use the selected template">{{ old('body') }}</textarea></label>
                <p class="text-sm sm:col-span-2">Variables: @foreach($variables as $variable)<code class="mr-2">{{ '{'.'{'.$variable.'}'.'}' }}</code>@endforeach
                    For staff notices and staff SMS, only name and academy are filled. SMS goes to the contact saved on each active student record; in-app notices go to staff accounts.</p>
                <button type="submit" class="portal-action portal-action-primary justify-self-start px-4 py-2">Preview recipients and messages</button>
            </form>
        </section>
    @endif
    <section class="portal-panel mb-4 p-5" id="inbox">
        <h2 class="mb-3 text-lg font-semibold">Staff notice inbox</h2>
        <div class="space-y-3">
            @forelse($inbox as $notice)
                <article class="portal-inset break-words p-3">
                    <h3 class="font-semibold">{{ $notice->title }} @if(!$notice->read_at)<small>· Unread</small>@endif</h3>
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
    </section>
    @if($global)
        <details class="portal-panel p-5" @if($errors->has('name')) open @endif>
            <summary class="cursor-pointer text-lg font-semibold">Manage message templates</summary>
            <div class="mt-3 space-y-4">
                @include('communication.template-form', ['template' => null])
                @foreach($templates as $template)
                    @include('communication.template-form', ['template' => $template])
                @endforeach
            </div>
        </details>
    @endif
</x-app-layout>
