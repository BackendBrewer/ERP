<x-app-layout title="Admissions by date">
    <x-slot name="header"><h1 class="portal-heading">Admissions by date</h1></x-slot>
    <section class="portal-panel p-5">
        <a class="underline" href="{{ route('students.index') }}">Back to students</a>
        <p class="my-3">Includes active, pass-out and struck-off records in the date range. Class and section reflect current placement.</p>
        @if($errors->any())<ul role="alert" class="mb-3 text-red-600">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
            <label>From <input class="mt-1 block" type="date" name="from" value="{{ $input['from'] ?? '' }}" required></label>
            <label>To <input class="mt-1 block" type="date" name="to" value="{{ $input['to'] ?? '' }}" required></label>
            <label>Current class <select class="mt-1 block" name="class_id">
                <option value="">All classes</option>
                @foreach($classes as $class)<option value="{{ $class->id }}" @selected((string) ($input['class_id'] ?? '') === (string) $class->id)>{{ $class->name }}</option>@endforeach
            </select></label>
            <button class="portal-action portal-action-primary px-3 py-2" type="submit">Show admissions</button>
        </form>
        @if($students !== null)
            <p class="mb-3">{{ $students->total() }} result(s)
                @if($students->total() > 0)
                    <a class="ml-2 underline" href="{{ route('students.admissions-report', [...$input, 'pdf' => 1]) }}">Open printable PDF</a>
                @endif
            </p>
            <div class="portal-table-scroll overflow-x-auto">
                <table class="w-full text-left text-sm">
                    @include('students.admissions-report-rows')
                </table>
            </div>
            <div class="mt-3">{{ $students->links() }}</div>
        @endif
    </section>
</x-app-layout>
