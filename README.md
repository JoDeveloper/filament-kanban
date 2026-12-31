# Filament Kanban

[![Latest version](https://img.shields.io/packagist/v/jodeveloper/filament-kanban.svg?label=Packagist)](https://packagist.org/packages/jodeveloper/filament-kanban)
[![Downloads](https://img.shields.io/packagist/dt/jodeveloper/filament-kanban.svg)](https://packagist.org/packages/jodeveloper/filament-kanban/stats)
[![Tests](https://github.com/JoDeveloper/filament-kanban/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/JoDeveloper/filament-kanban/actions/workflows/run-tests.yml)
[![Filament 4.1+ and 5](https://img.shields.io/badge/Filament-4.1%2B%20%7C%205-f59e0b)](https://github.com/JoDeveloper/filament-kanban#installation)
[![MIT license](https://img.shields.io/packagist/l/jodeveloper/filament-kanban.svg)](https://github.com/JoDeveloper/filament-kanban/blob/main/LICENSE.md)

Turn an Eloquent model into a Kanban page in your Filament panel. Search by title or assignee, move a card with the keyboard or drag it between columns, and edit it without leaving the board.

![A four-column product roadmap with labels, assignees, due dates and live counts](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/kanban.jpg)

[Dark mode and Arabic RTL](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/dark.jpg) · [Mobile search](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/mobile.jpg) · [Before and after](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/compare.jpg) · [Release notes](https://github.com/JoDeveloper/filament-kanban/releases)

Cards start with a title. Opt into the [metadata shown above](#card-metadata) and switch between comfortable and compact views. Search runs in the browser and updates the counts in each column. Use the **Move card** menu to change status without dragging. Add [persistent sorting](#persistent-sorting-with-spatie) to move cards up and down within a column.

## Installation

```bash
composer require jodeveloper/filament-kanban
php artisan filament:assets
```

The package ships compiled CSS and JavaScript. Include `filament:assets` in your deployment after each update. An existing panel with page discovery needs no extra plugin registration.

| Tested panel | Livewire | Laravel |
| --- | --- | --- |
| Filament 4.1+ (4.x) | 3.6+ (3.x) | 12 |
| Filament 5 | 4 | 13 |

The package requires PHP 8.2+ and allows Laravel 11.28, 12 and 13. Your framework and other dependencies may require a newer PHP version. See the [upgrade notes](#upgrade-notes) if you already have a board.

## Create a board

The board needs an Eloquent model with a status attribute and a title attribute. The default attribute names are `status` and `title`. Statuses can be backed by a string enum using the supplied trait.

```php
<?php

namespace App\Enums;

use Jodeveloper\FilamentKanban\Concerns\IsKanbanStatus;

enum TaskStatus: string
{
    use IsKanbanStatus;

    case Backlog = 'backlog';
    case InProgress = 'in_progress';
    case Done = 'done';
}
```

Optionally cast the status on `App\Models\Task` to the enum.

```php
protected function casts(): array
{
    return [
        'status' => \App\Enums\TaskStatus::class,
    ];
}
```

Generate a board page.

```bash
php artisan make:kanban TasksKanbanBoard
```

Set the model and enum on the generated page.

```php
<?php

namespace App\Filament\Pages;

use App\Enums\TaskStatus;
use App\Models\Task;
use Jodeveloper\FilamentKanban\Pages\KanbanBoard;

class TasksKanbanBoard extends KanbanBoard
{
    protected static string $model = Task::class;

    protected static string $statusEnum = TaskStatus::class;
}
```

If your panel does not discover pages, add `TasksKanbanBoard::class` to its `pages()` list. The stored values must match the enum values.

## Customize the board

### Attribute names

Set these static properties when your model uses different columns.

```php
protected static string $recordTitleAttribute = 'name';

protected static string $recordStatusAttribute = 'workflow_state';
```

### Status labels and icons

`IsKanbanStatus` uses each enum value as the column ID and title. Override `getTitle()` to provide translated or friendlier labels. To add an icon or color, override the page's `statuses()` method and return the status arrays expected by the views.

```php
use Illuminate\Support\Collection;

protected function statuses(): Collection
{
    return collect([
        ['id' => 'backlog', 'title' => 'Backlog', 'icon' => 'heroicon-o-inbox', 'color' => 'slate'],
        ['id' => 'in_progress', 'title' => 'In progress', 'icon' => 'heroicon-o-clock', 'color' => 'teal'],
        ['id' => 'done', 'title' => 'Done', 'icon' => 'heroicon-o-check-circle', 'color' => 'violet'],
    ]);
}
```

### Card metadata

Override `getRecordMetadata()` to show optional details on a card. Supported keys are `identifier`, `label`, `color`, `assignee`, and `date`.

```php
use Illuminate\Database\Eloquent\Model;

protected function getRecordMetadata(Model $record): array
{
    return [
        'identifier' => $record->code,
        'label' => $record->category,
        'color' => 'violet',
        'assignee' => $record->assignee?->name,
        'date' => $record->due_at?->format('M j'),
    ];
}
```

Return only the details you want to show. Blade escapes these values. Both columns and labels accept `slate`, `blue`, `amber`, `teal`, `violet`, and `rose`. For the example above, eager load the `assignee` relationship in `getEloquentQuery()` and cast `due_at` to a date.

Search matches titles and supplied metadata, including details hidden in compact mode. Clearing the search restores the full board. Moving a filtered card retains the order of the other cards.

### Edit modal

The edit modal is enabled by default and shows a text input for the title. Override the schema for your model.

```php
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

protected function getEditModalFormSchema(null | int | string $recordId): array
{
    return [
        TextInput::make('title')->required(),
        Select::make('priority')->options([
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High',
        ]),
    ];
}
```

Set `public bool $disableEditModal = true` on the page to remove card editing. You can also override `editRecord()`, `getEditModalTitle()`, `getEditModalWidth()`, `getEditModalSlideOver()`, and the save/cancel label methods for custom behavior or presentation. Keep record lookups within the board's authorized query when overriding save behavior.

### Query and custom status logic

Override `getEloquentQuery()` when the page should only show records in a tenant or other scope. The board uses this query for loading records, resolving edits, changing status, and checking sortable IDs. Restrict the query to records the current user can manage. Enforce any extra per-action policies in your callbacks. Hiding a button or filtering the rendered list alone does not enforce access control. You can also override `records()` or `statuses()` when the default model query or enum list does not fit your workflow.

If you override `onStatusChanged()` or `onSortChanged()` to add behavior, call the parent method to retain the default persistence and validation.

```php
public function onStatusChanged(
    int | string $recordId,
    string $status,
    array $fromOrderedIds,
    array $toOrderedIds,
): void {
    parent::onStatusChanged($recordId, $status, $fromOrderedIds, $toOrderedIds);
}

public function onSortChanged(int | string $recordId, string $status, array $orderedIds): void
{
    parent::onSortChanged($recordId, $status, $orderedIds);
}
```

The ID arrays describe the client-side order after the move. For a status change, the destination must exist on the board. A nonempty sort or destination list must include the moved card exactly once. The board checks every ID in that list against its query before calling Spatie's `setNewOrder()`. Preserve these checks in custom callbacks. An empty list is supported for status-only updates.

### Persistent sorting with Spatie

Install [Spatie Eloquent Sortable](https://github.com/spatie/eloquent-sortable), implement `Spatie\EloquentSortable\Sortable` on your model, and use `SortableTrait`. The package then orders records by Spatie's `order_column` when the model exposes the `ordered()` scope and persists drag/drop and move-menu ordering.

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;

class Task extends Model implements Sortable
{
    use SortableTrait;
}
```

Add the integer `order_column` to your model’s table if it is missing. With no sorting integration, the board persists status changes only. For tenant-specific boards, apply the tenant scope in `getEloquentQuery()` and enforce any additional permissions in the page or callbacks.

## RTL and translations

The package includes English and Arabic strings for its board controls and dialogs. Set the application or panel locale to `ar` to use the Arabic translations. The host Filament panel remains responsible for setting document direction to RTL. Status titles and metadata come from your application and should be translated there as needed.

## Views and assets

You can customize views for every board by publishing the package views with this command.

```bash
php artisan vendor:publish --tag=filament-kanban-views
```

Published views become application-owned overrides. Review them against the package's `resources/views` when upgrading because old copies do not receive package updates automatically. For a single page, you can instead override `$view`, `$headerView`, `$recordView`, `$statusView`, or `$scriptsView` with your own Blade view names.

The main view uses the registered Alpine component for search, density, and moving cards. The default `$scriptsView` enables drag and drop. For custom views, keep the list’s `data-status-id` and each card’s primary key as the `id` on its root element. The page’s `$view` property is an instance property. The other view names are static.

## Upgrade notes

When upgrading an existing installation, follow these steps.

1. Update the dependency with `composer require jodeveloper/filament-kanban:^1.1` if your existing constraint excludes 1.1, or `composer update jodeveloper/filament-kanban` otherwise.
2. Run `php artisan filament:assets` and deploy the refreshed `public` assets with the application.
3. Review any published package views and custom scripts against the current files under `resources/views` and merge needed changes into your overrides.
4. Confirm your board declares `$model` and `$statusEnum`. If a custom card view opens the edit modal, use the current ID-based `openKanbanRecord()` action.
5. If you customize metadata, move, sort, or edit callbacks, review their signatures and preserve the default status and ordering checks.

## Performance

The default board groups records in one pass. A standard Spatie sort checks all submitted IDs against the board query, then skips the unchanged beginning and end of the list. The search index reuses card text until the card changes.

| Local server benchmark | 1.0.2 | 1.1.0 |
| --- | ---: | ---: |
| Group 2,000 cards into 8 columns | 80.52 ms | 4.20 ms |
| Swap adjacent cards in a 500-card column | 33.59 ms | 0.67 ms |
| SQL statements for that swap | 500 | 3 |
| Mount and render 500 title-only cards with Livewire | 45.09 ms | 30.23 ms |

These are medians on PHP 8.4 with OPcache, Filament 4 and in-memory SQLite. The last row includes the server render. Browser paint, network time, and your application's queries can change the result. See the [benchmark and reproduction steps](https://github.com/JoDeveloper/filament-kanban/tree/main/benchmarks).

## Testing

From a fresh checkout, install dependencies, run the checks, and rebuild the distributable assets before committing frontend changes.

```bash
composer install
composer test
composer analyse
npm ci
npm test
npm run build
```

### Verify fresh installs from Packagist

Run `./scripts/verify-filament-installs.sh` with PHP 8.4 and Composer 2.9 or newer. It installs Kanban 1.1.0 in two temporary projects, one with Laravel 12 and Filament 4 and one with Laravel 13 and Filament 5. Each starts without a lock file. The script checks Composer advisories, platform requirements and board autoloading, then removes the temporary projects.

The default run uses stable releases. To test the [OpenSpout 4.x fix](https://github.com/openspout/openspout/pull/549) at its merge commit, run `./scripts/verify-filament-installs.sh --candidate`. This option only affects the temporary projects.

CI checks stable installs separately from the PHP tests. While OpenSpout 4.33.2 is the newest stable 4.x release, the PHP tests use the fixed merge commit. A failed stable install still fails the workflow. Both jobs keep Composer advisory checks enabled.

## Credits

- [Mo Khosh](https://github.com/mokhosh), author of the [original Filament Kanban package](https://github.com/mokhosh/filament-kanban) that this fork builds on
- [David Vincent](https://github.com/invaders-xx), whose [filament-kanban-board](https://github.com/invaders-xx/filament-kanban-board) influenced the original structure
- [All contributors](https://github.com/JoDeveloper/filament-kanban/graphs/contributors)

## License

The MIT License (MIT). See [LICENSE.md](https://github.com/JoDeveloper/filament-kanban/blob/main/LICENSE.md).
