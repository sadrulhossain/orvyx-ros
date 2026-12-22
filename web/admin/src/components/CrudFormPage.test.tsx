import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, render, screen } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { useAuth } from '../auth/store'
import { CrudFormPage } from './CrudPage'

vi.mock('../api', () => ({ api: { request: vi.fn(async () => ({ data: { id: 7, name: 'Loaded name' } })) } }))

const config = {
  key: 'colours', path: '/colours', title: 'Colours', noun: 'Colour', endpoint: '/v1/colours',
  columns: [{ key: 'name', header: 'Name' }], fields: [{ name: 'name', label: 'Name', required: true }],
}

const at = (path: string, state?: unknown) =>
  render(
    <QueryClientProvider client={new QueryClient()}>
      <MemoryRouter initialEntries={[{ pathname: path, state }]}>
        <Routes>
          <Route path="/colours/new" element={<CrudFormPage config={config} />} />
          <Route path="/colours/:id/edit" element={<CrudFormPage config={config} />} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )

beforeEach(() => useAuth.setState({ user: { id: 1, name: 'A', email: 'a@x.test', is_superadmin: false, roles: [], permissions: ['colours.create', 'colours.update'] } as never, status: 'authenticated' }))
afterEach(cleanup)

describe('CrudFormPage', () => {
  it('shows the create form on its own page', () => {
    at('/colours/new')

    expect(screen.getByRole('heading', { name: 'New colour' })).toBeTruthy()
    expect(screen.getByLabelText(/Name/)).toBeTruthy()
    expect(screen.getByRole('link', { name: /Back to colours/ })).toBeTruthy()
  })

  it('fills the edit form from the row passed by the list', () => {
    at('/colours/3/edit', { row: { id: 3, name: 'From list' } })

    expect((screen.getByLabelText(/Name/) as HTMLInputElement).value).toBe('From list')
  })

  it('loads the row after a reload, when there is no router state', async () => {
    at('/colours/7/edit')

    expect(((await screen.findByLabelText(/Name/)) as HTMLInputElement).value).toBe('Loaded name')
  })

  it('refuses without the permission', () => {
    useAuth.setState({ user: { id: 1, name: 'A', email: 'a@x.test', is_superadmin: false, roles: [], permissions: [] } as never })
    at('/colours/new')

    expect(screen.getByRole('alert').textContent).toContain('not allowed')
  })
})
