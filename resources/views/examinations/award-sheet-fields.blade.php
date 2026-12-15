<table class="award-fields">
    @foreach(array_chunk($fields, 4, true) as $row)
        <tr>
            @foreach($row as $label => $value)
                <td><span class="award-field-label">{{ $label }}</span> {{ $value ?? '__________' }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
