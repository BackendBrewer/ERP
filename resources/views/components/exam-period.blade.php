@props(['optional' => false])

<label class="block text-sm">Month
    <select name="month" class="mt-1 block w-full" @required(!$optional)>
        @if($optional)<option value="">All months</option>@endif
        @for($month = 1; $month <= 12; $month++)
            <option value="{{ $month }}" @selected(old('month', request('month', $optional ? null : today()->month)) == $month)>
                {{ \Carbon\CarbonImmutable::create(2000, $month, 1)->format('F') }}
            </option>
        @endfor
    </select>
</label>
<label class="block text-sm">Year
    <input name="year" type="number" min="1900" max="9999" value="{{ old('year', request('year', $optional ? '' : today()->year)) }}"
        placeholder="{{ $optional ? 'All years' : '' }}" class="mt-1 block w-full" @required(!$optional)>
</label>
