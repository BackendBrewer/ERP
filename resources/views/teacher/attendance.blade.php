<x-app-layout title="Mark Attendance">
    <x-slot name="header">
        <h1 class="portal-heading">Mark Attendance</h1>
    </x-slot>

    @include('teacher.partials.feedback')

    <form method="GET" action="{{ route('teacher.attendance.index') }}" class="portal-panel mb-5 flex flex-wrap items-end gap-4 p-6">
        <label class="min-w-0 flex-1 text-sm font-medium">
            Class, section and subject
            <select name="assignment" class="mt-1 block w-full">
                @foreach($assignments as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $assignment->id)>{{ $option->class_name }} · {{ $option->section_name }} · {{ $option->subject_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium">
            Attendance date
            <input name="date" type="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required>
        </label>
        <button class="portal-action portal-action-secondary px-4 py-2 text-sm" type="submit">Load Students</button>
    </form>

    <section class="portal-panel p-6" aria-labelledby="roster-title">
        <div class="portal-toolbar mb-4">
            <h2 id="roster-title" class="text-lg font-semibold">{{ $assignment->class_name }} · {{ $assignment->section_name }} · {{ $assignment->subject_name }}</h2>
            <span class="text-sm text-gray-400">{{ $date }}</span>
        </div>

        @if($students->isEmpty())
            <p class="text-sm text-gray-400">No active students are enrolled in this subject and section.</p>
        @else
            <form method="POST" action="{{ route('teacher.attendance.store') }}">
                @csrf
                <input type="hidden" name="assignment" value="{{ $assignment->id }}">
                <input type="hidden" name="date" value="{{ $date }}">
                <div class="portal-table-scroll rounded-lg" tabindex="0" role="region" aria-label="Attendance roster">
                    <table class="min-w-[30rem] text-left text-sm">
                        <thead>
                            <tr>
                                <th scope="col" class="px-3 py-3">Roll no.</th>
                                <th scope="col" class="px-3 py-3">Student</th>
                                <th scope="col" class="px-3 py-3">Saved status</th>
                                <th scope="col" class="px-3 py-3">Update status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($students as $student)
                                <tr>
                                    <td class="px-3 py-2">{{ $student->roll_number }}</td>
                                    <th scope="row" class="px-3 py-2 font-medium">{{ $student->name }}</th>
                                    <td class="px-3 py-2">{{ $recorded[$student->id] ?? 'Unmarked' }}</td>
                                    <td class="px-3 py-2">
                                        <select name="attendance[{{ $student->id }}]" aria-label="Attendance for {{ $student->name }}" class="w-full">
                                            <option value="">No change</option>
                                            @foreach($statuses as $status)
                                                <option value="{{ $status }}" @selected(old('attendance.'.$student->id) === $status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-5 flex justify-end">
                    <button class="portal-action portal-action-primary px-5 py-2 text-sm" type="submit">Save Attendance</button>
                </div>
            </form>
        @endif
    </section>
</x-app-layout>
