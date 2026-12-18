<x-app-layout title="WhatsApp">
    <x-slot name="header"><h1 class="portal-heading">Send WhatsApp</h1></x-slot>

    <div class="max-w-2xl space-y-4">
        <nav class="flex flex-wrap gap-4" aria-label="WhatsApp navigation">
            <a class="underline" href="{{ route('communication.index') }}">Back to Communication</a>
            @if(auth()->user()->hasAnyRole(['Principal', 'Vice Principal']) || auth()->user()->can('manage settings'))
                <a class="underline" href="{{ route('settings.academy') }}#whatsapp">Academy WhatsApp settings</a>
            @endif
        </nav>
        @if(session('whatsapp_notice'))
            <p class="portal-panel p-4" role="status">{{ session('whatsapp_notice') }}</p>
        @endif
        @if(! $configured)
            <p class="portal-panel p-4">Ask an academy administrator to set up WhatsApp in Academy Settings.</p>
        @else
            <div class="space-y-4" x-data="whatsappWeb" data-status-url="{{ route('communication.whatsapp.web.status', [], false) }}">
                <section class="portal-panel p-5">
                    <p role="status" x-text="statusText">Checking WhatsApp connection…</p>
                </section>

                @if($student)
                    <section class="portal-panel space-y-4 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold">{{ $student->name }}</h2>
                                <p class="text-sm">Student ID {{ $student->roll_number }} · {{ $student->class_name }} {{ $student->section_name }}</p>
                            </div>
                            <a class="underline" href="{{ route('communication.whatsapp.web.index', array_filter(['q' => $search])) }}">Change student</a>
                        </div>
                        @error('student_id')<p class="text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                        @if($phoneEnding)
                            <p class="text-sm">Saved mobile number ending in <strong>{{ $phoneEnding }}</strong></p>
                            <form class="space-y-4" method="POST" action="{{ route('communication.whatsapp.web.send') }}"
                                x-cloak x-show="state === 'ready'" @submit="submit($event)">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                <input type="hidden" name="recipient" value="{{ $recipient }}">
                                <input type="hidden" name="link" :value="link">
                                <input type="hidden" name="request_id" value="{{ $requestId }}">
                                <div>
                                    <label class="block font-medium" for="whatsapp-message">Message</label>
                                    <textarea class="mt-1 w-full rounded-md" id="whatsapp-message" name="message" rows="5" maxlength="4096" required></textarea>
                                    @error('message')<p class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                                </div>
                                @error('link')<p role="alert">Wait for the academy’s WhatsApp to connect, then submit again.</p>@enderror
                                @error('recipient')<p role="alert">Reopen this student’s message form before sending.</p>@enderror
                                <button class="portal-action portal-action-primary px-4 py-2" :disabled="state !== 'ready' || !link || submitting" type="submit">Send message</button>
                            </form>
                        @else
                            <p role="status">This student has no valid saved mobile number. Update their student record before sending.</p>
                        @endif
                    </section>
                @else
                    <section class="portal-panel space-y-4 p-5">
                        <h2 class="text-lg font-semibold">Choose a student</h2>
                        @error('student_id')<p class="text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                        <form class="space-y-2" method="GET" action="{{ route('communication.whatsapp.web.index') }}">
                            <label class="block font-medium" for="whatsapp-student-search">Search active students by name or student ID</label>
                            <div class="flex flex-wrap items-center gap-2">
                                <input class="min-w-0 flex-1 rounded-md" id="whatsapp-student-search" name="q" type="search" value="{{ $search }}" maxlength="80">
                                <button class="portal-action portal-action-secondary px-4 py-2" type="submit">Search</button>
                            </div>
                        </form>
                        <ul class="divide-y divide-slate-200 dark:divide-slate-700">
                            @forelse($students as $candidate)
                                <li>
                                    <a class="block py-3 underline" href="{{ route('communication.whatsapp.web.index', ['student' => $candidate->id, 'q' => $search]) }}">
                                        {{ $candidate->name }} <span class="text-sm">· {{ $candidate->roll_number }} · {{ $candidate->class_name }} {{ $candidate->section_name }}</span>
                                    </a>
                                </li>
                            @empty
                                <li class="py-3">No active students match your search.</li>
                            @endforelse
                        </ul>
                        {{ $students->links() }}
                    </section>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
