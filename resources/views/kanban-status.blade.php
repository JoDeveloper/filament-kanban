@props(['status'])

<section
    class="fk-column"
    data-kanban-column
    wire:key="kanban-column-{{ $status['id'] }}"
    aria-label="{{ $status['title'] }}"
>
    @include(static::$headerView)

    <div class="fk-body">
        <div data-status-id="{{ $status['id'] }}" class="fk-list">
            @foreach ($status['records'] as $record)
                @include(static::$recordView)
            @endforeach
        </div>

        <div class="fk-empty">
            <x-filament::icon icon="heroicon-o-inbox" aria-hidden="true" />
            <span x-show="!query.trim()">{{ __('filament-kanban::board.empty') }}</span>
            <span x-cloak x-show="query.trim()">{{ __('filament-kanban::board.no_results') }}</span>
        </div>
    </div>
</section>
