import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { cleanup, fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter, Route, Routes } from 'react-router'
import { afterEach, expect, it, vi } from 'vitest'
import { api } from '../../api'
import { ProcessTemplatePage, ProcessTemplatesPage } from './ProcessTemplates'

vi.mock('../../api', () => ({ api: { request: vi.fn() } }))

afterEach(cleanup)

it('goes from the list to a template and back', async () => {
  const stages = [{ key: 'cut', label: 'Cutting', type: 'cutting', after: [], rework_to: null, optional: false, outsourceable: false }]
  vi.mocked(api.request).mockResolvedValue({ data: [{ garment_type: 'polo', label: 'Polo shirt', changed: false, stages }], stage_types: { cutting: 'Cutting' } })
  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <MemoryRouter initialEntries={['/process-templates']}>
        <Routes>
          <Route path="/process-templates" element={<ProcessTemplatesPage />} />
          <Route path="/process-templates/:type" element={<ProcessTemplatePage />} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )

  fireEvent.click(await screen.findByRole('link', { name: 'Open the Polo shirt template' }))
  expect(await screen.findByRole('heading', { name: 'Polo shirt template' })).toBeTruthy()

  fireEvent.click(screen.getByRole('link', { name: 'Back to the list' }))
  expect(await screen.findByRole('heading', { name: 'Process templates' })).toBeTruthy()
})

it('switches to another template from the dropdown', async () => {
  const data = [['polo', 'Polo shirt'], ['shirt', 'Shirt']].map(([garment_type, label]) => ({ garment_type, label, changed: false, stages: [] }))
  vi.mocked(api.request).mockResolvedValue({ data, stage_types: {} })
  render(
    <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
      <MemoryRouter initialEntries={['/process-templates/polo']}>
        <Routes>
          <Route path="/process-templates/:type" element={<ProcessTemplatePage />} />
        </Routes>
      </MemoryRouter>
    </QueryClientProvider>,
  )

  fireEvent.change(await screen.findByRole('combobox', { name: 'Template' }), { target: { value: 'shirt' } })

  expect(screen.getByRole('heading', { level: 1 }).textContent).toBe('Shirt template')
})
