<x-report-page :title="$exam->published_at ? 'Published Result Sheet' : 'Result Sheet - Proofreading'" :academy="auth()->user()->academy">
    <x-slot name="controls">
        <div class="controls no-print">
            <a href="{{ route('examinations.show', $exam->id) }}">Back to Examination</a>
            <button type="button" onclick="window.print()">Print / Save PDF</button>
            @if(!$exam->published_at)
                <form method="POST" action="{{ route('examinations.publish', $exam->id) }}" onsubmit="return confirm('Publish and lock this result sheet? Reception can view published results.');">
                    @csrf
                    <button type="submit">Publish Results</button>
                </form>
            @endif
        </div>
        <div class="no-print"><x-assignment-feedback /></div>
    </x-slot>
    <x-slot name="details">
        <p>{{ $exam->name }} | {{ $exam->class_name }} | {{ $exam->section_name }} | {{ $exam->exam_date }}</p>
        @unless($exam->published_at)<p class="meta">Draft for proofreading</p>@endunless
    </x-slot>
    @if($summary->isNotEmpty())
        <section class="report-section">
            <h2>Student Summary</h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><th scope="col">Roll no.</th><th scope="col">Student</th><th scope="col" class="numeric">Marks on graded papers</th><th scope="col" class="numeric">Absent papers</th><th scope="col" class="numeric">Pending papers</th></tr></thead>
                    <tbody>
                        @foreach($summary as $result)
                            <tr>
                                <td>{{ $result['student']->roll_number }}</td>
                                <td>{{ $result['student']->name }}</td>
                                <td class="numeric">{{ $result['maximum'] ? number_format($result['marks'], 2).' / '.$result['maximum'] : '—' }}</td>
                                <td class="numeric">{{ $result['absent'] }}</td>
                                <td class="numeric">{{ $result['pending'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
    @forelse($papers as $paper)
        <section class="report-section">
            <h2>{{ $paper->subject_name }} ({{ $paper->max_marks }} marks)</h2>
            <div class="table-scroll">
                <table>
                    <thead><tr><th scope="col">Roll no.</th><th scope="col">Student</th><th scope="col" class="numeric">Marks</th><th scope="col" class="numeric">Percentage</th></tr></thead>
                    <tbody>
                        @forelse($paper->students as $student)
                            @php
                                $mark = $paper->marks->get($student->id);
                            @endphp
                            <tr>
                                <td>{{ $student->roll_number }}</td>
                                <td>{{ $student->name }}</td>
                                <td class="numeric">{{ $mark?->excluded ? 'Excluded' : ($mark?->absent ? 'Absent' : ($mark?->marks ?? 'Pending')) }}</td>
                                <td class="numeric">{{ $mark?->marks !== null ? number_format($mark->marks * 100 / $paper->max_marks, 2).'%' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No students for this paper.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <p>No subject papers have been added.</p>
    @endforelse
</x-report-page>
