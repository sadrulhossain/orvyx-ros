import { create } from 'zustand'

export interface ChosenOrder {
  id: number
  number: string
}

/** The order the planning, stock and report screens are showing. Memory only, like the session. */
export const useOrderChoice = create<{ order: ChosenOrder | null; choose: (order: ChosenOrder | null) => void }>()((set) => ({
  order: null,
  choose: (order) => set({ order }),
}))
