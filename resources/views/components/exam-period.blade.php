@props(['optional' => false, 'month' => null, 'year' => null])

<label class="block text-sm">Month
    <select name="month" class="mt-1 block w-full" @required(!$optional)>
        @if($optional)<option value="">All months</option>@endif
        @for($optionMonth = 1; $optionMonth <= 12; $optionMonth++)
            <option value="{{ $optionMonth }}" @selected(old('month', request('month', $month ?? ($optional ? null : today()->month))) == $optionMonth)>
                {{ \Carbon\CarbonImmutable::create(2000, $optionMonth, 1)->format('F') }}
            </option>
        @endfor
    </select>
</label>
<label class="block text-sm">Year
    <input name="year" type="number" min="1900" max="9999" value="{{ old('year', request('year', $year ?? ($optional ? '' : today()->year))) }}"
        placeholder="{{ $optional ? 'All years' : '' }}" class="mt-1 block w-full" @required(!$optional)>
</label>
