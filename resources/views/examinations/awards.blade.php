<x-app-layout title="Manage Award Lists">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Manage Award Lists</h1>
            <a class="portal-action portal-action-primary px-4 py-2" href="{{ route('examinations.awards.create') }}">Add Award List</a>
        </div>
    </x-slot>
    <x-assignment-feedback />
    <section class="portal-panel space-y-5 p-6">
        <form method="GET" class="exam-filters">
            <x-exam-section :sections="$sections" optional />
            <x-exam-period optional />
            <label class="block text-sm">Search
                <input name="q" value="{{ request('q') }}" class="mt-1 block w-full" placeholder="Test, subject, section">
            </label>
            <button class="portal-action portal-action-primary px-4 py-2">Show</button>
        </form>
        <div class="overflow-x-auto">
            <table class="exam-table">
                <thead><tr><th>No.</th><th>Section</th><th>Subject</th><th>Total marks</th><th>Test</th><th>Added by</th><th>Added date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse($lists as $list)
                        <tr>
                            <td>{{ $lists->firstItem() + $loop->index }}</td>
                            <td>{{ $list->class_name }} / {{ $list->section_name }}</td><td>{{ $list->subject_name }}</td>
                            <td>{{ $list->max_marks }}</td><td>{{ $list->name }}</td>
                            <td>{{ $list->author ?? 'Unknown' }}</td><td>{{ substr((string) ($list->created_at ?? $list->exam_created_at), 0, 10) }}</td>
                            <td>{{ $list->published_at ? 'Processed' : 'Draft' }}</td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a class="portal-action portal-action-secondary px-3 py-1.5 text-sm" href="{{ route('examinations.awards.create', ['exam' => $list->examination_id, 'paper' => $list->id]) }}">Edit</a>
                                    <form method="POST" action="{{ route('examinations.awards.destroy', [$list->examination_id, $list->id]) }}"
                                        onsubmit="return confirm('{{ $list->published_at ? 'Delete this award list and remove its marks from published results?' : 'Delete this award list and its marks?' }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="portal-action portal-action-danger px-3 py-1.5 text-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">No award lists match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $lists->links() }}
        @if($drafts->isNotEmpty())
            <div class="space-y-2">
                <h2 class="font-semibold">Draft examinations awaiting subject papers</h2>
                @foreach($drafts as $draft)
                    <a class="block text-blue-400 hover:underline" href="{{ route('examinations.show', $draft->id) }}">{{ $draft->name }}</a>
                @endforeach
            </div>
        @endif
    </section>
</x-app-layout>
