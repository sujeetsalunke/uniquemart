import { describe, expect, it } from 'vitest';
import { addItemToBasket, removeBasketItem, updateBasketItemQty } from '@/context/QuoteBasketContext';
import type { QuoteBasketItem } from '@/types/crm';

const sampleBottle: QuoteBasketItem = {
  product_id: 101,
  sku: 'UW-BOT-01',
  name: 'Vacuum Insulated Bottle 500ml',
  slug: 'vacuum-insulated-bottle-500ml',
  image_url: null,
  uom: 'PCS',
  moq: 25,
  qty: 25,
  unit_price: 450,
  estimated_total: 11250,
  selected_color: 'Matte Black',
  selected_size: null,
  branding_type: 'Laser Engraving',
  print_position: 'Front',
  notes: null,
};

describe('QuoteBasket state helpers', () => {
  it('enforces MOQ when adding an item below MOQ', () => {
    const next = addItemToBasket([], { ...sampleBottle, qty: 5 });
    expect(next).toHaveLength(1);
    expect(next[0].qty).toBe(25);
    expect(next[0].estimated_total).toBe(11250);
  });

  it('merges duplicate items with identical configuration', () => {
    const first = addItemToBasket([], sampleBottle);
    const merged = addItemToBasket(first, { ...sampleBottle, qty: 30 });
    expect(merged).toHaveLength(1);
    expect(merged[0].qty).toBe(55);
    expect(merged[0].estimated_total).toBe(24750);
  });

  it('keeps separate lines when branding or color differs', () => {
    const first = addItemToBasket([], sampleBottle);
    const second = addItemToBasket(first, { ...sampleBottle, selected_color: 'Navy Blue' });
    expect(second).toHaveLength(2);
  });

  it('guards qty updates against MOQ and removes items cleanly', () => {
    const first = addItemToBasket([], sampleBottle);
    const guarded = updateBasketItemQty(first, 0, 10);
    expect(guarded[0].qty).toBe(25);

    const updated = updateBasketItemQty(guarded, 0, 100);
    expect(updated[0].qty).toBe(100);
    expect(updated[0].estimated_total).toBe(45000);

    const removed = removeBasketItem(updated, 0);
    expect(removed).toHaveLength(0);
  });
});
