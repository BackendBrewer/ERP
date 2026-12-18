<form method="POST" action="{{ $template ? route('communication.templates.update', $template->id) : route('communication.templates.store') }}" class="portal-inset grid gap-3 p-3 sm:grid-cols-2">
    @csrf
    @php($currentTemplateForm = (string) ($template->id ?? 'new'))
    @php($restoreTemplateForm = old('template_form_key') === $currentTemplateForm)
    <input type="hidden" name="template_form_key" value="{{ $currentTemplateForm }}">
    @if($template) @method('PUT') @endif
    <label>Name <input name="name" class="mt-1 block w-full" maxlength="80" value="{{ $restoreTemplateForm ? old('name') : ($template->name ?? '') }}" required></label>
    <label>Status <select name="enabled" class="mt-1 block w-full">
        <option value="1" @selected($restoreTemplateForm ? old('enabled') === '1' : ($template->enabled ?? true))>Active</option>
        <option value="0" @selected($restoreTemplateForm ? old('enabled') === '0' : ($template && !$template->enabled))>Disabled</option>
    </select></label>
    <label class="sm:col-span-2">Message <textarea name="body" class="mt-1 block w-full" rows="3" maxlength="2000" required>{{ $restoreTemplateForm ? old('body') : ($template->body ?? '') }}</textarea></label>
    <button type="submit" class="portal-action portal-action-secondary justify-self-start px-3 py-2">{{ $template ? 'Update template' : 'Add template' }}</button>
</form>
