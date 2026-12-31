<?php

namespace Jodeveloper\FilamentKanban\Concerns;

use Livewire\Attributes\On;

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
            $this->ensureOrderIsInScope($toOrderedIds);
        }

        $record->update([
            static::$recordStatusAttribute => $status,
        ]);

        if ($sortable) {
            static::$model::setNewOrder($toOrderedIds);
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
            $this->ensureOrderIsInScope($orderedIds);
            static::$model::setNewOrder($orderedIds);
        }
    }

    // Sortable writes by primary key, independently of the board's query.
    private function ensureOrderIsInScope(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        foreach ($ids as $id) {
            abort_unless(is_int($id) || is_string($id), 422);
        }

        $query = $this->getEloquentQuery();
        $keys = $query->whereKey($ids)->pluck($query->getModel()->getQualifiedKeyName());

        $expected = array_map('strval', $keys->all());
        $submitted = array_map('strval', $ids);
        sort($expected, SORT_STRING);
        sort($submitted, SORT_STRING);

        abort_unless($expected === $submitted, 422);
    }
}
