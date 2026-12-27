import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { afterEach, expect, it, vi } from 'vitest'
import { api } from '../api'
import { PlannerListPage } from '../floor/pages/PlannerList'
import { useOrderChoice } from '../lib/orderChoice'

vi.mock('../api', () => ({ api: { request: vi.fn() } }))

afterEach(() => {
  cleanup()
  useOrderChoice.getState().choose(null)
})

it('shows nothing until an order is chosen, then only that order', async () => {
  const item = (order_id: number, detail: string) => ({ kind: 'late', label: 'Late', urgent: false, order_id, order_number: `PO-${order_id}`, detail, date: '2026-12-27' })
  vi.mocked(api.request).mockResolvedValue({ data: [item(1, 'first detail'), item(2, 'second detail')] })
  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <MemoryRouter>
        <PlannerListPage />
      </MemoryRouter>
    </QueryClientProvider>,
  )

  await screen.findByRole('option', { name: 'PO-2' })
  expect(screen.queryByText('first detail')).toBeNull()
  expect(screen.queryByText('second detail')).toBeNull()

  fireEvent.change(screen.getByRole('combobox', { name: 'Order' }), { target: { value: '2' } })

  expect(screen.getByText('second detail')).toBeTruthy()
  expect(screen.queryByText('first detail')).toBeNull()
})
