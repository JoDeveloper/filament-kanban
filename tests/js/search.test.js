import { strict as assert } from 'node:assert'
import { test } from 'node:test'
import {
    createSearchIndex,
    filterCardList,
    focusMovedCard,
    processSearchMutations,
    revealColumn,
    updateVisibleCount,
} from '../../resources/js/search.js'

function card(id, textContent, hidden = false) {
    return {
        id,
        textContent,
        hidden,
        filtered: false,
        hasAttribute(name) {
            return name === 'data-kanban-filtered' && this.filtered
        },
        toggleAttribute(name, value) {
            if (name === 'data-kanban-filtered') this.filtered = value
        },
    }
}

function list(...children) {
    return { children }
}

function attachColumn(item) {
    const statusList = {
        contains(target) {
            for (let node = target; node; node = node.parentElement) {
                if (node === this) return true
            }

            return false
        },
    }
    const column = { querySelector: selector => selector === '[data-status-id]' ? statusList : null }
    statusList.parentElement = column
    statusList.closest = selector => selector === '[data-kanban-column]'
        ? column
        : selector === '[data-status-id]' ? statusList : null
    item.parentElement = statusList
    item.closest = selector => selector === '[data-kanban-column]'
        ? column
        : selector === '[data-status-id]' ? statusList : null

    return { statusList, column }
}

test('filters normalized card text, ignores hidden and non-card children, and returns visible count', () => {
    const searchIndex = createSearchIndex()
    const first = card('1', ' WEB-1  —  Review the onboarding flow ')
    const hidden = card('2', 'Review onboarding', true)
    const third = card('3', 'Add accessible keyboard controls')
    const listElement = list(first, { id: '' }, hidden, third)

    assert.equal(filterCardList(listElement, ' ONBOARDING ', searchIndex), 1)
    assert.equal(first.filtered, false)
    assert.equal(hidden.filtered, false)
    assert.equal(third.filtered, true)

    assert.equal(filterCardList(listElement, '', searchIndex), 2)
    assert.equal(first.filtered, false)
    assert.equal(third.filtered, false)
})

test('caches normalized text and invalidates it when a card is morphed', () => {
    const searchIndex = createSearchIndex()
    const item = card('1', 'Old title')
    attachColumn(item)
    let normalizedReads = 0
    const originalText = Object.getOwnPropertyDescriptor(item, 'textContent')
    Object.defineProperty(item, 'textContent', {
        get() {
            normalizedReads++
            return originalText.value
        },
        set(value) {
            originalText.value = value
        },
    })

    assert.equal(searchIndex.textFor(item), 'old title')
    assert.equal(searchIndex.textFor(item), 'old title')
    assert.equal(normalizedReads, 1)

    item.textContent = 'Updated after morph'
    assert.equal(processSearchMutations([{ type: 'childList', target: item }], searchIndex), true)
    assert.equal(searchIndex.textFor(item), 'updated after morph')
    assert.equal(normalizedReads, 2)
})

test('ignores count-only mutations but refreshes for hidden state and new cards', () => {
    const searchIndex = createSearchIndex()
    const count = { closest: selector => selector === '[data-kanban-count]' ? count : null }
    assert.equal(processSearchMutations([{ type: 'childList', target: count }], searchIndex), false)

    const item = card('1', 'Task')
    const { statusList } = attachColumn(item)
    assert.equal(processSearchMutations([{ type: 'attributes', attributeName: 'hidden', target: item }], searchIndex), true)

    assert.equal(processSearchMutations([{ type: 'childList', target: statusList }], searchIndex), true)
})

test('finds a mutated card inside a custom status list without a column wrapper', () => {
    const searchIndex = createSearchIndex()
    const item = card('1', 'Task')
    const detail = { parentElement: item }
    const statusList = {
        contains: target => target === detail || target === item,
    }
    item.parentElement = statusList
    item.closest = selector => selector === '[data-status-id]' ? statusList : null
    detail.closest = item.closest

    assert.equal(processSearchMutations([{ type: 'characterData', target: detail }], searchIndex), true)
})

test('ignores its own filter changes and reapplies a filter cleared by a Livewire morph', () => {
    const searchIndex = createSearchIndex()
    const visible = card('1', 'Keyboard shortcuts')
    const hidden = card('2', 'Project settings')
    const { column } = attachColumn(visible)
    const { statusList } = attachColumn(hidden)
    column.querySelector = selector => selector === '[data-status-id]' ? statusList : null
    const listElement = list(visible, hidden)

    assert.equal(filterCardList(listElement, 'keyboard', searchIndex), 1)
    assert.equal(hidden.filtered, true)
    assert.equal(processSearchMutations([
        { type: 'attributes', attributeName: 'data-kanban-filtered', target: hidden },
    ], searchIndex), false)

    hidden.toggleAttribute('data-kanban-filtered', false)
    assert.equal(processSearchMutations([
        { type: 'attributes', attributeName: 'data-kanban-filtered', target: hidden },
    ], searchIndex), true)
    assert.equal(filterCardList(listElement, 'keyboard', searchIndex), 1)
    assert.equal(hidden.filtered, true)
})

test('updates counts only when the visible value changes', () => {
    let writes = 0
    const count = {
        value: '4',
        get textContent() { return this.value },
        set textContent(value) { writes++; this.value = value },
    }

    updateVisibleCount(count, 4)
    updateVisibleCount(count, 2)
    assert.equal(count.textContent, '2')
    assert.equal(writes, 1)
})

test('reveals an off-screen match in LTR and RTL and leaves visible columns alone', () => {
    const deltas = []
    const columns = {
        scrollWidth: 500,
        clientWidth: 200,
        getBoundingClientRect: () => ({ left: 10, right: 210 }),
        scrollBy: options => deltas.push(options.left),
    }

    assert.equal(revealColumn(columns, { getBoundingClientRect: () => ({ left: 250, right: 350 }) }, 'ltr'), true)
    assert.equal(deltas.at(-1), 240)
    assert.equal(revealColumn(columns, { getBoundingClientRect: () => ({ left: -140, right: -40 }) }, 'rtl'), true)
    assert.equal(deltas.at(-1), -250)
    assert.equal(revealColumn(columns, { getBoundingClientRect: () => ({ left: 20, right: 100 }) }, 'ltr'), false)
    assert.equal(revealColumn({ ...columns, scrollWidth: 100, clientWidth: 200 }, {}, 'ltr'), false)
})

test('restores keyboard focus to the moved card after the next render', () => {
    let scheduled
    let scrolled = false
    let focusOptions
    const movedCard = {
        scrollIntoView: options => { scrolled = options.block === 'nearest' && options.inline === 'nearest' },
        querySelector: selector => selector === '[data-kanban-move]'
            ? { focus: options => { focusOptions = options } }
            : null,
    }

    assert.equal(focusMovedCard(movedCard, callback => { scheduled = callback }), true)
    assert.equal(scrolled, false)
    scheduled()
    assert.equal(scrolled, true)
    assert.deepEqual(focusOptions, { preventScroll: true })
    assert.equal(focusMovedCard(null, () => assert.fail('no card should be scheduled')), false)
})
