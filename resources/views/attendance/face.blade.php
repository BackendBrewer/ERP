<x-app-layout title="Face check-in pilot">
    <x-slot name="header">
        <div class="portal-toolbar">
            <div>
                <h1 class="portal-heading">Face check-in pilot</h1>
                <p class="mt-2 text-sm text-gray-600">{{ $assignment->class_name }} / {{ $assignment->section_name }} · Today only</p>
            </div>
            <a href="{{ route('coordinator.attendance.index', ['assignment' => $assignment->id]) }}"
                class="portal-action portal-action-secondary px-4 py-2 text-sm">Back to manual attendance</a>
        </div>
    </x-slot>

    <section class="portal-panel p-4 sm:p-6" data-face-attendance
        data-face-scope="{{ $deviceScope }}" data-face-models="{{ $modelBase }}"
        aria-labelledby="face-console-title">
        <h2 id="face-console-title" class="text-lg font-semibold">Coordinator station</h2>
        <p class="mb-4 text-sm">Enroll only authorized participants on this device. Frames stay in this browser. Confirm the person standing in front of you before saving a suggested match.</p>

        @if($students->isEmpty())
            <p class="text-sm">No eligible students in this section today.</p>
        @else
            <form action="{{ route('coordinator.attendance.face.store', $assignment->id) }}" data-face-form>
                @csrf
            </form>

            <div class="flex flex-wrap gap-2">
                <button type="button" data-face-start class="portal-action portal-action-primary px-4 py-2" disabled>Start camera</button>
                <button type="button" data-face-stop class="portal-action portal-action-secondary px-4 py-2" disabled>Stop camera</button>
                <button type="button" data-face-match class="portal-action portal-action-secondary px-4 py-2" disabled>Find face match</button>
            </div>
            <video data-face-video class="mt-3 w-full max-w-md rounded-lg bg-black" autoplay muted playsinline aria-label="Live face check-in preview"></video>
            <div class="mt-3 flex flex-wrap items-center gap-2" data-face-candidate hidden>
                <strong data-face-name></strong>
                <button type="button" data-face-confirm class="portal-action portal-action-primary px-4 py-2">Confirm attendance</button>
                <button type="button" data-face-reject class="portal-action portal-action-secondary px-4 py-2">Not this student</button>
            </div>

            <details class="portal-inset mt-4 p-3">
                <summary class="cursor-pointer font-medium">Manage face references on this device</summary>
                <label class="mt-3 block max-w-md text-sm">Student
                    <select data-face-student class="mt-1 block w-full text-sm">
                        <option value="">Choose a student</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->roll_number }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="my-3 flex items-start gap-2 text-sm">
                    <input type="checkbox" data-face-authorized class="mt-1">
                    <span>I have permission to enroll this person for the face check-in pilot.</span>
                </label>
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-face-enroll class="portal-action portal-action-primary px-4 py-2" disabled>Save face reference</button>
                    <button type="button" data-face-delete class="portal-action portal-action-secondary px-4 py-2" disabled>Remove selected reference</button>
                    <button type="button" data-face-clear class="portal-action portal-action-secondary px-4 py-2" disabled>Clear this section on this device</button>
                </div>
                <p class="mt-2 text-xs">References are encrypted in this browser, not synced between devices. Only the confirmed student ID is sent for attendance.</p>
            </details>
        @endif

        <p class="mt-4 text-sm" data-face-status role="status" aria-live="polite"></p>
    </section>
</x-app-layout>
