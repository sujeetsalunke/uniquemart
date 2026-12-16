'use client';

import { useEffect } from 'react';

const UTM_STORAGE_KEY = 'uw_utm_params';
const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'] as const;

export type UtmParams = Partial<Record<(typeof UTM_KEYS)[number], string>>;

export function getStoredUtmParams(): UtmParams {
  if (typeof window === 'undefined') return {};
  try {
    const raw = window.sessionStorage.getItem(UTM_STORAGE_KEY);
    return raw ? (JSON.parse(raw) as UtmParams) : {};
  } catch {
    return {};
  }
}

export function UtmTracker() {
  useEffect(() => {
    try {
      const params = new URLSearchParams(window.location.search);
      const captured: UtmParams = {};
      let hasNew = false;

      for (const key of UTM_KEYS) {
        const val = params.get(key)?.trim();
        if (val) {
          captured[key] = val;
          hasNew = true;
        }
      }

      if (hasNew) {
        const existing = getStoredUtmParams();
        window.sessionStorage.setItem(UTM_STORAGE_KEY, JSON.stringify({ ...existing, ...captured }));
      }
    } catch {
      // Ignore storage errors
    }
  }, []);

  return null;
}
