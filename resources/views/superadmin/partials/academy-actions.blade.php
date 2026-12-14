<div class="portal-toolbar-actions academy-actions text-sm" role="group" aria-label="Actions for {{ $academy->name }}">
    @if($showViewLink)
        <a class="portal-action portal-action-secondary px-3 py-2" href="{{ route('superadmin.academies.show', $academy) }}">View</a>
    @endif
    <a @class(['portal-action px-3 py-2', 'academy-action-quiet' => $showViewLink, 'portal-action-primary' => ! $showViewLink]) href="{{ route('superadmin.academies.edit', $academy) }}">Edit</a>

    <form action="{{ route('superadmin.academies.status', $academy) }}" method="POST">
        @csrf
        @method('PATCH')
        <input type="hidden" name="is_enabled" value="{{ $academy->is_enabled ? '0' : '1' }}">
        <button class="portal-action academy-action-quiet px-3 py-2" type="submit">
            {{ $academy->is_enabled ? 'Disable' : 'Enable' }}
        </button>
    </form>

    <form action="{{ route('superadmin.academies.destroy', $academy) }}" method="POST"
          onsubmit="return confirm('Delete this academy? It will be removed from the directory and its accounts will lose access.');">
        @csrf
        @method('DELETE')
        <button class="portal-action academy-action-quiet academy-action-delete px-3 py-2" type="submit">Delete</button>
    </form>
</div>
