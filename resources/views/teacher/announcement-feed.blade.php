<x-app-layout title="Class Announcements">
    <x-slot name="header">
        <h1 class="portal-heading">Class Announcements</h1>
    </x-slot>

    @include('teacher.partials.feedback')

    <ul class="max-w-4xl space-y-4">
        @forelse($announcements as $announcement)
            <li>
                <article class="portal-panel space-y-3 break-words p-6">
                    <p class="text-sm text-gray-400">{{ $announcement->class_name }} · {{ $announcement->section_name }} · {{ $announcement->subject_name }}</p>
                    <h2 class="text-xl font-semibold">{{ $announcement->title }}</h2>
                    <p class="whitespace-pre-line text-sm leading-relaxed">{{ $announcement->body }}</p>
                    <p class="text-xs text-gray-400">
                        @if($announcement->publisher_name)
                            {{ $announcement->publisher_name }} ·
                        @endif
                        {{ \Illuminate\Support\Carbon::parse($announcement->created_at)->format('d M Y') }}
                    </p>
                </article>
            </li>
        @empty
            <li class="portal-panel p-6 text-sm text-gray-400">No class announcements yet.</li>
        @endforelse
    </ul>
    <div class="portal-module-pagination">{{ $announcements->links() }}</div>
</x-app-layout>
