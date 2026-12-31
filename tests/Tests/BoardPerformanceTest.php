<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Jodeveloper\FilamentKanban\Tests\Enums\TaskStatus;
use Jodeveloper\FilamentKanban\Tests\Models\Task;
use Jodeveloper\FilamentKanban\Tests\Models\UlidTask;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoard;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoardWithUlidTask;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('reads status once per task and retains original keys, order and empty columns', function () {
    $page = new class extends TestBoard
    {
        public Collection $items;

        protected function records(): Collection
        {
            return $this->items;
        }

        public function groups(): array
        {
            return $this->getViewData()['statuses']->pluck('records', 'id')->all();
        }
    };

    $task = new class extends Task
    {
        public int $reads = 0;

        public function getAttribute($key)
        {
            if ($key === 'status') {
                $this->reads++;
            }

            return parent::getAttribute($key);
        }
    };
    $task->setRawAttributes(['status' => 'Todo']);
    $second = clone $task;
    $other = (new Task)->setRawAttributes(['status' => 'Doing']);
    $page->items = collect([13 => $second, 6 => $other, 1 => $task]);

    expect($page->groups())->toBe(['Todo' => [13 => $second, 1 => $task], 'Doing' => [6 => $other], 'Done' => []])
        ->and($second->reads)->toBe(1)
        ->and($task->reads)->toBe(1);
    $page->items = collect();
    expect($page->groups())->toBe(['Todo' => [], 'Doing' => [], 'Done' => []]);
});

it('supports a custom status attribute and string values without an enum cast', function () {
    $page = new class extends TestBoard
    {
        protected static string $recordStatusAttribute = 'state';

        protected function records(): Collection
        {
            return collect([new Task(['state' => 'Doing']), new Task(['state' => 'Elsewhere'])]);
        }

        public function counts(): array
        {
            return $this->getViewData()['statuses']->map(fn ($status) => count($status['records']))->all();
        }
    };

    expect($page->counts())->toBe([0, 1, 0]);
});

it('continues to pass all records to custom column filters', function () {
    Task::factory()->todo()->create();
    Task::factory()->create(['status' => TaskStatus::Doing]);
    $page = new class extends TestBoard
    {
        protected function filterRecordsByStatus(Collection $records, array $status): array
        {
            return $status['id'] === 'Done' ? $records->all() : parent::filterRecordsByStatus($records, $status);
        }

        public function counts(): array
        {
            return $this->getViewData()['statuses']->map(fn ($status) => count($status['records']))->all();
        }
    };

    expect($page->counts())->toBe([1, 1, 2]);
});

it('only writes the changed span for adjacent moves', function (string $model, string $board) {
    $tasks = $model::factory(8)->todo()->create();
    $ids = array_map('strval', $tasks->modelKeys());
    [$ids[4], $ids[5]] = [$ids[5], $ids[4]];
    $page = new $board;
    $updates = 0;
    DB::listen(function ($event) use (&$updates) {
        if (str_starts_with(strtolower($event->sql), 'update ')) {
            $updates++;
        }
    });

    $page->onSortChanged($ids[4], 'Todo', $ids);
    expect($updates)->toBe(2)
        ->and(array_map('strval', $model::ordered()->get()->modelKeys()))->toBe($ids);

    $page->onSortChanged($ids[4], 'Todo', $ids);
    expect($updates)->toBe(2);
})->with([
    'integer keys' => [Task::class, TestBoard::class],
    'ULID keys' => [UlidTask::class, TestBoardWithUlidTask::class],
]);

it('normalizes gaps and moves to the correct destination offset', function () {
    $tasks = Task::factory(5)->todo()->create();
    $tasks[2]->update(['order_column' => 20]);
    $item = Task::factory()->create(['status' => TaskStatus::Doing]);
    $ids = [$tasks[0]->id, $tasks[1]->id, $item->id, $tasks[2]->id, $tasks[3]->id, $tasks[4]->id];

    (new TestBoard)->onStatusChanged($item->id, 'Todo', [], $ids);
    expect(Task::ordered()->pluck('id')->all())->toBe($ids)
        ->and(Task::ordered()->pluck('order_column')->all())->toBe(range(1, 6))
        ->and($item->fresh()->status)->toBe(TaskStatus::Todo);
});

it('rejects duplicate, malformed and noncanonical IDs before changing a status', function () {
    $task = Task::factory()->todo()->create();
    $page = new TestBoard;

    foreach ([[$task->id, (string) $task->id], [[$task->id]], ['0' . $task->id]] as $ids) {
        expect(fn () => $page->onStatusChanged($task->id, 'Doing', [], $ids))->toThrow(HttpException::class);
    }
    expect($task->fresh()->status)->toBe(TaskStatus::Todo);
});

it('rejects a supplied order that omits the moved card before writing', function () {
    [$task, $other] = Task::factory(2)->todo()->create();
    $page = new TestBoard;

    expect(fn () => $page->onStatusChanged($task->id, 'Doing', [], [$other->id]))->toThrow(HttpException::class);
    expect(fn () => $page->onSortChanged($task->id, 'Todo', [$other->id]))->toThrow(HttpException::class);
    expect($task->fresh()->status)->toBe(TaskStatus::Todo)
        ->and($other->fresh()->order_column)->toBe(2);
});

it('passes the full list to a custom single-argument ordering method', function () {
    $tasks = Task::factory(3)->todo()->create();
    $model = new class extends Model
    {
        protected $table = 'tasks';

        public static array $order;

        public static function setNewOrder(array $ids): void
        {
            self::$order = $ids;
        }
    };
    $page = new class extends TestBoard
    {
        protected static string $model;

        public function useModel(string $model): void
        {
            self::$model = $model;
        }
    };
    $page->useModel($model::class);
    $ids = [$tasks[0]->id, $tasks[2]->id, $tasks[1]->id];
    $page->onSortChanged($ids[1], 'Todo', $ids);

    expect($model::$order)->toBe($ids);
});
