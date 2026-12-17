import { describe, expect, it } from 'vitest'
import { linesFor } from './CheckInPage'
import { fromMoney, money, qty, toMoney } from './data'

describe('money and quantities', () => {
  it('converts to and from 1/10000 units without floating point', () => {
    expect(toMoney('1,250.5')).toBe(12505000)
    expect(toMoney('0.03')).toBe(300)
    expect(toMoney('1.23456')).toBe('1.23456')
    expect(fromMoney(12500500)).toBe('1250.05')
    expect(fromMoney(300)).toBe('0.03')
    expect(fromMoney(12345)).toBe('1.2345')
    expect(money(12345678900)).toBe('৳1,234,567.89')
    expect(money(-10000000)).toBe('-৳1,000.00')
    expect(money(12500000, 'USD')).toBe('$1,250.00')
    expect(money(-10000, 'EUR')).toBe('-€1.00')
    expect(money(-500)).toBe('-৳0.05')
  })

  it('drops trailing zeros only after the point', () => {
    expect(['100.0000', '0.5000', '0.0000', '100'].map(qty)).toEqual(['100', '0.5', '0', '100'])
  })
})

describe('check-in lines', () => {
  it('starts with what each order line still needs', () => {
    const order = { id: 1, number: 'PO-1', supplier: 'Mill', currency: 'BDT', lines: [{ id: 5, material: 'A', unit: 'm', ordered: '10.0000', outstanding: '4.5000' }, { id: 6, material: 'B', unit: 'm', ordered: '3.0000', outstanding: '0.0000' }] }

    expect(linesFor(order, '2')).toEqual([{ purchase_order_line_id: '5', location_id: '2', quantity: '4.5' }])
  })
})
