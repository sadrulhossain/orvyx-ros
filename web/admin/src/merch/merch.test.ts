import { describe, expect, it } from 'vitest'
import { bomPayload } from './BomEditor'
import { toCells, toLines } from './Breakdown'
import { compositionText, parseComposition } from './data'
import { bySize } from './OrderForms'

describe('order breakdown', () => {
  it('sends only filled cells of the shown colours and sizes', () => {
    const cells = { ...toCells([{ colour_id: 1, size_id: 2, quantity: 30 }]), '1:3': '0', '1:4': ' ', '9:2': '5' }
    expect(toLines(cells, [1], [2, 3, 4])).toEqual([{ colour_id: 1, size_id: 2, quantity: 30 }])
  })

  it('passes text that is not a whole number through, so the API refuses it', () => {
    expect(toLines({ '1:2': '1.5' }, [1], [2])[0]?.quantity).toBe('1.5')
  })

  it('keeps quantities as text and blank colour or size as every one', () => {
    expect(bomPayload([{ material_id: '7', colour_id: '', size_id: null, consumption: '1.2345', wastage_percent: '' }])).toEqual([
      { material_id: '7', colour_id: null, size_id: null, consumption: '1.2345', wastage_percent: '0', basis: 'per_piece', rounding: 'none', by_colour_set: false, notes: null },
    ])
  })
})

describe('style fabric composition', () => {
  it('reads fibres with their shares and writes them back', () => {
    const shares = [{ fibre: 'organic cotton', percent: 80 }, { fibre: 'polyester', percent: 19.5 }]
    expect(parseComposition('organic cotton 80%, polyester 19.5,')).toEqual(shares)
    expect(parseComposition(compositionText(shares))).toEqual(shares)
    expect(parseComposition('')).toEqual([])
  })

  it('passes a missing share through, so the API refuses it', () => {
    expect(parseComposition('cotton')).toEqual([{ fibre: 'cotton', percent: '' }])
  })
})

describe('per size boxes', () => {
  it('sends only the filled sizes', () => {
    expect(bySize({ 1: '8', 2: '', 3: '0', 4: '4' }, 'pieces')).toEqual([{ size_id: 1, pieces: 8 }, { size_id: 4, pieces: 4 }])
  })
})
