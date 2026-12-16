'use client';

import type { CustomizationOptionItem } from '@/types/crm';

interface BrandingConfiguratorProps {
  isCustomizable: boolean;
  showPrintPosition: boolean;
  options: CustomizationOptionItem[];
  printPositions: string[];
  selectedOptionId: number | null;
  selectedPosition: string | null;
  isSampleRequest: boolean;
  onSelectOption: (id: number | null) => void;
  onSelectPosition: (pos: string | null) => void;
  onToggleSample: (val: boolean) => void;
}

export function BrandingConfigurator({
  isCustomizable,
  showPrintPosition,
  options,
  printPositions,
  selectedOptionId,
  selectedPosition,
  isSampleRequest,
  onSelectOption,
  onSelectPosition,
  onToggleSample,
}: BrandingConfiguratorProps) {
  if (!isCustomizable) {
    return null;
  }

  return (
    <div className="py-5 border-b border-[#E2E4E7] space-y-4">
      <h2 className="font-heading font-bold text-sm text-[#181A1C]">Logo Branding Method</h2>

      {options.length > 0 && (
        <div className="space-y-2">
          <p className="text-xs text-[#66686D]">Select branding technique (optional):</p>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <button
              type="button"
              onClick={() => onSelectOption(null)}
              className={`p-3 rounded-[10px] border text-left text-xs transition-colors ${
                selectedOptionId === null
                  ? 'bg-[#E6F4FA] border-[#0077B6] text-[#004E78]'
                  : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#181A1C] hover:border-[#AAABAE]'
              }`}
            >
              <p className="font-heading font-bold">Plain / No Branding</p>
              <p className="text-xs text-[#66686D]">Standard blank merchandise</p>
            </button>

            {options.map((opt) => {
              const active = selectedOptionId === opt.id;
              const unitCost = Number(opt.unit_cost ?? opt.additional_cost ?? 0);
              const setupFee = Number(opt.setup_cost ?? opt.setup_fee ?? 0);
              return (
                <button
                  key={opt.id}
                  type="button"
                  onClick={() => onSelectOption(opt.id)}
                  className={`p-3 rounded-[10px] border text-left text-xs transition-colors ${
                    active
                      ? 'bg-[#E6F4FA] border-[#0077B6] text-[#004E78]'
                      : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#181A1C] hover:border-[#AAABAE]'
                  }`}
                >
                  <p className="font-heading font-bold">{opt.name}</p>
                  <p className="text-xs text-[#66686D] tabular-nums mt-0.5">
                    +₹{unitCost}/unit{setupFee > 0 ? ` • ₹${setupFee} setup` : ''}
                  </p>
                </button>
              );
            })}
          </div>
        </div>
      )}

      {showPrintPosition && selectedOptionId !== null && printPositions.length > 0 && (
        <div className="space-y-2 pt-2 border-t border-slate-100">
          <p className="text-xs font-heading font-bold text-[#0F172A]">Logo Print Position</p>
          <div className="flex flex-wrap gap-2">
            {printPositions.map((pos) => (
              <button
                key={pos}
                type="button"
                onClick={() => onSelectPosition(selectedPosition === pos ? null : pos)}
                className={`px-3.5 h-9 rounded-full border text-xs font-heading font-semibold transition-colors ${
                  selectedPosition === pos
                    ? 'bg-[#121316] border-[#121316] text-white'
                    : 'bg-[#F3F5F7] border-[#E2E4E7] text-[#181A1C] hover:border-[#121316]'
                }`}
              >
                {pos}
              </button>
            ))}
          </div>
        </div>
      )}

      <label className="flex items-center gap-2.5 pt-2 border-t border-slate-100 cursor-pointer text-xs font-medium text-slate-700">
        <input
          type="checkbox"
          checked={isSampleRequest}
          onChange={(e) => onToggleSample(e.target.checked)}
          className="w-4 h-4 rounded border-slate-300 text-[#16A34A]"
        />
        <span>Request 1 Physical Sample before bulk production</span>
      </label>
    </div>
  );
}
