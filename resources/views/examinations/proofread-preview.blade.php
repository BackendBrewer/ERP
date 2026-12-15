<x-app-layout title="Proofread Result Sheet">
    <x-slot name="header">
        <div class="portal-toolbar">
            <h1 class="portal-heading">Proofread Result Sheet</h1>
            <div class="portal-toolbar-actions">
                <a class="portal-action px-4 py-2" href="{{ route('examinations.show', $exam->id) }}">Back to Examination</a>
                <form method="POST" action="{{ route('examinations.publish', $exam->id) }}" onsubmit="return confirm('Publish and lock this result sheet?');">
                    @csrf
                    <button class="portal-action portal-action-primary px-4 py-2">Publish Results</button>
                </form>
            </div>
        </div>
    </x-slot>
    <x-assignment-feedback />
    @php($pdfUrl = route('examinations.print', ['exam' => $exam->id, 'pdf' => 1]))
    <p class="mb-3"><a class="text-blue-400 hover:underline" href="{{ $pdfUrl }}" target="_blank" rel="noopener">Open PDF in a new tab</a></p>
    <iframe src="{{ $pdfUrl }}" title="Proofread result sheet PDF" class="block w-full rounded-xl" style="height: 78vh; min-height: 24rem"></iframe>
</x-app-layout>
