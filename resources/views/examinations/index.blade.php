<x-app-layout :title="$canManage ? 'Examinations' : 'Published Results'">
    <x-slot name="header">
        <h1 class="portal-heading">{{ $canManage ? 'Examinations' : 'Published Results' }}</h1>
    </x-slot>
    <x-assignment-feedback />
    <div class="portal-management-grid">
        <section class="portal-panel p-6" aria-labelledby="exams-heading">
            <h2 id="exams-heading" class="mb-4 text-lg font-semibold">Result Sheets</h2>
            <ul class="divide-y divide-gray-200">
                @forelse($exams as $exam)
                    <li class="portal-toolbar py-3">
                        <div>
                            <a class="font-semibold text-blue-400 hover:underline" href="{{ route('examinations.show', $exam->id) }}">{{ $exam->name }}</a>
                            <p class="text-sm text-gray-400">{{ $exam->class_name }} · {{ $exam->section_name }} · {{ $exam->exam_date }}</p>
                        </div>
                        <span class="text-sm {{ $exam->published_at ? 'text-green-700' : 'text-gray-400' }}">{{ $exam->published_at ? 'Published' : 'Draft' }}</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-400">No result sheets available.</li>
                @endforelse
            </ul>
            <div class="portal-module-pagination">{{ $exams->links() }}</div>
        </section>
        @if($canManage && $sections->isNotEmpty())
            <form action="{{ route('examinations.store') }}" method="POST" class="portal-panel space-y-4 p-6">
                @csrf
                <h2 class="text-lg font-semibold">New Examination</h2>
                <label class="block text-sm">Exam name
                    <input name="name" value="{{ old('name') }}" maxlength="150" class="mt-1 block w-full" required>
                </label>
                <label class="block text-sm">Class and section
                    <select name="section_id" class="mt-1 block w-full" required>
                        @foreach($sections as $section)
                            <option value="{{ $section->id }}" @selected(old('section_id') == $section->id)>{{ $section->class_name }} · {{ $section->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm">Exam date
                    <input type="date" name="exam_date" value="{{ old('exam_date', today()->toDateString()) }}" class="mt-1 block w-full" required>
                </label>
                <button class="portal-action portal-action-primary w-full px-4 py-2" type="submit">Create Examination</button>
            </form>
        @endif
    </div>
</x-app-layout>
