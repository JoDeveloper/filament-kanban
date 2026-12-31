# Filament Kanban

Add a Kanban board page to a Filament panel. The board loads Eloquent records, groups them by status, and provides search, compact display, status moves, and an edit modal. Optional Spatie Eloquent Sortable support enables persistent ordering.

This package is a maintained version of [filament-kanban by Mo Khosh](https://github.com/mokhosh/filament-kanban). The original package and contributors deserve credit for the core idea and structure.

![Product roadmap with optional metadata](images/board.jpg)

## Requirements and installation

The package requires PHP 8.2 or newer and allows Laravel 11.28+, 12, or 13. The selected framework and dependencies may require a newer PHP version. The test matrix pairs Filament 4.1+ with Livewire 3.6+ on Laravel 12 and Filament 5 with Livewire 4 on Laravel 13.

Install it with Composer.

```bash
composer require jodeveloper/filament-kanban
```

The package registers its JavaScript and CSS with Filament. After installing or updating the package, publish the current Filament assets with this command.

```bash
php artisan filament:assets
```

If you use a deployment build that publishes Filament assets, include this command in that build. Clear cached views if you keep compiled views between deployments.

```bash
php artisan view:clear
```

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

Optionally cast the model attribute to the enum.

```php
protected function casts(): array
{
    return [
        'status' => TaskStatus::class,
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

Register the page with your Filament panel if it is not already discovered by your panel configuration. The board uses the panel's normal access and navigation setup.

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

Override `getEloquentQuery()` when the page should only show records in a tenant or other scope. The same query is used for board records and edit lookups. You can also override `records()` or `statuses()` when the default model query or enum list does not fit your workflow.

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

The ID arrays describe the client-side order after the move. The default implementation validates the destination status and confirms submitted order IDs belong to the board query before calling Spatie's `setNewOrder()`. If you replace the default callbacks, preserve these checks. The default status callback updates the moved record's status.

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

1. Update the dependency with `composer update jodeveloper/filament-kanban` (or update your application dependencies as usual).
2. Run `php artisan filament:assets` and deploy the refreshed `public` assets with the application.
3. Review any published package views and custom scripts against the current files under `resources/views` and merge needed changes into your overrides.
4. Confirm your board declares `$model` and `$statusEnum`. If a custom card view opens the edit modal, use the current ID-based `openKanbanRecord()` action.
5. If you customize metadata, move, sort, or edit callbacks, review their signatures and preserve the default status and ordering checks.

Examples in older releases or videos may use earlier Filament APIs, embed model data in click handlers, or implement sorting callbacks that query the model directly. Treat those as historical examples and adapt them to the current signatures and access scopes documented above.

## Historical tutorials and examples

The following video tutorials were recorded against version 1.x and show older APIs. They can provide background, but their code should not be copied as-is into a current installation. The images below are also older examples.

- [Older customized board](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/client-kanban.png)
- [Older edit modal](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/client-edit.png)
- [Older progress indicator](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/prospect-kanban.png)
- [Older board example by @Log1x](https://raw.githubusercontent.com/JoDeveloper/filament-kanban/main/images/organizer-board.png)

- [Part 1: Basic setup](https://www.youtube.com/watch?v=GquNTj50E78)
- [Part 2: Sorting records with Spatie Eloquent Sortable](https://www.youtube.com/watch?v=ySPx13VZ35s)
- [Part 3: Multiple boards and customizations](https://www.youtube.com/watch?v=Pk-yZIrHTiQ)
- [Part 4: Create and edit actions](https://www.youtube.com/watch?v=QZP57DBtXrU)
- [Part 5: Customize views](https://www.youtube.com/watch?v=RF6-2hern08)
- [Part 6: Customize the theme](https://www.youtube.com/watch?v=hyhmEIoWqTg)
- [Part 7: Custom views per board](https://www.youtube.com/watch?v=WddCaqyE0D0)

Example applications include [Kanban Example](https://github.com/JoDeveloper/filament-kanban-example) and [Kanban Todo](https://github.com/JoDeveloper/filament-kanban-todo).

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

## Credits

- [Mo Khosh](https://github.com/mokhosh), whose original package this work builds on
- [David Vincent](https://github.com/invaders-xx), whose [filament-kanban-board](https://github.com/invaders-xx/filament-kanban-board) influenced the original structure
- [All contributors](../../contributors)

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
