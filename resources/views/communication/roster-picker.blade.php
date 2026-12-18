<fieldset class="portal-inset min-w-0 p-4 sm:col-span-2" x-show="isRoster" x-cloak>
    <legend class="font-semibold">Choose students</legend>
    <div class="grid gap-3 sm:grid-cols-3">
        <label>Search students
            <input type="search" x-model="q" @input.debounce.350ms="loadRoster()" maxlength="80" class="block w-full">
        </label>
        <label>Class <select x-model="classId" @change="sectionId = ''; groupId = ''; loadRoster()" class="block w-full">
            <option value="">All classes</option>
            @foreach($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
        </select></label>
        <label>Section <select x-model="sectionId" @change="loadRoster()" class="block w-full">
            <option value="">All sections</option>
            @foreach($sections as $section)<option value="{{ $section->id }}" x-show="!classId || classId === '{{ $section->class_id }}'" :disabled="classId && classId !== '{{ $section->class_id }}'">{{ $section->class_name }} / {{ $section->name }}</option>@endforeach
        </select></label>
    </div>
    <details class="mt-3 text-sm">
        <summary class="cursor-pointer underline">More filters</summary>
        <label class="mt-2 block max-w-xs">Subject group <select x-model="groupId" @change="loadRoster()" class="block w-full">
            <option value="">All groups</option>
            @foreach($groups as $group)<option value="{{ $group->id }}" x-show="!classId || classId === '{{ $group->academic_class_id }}'" :disabled="classId && classId !== '{{ $group->academic_class_id }}'">{{ $group->name }}</option>@endforeach
        </select></label>
        <label x-show="isRoster && audience !== 'active_roster'" class="mt-3 block max-w-xs">Status changed in
        <input type="month" x-model="statusMonth" @change="loadRoster()" class="block w-full">
        <span class="text-xs">Older records without a known change date appear when this filter is blank.</span>
    </label>
    </details>
    <div class="my-3 flex flex-wrap items-center gap-3">
        <strong x-text="selected.length + ' selected' + (!loading && !error ? ' / ' + matched + ' matching' : '')" aria-live="polite"></strong>
        <button type="button" class="underline" @click="selectMatching" :disabled="loading || selectingAll || !matched || matched > 250" x-text="selectingAll ? 'Selecting.' : 'Select all'"></button>
        <button type="button" class="underline" @click="togglePage" x-show="matched > 250" :disabled="loading || !rows.length" x-text="pageSelected ? 'Deselect this page' : 'Select this page'"></button>
        <button type="button" class="underline" @click="selected = []; selectionError = ''" :disabled="!selected.length">Clear selection</button>
    </div>
    <p x-show="loading" role="status">Loading students.</p>
    <p x-show="error || selectionError" role="alert" x-text="error || selectionError"></p>
    <p x-show="!loading && !error && !rows.length">No matching students.</p>
    <div class="max-h-80 overflow-auto" x-show="!loading && rows.length" tabindex="0" aria-label="Matching students">
        <table class="w-full text-left text-sm [&_td]:p-2 [&_th]:p-2">
            <thead><tr><th>Select</th><th>Roll no.</th><th>Student / guardian</th><th>Class / section</th></tr></thead>
            <tbody><template x-for="row of rows" :key="row.id">
                <tr>
                    <td><input type="checkbox" :aria-label="'Select ' + row.name" :checked="selected.includes(String(row.id))" @change="choose(row.id, $event)"></td>
                    <td x-text="row.roll_number"></td><td><span x-text="row.name"></span><br><small x-text="row.father_name"></small></td>
                    <td x-text="[row.class_name, row.section_name].filter(Boolean).join(' / ')"></td>
                </tr>
            </template></tbody>
        </table>
    </div>
    <div class="mt-3 flex gap-4">
        <button type="button" class="underline" x-show="page > 1" :disabled="loading" @click="loadRoster(page - 1)">Previous</button>
        <button type="button" class="underline" x-show="hasMore" :disabled="loading" @click="loadRoster(page + 1)">Next</button>
    </div>
    <template x-for="id of (isRoster ? selected : [])" :key="id">
        <input type="hidden" name="roster_ids[]" :value="id">
    </template>
</fieldset>
