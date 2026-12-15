<x-app-layout :title="$exam->name">
    <x-slot name="header">
        <div class="portal-toolbar">
            <div>
                <h1 class="portal-heading">{{ $exam->name }}</h1>
                <p class="mt-2 text-sm text-gray-400">{{ $exam->class_name }} · {{ $exam->section_name }} · {{ $exam->exam_date }} · {{ $exam->published_at ? 'Published' : 'Draft' }}</p>
            </div>
            <a class="portal-action portal-action-secondary px-4 py-2 text-sm" href="{{ route('examinations.index') }}">Back to Examinations</a>
        </div>
    </x-slot>
    <x-assignment-feedback />
    <div class="mb-5 flex flex-wrap gap-3">
        <a href="{{ route('examinations.print', ['exam' => $exam->id, $canEdit ? 'review' : 'pdf' => 1]) }}" class="portal-action portal-action-primary px-4 py-2 text-sm">
            {{ $canEdit ? 'Proofread Result Sheet' : 'Preview Result Sheet' }}
        </a>
    </div>

    @if($canEdit)
        @php
            $availableSubjects = $subjects->whereNotIn('id', $papers->pluck('subject_id'));
        @endphp
        @if($availableSubjects->isNotEmpty())
            <form method="POST" action="{{ route('examinations.papers.store', $exam->id) }}" class="portal-panel mb-5 flex flex-wrap items-end gap-3 p-6">
                @csrf
                <label class="min-w-0 flex-1 text-sm">Subject
                    <select name="subject_id" class="mt-1 block w-full" required>
                        @foreach($availableSubjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm">Maximum marks
                    <input type="number" name="max_marks" min="1" max="9999" class="mt-1 block w-32" required>
                </label>
                <button type="submit" class="portal-action portal-action-secondary px-4 py-2 text-sm">Add Subject Paper</button>
            </form>
        @elseif($papers->isEmpty())
            <p class="portal-panel mb-5 p-6 text-sm text-gray-400">Add subjects to this class's subject groups before creating papers.</p>
        @endif
    @endif

    <div class="space-y-5">
        @foreach($papers as $paper)
            <section class="portal-panel p-6" aria-labelledby="paper-{{ $paper->id }}">
                <h2 id="paper-{{ $paper->id }}" class="mb-3 text-lg font-semibold">{{ $paper->subject_name }} <span class="text-sm font-normal text-gray-400">/ {{ $paper->max_marks }} marks</span></h2>
                @if($paper->students->isEmpty())
                    <p class="text-sm text-gray-400">No active students take this subject in this section.</p>
                @else
                    @if($canEdit)
                        <form action="{{ route('examinations.marks.update', [$exam->id, $paper->id]) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="paper_id" value="{{ $paper->id }}">
                            <p class="mb-3 text-sm text-gray-400">Enter a mark or A for absent. Leave blank for pending.</p>
                    @endif
                    <div class="portal-table-scroll" tabindex="0" role="region" aria-label="{{ $paper->subject_name }} marks">
                        <table class="min-w-[20rem] text-left text-sm">
                            <thead><tr><th scope="col" class="p-3">Std. ID</th><th scope="col" class="p-3">Student</th><th scope="col" class="p-3">Marks</th></tr></thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($paper->students as $student)
                                    @php
                                        $mark = $paper->marks->get($student->id);
                                        $value = $mark?->absent ? 'A' : $mark?->marks;
                                    @endphp
                                    <tr>
                                        <td class="p-3">{{ $student->roll_number }}</td>
                                        <th scope="row" class="break-words p-3 font-medium">{{ $student->name }}</th>
                                        <td class="p-3">
                                            @if($canEdit)
                                                <input name="marks[{{ $student->id }}]" value="{{ old('paper_id') == $paper->id ? old('marks.'.$student->id) : $value }}"
                                                       aria-label="Marks for {{ $student->name }}" maxlength="7" class="w-24">
                                            @else
                                                {{ $mark?->absent ? 'Absent' : $mark?->marks }}
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($canEdit)
                            <button type="submit" class="portal-action portal-action-secondary mt-4 px-4 py-2 text-sm">Save Marks</button>
                        </form>
                    @endif
                @endif
            </section>
        @endforeach
    </div>
</x-app-layout>
