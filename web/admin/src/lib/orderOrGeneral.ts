/** The value of an order field that means general stock. */
export const GENERAL = 'general'

export const GENERAL_OPTION = { value: GENERAL, label: 'General stock' }

/** What the API is sent for an order field. A blank goes as no order without `general`, which it refuses. */
export const orderChoice = (name: string, value: unknown): Record<string, unknown> =>
  value === GENERAL ? { [name]: null, general: true } : { [name]: value === '' || value === undefined || value === null ? null : Number(value) }
