import { cardIds, dropEvent, moveEvent } from './moves.js'

document.addEventListener('alpine:init', () => {
    Alpine.data('filamentKanban', () => {
        const sortables = new Map()
        let columns, observer, moveTarget

        return {
            query: '',
            compact: false,
            moving: null,
            sorting: false,

            init() {
                columns = this.$root.querySelector('[data-kanban-columns]')
                this.$watch('query', () => this.refresh(true))
                // Reapply search and bind new columns after a Livewire morph.
                observer = new MutationObserver(() => this.refresh())
                observer.observe(columns, {
                    childList: true, subtree: true, characterData: true,
                    attributeFilter: ['data-kanban-filtered'],
                })
                this.$nextTick(() => this.refresh())
            },

            destroy() {
                observer.disconnect()
                sortables.forEach(sortable => sortable.destroy())
                sortables.clear()
            },

            lists() {
                return Array.from(columns.querySelectorAll('[data-status-id]'))
            },

            refresh(revealMatch = false) {
                const term = this.query.trim().toLocaleLowerCase()
                const lists = this.lists()
                let firstMatch
                for (const [list, sortable] of sortables) {
                    if (!columns.contains(list)) {
                        sortable.destroy()
                        sortables.delete(list)
                    }
                }

                for (const list of lists) {
                    if (this.sorting && !sortables.has(list)) this.bindSorting(list)
                    let visible = 0
                    for (const card of list.children) {
                        if (!card.id || card.hidden) continue

                        const match = !term || card.textContent.replace(/\s+/g, ' ').toLocaleLowerCase().includes(term)
                        card.toggleAttribute('data-kanban-filtered', !match)
                        if (match) visible++
                    }
                    const column = list.closest('[data-kanban-column]') ?? list
                    if (visible && !firstMatch) firstMatch = column
                    const count = column.querySelector('[data-kanban-count]')
                    if (count && count.textContent !== String(visible)) count.textContent = visible
                }

                // After Livewire has rendered the destination, keep the moved card
                // visible and return keyboard focus to its new button.
                if (moveTarget) {
                    const target = moveTarget
                    moveTarget = null
                    const list = lists.find(list => list.dataset.statusId === target.status)
                    const card = list && Array.from(list.children).find(card => card.id === target.id)
                    if (card) {
                        this.$nextTick(() => {
                            card.scrollIntoView({ block: 'nearest', inline: 'nearest' })
                            card.querySelector('[data-kanban-move]')?.focus({ preventScroll: true })
                        })
                    }
                }

                // Reveal a hit on narrow boards without moving the page or stealing focus.
                if (revealMatch && term && firstMatch && columns.scrollWidth > columns.clientWidth) {
                    const bounds = columns.getBoundingClientRect()
                    const hit = firstMatch.getBoundingClientRect()
                    if (hit.left < bounds.left || hit.right > bounds.right) {
                        const start = getComputedStyle(columns).direction === 'rtl' ? 'right' : 'left'
                        columns.scrollBy({ left: hit[start] - bounds[start] })
                    }
                }
            },

            bindSorting(list) {
                sortables.set(list, Sortable.create(list, {
                    group: 'filament-kanban-' + this.$wire.$id,
                    draggable: '> [id]',
                    filter: '[data-kanban-move]',
                    preventOnFilter: false,
                    delay: 180,
                    delayOnTouchOnly: true,
                    touchStartThreshold: 5,
                    ghostClass: 'fk-ghost',
                    chosenClass: 'fk-chosen',
                    animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 160,
                    setData(transfer, card) {
                        transfer.setData('id', card.id)
                    },
                    onEnd: event => {
                        const change = dropEvent(event)
                        if (!change) return

                        // Livewire owns the DOM order. Undo Sortable's mutation before
                        // morphing to avoid duplicate keys and stale cards on errors.
                        const { from, item, oldIndex } = event
                        item.remove()
                        from.insertBefore(item, from.children[oldIndex] ?? null)
                        this.$wire.$dispatchSelf(...change)
                    },
                }))
            },

            openMove(button) {
                const card = button.closest('.record')
                const list = card.parentElement
                const ids = cardIds(list)
                this.moving = {
                    id: card.id, status: list.dataset.statusId,
                    title: card.querySelector('[data-kanban-title]').textContent.trim(),
                    first: ids[0] === card.id, last: ids.at(-1) === card.id,
                }
                this.$dispatch('open-modal', { id: 'kanban--move-record-modal' })
            },

            moveCard(status, step = 0) {
                const lists = this.lists()
                const from = lists.find(list => list.dataset.statusId === this.moving.status)
                const to = lists.find(list => list.dataset.statusId === status)
                this.$dispatch('close-modal', { id: 'kanban--move-record-modal' })
                if (!from || !to) return

                const change = moveEvent(this.moving.id, from, to, step)
                if (!change) return

                moveTarget = { id: this.moving.id, status }
                this.$wire.$dispatchSelf(...change)
            },
        }
    })
})
