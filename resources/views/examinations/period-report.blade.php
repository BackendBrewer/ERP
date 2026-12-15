@php($title = ['cards' => 'Print Result Card', 'sheet' => 'Result Sheet Class Wise', 'sms' => 'Send Result SMS'][$mode])
<x-app-layout :title="$title">
    <x-slot name="header"><h1 class="portal-heading">{{ $title }}</h1></x-slot>
    <x-assignment-feedback />
    <section class="portal-panel space-y-5 p-6">
        <form action="{{ route('examinations.'.$mode) }}" method="GET">
            @if($mode === 'sheet')<input type="hidden" name="pdf" value="1">@endif
            <div class="exam-filters">
                <x-exam-section :sections="$sections" />
                <x-exam-period />
                @if($mode !== 'sheet')
                    <label class="block text-sm">Test names
                        <input name="tests" value="{{ request('tests') }}" class="mt-1 block w-full" placeholder="All tests or T1,T2">
                    </label>
                @endif
                @if($mode === 'sms')
                    <label class="block text-sm">Subject
                        <input name="subject" value="{{ request('subject') }}" class="mt-1 block w-full" placeholder="All subjects">
                    </label>
                    <label class="block text-sm">Std. ID
                        <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" name="std_id" value="{{ request('std_id') }}" class="mt-1 block w-full">
                    </label>
                @endif
                @if($mode === 'sheet' && $section)
                    <label class="block text-sm">Group
                        <select name="group_id" class="mt-1 block w-full">
                            <option value="">All groups</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button class="portal-action portal-action-primary px-4 py-2">Show</button>
                @if($mode === 'sheet')<button class="portal-action px-4 py-2" name="print" value="1" formtarget="_blank">Preview Report</button>@endif
            </div>
            @if($mode === 'sheet' && $testOptions->isNotEmpty())
                <fieldset class="mt-4">
                    <legend class="mb-2 text-sm">Tests (all if none selected)</legend>
                    <div class="flex flex-wrap gap-4">
                        @foreach($testOptions as $test)
                            <label><input type="checkbox" name="test_choices[]" value="{{ $test }}" @checked(in_array($test, $filters['tests']))> {{ $test }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </form>
        @if($mode === 'sms' && (empty($configuration['url']) || empty($configuration['token'])))
            <p>SMS sending requires a configured result SMS gateway.</p>
        @endif
        @if($section)
            <form method="POST" action="{{ $mode === 'cards' ? route('examinations.cards.print', ['pdf' => 1]) : route('examinations.sms.send') }}"
                x-data="{ all: false }"
                @submit="$refs.selection.value = $event.submitter?.name === 'print_all' ? '' : Array.from($el.querySelectorAll('.exam-student-select:checked'), box => box.value).join(',')">
                @csrf
                <input type="hidden" name="selection" x-ref="selection">
                @foreach(['section_id', 'month', 'year', 'subject', 'std_id', 'tests'] as $field)
                    @if(request()->filled($field))
                        <input type="hidden" name="{{ $field }}" value="{{ request($field) }}">
                    @endif
                @endforeach
                <div class="overflow-x-auto">
                    <table class="exam-table">
                        <thead><tr>
                            @if($mode !== 'sheet')<th><label><input type="checkbox" x-model="all" @change="$el.form.querySelectorAll('.exam-student-select').forEach(box => box.checked = all)"> Select all</label></th>@endif
                            <th>Std. ID</th><th>Name</th><th>Father name</th>
                            @if($mode !== 'sheet')<th>Mobile</th>@endif
                            <th>Marks</th><th>Percentage</th><th>Absent</th><th>Position</th>
                        </tr></thead>
                        <tbody>
                            @forelse($results as $result)
                                @php($student = $result['student'])
                                <tr>
                                    @if($mode !== 'sheet')<td><input class="exam-student-select" type="checkbox" value="{{ $student->id }}" aria-label="Select {{ $student->name }}" @change="all = [...$el.form.querySelectorAll('.exam-student-select')].every(box => box.checked)"></td>@endif
                                    <td>{{ $student->roll_number }}</td><td>{{ $student->name }}</td><td>{{ $student->father_name }}</td>
                                    @if($mode !== 'sheet')<td>{{ $student->mobile }}</td>@endif
                                    <td>{{ $result['marks'] }} / {{ $result['maximum'] }}</td><td>{{ number_format($result['percentage'], 2) }}%</td>
                                    <td>{{ $result['absent'] }}</td><td>{{ $result['position'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $mode === 'sheet' ? 7 : 9 }}">No processed results match these filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($results->isNotEmpty() && $mode === 'cards')
                    <button class="portal-action portal-action-primary mt-4 px-4 py-2" formtarget="_blank">Preview selected cards</button>
                    <button class="portal-action mt-4 px-4 py-2" name="print_all" value="1" formtarget="_blank">Preview all {{ $results->count() }} cards</button>
                    @if(\App\Support\ExaminationAccess::canManage(auth()->user()) && !empty($configuration['url']) && !empty($configuration['token']))
                        <button class="portal-action mt-4 px-4 py-2" formaction="{{ route('examinations.sms.send') }}" name="link_only" value="1">Send Link</button>
                    @endif
                @elseif($results->isNotEmpty() && $mode === 'sms')
                    <div class="mt-4 flex flex-wrap items-center gap-4">
                        <button class="portal-action portal-action-primary px-4 py-2" @disabled(empty($configuration['url']) || empty($configuration['token']))>Send SMS</button>
                        <label><input type="checkbox" name="include_link" value="1"> Include result card link</label>
                    </div>
                @endif
            </form>
        @endif
    </section>
</x-app-layout>
