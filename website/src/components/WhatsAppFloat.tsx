'use client';

import { MessageCircle } from 'lucide-react';

export function WhatsAppFloat({ whatsapp }: { whatsapp: string | null }) {
  const digits = (whatsapp || '919876543210').replace(/\D/g, '');
  const href = `https://wa.me/${digits}?text=${encodeURIComponent('Hi Unique World, I need a bulk corporate gifting quotation.')}`;

  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Chat on WhatsApp"
      className="fixed bottom-20 lg:bottom-5 right-4 lg:right-5 z-40 inline-flex items-center gap-2 px-4 sm:px-5 h-12 rounded-xl bg-[#16A34A] hover:bg-[#15803D] text-white text-xs sm:text-sm font-heading font-semibold shadow-[0_8px_24px_-4px_rgba(22,163,74,0.45)] transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_12px_28px_-4px_rgba(22,163,74,0.55)]"
    >
      <MessageCircle className="w-5 h-5" />
      <span className="hidden sm:inline">WhatsApp Us</span>
    </a>
  );
}
