'use client';

import { useMemo, useState } from 'react';
import { ShoppingBag } from 'lucide-react';
import type { CustomizationOptionItem, ProductItem } from '@/types/crm';
import { calculateBulkPricing } from '@/lib/pricing';
import { useQuoteBasket } from '@/context/QuoteBasketContext';
import { resolveCrmMediaUrl } from '@/lib/media';
import { VariantSelector } from './VariantSelector';
import { BulkCalculator } from './BulkCalculator';
import { BrandingConfigurator } from './BrandingConfigurator';
import { MobileProductStickyBar } from './MobileProductStickyBar';
import { QuickEnquiryModal } from './QuickEnquiryModal';
import { buttonClasses } from './ui/Button';

interface ProductConfiguratorProps {
  product: ProductItem;
  customizationOptions: CustomizationOptionItem[];
  printPositions: string[];
  selectedColor?: string | null;
  onColorChange?: (color: string | null) => void;
}

export function ProductConfigurator({
  product,
  customizationOptions,
  printPositions,
  selectedColor: controlledColor,
  onColorChange,
}: ProductConfiguratorProps) {
  const { addItem } = useQuoteBasket();
  const [internalColor, setInternalColor] = useState<string | null>(
    product.variants?.[0]?.color || null
  );
  const selectedColor = controlledColor !== undefined ? controlledColor : internalColor;
  const setSelectedColor = (color: string | null) => {
    setInternalColor(color);
    onColorChange?.(color);
  };
  const [selectedSize, setSelectedSize] = useState<string | null>(
    product.variants?.[0]?.size || null
  );
  const [qtyInput, setQtyInput] = useState<number>(product.moq || 25);
  const [selectedOptionId, setSelectedOptionId] = useState<number | null>(null);
  const [selectedPosition, setSelectedPosition] = useState<string | null>(null);
  const [isSampleRequest, setIsSampleRequest] = useState(false);
  const [enquiryOpen, setEnquiryOpen] = useState(false);

  const activeBranding = useMemo(
    () => customizationOptions.find((o) => o.id === selectedOptionId) || null,
    [customizationOptions, selectedOptionId]
  );

  const showPrice = product.show_price !== false && product.selling_price !== null;
  const basePrice = Number(product.selling_price ?? 0);

  const pricing = useMemo(
    () =>
      calculateBulkPricing(
        basePrice,
        qtyInput,
        product.moq || 1,
        showPrice ? product.bulk_pricing || [] : [],
        showPrice ? activeBranding : null
      ),
    [basePrice, qtyInput, product.moq, product.bulk_pricing, activeBranding, showPrice]
  );

  const primaryImg =
    resolveCrmMediaUrl(product.image_url) ||
    resolveCrmMediaUrl(product.media?.[0]?.url || product.media?.[0]?.file_path);

  const handleAddToQuote = () => {
    if (!pricing.isValidQty) return;
    addItem({
      product_id: product.id,
      sku: product.sku,
      name: product.name,
      slug: product.slug,
      image_url: primaryImg,
      uom: product.uom || 'PCS',
      moq: product.moq || 1,
      qty: pricing.qty,
      unit_price: pricing.effectiveUnitPrice,
      estimated_total: pricing.subtotal,
      selected_color: selectedColor,
      selected_size: selectedSize,
      branding_type: activeBranding?.name || null,
      print_position: selectedPosition,
      notes: isSampleRequest ? 'Sample requested before bulk run' : null,
    });
  };

  return (
    <div>
      <VariantSelector
        variants={product.variants || []}
        dimensionLabel={product.category?.variant_dimension_label}
        selectedColor={selectedColor}
        selectedSize={selectedSize}
        onSelectColor={setSelectedColor}
        onSelectSize={setSelectedSize}
      />

      <BulkCalculator
        moq={product.moq || 1}
        uom={product.uom || 'PCS'}
        showPrice={showPrice}
        qtyInput={qtyInput}
        onQtyChange={setQtyInput}
        bulkTiers={product.bulk_pricing || []}
        pricing={pricing}
      />

      <BrandingConfigurator
        isCustomizable={product.category?.is_customizable ?? true}
        showPrintPosition={product.category?.show_print_position ?? false}
        options={customizationOptions}
        printPositions={printPositions}
        selectedOptionId={selectedOptionId}
        selectedPosition={selectedPosition}
        isSampleRequest={isSampleRequest}
        onSelectOption={setSelectedOptionId}
        onSelectPosition={setSelectedPosition}
        onToggleSample={setIsSampleRequest}
      />

      <div id="enquire" className="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
        <button
          type="button"
          disabled={!pricing.isValidQty}
          onClick={handleAddToQuote}
          className={buttonClasses('primary', 'lg', 'w-full')}
        >
          <ShoppingBag className="w-4 h-4" />
          <span>Add to Quote Basket</span>
        </button>

        <button
          type="button"
          onClick={() => setEnquiryOpen(true)}
          className={buttonClasses('success', 'lg', 'w-full')}
        >
          Enquire Now
        </button>
      </div>

      <MobileProductStickyBar
        unitPrice={pricing.effectiveUnitPrice}
        uom={product.uom || 'PCS'}
        showPrice={showPrice}
        onAddToQuote={handleAddToQuote}
        disabled={!pricing.isValidQty}
      />

      <QuickEnquiryModal
        isOpen={enquiryOpen}
        onClose={() => setEnquiryOpen(false)}
        productId={product.id}
        productName={product.name}
        sku={product.sku}
        moq={product.moq || 1}
        initialQty={pricing.qty}
        selectedColor={selectedColor}
        selectedSize={selectedSize}
        brandingType={activeBranding?.name || null}
        printPosition={selectedPosition}
        isSampleRequest={isSampleRequest}
      />
    </div>
  );
}
