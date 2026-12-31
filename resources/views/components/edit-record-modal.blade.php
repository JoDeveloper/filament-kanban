<form id="kanban--edit-record-form" wire:submit.prevent="editModalFormSubmitted">
    <x-filament::modal
        id="kanban--edit-record-modal"
        :heading="$this->getEditModalTitle()"
        :slide-over="$this->getEditModalSlideOver()"
        :width="$this->getEditModalWidth()"
    >
        {{ $this->form }}

        <x-slot name="footer">
            <div class="fi-modal-footer-actions">
                <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="editModalFormSubmitted">
                    {{ $this->getEditModalSaveButtonLabel() }}
                </x-filament::button>

                <x-filament::button type="button" color="gray" x-on:click="close()">
                    {{ $this->getEditModalCancelButtonLabel() }}
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>
</form>
