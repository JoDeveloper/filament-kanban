// Read the complete order, including cards hidden by a search and custom views
// that use the original direct-child id contract.
export function cardIds(column) {
    return Array.from(column.children, card => card.id).filter(Boolean)
}

export function dropEvent({ item, from, to, oldIndex, newIndex }) {
    const recordId = item.id
    const status = to.dataset.statusId
    if (from === to) {
        if (oldIndex === newIndex) return

        return ['sort-changed', { recordId, status, orderedIds: cardIds(to) }]
    }

    return ['status-changed', {
        recordId, status, fromOrderedIds: cardIds(from), toOrderedIds: cardIds(to),
    }]
}

export function moveEvent(recordId, from, to, step = 0) {
    const ids = cardIds(from)
    const index = ids.indexOf(recordId)
    if (index < 0) return

    const status = to.dataset.statusId
    ids.splice(index, 1)

    if (from === to) {
        if (!step || index + step < 0 || index + step > ids.length) return

        ids.splice(index + step, 0, recordId)
        return ['sort-changed', { recordId, status, orderedIds: ids }]
    }

    return ['status-changed', {
        recordId, status, fromOrderedIds: ids, toOrderedIds: [...cardIds(to), recordId],
    }]
}
