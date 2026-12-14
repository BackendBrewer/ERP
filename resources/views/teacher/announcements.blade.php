<x-app-layout title="Publish Announcements">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Publish Announcements</h1>
            <a class="portal-action portal-action-secondary px-4 py-2 text-sm" href="{{ route('announcements.index') }}">Class Announcements</a>
        </div>
    </x-slot>

    @include('teacher.partials.feedback')

    <form method="POST" action="{{ route('teacher.announcements.store') }}" class="portal-panel max-w-3xl space-y-5 p-6">
        @csrf
        <label class="block text-sm font-medium">
            Class, section and subject
            <select name="assignment" class="mt-1 block w-full" required>
                @foreach($assignments as $assignment)
                    <option value="{{ $assignment->id }}" @selected(old('assignment') == $assignment->id)>{{ $assignment->class_name }} · {{ $assignment->section_name }} · {{ $assignment->subject_name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium">
            Title
            <input type="text" name="title" class="mt-1 block w-full" maxlength="150" value="{{ old('title') }}" required>
        </label>
        <label class="block text-sm font-medium">
            Message
            <textarea name="body" class="mt-1 block w-full" rows="6" maxlength="5000" required>{{ old('body') }}</textarea>
        </label>
        <button class="portal-action portal-action-primary px-5 py-2 text-sm" type="submit">Publish Announcement</button>
    </form>
</x-app-layout>
