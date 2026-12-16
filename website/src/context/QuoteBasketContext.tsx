'use client';

import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { QuoteBasketItem } from '@/types/crm';

const STORAGE_KEY = 'uw_quote_basket_v1';

export function isSameBasketLine(a: QuoteBasketItem, b: QuoteBasketItem): boolean {
  return (
    a.product_id === b.product_id &&
    (a.selected_color || '') === (b.selected_color || '') &&
    (a.selected_size || '') === (b.selected_size || '') &&
    (a.branding_type || '') === (b.branding_type || '') &&
    (a.print_position || '') === (b.print_position || '')
  );
}

export function addItemToBasket(items: QuoteBasketItem[], incoming: QuoteBasketItem): QuoteBasketItem[] {
  const safeQty = Math.max(incoming.qty, incoming.moq || 1);
  const normalized: QuoteBasketItem = {
    ...incoming,
    qty: safeQty,
    estimated_total: Number((safeQty * incoming.unit_price).toFixed(2)),
  };

  const existingIndex = items.findIndex((item) => isSameBasketLine(item, normalized));
  if (existingIndex === -1) {
    return [...items, normalized];
  }

  return items.map((item, idx) => {
    if (idx !== existingIndex) return item;
    const mergedQty = item.qty + safeQty;
    return {
      ...item,
      qty: mergedQty,
      estimated_total: Number((mergedQty * item.unit_price).toFixed(2)),
      notes: normalized.notes || item.notes,
    };
  });
}

export function updateBasketItemQty(items: QuoteBasketItem[], index: number, nextQty: number): QuoteBasketItem[] {
  return items.map((item, idx) => {
    if (idx !== index) return item;
    const safeQty = Math.max(nextQty, item.moq || 1);
    return {
      ...item,
      qty: safeQty,
      estimated_total: Number((safeQty * item.unit_price).toFixed(2)),
    };
  });
}

export function removeBasketItem(items: QuoteBasketItem[], index: number): QuoteBasketItem[] {
  return items.filter((_, idx) => idx !== index);
}

interface QuoteBasketContextValue {
  items: QuoteBasketItem[];
  totalItems: number;
  estimatedSubtotal: number;
  isDrawerOpen: boolean;
  openDrawer: () => void;
  closeDrawer: () => void;
  addItem: (item: QuoteBasketItem) => void;
  updateQty: (index: number, qty: number) => void;
  removeItem: (index: number) => void;
  clearBasket: () => void;
}

const QuoteBasketContext = createContext<QuoteBasketContextValue | null>(null);

export function QuoteBasketProvider({ children }: { children: React.ReactNode }) {
  const [items, setItems] = useState<QuoteBasketItem[]>([]);
  const [isDrawerOpen, setIsDrawerOpen] = useState(false);
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    try {
      const raw = window.localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw) as unknown;
        if (Array.isArray(parsed)) {
          setItems(parsed as QuoteBasketItem[]);
        }
      }
    } catch {
      // Ignore malformed localStorage
    } finally {
      setHydrated(true);
    }
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    } catch {
      // Ignore storage quota errors
    }
  }, [items, hydrated]);

  const openDrawer = useCallback(() => setIsDrawerOpen(true), []);
  const closeDrawer = useCallback(() => setIsDrawerOpen(false), []);

  const addItem = useCallback((incoming: QuoteBasketItem) => {
    setItems((prev) => addItemToBasket(prev, incoming));
    setIsDrawerOpen(true);
  }, []);

  const updateQty = useCallback((index: number, qty: number) => {
    setItems((prev) => updateBasketItemQty(prev, index, qty));
  }, []);

  const removeItem = useCallback((index: number) => {
    setItems((prev) => removeBasketItem(prev, index));
  }, []);

  const clearBasket = useCallback(() => {
    setItems([]);
  }, []);

  const totalItems = useMemo(() => items.length, [items]);
  const estimatedSubtotal = useMemo(
    () => items.reduce((sum, item) => sum + item.estimated_total, 0),
    [items]
  );

  const value = useMemo(
    () => ({
      items,
      totalItems,
      estimatedSubtotal,
      isDrawerOpen,
      openDrawer,
      closeDrawer,
      addItem,
      updateQty,
      removeItem,
      clearBasket,
    }),
    [items, totalItems, estimatedSubtotal, isDrawerOpen, openDrawer, closeDrawer, addItem, updateQty, removeItem, clearBasket]
  );

  return <QuoteBasketContext.Provider value={value}>{children}</QuoteBasketContext.Provider>;
}

export function useQuoteBasket(): QuoteBasketContextValue {
  const ctx = useContext(QuoteBasketContext);
  if (!ctx) {
    throw new Error('useQuoteBasket must be used within QuoteBasketProvider');
  }
  return ctx;
}
