<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Jodeveloper\FilamentKanban\Tests\Enums\TaskStatus;
use Jodeveloper\FilamentKanban\Tests\Models\Task;
use Jodeveloper\FilamentKanban\Tests\Models\UlidTask;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoard;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoardWithMetadata;
use Jodeveloper\FilamentKanban\Tests\Pages\TestBoardWithUlidTask;
use Symfony\Component\HttpKernel\Exception\HttpException;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

it('renders the board controls and only the displayed fields from each model', function () {
    $task = Task::factory()->todo()->create(['title' => 'Write "release" notes']);

    actingAs($this->admin)->get(TestBoard::getUrl())
        ->assertOk()
        ->assertSee('Search cards')
        ->assertSee('Compact')
        ->assertSee('Move ' . $task->title)
        ->assertSee('Drop a card here')
        ->assertSee('openKanbanRecord(')
        ->assertDontSee('order_column')
        ->assertDontSee('fk-card-bottom');
});

it('renders escaped optional metadata and custom status styling', function () {
    $task = Task::factory()->todo()->create();

    livewire(TestBoardWithMetadata::class)
        ->assertSee('WEB-' . $task->id)
        ->assertSee('Planned')
        ->assertSeeHtml('data-color="rose"')
        ->assertSeeHtml('data-color="violet"')
        ->assertSee('<b>Design</b>')
        ->assertDontSeeHtml('<b>Design</b>')
        ->assertSee('Maya Chen')
        ->assertSee('Jan 20');
});

it('uses the configured locale for the toolbar and both dialogs', function () {
    app()->setLocale('ar');

    livewire(TestBoard::class)
        ->assertSee('البحث في البطاقات')
        ->assertSee('نقل البطاقة')
        ->assertSee('تعديل السجل')
        ->assertSee('حفظ');
});

it('opens and saves through the id-only card action', function (string $model, string $page) {
    $task = $model::factory()->todo()->create();

    livewire($page)
        ->call('openKanbanRecord', (string) $task->getKey())
        ->assertDispatched('open-modal', id: 'kanban--edit-record-modal')
        ->assertSet('editModalFormState.title', $task->title)
        ->set('editModalFormState.title', 'Release review')
        ->call('editModalFormSubmitted')
        ->assertDispatched('close-modal', id: 'kanban--edit-record-modal')
        ->assertSet('editModalRecordId', null);

    expect($task->fresh()->title)->toBe('Release review');
})->with([
    'integer' => [Task::class, TestBoard::class],
    'ULID' => [UlidTask::class, TestBoardWithUlidTask::class],
]);

it('keeps the form open on validation errors', function () {
    $task = Task::factory()->todo()->create();

    livewire(TestBoard::class)
        ->call('openKanbanRecord', $task->id)
        ->set('editModalFormState.title', '')
        ->call('editModalFormSubmitted')
        ->assertHasErrors(['editModalFormState.title' => 'required'])
        ->assertNotDispatched('close-modal');

    expect($task->fresh()->title)->toBe($task->title);
});

it('honors disabled editing while retaining move controls', function () {
    $task = Task::factory()->todo()->create();

    livewire(TestBoard::class)
        ->set('disableEditModal', true)
        ->assertDontSee('openKanbanRecord(')
        ->assertSee('Move ' . $task->title)
        ->call('openKanbanRecord', $task->id)
        ->call('recordClicked', $task->id, [])
        ->assertNotDispatched('open-modal')
        ->assertSet('editModalRecordId', null);
});

it('rejects cards outside the board query', function () {
    $task = Task::factory()->create(['status' => TaskStatus::Done]);

    $board = livewire(TestBoardWithMetadata::class)->assertDontSee($task->title);

    expect(fn () => $board->instance()->openKanbanRecord($task->id))
        ->toThrow(ModelNotFoundException::class);
});

it('rejects a move to a status that is missing from the board', function () {
    $task = Task::factory()->todo()->create();
    $board = livewire(TestBoardWithMetadata::class)->instance();

    expect(fn () => $board->onStatusChanged($task->id, TaskStatus::Done->value, [], []))
        ->toThrow(HttpException::class);
    expect($task->fresh()->status)->toBe(TaskStatus::Todo);
});

it('checks ordering against the board query before writing any changes', function () {
    $task = Task::factory()->todo()->create();
    $hidden = Task::factory()->create(['status' => TaskStatus::Done]);
    $board = livewire(TestBoardWithMetadata::class)->instance();
    $ids = [$hidden->id, $task->id];

    expect(fn () => $board->onStatusChanged($task->id, TaskStatus::Doing->value, [], $ids))
        ->toThrow(HttpException::class);
    expect(fn () => $board->onSortChanged($task->id, TaskStatus::Todo->value, $ids))
        ->toThrow(HttpException::class);
    expect($task->fresh()->status)->toBe(TaskStatus::Todo)
        ->and($task->fresh()->order_column)->toBe(1)
        ->and($hidden->fresh()->order_column)->toBe(2);
});

it('accepts the string keys sent by the move controls', function () {
    $task = Task::factory()->todo()->create();
    $other = Task::factory()->create(['status' => TaskStatus::Doing]);

    livewire(TestBoardWithMetadata::class)
        ->dispatch('status-changed', (string) $task->id, TaskStatus::Doing->value, [], [(string) $other->id, (string) $task->id]);

    expect($task->fresh()->status)->toBe(TaskStatus::Doing)
        ->and($task->fresh()->order_column)->toBe(2)
        ->and($other->fresh()->order_column)->toBe(1);
});
