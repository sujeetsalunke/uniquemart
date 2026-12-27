'use client';

import { useEffect, useState } from 'react';
import Image from 'next/image';
import { Expand, Package, X } from 'lucide-react';
import type { ProductMediaItem } from '@/types/crm';

interface ProductGalleryProps {
  productName: string;
  sku: string;
  media: ProductMediaItem[];
  crmMediaBaseUrl: string;
  activeColor?: string | null;
}

function resolveUrl(item: ProductMediaItem, base: string): string {
  const raw = item.url || item.file_path;
  if (raw.startsWith('http://') || raw.startsWith('https://')) return raw;
  const clean = raw.replace(/^\/+/, '');
  return clean.startsWith('storage/') ? `${base}/${clean}` : `${base}/storage/${clean}`;
}

export function ProductGallery({ productName, sku, media, crmMediaBaseUrl, activeColor }: ProductGalleryProps) {
  const images = media.filter((m) => m.file_type === 'image' || !m.file_type);
  const [selectedIndex, setSelectedIndex] = useState(0);
  const [lightboxOpen, setLightboxOpen] = useState(false);

  useEffect(() => {
    if (!activeColor) return;
    const idx = images.findIndex(
      (m) => m.color_name && m.color_name.toLowerCase() === activeColor.toLowerCase()
    );
    if (idx >= 0) {
      setSelectedIndex(idx);
    }
  }, [activeColor, images]);

  useEffect(() => {
    if (!lightboxOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setLightboxOpen(false);
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [lightboxOpen]);

  const active = images[selectedIndex] || images[0];
  const activeUrl = active ? resolveUrl(active, crmMediaBaseUrl) : null;

  return (
    <div className="space-y-3">
      <div className="relative aspect-[4/3] rounded-xl overflow-hidden border border-slate-200 bg-slate-50 group">
        {activeUrl ? (
          <>
            <Image
              src={activeUrl}
              alt={productName}
              fill
              priority
              sizes="(max-width: 1024px) 100vw, 50vw"
              className="object-cover cursor-zoom-in transition-transform duration-300 group-hover:scale-105"
              onClick={() => setLightboxOpen(true)}
            />
            <button
              type="button"
              onClick={() => setLightboxOpen(true)}
              aria-label="Zoom product image"
              className="absolute bottom-3 right-3 w-10 h-10 rounded-lg bg-white/95 border border-slate-200 flex items-center justify-center text-slate-700 hover:text-[#0F172A] shadow-sm"
            >
              <Expand className="w-4 h-4" />
            </button>
          </>
        ) : (
          <div className="w-full h-full flex flex-col items-center justify-center text-slate-300 gap-2">
            <Package className="w-14 h-14" />
            <span className="text-xs font-mono text-slate-400">{sku}</span>
          </div>
        )}
      </div>

      {images.length > 1 && (
        <div className="grid grid-cols-5 gap-2.5">
          {images.map((item, idx) => {
            const thumbUrl = resolveUrl(item, crmMediaBaseUrl);
            return (
              <button
                key={item.id}
                type="button"
                onClick={() => setSelectedIndex(idx)}
                className={`relative aspect-square rounded-lg overflow-hidden border transition-all ${
                  idx === selectedIndex
                    ? 'border-[#DC2626] ring-2 ring-[#DC2626]/20'
                    : 'border-slate-200 hover:border-slate-300'
                }`}
              >
                <Image src={thumbUrl} alt={`${productName} view ${idx + 1}`} fill className="object-cover" />
              </button>
            );
          })}
        </div>
      )}

      {lightboxOpen && activeUrl && (
        <div
          className="fixed inset-0 z-50 bg-slate-950/85 backdrop-blur-xs flex items-center justify-center p-4"
          role="dialog"
          aria-modal="true"
          aria-label="Product image zoom"
          onClick={() => setLightboxOpen(false)}
        >
          <button
            type="button"
            onClick={() => setLightboxOpen(false)}
            aria-label="Close image zoom"
            className="absolute top-4 right-4 w-11 h-11 rounded-lg bg-white text-slate-900 flex items-center justify-center shadow-lg"
          >
            <X className="w-5 h-5" />
          </button>
          <div className="relative w-full max-w-4xl aspect-[4/3] rounded-xl overflow-hidden bg-white" onClick={(e) => e.stopPropagation()}>
            <Image src={activeUrl} alt={productName} fill className="object-contain" />
          </div>
        </div>
      )}
    </div>
  );
}
