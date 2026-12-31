<?php

namespace Jodeveloper\FilamentKanban\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jodeveloper\FilamentKanban\Concerns\HasEditRecordModal;
use Jodeveloper\FilamentKanban\Concerns\HasStatusChange;
use ReflectionMethod;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class KanbanBoard extends Page implements HasSchemas
{
    use HasEditRecordModal;
    use HasStatusChange;
    use InteractsWithSchemas;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-view-columns';

    protected string $view = 'filament-kanban::kanban-board';

    protected static string $headerView = 'filament-kanban::kanban-header';

    protected static string $recordView = 'filament-kanban::kanban-record';

    protected static string $statusView = 'filament-kanban::kanban-status';

    protected static string $scriptsView = 'filament-kanban::kanban-scripts';

    protected static string $model;

    protected static string $statusEnum;

    protected static string $recordTitleAttribute = 'title';

    protected static string $recordStatusAttribute = 'status';

    protected function statuses(): Collection
    {
        return static::$statusEnum::statuses();
    }

    protected function records(): Collection
    {
        return $this->getEloquentQuery()
            ->when(method_exists(static::$model, 'scopeOrdered'), fn ($query) => $query->scopes('ordered'))
            ->get();
    }

    /**
     * @return array{identifier?: string|null, label?: string|null, color?: string|null, assignee?: string|null, date?: string|null}
     */
    protected function getRecordMetadata(Model $record): array
    {
        return [];
    }

    protected function getViewData(): array
    {
        $records = $this->records();
        $statuses = $this->statuses();

        // A custom filter may place a card in multiple columns or use additional fields.
        $customFilter = (new ReflectionMethod($this, 'filterRecordsByStatus'))->getDeclaringClass()->getName() !== self::class;
        $groups = [];
        if (! $customFilter && $statuses->isNotEmpty()) {
            foreach ($records as $key => $record) {
                $value = $record->getAttribute(static::$recordStatusAttribute);
                $id = match (true) {
                    $value instanceof BackedEnum => $value->value,
                    $value instanceof UnitEnum => $value->name,
                    default => $value,
                };
                $groups[(string) $id][$key] = $record;
            }
        }

        return [
            'statuses' => $statuses->map(function ($status) use ($records, $groups, $customFilter) {
                $status['records'] = $customFilter
                    ? $this->filterRecordsByStatus($records, $status)
                    : ($groups[$status['id']] ?? []);

                return $status;
            }),
        ];
    }

    protected function filterRecordsByStatus(Collection $records, array $status): array
    {
        $statusIsCastToEnum = $records->first()?->getAttribute(static::$recordStatusAttribute) instanceof UnitEnum;

        $filter = $statusIsCastToEnum
            ? static::$statusEnum::from($status['id'])
            : $status['id'];

        return $records->where(static::$recordStatusAttribute, $filter)->all();
    }

    protected function getEloquentQuery(): Builder
    {
        return static::$model::query();
    }
}
