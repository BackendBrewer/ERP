<details class="portal-panel mb-4 p-5" @if($errors->hasAny(['head_name', 'head_amount', 'enabled'])) open @endif>
    <summary class="cursor-pointer text-lg font-semibold">Configure additional fee heads</summary>
    <p class="my-3">Add charges such as exam fees. Changing or disabling a head affects future bills only.</p>
    <form method="POST" action="{{ route('fees.heads.store') }}" class="mb-4 flex flex-wrap items-end gap-3">
        @csrf
        <input type="hidden" name="enabled" value="1">
        <label>New name <input name="head_name" class="mt-1 block" maxlength="80" required></label>
        <label>Amount (PKR) <input name="head_amount" class="mt-1 block" inputmode="decimal" maxlength="11" required></label>
        <button type="submit" class="portal-action portal-action-primary px-3 py-2">Add fee head</button>
    </form>
    @foreach($heads as $head)
        <form method="POST" action="{{ route('fees.heads.update', $head->id) }}" class="mb-3 flex flex-wrap items-end gap-3">
            @csrf @method('PUT')
            <label>Name <input name="head_name" class="mt-1 block" value="{{ $head->name }}" maxlength="80" required></label>
            <label>Amount (PKR) <input name="head_amount" class="mt-1 block" value="{{ number_format($head->amount_minor / 100, 2, '.', '') }}" inputmode="decimal" maxlength="11" required></label>
            <label>Status <select name="enabled" class="mt-1 block"><option value="1" @selected($head->enabled)>Active</option><option value="0" @selected(!$head->enabled)>Disabled</option></select></label>
            <button type="submit" class="portal-action portal-action-secondary px-3 py-2">Save {{ $head->name }}</button>
        </form>
    @endforeach
</details>
