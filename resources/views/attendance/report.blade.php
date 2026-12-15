<x-app-layout title="Attendance Reports">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Attendance Reports</h1>
            @if($section)
                <a href="{{ route('attendance.report', ['section' => $section->id, 'date' => $date, 'filter' => $absentOnly ? 'absent' : 'all', 'print' => 1, 'pdf' => 1]) }}" target="_blank" rel="noopener"
                   class="portal-action portal-action-primary px-4 py-2 text-sm">Preview Attendance List</a>
            @endif
        </div>
    </x-slot>

    <x-assignment-feedback />

    @if($section)
        <form action="{{ route('attendance.report') }}" method="GET" class="portal-panel mb-5 grid gap-4 p-6 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end">
            <label class="min-w-0 text-sm font-medium">Class and section
                <select name="section" class="mt-1 block w-full" required>
                    @foreach($sections as $option)
                        <option value="{{ $option->id }}" @selected($section->id === $option->id)>{{ $option->class_name }} · {{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="min-w-0 text-sm font-medium">Date
                <input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="mt-1 block w-full" required>
            </label>
            <label class="min-w-0 text-sm font-medium">Report type
                <select name="filter" class="mt-1 block w-full">
                    <option value="all" @selected(!$absentOnly)>Attendance list</option>
                    <option value="absent" @selected($absentOnly)>Absent students</option>
                </select>
            </label>
            <button type="submit" class="portal-action portal-action-secondary self-end px-4 py-2 text-sm">Load Report</button>
        </form>

        <section class="portal-panel p-6" aria-labelledby="attendance-report-heading">
            <header class="portal-toolbar mb-4">
                <div>
                    <h2 id="attendance-report-heading" class="text-lg font-semibold">{{ $absentOnly ? 'Absent Students' : 'Attendance List' }}</h2>
                    <p class="mt-1 text-sm text-gray-400">{{ $section->class_name }} · {{ $section->name }} · {{ $date }}</p>
                </div>
                <span class="portal-inset border px-3 py-1.5 text-sm text-gray-400">{{ $rows->count() }} {{ \Illuminate\Support\Str::plural('student', $rows->count()) }}</span>
            </header>
            <div class="portal-table-scroll rounded-lg" tabindex="0" role="region" aria-label="Attendance report">
                @include('attendance.report-table', ['screen' => true])
            </div>
        </section>
    @else
        <p class="portal-panel p-6 text-sm text-gray-400">No sections available.</p>
    @endif
</x-app-layout>
