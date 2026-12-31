<?php

namespace Jodeveloper\FilamentKanban\Tests\Pages;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jodeveloper\FilamentKanban\Tests\Enums\TaskStatus;

class TestBoardWithMetadata extends TestBoard
{
    protected function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('status', '!=', TaskStatus::Done->value);
    }

    protected function statuses(): Collection
    {
        return collect([
            ['id' => TaskStatus::Todo->value, 'title' => 'Planned', 'icon' => 'heroicon-o-inbox', 'color' => 'rose'],
            ['id' => TaskStatus::Doing->value, 'title' => 'Under way'],
        ]);
    }

    protected function getRecordMetadata(Model $record): array
    {
        return [
            'identifier' => 'WEB-' . $record->getKey(),
            'label' => '<b>Design</b>',
            'color' => 'violet',
            'assignee' => 'Maya Chen',
            'date' => 'Jan 20',
        ];
    }
}
