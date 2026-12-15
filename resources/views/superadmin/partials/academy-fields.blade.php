<div class="academy-form-grid">
    <label class="block text-sm text-gray-300">
        Academy name
        <input class="mt-1 w-full" type="text" name="academy_name" value="{{ old('academy_name', $academy?->name) }}" maxlength="255" required>
    </label>
    <label class="block text-sm text-gray-300">
        Contact
        <input class="mt-1 w-full" type="text" name="contact" value="{{ old('contact', $academy?->contact) }}" maxlength="255">
    </label>
    <label class="col-span-full block text-sm text-gray-300">
        Address
        <input class="mt-1 w-full" type="text" name="address" value="{{ old('address', $academy?->address) }}" maxlength="255">
    </label>
    <fieldset class="col-span-full min-w-0 space-y-4 border-t border-gray-200 pt-3">
        <legend class="pr-2 text-sm font-semibold">Academy Branding</legend>
        <div class="portal-inset min-w-0 border p-3">
            <label for="academy-logo" class="block text-sm font-medium">Academy logo</label>
            <input id="academy-logo" class="mt-1 w-full" type="file" name="logo" accept="image/jpeg,image/png,image/webp" aria-describedby="academy-logo-help">
            <p id="academy-logo-help" class="mt-1 text-xs text-gray-400">JPG, PNG or WebP, up to 2 MB.</p>
            @if($academy?->logo)
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <img class="h-12 w-12 rounded-full border object-contain" src="{{ asset('storage/'.$academy->logo) }}" alt="Current academy logo">
                    <label class="flex items-center gap-2 text-sm text-gray-300">
                        <input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))>
                        Remove current logo
                    </label>
                </div>
            @endif
        </div>
        <div class="portal-inset min-w-0 border p-3">
            <label for="academy-letterhead" class="block text-sm font-medium">Academy letterhead</label>
            <input id="academy-letterhead" class="mt-1 w-full" type="file" name="letterhead" accept="image/jpeg,image/png,image/webp" aria-describedby="academy-letterhead-help">
            <p id="academy-letterhead-help" class="mt-1 text-xs text-gray-400">Upload a wide header image for printed student lists and admission inquiries. JPG, PNG or WebP, up to 5 MB.</p>
            @if($academy?->letterhead)
                <img class="mt-2 max-h-28 max-w-full rounded bg-white object-contain" src="{{ asset('storage/'.$academy->letterhead) }}" alt="Current academy letterhead">
                <label class="mt-2 flex items-center gap-2 text-sm text-gray-300">
                    <input type="checkbox" name="remove_letterhead" value="1" @checked(old('remove_letterhead'))>
                    Remove current letterhead
                </label>
            @endif
        </div>
    </fieldset>
</div>
