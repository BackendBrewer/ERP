<form method="POST" action="{{ $template ? route('communication.templates.update', $template->id) : route('communication.templates.store') }}" class="portal-inset grid gap-3 p-3 sm:grid-cols-2">
    @csrf
    @if($template) @method('PUT') @endif
    <label>Name <input name="name" class="mt-1 block w-full" maxlength="80" value="{{ $template->name ?? '' }}" required></label>
    <label>Status <select name="enabled" class="mt-1 block w-full">
        <option value="1" @selected($template->enabled ?? true)>Active</option>
        <option value="0" @selected($template && !$template->enabled)>Disabled</option>
    </select></label>
    <label class="sm:col-span-2">Message <textarea name="body" class="mt-1 block w-full" rows="3" maxlength="2000" required>{{ $template->body ?? '' }}</textarea></label>
    <button type="submit" class="portal-action portal-action-secondary justify-self-start px-3 py-2">{{ $template ? 'Update template' : 'Add template' }}</button>
</form>
