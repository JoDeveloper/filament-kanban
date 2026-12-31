export function normalizeSearchText(value) {
    return value.replace(/\s+/g, ' ').toLocaleLowerCase()
}

export function createSearchIndex() {
    const normalizedText = new WeakMap()
    const expectedFiltered = new WeakMap()

    return {
        textFor(card) {
            let text = normalizedText.get(card)

            if (text === undefined) {
                text = normalizeSearchText(card.textContent)
                normalizedText.set(card, text)
            }

            return text
        },

        invalidate(card) {
            normalizedText.delete(card)
        },

        setFiltered(card, filtered) {
            expectedFiltered.set(card, filtered)
        },

        filterStateMatches(card) {
            return expectedFiltered.has(card) && expectedFiltered.get(card) === card.hasAttribute('data-kanban-filtered')
        },
    }
}

export function filterCardList(list, query, searchIndex) {
    const term = normalizeSearchText(query.trim())
    let visible = 0

    for (const card of list.children) {
        if (!card.id || card.hidden) continue

        const matches = !term || searchIndex.textFor(card).includes(term)
        const filtered = !matches
        if (!searchIndex.filterStateMatches(card) || card.hasAttribute('data-kanban-filtered') !== filtered) {
            searchIndex.setFiltered(card, filtered)
            card.toggleAttribute('data-kanban-filtered', filtered)
        }
        if (matches) visible++
    }

    return visible
}

export function updateVisibleCount(count, visible) {
    const value = String(visible)

    if (count && count.textContent !== value) count.textContent = value
}

export function processSearchMutations(records, searchIndex) {
    let shouldRefresh = false

    for (const record of records) {
        const target = record.target?.nodeType === 3
            ? record.target.parentElement
            : record.target

        if (target?.closest?.('[data-kanban-count]')) continue

        const card = getCardForMutation(target)
        if (record.attributeName === 'data-kanban-filtered' && card && searchIndex.filterStateMatches(card)) continue

        shouldRefresh = true
        if (card) searchIndex.invalidate(card)
    }

    return shouldRefresh
}

function getCardForMutation(target) {
    const list = target?.closest?.('[data-status-id]')
    if (!list || target === list || !list.contains(target)) return null

    let card = target
    while (card?.parentElement && card.parentElement !== list) card = card.parentElement

    return card?.parentElement === list && card.id ? card : null
}

export function revealColumn(columns, column, direction) {
    if (!column || columns.scrollWidth <= columns.clientWidth) return false

    const bounds = columns.getBoundingClientRect()
    const target = column.getBoundingClientRect()
    if (target.left >= bounds.left && target.right <= bounds.right) return false

    const start = direction === 'rtl' ? 'right' : 'left'
    columns.scrollBy({ left: target[start] - bounds[start] })

    return true
}

export function focusMovedCard(card, nextTick) {
    if (!card) return false

    nextTick(() => {
        card.scrollIntoView({ block: 'nearest', inline: 'nearest' })
        card.querySelector('[data-kanban-move]')?.focus({ preventScroll: true })
    })

    return true
}
