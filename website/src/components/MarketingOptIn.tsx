'use client';

export function MarketingOptIn({ checked, onChange }: { checked: boolean; onChange: (value: boolean) => void }) {
  return (
    <label className="flex items-start gap-2 text-sm text-[#5D5E61]">
      <input type="checkbox" checked={checked} onChange={(event) => onChange(event.target.checked)} className="mt-1" />
      <span>Email me product updates and offers. I can unsubscribe at any time. I will receive a confirmation email.</span>
    </label>
  );
}
