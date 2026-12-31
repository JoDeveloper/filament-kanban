<x-filament::modal id="kanban--move-record-modal" width="sm" :heading="__('filament-kanban::board.move_card')">
    <div class="fk-move-options">
        <p x-text="moving?.title"></p>
        @if (isset(static::$model) && method_exists(static::$model, 'setNewOrder'))
            <div class="fk-sort-buttons">
                <button type="button" x-bind:disabled="moving?.first" x-on:click="moveCard(moving.status, -1)">
                    <x-filament::icon icon="heroicon-m-arrow-up" aria-hidden="true" />
                    {{ __('filament-kanban::board.move_up') }}
                </button>
                <button type="button" x-bind:disabled="moving?.last" x-on:click="moveCard(moving.status, 1)">
                    <x-filament::icon icon="heroicon-m-arrow-down" aria-hidden="true" />
                    {{ __('filament-kanban::board.move_down') }}
                </button>
            </div>
        @endif

        <h4>{{ __('filament-kanban::board.move_to') }}</h4>
        @foreach ($statuses as $status)
            <button
                type="button"
                data-destination="{{ $status['id'] }}"
                x-bind:disabled="moving?.status === $el.dataset.destination"
                x-on:click="moveCard($el.dataset.destination)"
            >
                @include('filament-kanban::status-icon')
                {{ $status['title'] }}
                <x-filament::icon icon="heroicon-m-check" class="fk-current" aria-hidden="true" />
            </button>
        @endforeach
    </div>
</x-filament::modal>
