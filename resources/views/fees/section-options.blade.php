<option value="">{{ $placeholder ?? 'Any section' }}</option>
@foreach($classes as $class)
    @if($sections->has($class->id))
        <optgroup label="{{ $class->name }}">
            @foreach($sections[$class->id] as $section)
                <option value="{{ $section->id }}" @selected((string) ($selected ?? '') === (string) $section->id)>{{ $section->name }}</option>
            @endforeach
        </optgroup>
    @endif
@endforeach
