<x-app-layout title="Process Result">
    <x-slot name="header"><h1 class="portal-heading">Process Result</h1></x-slot>
    <x-assignment-feedback />
    <form method="POST" action="{{ route('examinations.process.store') }}" class="portal-panel space-y-4 p-6">
        @csrf
        <p>Processed award lists become available for result cards and class sheets. Complete the marks or mark students as absent or excluded before processing.</p>
        <div class="exam-filters">
            <label class="block text-sm">Class
                <select name="class_id" class="mt-1 block w-full" required>
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </label>
            <x-exam-period />
            <button class="portal-action portal-action-primary px-4 py-2">Process Result</button>
        </div>
    </form>
</x-app-layout>
