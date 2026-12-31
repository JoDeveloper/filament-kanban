<?php

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Jodeveloper\FilamentKanban\Pages\KanbanBoard;
use Jodeveloper\FilamentKanban\Tests\Models\Task;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoard;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoardWithMetadata;
use Jodeveloper\FilamentKanban\Tests\TestCase;
use Livewire\Livewire;

uses(TestCase::class);

function timeBoardOperation(string $name, Closure $operation): void
{
    $samples = [];
    for ($i = 0; $i < 11; $i++) {
        $start = hrtime(true);
        $operation();
        if ($i >= 2) {
            $samples[] = (hrtime(true) - $start) / 1_000_000;
        }
    }

    sort($samples);
    fprintf(STDOUT, "%-38s  median %9.3f ms\n", $name, $samples[4]);
}

it('measures grouping, initial Livewire render and adjacent reorder separately', function () {
    // In-memory Eloquent records isolate grouping from SQL, Blade and Livewire.
    $board = new class extends KanbanBoard
    {
        public Collection $items;

        protected function records(): Collection
        {
            return $this->items;
        }

        protected function statuses(): Collection
        {
            return collect(range(0, 7))->map(fn ($id) => ['id' => "stage-$id"]);
        }

        public function groups(): Collection
        {
            return $this->getViewData()['statuses'];
        }
    };
    $board->items = collect(range(1, 2000))->map(fn ($id) => (new Task)
        ->mergeCasts(['status' => 'string'])
        ->setRawAttributes(['id' => $id, 'status' => 'stage-' . ($id % 8)]));

    timeBoardOperation('Group 2,000 cards into 8 statuses', fn () => $board->groups());
    expect($board->groups()->pluck('records')->map(fn ($items) => count($items))->all())->toBe(array_fill(0, 8, 250));

    foreach (array_chunk(range(1, 500), 100) as $ids) {
        Task::insert(array_map(fn ($id) => [
            'id' => $id,
            'title' => "Task number $id",
            'order_column' => $id,
            'status' => $id % 2 ? 'Todo' : 'Doing',
            'updated_at' => '2025-01-01 12:00:00',
        ], $ids));
    }

    foreach (['Title only' => TestBoard::class, 'With metadata' => TestBoardWithMetadata::class] as $label => $page) {
        timeBoardOperation("$label • mount 500 cards", fn () => Livewire::test($page)->html());
        Livewire::test($page)->assertSee('Task number 500');
    }

    Task::query()->update(['status' => 'Todo']);
    $page = new TestBoard;
    $ids = array_map('strval', range(1, 500));
    $swap = function () use ($page, &$ids) {
        [$ids[249], $ids[250]] = [$ids[250], $ids[249]];
        $page->onSortChanged($ids[249], 'Todo', $ids);
    };
    timeBoardOperation('Swap two neighbors in a 500-card list', $swap);
    expect(Task::ordered()->pluck('id')->map(fn ($id) => (string) $id)->all())->toBe($ids);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $swap();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    fprintf(STDOUT, "SQL statements for the swap: %d\n", count($queries));
    expect(Task::ordered()->pluck('id')->map(fn ($id) => (string) $id)->all())->toBe($ids);
});
