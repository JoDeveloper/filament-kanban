import { strict as assert } from 'node:assert'
import { test } from 'node:test'
import { cardIds, dropEvent, moveEvent } from '../../resources/js/moves.js'

const list = (statusId, ...ids) => ({
    dataset: { statusId },
    children: ids.map(id => ({ id })),
})

test('preserves filtered records and ignores non-card children', () => {
    const column = list('todo', '1', '', '2', '3')
    column.children[2].hidden = true
    assert.deepEqual(cardIds(column), ['1', '2', '3'])
})

test('moving between columns appends the record and retains both full orders', () => {
    const id = '01JDXXYN4SEY2XH2ZVY3VZ62QN'
    const from = list('todo', '1', id, '3')
    const to = list("team's review", '4', '5')
    const change = moveEvent(id, from, to)
    assert.deepEqual(change, ['status-changed', {
        recordId: id, status: "team's review", fromOrderedIds: ['1', '3'], toOrderedIds: ['4', '5', id],
    }])
    assert.deepEqual(cardIds(from), ['1', id, '3'])
    const [item] = from.children.splice(1, 1)
    to.children.push(item)
    assert.deepEqual(dropEvent({ from, to, item, oldIndex: 1, newIndex: 2 }), change)
})

test('an empty destination accepts the final card from the source', () => {
    assert.deepEqual(moveEvent('0', list('1', '0'), list('2')), [
        'status-changed', { recordId: '0', status: '2', fromOrderedIds: [], toOrderedIds: ['0'] },
    ])
})

test('moving up, moving down, and dragging use the same sort event', () => {
    const column = list('todo', '1', '2', '3')
    const down = moveEvent('1', column, column, 1)
    assert.deepEqual(down, ['sort-changed', { recordId: '1', status: 'todo', orderedIds: ['2', '1', '3'] }])
    assert.deepEqual(moveEvent('3', column, column, -1)[1].orderedIds, ['1', '3', '2'])
    const [item] = column.children.splice(0, 1)
    column.children.splice(1, 0, item)
    assert.deepEqual(dropEvent({ item, from: column, to: column, oldIndex: 0, newIndex: 1 }), down)
})

test('stale cards, invalid positions, and unchanged drops do not dispatch', () => {
    const column = list('todo', '1', '2')
    assert.equal(moveEvent('3', column, list('done')), undefined)
    assert.equal(moveEvent('1', column, column, -1), undefined)
    assert.equal(moveEvent('2', column, column, 1), undefined)
    assert.equal(moveEvent('2', column, column), undefined)
    assert.equal(dropEvent({ item: column.children[0], from: column, to: column, oldIndex: 0, newIndex: 0 }), undefined)
})
