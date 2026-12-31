<?php

namespace Jodeveloper\FilamentKanban\Concerns;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

trait HasEditRecordModal
{
    private ?Model $clickedRecord = null;

    public bool $disableEditModal = false;

    public ?array $editModalFormState = [];

    public null | int | string $editModalRecordId = null;

    protected string $editModalTitle = 'Edit Record';

    protected bool $editModalSlideOver = false;

    protected string $editModalWidth = '2xl';

    protected string $editModalSaveButtonLabel = 'Save';

    protected string $editModalCancelButtonLabel = 'Cancel';

    public function mount(): void
    {
        $this->form->fill();
    }

    public function openKanbanRecord(int | string $recordId): void
    {
        if ($this->disableEditModal) {
            return;
        }

        // Populate the existing click hook on the server without embedding full models in the board HTML.
        $this->clickedRecord = $this->getEloquentQuery()->findOrFail($recordId);
        $this->recordClicked($recordId, $this->clickedRecord->toArray());
    }

    public function recordClicked(int | string $recordId, array $data): void
    {
        if ($this->disableEditModal) {
            return;
        }

        $this->editModalRecordId = $recordId;

        /**
         * todo - the following line is a hacky fix
         * figure why sometimes form schema is created before this
         * method when a RichText is present in the form schema
         **/
        $this->form($this->form);
        $this->form->fill($this->getEditModalRecordData($recordId, $data));

        $this->dispatch('open-modal', id: 'kanban--edit-record-modal');
    }

    public function editModalFormSubmitted(): void
    {
        if ($this->disableEditModal || $this->editModalRecordId === null) {
            return;
        }

        $this->editRecord($this->editModalRecordId, $this->form->getState(), $this->editModalFormState);

        $this->editModalRecordId = null;
        $this->form->fill();

        $this->dispatch('close-modal', id: 'kanban--edit-record-modal');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->getEditModalFormSchema($this->editModalRecordId))
            ->statePath('editModalFormState')
            ->model($this->editModalRecordId !== null ? $this->resolveEditRecord($this->editModalRecordId) : static::$model);
    }

    private function resolveEditRecord(int | string $recordId): Model
    {
        if ($this->clickedRecord && (string) $this->clickedRecord->getKey() === (string) $recordId) {
            return $this->clickedRecord;
        }

        return $this->getEloquentQuery()->findOrFail($recordId);
    }

    protected function getEditModalRecordData(int | string $recordId, array $data): array
    {
        return $this->resolveEditRecord($recordId)->toArray();
    }

    protected function editRecord(int | string $recordId, array $data, array $state): void
    {
        $this->getEloquentQuery()->findOrFail($recordId)->update($data);
    }

    protected function getEditModalFormSchema(null | int | string $recordId): array
    {
        return [
            TextInput::make(static::$recordTitleAttribute),
        ];
    }

    protected function getEditModalTitle(): string
    {
        return $this->editModalTitle === 'Edit Record' ? __('filament-kanban::board.edit') : $this->editModalTitle;
    }

    protected function getEditModalSlideOver(): bool
    {
        return $this->editModalSlideOver;
    }

    protected function getEditModalWidth(): string
    {
        return $this->editModalWidth;
    }

    protected function getEditModalSaveButtonLabel(): string
    {
        return $this->editModalSaveButtonLabel === 'Save' ? __('filament-kanban::board.save') : $this->editModalSaveButtonLabel;
    }

    protected function getEditModalCancelButtonLabel(): string
    {
        return $this->editModalCancelButtonLabel === 'Cancel' ? __('filament-kanban::board.cancel') : $this->editModalCancelButtonLabel;
    }
}
