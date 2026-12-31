<?php

namespace Jodeveloper\FilamentKanban\Concerns;

use Livewire\Attributes\On;
use Spatie\EloquentSortable\Sortable;

trait HasStatusChange
{
    #[On('status-changed')]
    public function statusChanged(int | string $recordId, string $status, array $fromOrderedIds, array $toOrderedIds): void
    {
        $this->onStatusChanged($recordId, $status, $fromOrderedIds, $toOrderedIds);
    }

    public function onStatusChanged(int | string $recordId, string $status, array $fromOrderedIds, array $toOrderedIds): void
    {
        abort_unless($this->statuses()->contains(fn (array $column) => (string) $column['id'] === $status), 422);

        $record = $this->getEloquentQuery()->findOrFail($recordId);
        $sortable = method_exists(static::$model, 'setNewOrder');

        if ($sortable) {
            [$ids, $start] = $this->resolveOrder($record->getKey(), $toOrderedIds);
        }

        $record->update([
            static::$recordStatusAttribute => $status,
        ]);

        if ($sortable) {
            $this->persistOrder($ids, $start);
        }
    }

    #[On('sort-changed')]
    public function sortChanged(int | string $recordId, string $status, array $orderedIds): void
    {
        $this->onSortChanged($recordId, $status, $orderedIds);
    }

    public function onSortChanged(int | string $recordId, string $status, array $orderedIds): void
    {
        if (method_exists(static::$model, 'setNewOrder')) {
            [$ids, $start] = $this->resolveOrder($recordId, $orderedIds);
            $this->persistOrder($ids, $start);
        }
    }

    /** @return array{array, int} Ordered IDs and their one-based starting position. */
    private function resolveOrder(int | string $recordId, array $ids): array
    {
        if ($ids === []) {
            return [[], 1];
        }

        $ids = array_values($ids);
        $seen = [];
        foreach ($ids as $id) {
            abort_unless((is_int($id) || is_string($id)) && ! isset($seen[$id]), 422);
            $seen[$id] = true;
        }
        abort_unless(isset($seen[$recordId]), 422);

        // Sortable writes by primary key, so check the entire list against the
        // board query before trimming the unchanged prefix and suffix.
        $query = $this->getEloquentQuery()->whereKey($ids);
        $model = $query->getModel();
        $key = $model->getQualifiedKeyName();
        $sortable = $model instanceof Sortable && method_exists($model, 'determineOrderColumnName');
        $column = $sortable ? $model->qualifyColumn($model->determineOrderColumnName()) : $key;
        $orders = $query->toBase()->select(array_unique([$key, $column]))->pluck($column, $key)->all();
        abort_unless(count($orders) === count($ids) && ! array_diff_key($seen, $orders), 422);

        if (! $sortable) {
            return [$ids, 1];
        }

        $first = 0;
        $end = count($ids);
        while ($first < $end && (int) $orders[$ids[$first]] === $first + 1) {
            $first++;
        }
        while ($end > $first && (int) $orders[$ids[$end - 1]] === $end) {
            $end--;
        }

        return [array_slice($ids, $first, $end - $first), $first + 1];
    }

    private function persistOrder(array $ids, int $start): void
    {
        if ($start === 1 || $ids === []) {
            static::$model::setNewOrder($ids);
        } else {
            static::$model::setNewOrder($ids, $start);
        }
    }
}
