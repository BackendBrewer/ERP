@props(['sections', 'optional' => false])

<label class="block text-sm">Section
    <select name="section_id" class="mt-1 block w-full" @required(!$optional)>
        <option value="">{{ $optional ? 'All sections' : 'Select section' }}</option>
        @foreach($sections as $section)
            <option value="{{ $section->id }}" @selected(old('section_id', request('section_id')) == $section->id)>{{ $section->class_name }} / {{ $section->name }}</option>
        @endforeach
    </select>
</label>
