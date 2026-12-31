<x-filament-panels::page>
    <section
        class="fk-board"
        x-data="filamentKanban"
        x-bind:class="{ 'fk-compact': compact }"
        aria-label="{{ __('filament-kanban::board.board') }}"
    >
        @if ($statuses->isNotEmpty())
            <div class="fk-toolbar">
                <div class="fk-search">
                    <x-filament::icon icon="heroicon-o-magnifying-glass" aria-hidden="true" />
                    <input
                        type="search"
                        x-ref="search"
                        x-model="query"
                        x-on:keydown.escape="query = ''"
                        placeholder="{{ __('filament-kanban::board.search') }}"
                        aria-label="{{ __('filament-kanban::board.search') }}"
                    />
                    <button
                        type="button"
                        x-cloak
                        x-show="query"
                        x-on:click="query = ''; $refs.search.focus()"
                        aria-label="{{ __('filament-kanban::board.clear') }}"
                    >
                        <x-filament::icon icon="heroicon-m-x-mark" aria-hidden="true" />
                    </button>
                </div>

                <div class="fk-density" role="group" aria-label="{{ __('filament-kanban::board.density') }}">
                    @foreach (['comfortable' => 'heroicon-o-view-columns', 'compact' => 'heroicon-o-bars-3'] as $density => $icon)
                        <button
                            type="button"
                            x-on:click="compact = @js($density === 'compact')"
                            x-bind:aria-pressed="{{ $density === 'compact' ? 'compact' : '!compact' }}"
                            aria-label="{{ __('filament-kanban::board.' . $density) }}"
                            title="{{ __('filament-kanban::board.' . $density) }}"
                        >
                            <x-filament::icon :icon="$icon" aria-hidden="true" />
                            <span>{{ __('filament-kanban::board.' . $density) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @php
            // Render the two shared SVGs once per board, even with hundreds of cards.
            $moveIcon = new \Illuminate\Support\HtmlString(\Filament\Support\generate_icon_html('heroicon-m-ellipsis-horizontal')->toHtml());
            $dateIcon = new \Illuminate\Support\HtmlString(\Filament\Support\generate_icon_html('heroicon-o-calendar-days')->toHtml());
            $renderTime = now();
        @endphp

        <div class="fk-columns" data-kanban-columns>
            @forelse ($statuses as $status)
                @include(static::$statusView)
            @empty
                <div class="fk-empty-board">{{ __('filament-kanban::board.no_statuses') }}</div>
            @endforelse
        </div>

        @include(static::$scriptsView)
        @include('filament-kanban::move-record-modal')
    </section>

    @unless ($disableEditModal)
        <x-filament-kanban::edit-record-modal />
    @endunless
</x-filament-panels::page>
