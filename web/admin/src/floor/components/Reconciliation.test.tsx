import { cleanup, render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { Reconciliation } from './Reconciliation'

const data = {
  lines: [{ colour: 'Red', size: 'M', ordered: 20, cut: 20, packed: 10, dispatched: 10, short_cut: 0, short_packed: 10, short_dispatched: 10 }],
  totals: { ordered: 20, cut: 20, packed: 10, dispatched: 10, returned: 3, short_cut: 0, short_packed: 10, short_dispatched: 10 },
}

vi.mock('./fields', () => ({ useData: () => ({ data, isError: false }) }))

describe('reconciliation', () => {
  afterEach(cleanup)

  it('shows ordered, cut, packed and dispatched pieces with the total and the returns', () => {
    render(<Reconciliation orderId={1} />)
    expect(screen.getByRole('columnheader', { name: 'Dispatched' })).toBeTruthy()
    expect(screen.getByText('Red').closest('tr')?.textContent).toBe('RedM2020101010')
    expect(screen.getByText('Total').closest('tr')?.textContent).toBe('Total2020101010')
    expect(screen.getByText(/Returned by the buyer: 3/)).toBeTruthy()
  })
})
