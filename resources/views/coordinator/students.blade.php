<x-app-layout title="Assigned Students">
    <x-slot name="header">
        <h1 class="portal-heading">Assigned Students</h1>
    </x-slot>

    <x-assignment-feedback />

    <form method="GET" action="{{ route('coordinator.students.index') }}" class="portal-panel mb-5 flex flex-wrap items-end gap-4 p-6">
        <label class="min-w-0 flex-1 text-sm font-medium">
            Class and section
            <select name="assignment" class="mt-1 block w-full">
                @foreach($assignments as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $assignment->id)>{{ $option->class_name }} · {{ $option->section_name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="portal-action portal-action-secondary px-4 py-2 text-sm">Load Students</button>
    </form>

    <section class="portal-panel p-6" aria-labelledby="assigned-students">
        <div class="portal-toolbar mb-4">
            <h2 id="assigned-students" class="text-lg font-semibold">{{ $assignment->class_name }} · {{ $assignment->section_name }}</h2>
            <span class="text-sm text-gray-400">{{ number_format($students->total()) }} students</span>
        </div>
        @if($students->isEmpty())
            <p class="text-sm text-gray-400">No students are enrolled in this section.</p>
        @else
            <div class="portal-table-scroll rounded-lg" tabindex="0" role="region" aria-label="Assigned student roster">
                <table class="min-w-[18rem] text-left text-sm">
                    <thead>
                        <tr>
                            <th scope="col" class="px-3 py-3">Roll no.</th>
                            <th scope="col" class="px-3 py-3">Student</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($students as $student)
                            <tr>
                                <td class="px-3 py-2">{{ $student->roll_number }}</td>
                                <th scope="row" class="break-words px-3 py-2 font-medium">{{ $student->name }}</th>
                                <td class="px-3 py-2">{{ $student->status }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="portal-module-pagination">{{ $students->links() }}</div>
        @endif
    </section>
</x-app-layout>
