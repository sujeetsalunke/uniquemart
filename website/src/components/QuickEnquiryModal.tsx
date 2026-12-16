'use client';

import { useEffect, useState } from 'react';
import { Loader2, X } from 'lucide-react';
import { validateQuickEnquiry } from '@/lib/validators';
import { Alert } from './ui/Alert';
import { buttonClasses } from './ui/Button';

interface QuickEnquiryModalProps {
  isOpen: boolean;
  onClose: () => void;
  productId: number;
  productName: string;
  sku: string;
  moq: number;
  initialQty: number;
  unitPrice: number;
  selectedColor: string | null;
  selectedSize: string | null;
  brandingType: string | null;
  printPosition: string | null;
  isSampleRequest: boolean;
}

export function QuickEnquiryModal({
  isOpen,
  onClose,
  productId,
  productName,
  sku,
  moq,
  initialQty,
  unitPrice,
  selectedColor,
  selectedSize,
  brandingType,
  printPosition,
  isSampleRequest,
}: QuickEnquiryModalProps) {
  const [name, setName] = useState('');
  const [companyName, setCompanyName] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [qty, setQty] = useState(initialQty);
  const [notes, setNotes] = useState('');
  const [honeypot, setHoneypot] = useState('');
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [serverError, setServerError] = useState<string | null>(null);
  const [referenceCode, setReferenceCode] = useState<string | null>(null);

  useEffect(() => {
    setQty(initialQty);
  }, [initialQty]);

  useEffect(() => {
    if (!isOpen) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose();
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [isOpen, onClose]);

  if (!isOpen) return null;

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setServerError(null);

    const nextErrors = validateQuickEnquiry({ name, phone, email, qty, moq });
    setErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) return;

    setSubmitting(true);
    try {
      const res = await fetch('/api/quote', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          website_url: honeypot,
          contact_name: name.trim(),
          company_name: companyName.trim() || undefined,
          phone: phone.trim(),
          email: email.trim() || undefined,
          is_sample_request: isSampleRequest,
          notes: notes.trim() || undefined,
          items: [
            {
              product_id: productId,
              sku,
              name: productName,
              qty,
              unit_price: unitPrice,
              selected_color: selectedColor,
              selected_size: selectedSize,
              branding_type: brandingType,
              print_position: printPosition,
            },
          ],
        }),
      });

      const data = (await res.json()) as { lead?: { lead_number?: string }; lead_number?: string; message?: string };
      if (!res.ok) {
        setServerError(data.message || 'Could not submit enquiry. Please check your details.');
        return;
      }

      setReferenceCode(data.lead?.lead_number || data.lead_number || 'Submitted');
    } catch {
      setServerError('Network error while submitting enquiry. Please try again.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Quick Product Enquiry">
      <div className="bg-white rounded-xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl border border-slate-200 space-y-4">
        <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
          <div>
            <h3 className="font-heading font-bold text-base text-[#0F172A]">Quick Bulk Enquiry</h3>
            <p className="text-xs text-slate-500 mt-0.5">{productName} ({sku})</p>
          </div>
          <button
            type="button"
            onClick={onClose}
            aria-label="Close enquiry modal"
            className="w-9 h-9 rounded-lg flex items-center justify-center text-slate-500 hover:bg-slate-100"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {referenceCode ? (
          <div className="space-y-4">
            <Alert variant="success" title="Enquiry Received!">
              Your quotation request has been logged in our CRM. Reference Number:{' '}
              <strong className="font-mono">{referenceCode}</strong>. Our account team will contact you within 24 hours.
            </Alert>
            <button type="button" onClick={onClose} className={buttonClasses('primary', 'md', 'w-full')}>
              Done
            </button>
          </div>
        ) : (
          <form onSubmit={onSubmit} className="space-y-3.5 text-xs" noValidate>
            {serverError && <Alert variant="error">{serverError}</Alert>}

            {/* Anti-spam Honeypot */}
            <input
              type="text"
              name="website_url"
              value={honeypot}
              onChange={(e) => setHoneypot(e.target.value)}
              tabIndex={-1}
              autoComplete="off"
              className="hidden"
              aria-hidden="true"
            />

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label className="block font-heading font-semibold text-slate-700 mb-1">Your Name *</label>
                <input
                  type="text"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder="Rahul Sharma"
                  className="w-full h-10 px-3 rounded-lg border border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0284C7] focus:outline-none"
                />
                {errors.name && <p className="text-[11px] text-[#DC2626] mt-1">{errors.name}</p>}
              </div>
              <div>
                <label className="block font-heading font-semibold text-slate-700 mb-1">Company Name</label>
                <input
                  type="text"
                  value={companyName}
                  onChange={(e) => setCompanyName(e.target.value)}
                  placeholder="Acme Technologies Pvt Ltd"
                  className="w-full h-10 px-3 rounded-lg border border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0284C7] focus:outline-none"
                />
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label className="block font-heading font-semibold text-slate-700 mb-1">Mobile Number *</label>
                <input
                  type="tel"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="9876543210"
                  className="w-full h-10 px-3 rounded-lg border border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0284C7] focus:outline-none"
                />
                {errors.phone && <p className="text-[11px] text-[#DC2626] mt-1">{errors.phone}</p>}
              </div>
              <div>
                <label className="block font-heading font-semibold text-slate-700 mb-1">Work Email</label>
                <input
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="rahul@company.com"
                  className="w-full h-10 px-3 rounded-lg border border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0284C7] focus:outline-none"
                />
                {errors.email && <p className="text-[11px] text-[#DC2626] mt-1">{errors.email}</p>}
              </div>
            </div>

            <div>
              <label className="block font-heading font-semibold text-slate-700 mb-1">Required Quantity (Min {moq}) *</label>
              <input
                type="number"
                min={moq}
                value={qty}
                onChange={(e) => setQty(Number(e.target.value) || 0)}
                className="w-full h-10 px-3 rounded-lg border border-slate-200 bg-[#F8FAFC] font-mono font-bold focus:bg-white focus:border-[#0284C7] focus:outline-none"
              />
              {errors.qty && <p className="text-[11px] text-[#DC2626] mt-1">{errors.qty}</p>}
            </div>

            <div>
              <label className="block font-heading font-semibold text-slate-700 mb-1">Branding / Delivery Notes</label>
              <textarea
                rows={2}
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                placeholder="Delivery city, target date, logo placement..."
                className="w-full p-3 rounded-lg border border-slate-200 bg-[#F8FAFC] focus:bg-white focus:border-[#0284C7] focus:outline-none"
              />
            </div>

            <div className="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
              <button type="button" onClick={onClose} className={buttonClasses('secondary', 'sm')}>
                Cancel
              </button>
              <button type="submit" disabled={submitting} className={buttonClasses('primary', 'md')}>
                {submitting && <Loader2 className="w-4 h-4 animate-spin" />}
                <span>{submitting ? 'Submitting...' : 'Submit Enquiry'}</span>
              </button>
            </div>
          </form>
        )}
      </div>
    </div>
  );
}
