<x-app-layout title="Add Award List">
    <x-slot name="header"><h1 class="portal-heading">Add Award List</h1></x-slot>
    <x-assignment-feedback />
    @php
        $period = $exam ? \Carbon\CarbonImmutable::parse($exam->exam_date) : null;
        $selected = $preview ?? ($paper ? [
            'section_id' => $exam->section_id, 'subject_id' => $paper->subject_id, 'name' => $exam->name,
            'max_marks' => $paper->max_marks, 'month' => $period->month, 'year' => $period->year,
        ] : []);
    @endphp
    <section class="portal-panel space-y-5 p-6">
        <form method="GET" action="{{ route('examinations.awards.create') }}" class="exam-filters award-list-filters"
            x-data="{ section: @js((string) old('section_id', $selected['section_id'] ?? '')), classes: @js($sections->pluck('class_id', 'id')), subjects: @js($subjectOptions), subject: @js((string) old('subject_id', $selected['subject_id'] ?? '')) }">
            <input type="hidden" name="preview" value="1">
            <input type="hidden" name="pdf" value="1">
            <label class="block text-sm">Section
                <select name="section_id" x-model="section" @change="subject = ''" class="mt-1 block w-full" required>
                    <option value="">Select section</option>
                    @foreach($sections as $section)
                        <option value="{{ $section->id }}">{{ $section->class_name }} / {{ $section->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm">Subject
                <select name="subject_id" x-model="subject" class="mt-1 block w-full" required>
                    <option value="">Select subject</option>
                    <template x-for="option in subjects[classes[section]] || []" :key="option.id">
                        <option :value="option.id" x-text="option.name"></option>
                    </template>
                </select>
            </label>
            <label class="block text-sm award-test-field">Test name
                <input name="name" class="mt-1 block w-full" list="award-test-names" maxlength="150"
                    value="{{ old('name', $selected['name'] ?? '') }}" placeholder="Select or type a test" required>
                <datalist id="award-test-names">
                    @for($test = 1; $test <= 15; $test++)<option value="T{{ $test }}">@endfor
                    <option value="Sendup"><option value="Midterm"><option value="Final">
                </datalist>
            </label>
            <x-exam-period :month="$selected['month'] ?? null" :year="$selected['year'] ?? null" />
            <label class="block text-sm">Total marks
                <input name="max_marks" type="number" min="1" max="9999" value="{{ old('max_marks', $selected['max_marks'] ?? '') }}" class="mt-1 block w-full">
            </label>
            <div class="portal-toolbar-actions award-list-actions">
                <button class="portal-action portal-action-primary px-4 py-2">Load students</button>
                <button class="portal-action px-4 py-2" name="blank" value="1" formtarget="_blank">Preview Blank Sheet</button>
            </div>
        </form>
    </section>
    @if($paper)
        <section class="portal-panel mt-5 space-y-5 p-6" aria-labelledby="award-roster-title">
            <div class="portal-toolbar">
                <div>
                    <h2 id="award-roster-title" class="text-xl font-semibold">{{ $paper->subject_name }} <span class="award-test-name">{{ $exam->name }}</span></h2>
                    <p>{{ $exam->class_name }} / {{ $exam->section_name }} · {{ $period->format('F Y') }} · {{ $paper->max_marks }} total marks</p>
                </div>
                @unless($preview)
                    <a href="{{ route('examinations.print', ['exam' => $exam->id, $exam->published_at ? 'pdf' : 'review' => 1]) }}" class="portal-action px-4 py-2">Open Proofread Sheet</a>
                @endunless
            </div>
            @if($exam->published_at)
                <p class="text-sm">This test has been processed. Open the Proofread Sheet for saved marks or preview the blank sheet to print another copy.</p>
            @else
                <p class="text-sm">Enter -1 for an absent student. Check Exclude to leave a student out of this award list.</p>
                <form method="POST" action="{{ $preview ? route('examinations.awards.store') : route('examinations.marks.update', [$exam->id, $paper->id]) }}"
                    x-data="awardMarks" @formdata="pack($event)">
                    @csrf
                    @if($preview)
                        @foreach($preview as $field => $value)
                            <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                        @endforeach
                    @else
                        @method('PUT')
                    @endif
                    <input type="hidden" name="award_form" value="1">
                    <div class="overflow-x-auto">
                        <table class="exam-table">
                            <thead><tr><th>Exclude</th><th>Picture</th><th>Std. ID</th><th>Name</th><th>Father name</th><th>Obtained marks</th></tr></thead>
                            <tbody>
                                @forelse($paper->students as $student)
                                    @php($mark = $paper->marks->get($student->id))
                                    <tr>
                                        <td><input type="checkbox" name="excluded[{{ $student->id }}]" value="1" aria-label="Exclude {{ $student->name }}"
                                            @checked(old('award_form') ? old('excluded.'.$student->id) : $mark?->excluded)></td>
                                        <td>@if($student->photo)<img class="h-9 w-9 rounded object-cover" src="{{ route('photos.students', $student->id) }}" alt="" loading="lazy">@endif</td>
                                        <td>{{ $student->roll_number }}</td><td>{{ $student->name }}</td><td>{{ $student->father_name }}</td>
                                        <td><input name="marks[{{ $student->id }}]" type="number" min="-1" max="{{ $paper->max_marks }}" step=".01" class="w-24"
                                            aria-label="Marks for {{ $student->name }}" value="{{ old('marks.'.$student->id, $mark?->absent ? -1 : $mark?->marks) }}"></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6">No active students in this section take this subject.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($paper->students->isNotEmpty())
                        <button class="portal-action portal-action-primary mt-4 px-4 py-2 print:hidden">{{ $preview ? 'Save Award List' : 'Save marks' }}</button>
                    @endif
                </form>
            @endif
        </section>
    @endif
</x-app-layout>
