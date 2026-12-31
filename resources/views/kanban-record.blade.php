@php
    $recordKey = $record->getKey();
    $title = $record->{static::$recordTitleAttribute};
    $meta = $this->getRecordMetadata($record);
    $assignee = $meta['assignee'] ?? null;
    $updatedAt = $record->timestamps && $record->getUpdatedAtColumn()
        ? $record->getAttributeValue($record->getUpdatedAtColumn())
        : null;
    $canMove = $statuses->count() > 1 || method_exists($record, 'setNewOrder');
@endphp

<article
    id="{{ $recordKey }}"
    wire:key="kanban-card-{{ $recordKey }}"
    @class([
        'record fk-card',
        'fk-movable' => $canMove,
        'fk-recent' => $updatedAt && ($renderTime ?? now())->diffInSeconds($updatedAt, true) < 3,
    ])
>
    @if (filled($meta['label'] ?? null) || filled($meta['identifier'] ?? null))
        <div class="fk-card-top">
            @if (filled($meta['label'] ?? null))
                <span class="fk-label" data-color="{{ $meta['color'] ?? 'slate' }}">{{ $meta['label'] }}</span>
            @endif
            @if (filled($meta['identifier'] ?? null))
                <bdi class="fk-identifier">{{ $meta['identifier'] }}</bdi>
            @endif
        </div>
    @endif

    @if ($disableEditModal)
        <span class="fk-title" data-kanban-title>{{ $title }}</span>
    @else
        <button
            class="fk-title"
            type="button"
            data-kanban-title
            wire:click="openKanbanRecord(@js((string) $recordKey))"
        >{{ $title }}</button>
    @endif

    @if (filled($assignee) || filled($meta['date'] ?? null))
        <div class="fk-card-bottom">
            @if (filled($assignee))
                <span class="fk-assignee" title="{{ $assignee }}">
                    <span class="fk-avatar" aria-hidden="true">{{ str($assignee)->squish()->explode(' ')->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('') }}</span>
                    <bdi>{{ $assignee }}</bdi>
                </span>
            @endif
            @if (filled($meta['date'] ?? null))
                <span class="fk-date">
                    {{ $dateIcon ?? \Filament\Support\generate_icon_html('heroicon-o-calendar-days') }}
                    <bdi>{{ $meta['date'] }}</bdi>
                </span>
            @endif
        </div>
    @endif

    @if ($canMove)
        <button
            type="button"
            class="fk-move"
            data-kanban-move
            x-on:click="openMove($el)"
            aria-label="{{ __('filament-kanban::board.move', ['title' => $title]) }}"
            title="{{ __('filament-kanban::board.move_card') }}"
        >
            {{ $moveIcon ?? \Filament\Support\generate_icon_html('heroicon-m-ellipsis-horizontal') }}
        </button>
    @endif
</article>
