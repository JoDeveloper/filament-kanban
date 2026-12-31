<x-filament::icon
    :icon="$status['icon'] ?? 'heroicon-m-stop-circle'"
    class="fk-status-icon"
    data-color="{{ $status['color'] ?? ['slate', 'blue', 'amber', 'teal', 'violet', 'rose'][$loop->index % 6] }}"
    aria-hidden="true"
/>
