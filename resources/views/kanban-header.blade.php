<h3 class="fk-header">
    @include('filament-kanban::status-icon')
    <span>{{ $status['title'] }}</span>
    <span class="fk-count" data-kanban-count aria-live="polite">{{ count($status['records']) }}</span>
</h3>
