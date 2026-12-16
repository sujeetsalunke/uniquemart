'use client';

import { useMemo, useState } from 'react';
import { ChevronDown } from 'lucide-react';
import type { WebFaqItem } from '@/types/crm';

export function FaqAccordion({ faqs }: { faqs: WebFaqItem[] }) {
  const categories = useMemo(() => {
    const cats = Array.from(new Set(faqs.map((f) => f.category || 'General')));
    return ['All', ...cats];
  }, [faqs]);

  const [selectedCat, setSelectedCat] = useState('All');
  const [openId, setOpenId] = useState<number | null>(faqs[0]?.id ?? null);

  const visible = useMemo(() => {
    if (selectedCat === 'All') return faqs;
    return faqs.filter((f) => (f.category || 'General') === selectedCat);
  }, [faqs, selectedCat]);

  return (
    <div className="space-y-6">
      {categories.length > 2 && (
        <div className="flex flex-wrap gap-2" role="tablist" aria-label="FAQ Categories">
          {categories.map((cat) => (
            <button
              key={cat}
              type="button"
              role="tab"
              aria-selected={selectedCat === cat}
              onClick={() => setSelectedCat(cat)}
              className={`px-4 h-9 rounded-full text-xs sm:text-sm font-heading font-semibold border transition-colors cursor-pointer ${
                selectedCat === cat
                  ? 'bg-[#121316] border-[#121316] text-white'
                  : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#181A1C] hover:border-[#0077B6]'
              }`}
            >
              {cat}
            </button>
          ))}
        </div>
      )}

      <div className="space-y-3">
        {visible.map((faq) => {
          const isOpen = openId === faq.id;
          return (
            <div key={faq.id} className="rounded-2xl border border-[#E2E4E7] bg-white overflow-hidden">
              <button
                type="button"
                aria-expanded={isOpen}
                onClick={() => setOpenId(isOpen ? null : faq.id)}
                className="w-full px-5 py-4 text-left flex items-center justify-between gap-4 hover:bg-[#F3F5F7]/60 transition-colors cursor-pointer"
              >
                <span className="font-heading font-semibold text-base text-[#181A1C]">{faq.question}</span>
                <ChevronDown
                  className={`w-5 h-5 text-[#66686D] shrink-0 transition-transform duration-200 ${
                    isOpen ? 'rotate-180 text-[#D32027]' : ''
                  }`}
                />
              </button>
              {isOpen && (
                <div className="px-5 pb-5 pt-1 text-sm text-[#5D5E61] leading-relaxed border-t border-[#E2E4E7]">
                  {faq.answer}
                </div>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}
