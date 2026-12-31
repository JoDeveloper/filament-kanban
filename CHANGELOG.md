# Changelog

All notable changes to `filament-kanban` will be documented in this file.

## 1.1.0 - 2026-12-31

### Added

- Refreshed Kanban board UI with client-side card search, compact density, status icons, and a move-card dialog.
- Optional card metadata for identifier, label, assignee, and date.
- English and Arabic translations for board controls and dialogs.
- Filament 5 and Livewire 4 compatibility alongside Filament 4 and Livewire 3.

### Changed

- Card edit requests now send the record ID instead of embedding full model data in each card.
- Default moves check the destination status and validate IDs against the board query before saving an order.
- Package JavaScript and CSS are registered as Filament assets. Run `php artisan filament:assets` after installing or updating.
- Developer dependencies and CI configuration now target Laravel 12 and 13.

### Performance

- Group cards in a single pass and reuse icons when rendering the board.
- Cache search text in the browser and refresh it when Livewire changes a card.
- Skip unchanged positions at both ends of a Spatie sort. An adjacent swap in a 500-card column used 3 SQL statements, down from 500.
- In the [Filament 4 benchmark](https://github.com/JoDeveloper/filament-kanban/tree/1.1.0/benchmarks), grouping 2,000 cards took 4.20 ms instead of 80.52 ms. A full Livewire mount and render of 500 title-only cards took 30.23 ms instead of 45.09 ms.

### Upgrade notes

- Review published Blade overrides against the current package views and merge any desired changes because published copies are not updated automatically.
- Rebuild and deploy Filament assets with `php artisan filament:assets`.
- Custom status and sort callbacks should validate statuses and resolve submitted record IDs through the board's authorized query before persisting changes.
- Review custom card edit actions and call `openKanbanRecord()` with the record ID.

[Compare 1.0.2 and 1.1.0](https://github.com/JoDeveloper/filament-kanban/compare/1.0.2...1.1.0)

## 1.0.2 - 2025-10-08

**Full Changelog**: https://github.com/JoDeveloper/filament-kanban/compare/1.0.1...1.0.2

## 1.0.1 - 2025-10-08

**Full Changelog**: https://github.com/JoDeveloper/filament-kanban/compare/1.0...1.0.1

## v2.11.0 - 2025-07-19

### What's Changed in v2.11.0

* Bump dependabot/fetch-metadata from 2.3.0 to 2.4.0 by @dependabot[bot] in [https://github.com/Jodeveloper/filament-kanban/pull/77](https://github.com/Jodeveloper/filament-kanban/pull/77)
* fix: fixed method signatures by @chinmaypurav in [https://github.com/Jodeveloper/filament-kanban/pull/80](https://github.com/Jodeveloper/filament-kanban/pull/80)
* Bump stefanzweifel/git-auto-commit-action from 5 to 6 by @dependabot[bot] in [https://github.com/Jodeveloper/filament-kanban/pull/78](https://github.com/Jodeveloper/filament-kanban/pull/78)
* Fix issue #81 by @bencarlson in [https://github.com/Jodeveloper/filament-kanban/pull/82](https://github.com/Jodeveloper/filament-kanban/pull/82)

### New Contributors for v2.11.0

* @chinmaypurav made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/80](https://github.com/Jodeveloper/filament-kanban/pull/80)
* @bencarlson made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/82](https://github.com/Jodeveloper/filament-kanban/pull/82)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.10.0...v2.11.0](https://github.com/Jodeveloper/filament-kanban/compare/v2.10.0...v2.11.0)

## v2.10.0 - 2025-03-09

### What's Changed in v2.10.0

* Support Laravel v12
* Make date diffing absolute
* Bump dependabot/fetch-metadata from 1.6.0 to 2.0.0 by @dependabot in [https://github.com/Jodeveloper/filament-kanban/pull/27](https://github.com/Jodeveloper/filament-kanban/pull/27)
* Merge 2.x changes by @mokhosh in [https://github.com/Jodeveloper/filament-kanban/pull/32](https://github.com/Jodeveloper/filament-kanban/pull/32)
* Bump aglipanci/laravel-pint-action from 2.3.1 to 2.4 by @dependabot in [https://github.com/Jodeveloper/filament-kanban/pull/34](https://github.com/Jodeveloper/filament-kanban/pull/34)
* Bump dependabot/fetch-metadata from 2.0.0 to 2.1.0 by @dependabot in [https://github.com/Jodeveloper/filament-kanban/pull/37](https://github.com/Jodeveloper/filament-kanban/pull/37)
* Bump dependabot/fetch-metadata from 2.1.0 to 2.2.0 by @dependabot in [https://github.com/Jodeveloper/filament-kanban/pull/48](https://github.com/Jodeveloper/filament-kanban/pull/48)
* docs: Update README.md by @Dipesh79 in [https://github.com/Jodeveloper/filament-kanban/pull/67](https://github.com/Jodeveloper/filament-kanban/pull/67)
* Bump dependabot/fetch-metadata from 2.2.0 to 2.3.0 by @dependabot in [https://github.com/Jodeveloper/filament-kanban/pull/68](https://github.com/Jodeveloper/filament-kanban/pull/68)
* Bump aglipanci/laravel-pint-action from 2.4 to 2.5 by @dependabot in [https://github.com/Jodeveloper/filament-kanban/pull/69](https://github.com/Jodeveloper/filament-kanban/pull/69)

### New Contributors for v2.10.0

* @mokhosh made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/32](https://github.com/Jodeveloper/filament-kanban/pull/32)
* @Dipesh79 made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/67](https://github.com/Jodeveloper/filament-kanban/pull/67)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.7.0...v2.10.0](https://github.com/Jodeveloper/filament-kanban/compare/v2.7.0...v2.10.0)

## v2.9.0 - 2024-10-01

### What's Changed in v2.9.0

* Allow custom stub file to be used for board. by @Cybrarist in [https://github.com/Jodeveloper/filament-kanban/pull/58](https://github.com/Jodeveloper/filament-kanban/pull/58)

### New Contributors for v2.9.0

* @Cybrarist made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/58](https://github.com/Jodeveloper/filament-kanban/pull/58)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.8.0...v2.9.0](https://github.com/Jodeveloper/filament-kanban/compare/v2.8.0...v2.9.0)

## v2.8.0 - 2024-04-08

### What's Changed in v2.8.0

* Add edit modal slideover option by @ryanmortier in [https://github.com/Jodeveloper/filament-kanban/pull/31](https://github.com/Jodeveloper/filament-kanban/pull/31)

### New Contributors for v2.8.0

* @ryanmortier made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/31](https://github.com/Jodeveloper/filament-kanban/pull/31)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.7.0...v2.8.0](https://github.com/Jodeveloper/filament-kanban/compare/v2.7.0...v2.8.0)

## v2.7.0 - 2024-03-12

### What's Changed in v2.7.0

* Add Laravell 11 support by @mokhosh and @gnovaro in [https://github.com/Jodeveloper/filament-kanban/pull/24](https://github.com/Jodeveloper/filament-kanban/pull/24)

### New Contributors for v2.7.0

* @gnovaro made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/24](https://github.com/Jodeveloper/filament-kanban/pull/24)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.6.1...v2.7.0](https://github.com/Jodeveloper/filament-kanban/compare/v2.6.1...v2.7.0)

## v2.6.1 - 2024-03-07

### What's Changed in v2.6.1

* Fix the overflow hidden styling by @hussain4real in [https://github.com/Jodeveloper/filament-kanban/pull/21](https://github.com/Jodeveloper/filament-kanban/pull/21)

### New Contributors for v2.6.1

* @hussain4real made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/21](https://github.com/Jodeveloper/filament-kanban/pull/21)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.6.0...v2.6.1](https://github.com/Jodeveloper/filament-kanban/compare/v2.6.0...v2.6.1)

## v2.6.0 - 2024-03-07

### What's Changed in v2.6.0

* Update KanbanBoard to not require a status property by @brenjt in [https://github.com/Jodeveloper/filament-kanban/pull/20](https://github.com/Jodeveloper/filament-kanban/pull/20)
* Add getEloquentQuery in queries by @aislandener in [https://github.com/Jodeveloper/filament-kanban/pull/19](https://github.com/Jodeveloper/filament-kanban/pull/19)

### New Contributors for v2.6.0

* @brenjt made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/20](https://github.com/Jodeveloper/filament-kanban/pull/20)
* @aislandener made their first contribution in [https://github.com/Jodeveloper/filament-kanban/pull/19](https://github.com/Jodeveloper/filament-kanban/pull/19)

**Full Changelog**: [https://github.com/Jodeveloper/filament-kanban/compare/v2.5.0...v2.6.0](https://github.com/Jodeveloper/filament-kanban/compare/v2.5.0...v2.6.0)

## v2.5.0 - 2024-03-06

Save relationships too when saving a record.

## v2.4.0 - 2024-02-28

* Allow int backed enums to be used as status enum
* Fixes #15
* Fixes #12

## v2.3.0 - 2024-02-25

* fixes [https://github.com/Jodeveloper/filament-kanban/issues/14](https://github.com/Jodeveloper/filament-kanban/issues/14)
* deprecate has recent update indication trait

## v2.2.0 - 2024-02-15

* fix animations not working
* fix cursor while grabbing

## fix the stub - 2024-02-09

the stub now reflects latest changes

## v2.1.0 - 2024-02-09

* $model and $statusEnum cannot be `null`
* add `HasRecentUpdateIndication` trait

## Version 2.x 🎉 - 2024-02-08

### Big update with breaking changes (Part 1)

* I've added tests. It was a challenge as there is very little resources on how to test FilamentPHP packages 😎
* We now pass the whole `Model` to the views. So, you don't need to define the data you need to use. Just use them.
* You now tell us which `Model` you're managing on this Kanban board, and we do most things for you. You don't have to override any methods. This includes loading records, updating them, sorting them, editing them, etc.
* We now include a text input for editing the title in the edit form by default.

Imagine if you had this:

```php
<?php

namespace App\Filament\Pages;

use App\Enums\UserStatus;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jodeveloper/FilamentKanban\Pages\KanbanBoard;

class UserDashboard extends KanbanBoard
{
    protected function statuses(): Collection
    {
        return UserStatus::statuses();
    }

    protected function records(): Collection
    {
        return User::ordered()->get();
    }

    public function onStatusChanged(int $recordId, string $status, array $fromOrderedIds, array $toOrderedIds): void
    {
        User::find($recordId)->update(['status' => $status]);

        User::setNewOrder($toOrderedIds);
    }

    public function onSortChanged(int $recordId, string $status, array $orderedIds): void
    {
        User::find($recordId)->touch('updated_at');
        
        User::setNewOrder($orderedIds);
    }

    protected function getEditModalFormSchema(null|int $recordId): array
    {
        return [
            TextInput::make('title'),
        ];
    }

    protected function getEditModalRecordData($recordId, $data): array
    {
        return User::find($recordId)->toArray();
    }

    protected function editRecord($recordId, array $data, array $state): void
    {
        User::find($recordId)->update([
            'title' => $data['title']
        ]);
    }

    protected function additionalRecordData(Model $record): Collection
    {
        return collect([
            'deficiencies' => $record->deficiencies,
        ]);
    }
}
















```
Now you can have just this:

```php
use App\Enums\UserStatus;
use App\Models\User;
use Jodeveloper/FilamentKanban\Pages\KanbanBoard;

class UserDashboard extends KanbanBoard
{
    protected static ?string $model = User::class;
    protected static ?string $statusEnum = UserStatus::class;
}
















```
## Version 2.0.0 🎉 - 2024-02-07

### Big update with breaking changes

* I've added tests. It was a challenge as there is very little resources on how to test FilamentPHP packages 😎
* We now pass the whole `Model` to the views. So, you don't need to define the data you need to use. Just use them.
* You now tell us which `Model` you're managing on this Kanban board, and we do most things for you. You don't have to override any methods. This includes loading records, updating them, sorting them, editing them, etc.
* We now include a text input for editing the title in the edit form by default.

Imagine if you had this:

```php
<?php

namespace App\Filament\Pages;

use App\Enums\UserStatus;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Jodeveloper/FilamentKanban\Pages\KanbanBoard;

class UserDashboard extends KanbanBoard
{
    protected function statuses(): Collection
    {
        return UserStatus::statuses();
    }

    protected function records(): Collection
    {
        return User::ordered()->get();
    }

    public function onStatusChanged(int $recordId, string $status, array $fromOrderedIds, array $toOrderedIds): void
    {
        User::find($recordId)->update(['status' => $status]);

        User::setNewOrder($toOrderedIds);
    }

    public function onSortChanged(int $recordId, string $status, array $orderedIds): void
    {
        User::find($recordId)->touch('updated_at');
        
        User::setNewOrder($orderedIds);
    }

    protected function getEditModalFormSchema(null|int $recordId): array
    {
        return [
            TextInput::make('title'),
        ];
    }

    protected function getEditModalRecordData($recordId, $data): array
    {
        return User::find($recordId)->toArray();
    }

    protected function editRecord($recordId, array $data, array $state): void
    {
        User::find($recordId)->update([
            'title' => $data['title']
        ]);
    }

    protected function additionalRecordData(Model $record): Collection
    {
        return collect([
            'deficiencies' => $record->deficiencies,
        ]);
    }
}

















```
Now you can have just this:

```php
use App\Enums\UserStatus;
use App\Models\User;
use Jodeveloper/FilamentKanban\Pages\KanbanBoard;

class UserDashboard extends KanbanBoard
{
    protected static ?string $model = User::class;
    protected static ?string $statusEnum = UserStatus::class;
}

















```
## v1.11.0 - 2024-01-30

now you can customize views per kanban board

## dark mode + other goodies - 2024-01-20

* dark mode
* modernize the looks
* embellishments for status titles
* bottom padding for scrollbar
* make status columns full hight for easier drag and drop
* add visual feedback to records that "just updated"

## hacky fix to the actual issue - 2024-01-19

the previous attempt at fixing the issue with form that have a rich editor in them wasn't addressing the actual issue.

the issue is that when you have a working rich editor in the form, sometimes the form schema is created before the click record action is handled, which makes the form use the obsolete `$editModalRecordId`.

the form didn't have an issue before adding `mount` with `$form->fill()` only because the rich editor was broken.
and when you fix it by adding the `mount` method, it starts messing up the flow. if you don't set the `$editModalRecordId` to null you might feel like you're avoiding some issues, but the form is using old `$editModalRecordId` for building schema.

here I've manually triggered a schema creation inside the click handler to fix the issue, but i don't like it.

would appreciate if you have better solutions.

## fix edit modal not receving record id after updating another model if a richtext is present - 2024-01-19

this was a weird one.

if you have a `RichText` in your form schema, and you update one of the records, the next time you click on a card the form won't receive the `recordId` in `getEditModalFormSchema`.

this fixes it.

hopefully not introducing any regression. i set the record id to `null` as a safety measure anyway.

## fix rich editor not being filled in modal - 2024-01-19

fix `Livewire property ['editModalFormState...'] cannot be found on component: ['...']`

## v1.8.0 - 2023-12-29

Two fixes by [https://github.com/Log1x](https://github.com/Log1x)
🩹 Fix nullable state property
🩹 Fix sorting when using SPA mode

## v1.7.0 - 2023-12-02

only describe additional data if you dont want to override the defaults

## v1.6.0 - 2023-12-02

use enum value as status if the property on model has been cast to an enum

## v1.5.0 - 2023-12-02

use enum value for id to allow backed enum casts on models

## v1.4.0 - 2023-11-30

make assets publishable

## v1.3.0 - 2023-11-30

update stubs

## v1.2.0 - 2023-11-30

add a way to disable edit modal

## v1.1.0 - 2023-11-30

add sorting and ordering

## 1.0.0 - 202X-XX-XX

* initial release
