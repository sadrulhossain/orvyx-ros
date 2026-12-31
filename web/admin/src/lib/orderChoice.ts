import { create } from 'zustand'

export interface ChosenOrder {
  id: number
  number: string
}

/** The order the planning, stock and report screens are showing. Memory only, like the session. */
export const useOrderChoice = create<{ order: ChosenOrder | null; general: boolean; choose: (order: ChosenOrder | null) => void; chooseGeneral: () => void }>()((set) => ({
  order: null,
  general: false,
  choose: (order) => set({ order, general: false }),
  // Only the stock screens offer general stock; the planning screens then see no order chosen.
  chooseGeneral: () => set({ order: null, general: true }),
}))

/** What the stock endpoints are sent as `?order=`; blank until something is chosen. */
export const useStockScope = () => useOrderChoice((s) => (s.general ? 'general' : s.order ? String(s.order.id) : ''))
