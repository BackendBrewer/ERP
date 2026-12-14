<span @class(['academy-status', 'academy-status-enabled' => $academy->is_enabled])>
    {{ $academy->is_enabled ? 'Enabled' : 'Disabled' }}
</span>
