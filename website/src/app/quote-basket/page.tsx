'use client';

import { useState } from 'react';
import { MarketingOptIn } from '@/components/MarketingOptIn';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { Minus, Plus, ShoppingBag, Trash2 } from 'lucide-react';
import { useQuoteBasket } from '@/context/QuoteBasketContext';
import { LogoUploader } from '@/components/LogoUploader';
import { getStoredUtmParams } from '@/components/UtmTracker';
import { buttonClasses } from '@/components/ui/Button';

export default function QuoteBasketPage() {
  const router = useRouter();
  const { items, estimatedSubtotal, updateQty, removeItem, clearBasket } = useQuoteBasket();

  const [companyName, setCompanyName] = useState('');
  const [contactPerson, setContactPerson] = useState('');
  const [email, setEmail] = useState('');
  const [marketingOptIn, setMarketingOptIn] = useState(false);
  const [phone, setPhone] = useState('');
  const [gstNumber, setGstNumber] = useState('');
  const [deliveryCity, setDeliveryCity] = useState('');
  const [deliveryTimeline, setDeliveryTimeline] = useState('');
  const [notes, setNotes] = useState('');
  const [logoFile, setLogoFile] = useState<File | null>(null);
  const [honeypot, setHoneypot] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg(null);

    if (!companyName.trim() || !contactPerson.trim() || !email.trim() || !phone.trim()) {
      setErrorMsg('Please fill in company name, contact person, work email, and phone number.');
      return;
    }

    setSubmitting(true);
    try {
      const formData = new FormData();
      formData.append('company_name', companyName.trim());
      formData.append('contact_name', contactPerson.trim());
      formData.append('email', email.trim());
      if (marketingOptIn) formData.append('marketing_opt_in', '1');
      formData.append('phone', phone.trim());
      if (gstNumber.trim()) formData.append('gst_number', gstNumber.trim().toUpperCase());
      if (deliveryCity.trim()) formData.append('city', deliveryCity.trim());
      const combinedNotes = [deliveryTimeline.trim() ? `Timeline: ${deliveryTimeline.trim()}` : '', notes.trim()]
        .filter(Boolean)
        .join(' | ');
      if (combinedNotes) formData.append('notes', combinedNotes);
      const utms = getStoredUtmParams();
      for (const [k, v] of Object.entries(utms)) {
        if (v) formData.append(k, v);
      }
      if (honeypot) formData.append('website_url', honeypot);

      if (items.length > 0) {
        formData.append(
          'items',
          JSON.stringify(
            items.map((item) => ({
              product_id: item.product_id,
              quantity: item.qty,
              branding_notes: [
                item.selected_color ? `Color: ${item.selected_color}` : '',
                item.selected_size ? `Size: ${item.selected_size}` : '',
                item.branding_type ? `Branding: ${item.branding_type}` : '',
                item.print_position ? `Position: ${item.print_position}` : '',
              ]
                .filter(Boolean)
                .join(', ') || undefined,
            }))
          )
        );
      }

      if (logoFile) {
        formData.append('logo_file', logoFile);
      }

      const res = await fetch('/api/quote', {
        method: 'POST',
        body: formData,
      });

      const data = (await res.json()) as { lead_code?: string; lead_number?: string; message?: string };
      if (!res.ok) {
        setErrorMsg(data.message || 'Unable to submit quote request. Please verify your details.');
        setSubmitting(false);
        return;
      }

      clearBasket();
      const ref = data.lead_code || data.lead_number || 'RECEIVED';
      router.push(`/quote-thank-you?ref=${encodeURIComponent(ref)}`);
    } catch {
      setErrorMsg('Network error while submitting quotation. Please try again.');
      setSubmitting(false);
    }
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8">
      <div className="border-b border-[#E2E4E7] pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div className="space-y-1.5">
          <p className="text-sm font-heading font-semibold text-[#0077B6]">Bulk Quotation &amp; Mockup Desk</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Quote Basket &amp; GST Enquiry
          </h1>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Review your selected items, upload your logo for a free 24-hr mockup, and receive a formal GST quote.
          </p>
        </div>
        <Link href="/products" className={buttonClasses('secondary', 'md')}>
          Add More Products
        </Link>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {/* Left: Basket Items */}
        <div className="lg:col-span-5 space-y-4">
          <div className="rounded-2xl border border-[#E2E4E7] bg-white p-5 sm:p-6 space-y-4">
            <div className="flex items-center justify-between border-b border-[#E2E4E7] pb-3">
              <h2 className="font-heading font-bold text-lg text-[#181A1C] flex items-center gap-2">
                <ShoppingBag className="w-5 h-5 text-[#D32027]" />
                <span>Selected Items ({items.length})</span>
              </h2>
              {estimatedSubtotal > 0 && (
                <span className="text-sm font-heading font-bold text-[#0D632E] tabular-nums">
                  Est. ₹{estimatedSubtotal.toLocaleString('en-IN')}
                </span>
              )}
            </div>

            {items.length === 0 ? (
              <div className="py-8 text-center space-y-3">
                <p className="text-sm font-semibold text-[#181A1C]">No products in your Quote Basket yet.</p>
                <p className="text-xs text-[#66686D]">
                  You can still submit a custom bulk requirement using the form, or browse our catalog first.
                </p>
                <Link href="/products" className={buttonClasses('primary', 'sm')}>
                  Browse Catalog
                </Link>
              </div>
            ) : (
              <div className="space-y-3">
                {items.map((item, idx) => (
                  <div key={`${item.product_id}-${idx}`} className="rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] p-4 space-y-3">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <Link
                          href={`/products/${item.slug}`}
                          className="font-heading font-semibold text-sm text-[#181A1C] hover:text-[#D32027] line-clamp-2"
                        >
                          {item.name}
                        </Link>
                        <p className="text-xs text-[#66686D] mt-0.5 tabular-nums">
                          {item.sku} • MOQ {item.moq}
                        </p>
                      </div>
                      <button
                        type="button"
                        onClick={() => removeItem(idx)}
                        aria-label={`Remove ${item.name}`}
                        className="p-1.5 rounded-full text-[#D32027] hover:bg-[#FDECEC] transition-colors cursor-pointer"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    </div>

                    {(item.selected_color || item.selected_size || item.branding_type) && (
                      <div className="flex flex-wrap gap-1.5 text-xs font-semibold">
                        {item.selected_color && (
                          <span className="px-2.5 py-0.5 rounded-full bg-white border border-[#E2E4E7] text-[#181A1C]">
                            {item.selected_color}
                          </span>
                        )}
                        {item.selected_size && (
                          <span className="px-2.5 py-0.5 rounded-full bg-white border border-[#E2E4E7] text-[#181A1C]">
                            Size {item.selected_size}
                          </span>
                        )}
                        {item.branding_type && (
                          <span className="px-2.5 py-0.5 rounded-full bg-[#E6F4FA] text-[#004E78]">
                            {item.branding_type}
                          </span>
                        )}
                      </div>
                    )}

                    <div className="flex items-center justify-between pt-1">
                      <div className="inline-flex items-center rounded-full border border-[#E2E4E7] bg-white overflow-hidden">
                        <button
                          type="button"
                          onClick={() => updateQty(idx, Math.max(item.moq, item.qty - 10))}
                          aria-label="Decrease quantity"
                          className="w-8 h-8 flex items-center justify-center text-[#181A1C] hover:bg-[#F3F5F7]"
                        >
                          <Minus className="w-3.5 h-3.5" />
                        </button>
                        <input
                          type="number"
                          min={1}
                          value={item.qty}
                          onChange={(e) => updateQty(idx, Math.max(1, Number(e.target.value) || item.moq))}
                          aria-label={`Quantity for ${item.name}`}
                          className="w-16 h-8 text-center text-xs font-heading font-bold tabular-nums text-[#181A1C] border-x border-[#E2E4E7] focus:outline-none"
                        />
                        <button
                          type="button"
                          onClick={() => updateQty(idx, item.qty + 10)}
                          aria-label="Increase quantity"
                          className="w-8 h-8 flex items-center justify-center text-[#181A1C] hover:bg-[#F3F5F7]"
                        >
                          <Plus className="w-3.5 h-3.5" />
                        </button>
                      </div>

                      {item.unit_price > 0 && (
                        <p className="text-xs font-heading font-bold text-[#181A1C] tabular-nums">
                          ₹{(item.unit_price * item.qty).toLocaleString('en-IN')}
                        </p>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>

        {/* Right: Corporate Contact & Logo Upload Form */}
        <div className="lg:col-span-7">
          <form onSubmit={handleSubmit} className="rounded-2xl border border-[#E2E4E7] bg-white p-6 sm:p-8 space-y-5">
            <h2 className="font-heading font-bold text-xl text-[#181A1C] border-b border-[#E2E4E7] pb-3">
              Company &amp; Delivery Details
            </h2>

            <input
              type="text"
              tabIndex={-1}
              autoComplete="off"
              value={honeypot}
              onChange={(e) => setHoneypot(e.target.value)}
              className="hidden"
              aria-hidden="true"
            />

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label htmlFor="qb-company" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                  Company Name *
                </label>
                <input
                  id="qb-company"
                  type="text"
                  required
                  value={companyName}
                  onChange={(e) => setCompanyName(e.target.value)}
                  placeholder="TechVista Systems Pvt Ltd"
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
                />
              </div>

              <div>
                <label htmlFor="qb-contact" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                  Contact Person *
                </label>
                <input
                  id="qb-contact"
                  type="text"
                  required
                  value={contactPerson}
                  onChange={(e) => setContactPerson(e.target.value)}
                  placeholder="Priya Kulkarni"
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
                />
              </div>

              <div>
                <label htmlFor="qb-email" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                  Work Email *
                </label>
                <input
                  id="qb-email"
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="procurement@company.com"
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
                />
              </div>

              <div>
                <label htmlFor="qb-phone" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                  Phone / WhatsApp *
                </label>
                <input
                  id="qb-phone"
                  type="tel"
                  required
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="+91 98765 43210"
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
                />
              </div>

              <div>
                <label htmlFor="qb-gst" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                  GSTIN (Optional)
                </label>
                <input
                  id="qb-gst"
                  type="text"
                  value={gstNumber}
                  onChange={(e) => setGstNumber(e.target.value)}
                  placeholder="27AABCU9603R1ZM"
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
                />
              </div>

              <div>
                <label htmlFor="qb-city" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                  Delivery City &amp; Timeline
                </label>
                <input
                  id="qb-city"
                  type="text"
                  value={deliveryCity}
                  onChange={(e) => setDeliveryCity(e.target.value)}
                  placeholder="Pune / Mumbai — Within 10 days"
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
                />
              </div>
            </div>

            <div>
              <label htmlFor="qb-notes" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
                Branding / Packaging Notes (Optional)
              </label>
              <textarea
                id="qb-notes"
                rows={3}
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="Specify logo placement, custom welcome card message, or multi-location dispatch requirements..."
                className="w-full p-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm text-[#181A1C] focus:bg-white focus:border-[#0077B6] focus:outline-none"
              />
            </div>

            <LogoUploader file={logoFile} onFileChange={setLogoFile} />

            {errorMsg && (
              <div role="alert" className="rounded-xl bg-[#FDECEC] border border-[#D32027]/30 px-4 py-3 text-xs font-semibold text-[#8F1419]">
                {errorMsg}
              </div>
            )}

            <div className="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <p className="text-xs text-[#66686D]">100% GST invoicing • Digital mockup within 24 hours</p>
              <MarketingOptIn checked={marketingOptIn} onChange={setMarketingOptIn} />
              <button type="submit" disabled={submitting} className={buttonClasses('primary', 'lg')}>
                {submitting ? 'Submitting Quote Request...' : 'Submit Bulk Quote Request'}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}
