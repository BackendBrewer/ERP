<x-app-layout title="Add Award List">
    <x-slot name="header"><h1 class="portal-heading">{{ $paper ? 'Award List' : 'Add Award List' }}</h1></x-slot>
    <x-assignment-feedback />
    <section class="portal-panel space-y-5 p-6">
        @if(!$paper)
            <form method="GET" action="{{ route('examinations.awards.create') }}" class="exam-filters"
                x-data="{ section: @js(old('section_id', '')), classes: @js($sections->pluck('class_id', 'id')), subjects: @js($subjectOptions), subject: @js(old('subject_id', '')) }">
                <input type="hidden" name="preview" value="1">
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
                <label class="block text-sm">Test name
                    <input name="name" class="mt-1 block w-full" list="award-test-names" maxlength="150" value="{{ old('name') }}" placeholder="T1" required>
                    <datalist id="award-test-names">
                        @for($test = 1; $test <= 15; $test++)<option value="T{{ $test }}">@endfor
                        <option value="Sendup"><option value="Midterm"><option value="Final">
                    </datalist>
                </label>
                <label class="block text-sm">Test type
                    <input name="test_type" class="mt-1 block w-full" maxlength="60" value="{{ old('test_type', 'Monthly') }}" required>
                </label>
                <x-exam-period />
                <label class="block text-sm">Total marks
                    <input name="max_marks" type="number" min="1" max="9999" value="{{ old('max_marks') }}" class="mt-1 block w-full" required>
                </label>
                <button class="portal-action portal-action-primary px-4 py-2">Show roster</button>
            </form>
        @else
            <div class="portal-toolbar">
                <div>
                    <h2 class="text-xl font-semibold">{{ $exam->name }} / {{ $paper->subject_name }}</h2>
                    <p>{{ $exam->class_name }} / {{ $exam->section_name }} · {{ $exam->test_type }} · {{ \Carbon\CarbonImmutable::parse($exam->exam_date)->format('F Y') }} · {{ $paper->max_marks }} total marks</p>
                </div>
                <button type="button" onclick="window.print()" class="portal-action px-4 py-2 print:hidden">Print</button>
            </div>
            @unless($exam->published_at)<p class="text-sm">Enter -1 for an absent student. Check Exclude to leave a student out of this award list.</p>@endunless
            <form method="POST" action="{{ $preview ? route('examinations.awards.store') : route('examinations.marks.update', [$exam->id, $paper->id]) }}">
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
                        <thead><tr><th>Exclude</th><th>Picture</th><th>Student ID</th><th>Roll no.</th><th>Name</th><th>Father name</th><th>Obtained marks</th></tr></thead>
                        <tbody>
                            @forelse($paper->students as $student)
                                @php($mark = $paper->marks->get($student->id))
                                <tr>
                                    <td><input type="checkbox" name="excluded[{{ $student->id }}]" value="1" aria-label="Exclude {{ $student->name }}"
                                        @checked(old('award_form') ? old('excluded.'.$student->id) : $mark?->excluded) @disabled($exam->published_at)></td>
                                    <td>@if($student->photo)<img class="h-9 w-9 rounded object-cover" src="{{ asset('storage/'.$student->photo) }}" alt="">@endif</td>
                                    <td>{{ $student->id }}</td><td>{{ $student->roll_number }}</td><td>{{ $student->name }}</td><td>{{ $student->father_name }}</td>
                                    <td><input name="marks[{{ $student->id }}]" type="number" min="-1" max="{{ $paper->max_marks }}" step=".01" class="w-24"
                                        aria-label="Marks for {{ $student->name }}" value="{{ old('marks.'.$student->id, $mark?->absent ? -1 : $mark?->marks) }}" @readonly($exam->published_at)></td>
                                </tr>
                            @empty
                                <tr><td colspan="7">No active students in this section take this subject.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if(!$exam->published_at && $paper->students->isNotEmpty())
                    <button class="portal-action portal-action-primary mt-4 px-4 py-2 print:hidden">Save marks</button>
                @endif
            </form>
        @endif
    </section>
</x-app-layout>
