'use client';

import { useState } from 'react';
import type { CustomizationOptionItem, ProductItem } from '@/types/crm';
import { ProductGallery } from './ProductGallery';
import { ProductConfigurator } from './ProductConfigurator';

interface ProductDetailInteractiveProps {
  product: ProductItem;
  customizationOptions: CustomizationOptionItem[];
  printPositions: string[];
  crmMediaBaseUrl: string;
  specsSlot: React.ReactNode;
  headerSlot: React.ReactNode;
}

export function ProductDetailInteractive({
  product,
  customizationOptions,
  printPositions,
  crmMediaBaseUrl,
  specsSlot,
  headerSlot,
}: ProductDetailInteractiveProps) {
  const [selectedColor, setSelectedColor] = useState<string | null>(
    product.variants?.[0]?.color || null
  );

  return (
    <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
      <div className="lg:col-span-6 lg:sticky lg:top-28 space-y-4">
        <ProductGallery
          productName={product.name}
          sku={product.sku}
          media={product.media || []}
          crmMediaBaseUrl={crmMediaBaseUrl}
          activeColor={selectedColor}
        />
        {specsSlot}
      </div>

      <div className="lg:col-span-6 space-y-5">
        {headerSlot}
        <ProductConfigurator
          product={product}
          customizationOptions={customizationOptions}
          printPositions={printPositions}
          selectedColor={selectedColor}
          onColorChange={setSelectedColor}
        />
      </div>
    </div>
  );
}
