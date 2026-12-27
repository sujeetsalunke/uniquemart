'use client';

import { useState } from 'react';
import { MarketingOptIn } from './MarketingOptIn';
import { CheckCircle2, Mail, Phone } from 'lucide-react';
import { buttonClasses } from './ui/Button';

interface BulkQuoteInlineFormProps {
  phone: string;
  email: string;
}

export function BulkQuoteInlineForm({ phone, email }: BulkQuoteInlineFormProps) {
  const [companyName, setCompanyName] = useState('');
  const [workEmail, setWorkEmail] = useState('');
  const [marketingOptIn, setMarketingOptIn] = useState(false);
  const [contactPhone, setContactPhone] = useState('');
  const [quantity, setQuantity] = useState('');
  const [budget, setBudget] = useState('');
  const [honeypot, setHoneypot] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [submittedRef, setSubmittedRef] = useState<string | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg(null);
    if (!companyName.trim() || !workEmail.trim() || !contactPhone.trim()) {
      setErrorMsg('Please enter your company name, work email, and phone number.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await fetch('/api/quote', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          company_name: companyName.trim(),
          contact_name: companyName.trim(),
          email: workEmail.trim(),
          marketing_opt_in: marketingOptIn,
          phone: contactPhone.trim(),
          notes: `Bulk Ordering & Branding Enquiry | Qty: ${quantity || 'TBD'} | Per-Unit Budget: ${budget || 'TBD'}`,
          website_url: honeypot,
        }),
      });
      const data = (await res.json()) as { lead_code?: string; lead_number?: string; message?: string };
      if (!res.ok) {
        setErrorMsg(data.message || 'Unable to submit enquiry. Please try again.');
      } else {
        setSubmittedRef(data.lead_code || data.lead_number || 'RECEIVED');
      }
    } catch {
      setErrorMsg('Network error. Please try again or call our desk.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
      <div className="rounded-2xl bg-[#F3F5F7] border border-[#E2E4E7] p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div className="lg:col-span-5 space-y-4">
          <h2 className="font-heading text-2xl sm:text-[28px] font-bold text-[#181A1C]">
            Request Sample &amp; Bulk GST Quote
          </h2>
          <p className="text-sm sm:text-[15px] text-[#5D5E61] leading-relaxed">
            Share your target budget, quantity, and event date — our team will curate options and send a formal GST quote within 24 hours.
          </p>
          <div className="space-y-2.5 pt-2 text-sm font-heading font-semibold text-[#181A1C]">
            <a href={`tel:${phone.replace(/\s+/g, '')}`} className="flex items-center gap-2.5 hover:text-[#D32027]">
              <Phone className="w-4 h-4 text-[#D32027]" />
              <span>{phone}</span>
            </a>
            <a href={`mailto:${email}`} className="flex items-center gap-2.5 hover:text-[#0077B6]">
              <Mail className="w-4 h-4 text-[#0077B6]" />
              <span>{email}</span>
            </a>
          </div>
        </div>

        <div className="lg:col-span-7">
          {submittedRef ? (
            <div className="rounded-xl bg-white border border-[#159A49]/40 p-6 space-y-2">
              <div className="flex items-center gap-2 text-[#0D632E] font-heading font-bold text-base">
                <CheckCircle2 className="w-5 h-5" />
                <span>Bulk Quote Request Received ({submittedRef})</span>
              </div>
              <p className="text-sm text-[#5D5E61]">
                Our corporate gifting coordinator will send digital mockups and GST pricing within 24 hours.
              </p>
            </div>
          ) : (
            <form onSubmit={handleSubmit} className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <input
                type="text"
                tabIndex={-1}
                autoComplete="off"
                value={honeypot}
                onChange={(e) => setHoneypot(e.target.value)}
                className="hidden"
                aria-hidden="true"
              />
              <div>
                <label className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Company Name *</label>
                <input
                  type="text"
                  required
                  placeholder="TechVista Systems Pvt Ltd"
                  value={companyName}
                  onChange={(e) => setCompanyName(e.target.value)}
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
                />
              </div>
              <div>
                <label className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Work Email *</label>
                <input
                  type="email"
                  required
                  placeholder="procurement@company.com"
                  value={workEmail}
                  onChange={(e) => setWorkEmail(e.target.value)}
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
                />
              </div>
              <div>
                <label className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Phone / WhatsApp *</label>
                <input
                  type="tel"
                  required
                  placeholder="+91 98765 43210"
                  value={contactPhone}
                  onChange={(e) => setContactPhone(e.target.value)}
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
                />
              </div>
              <div>
                <label className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Estimated Quantity</label>
                <input
                  type="text"
                  placeholder="e.g. 250 Units"
                  value={quantity}
                  onChange={(e) => setQuantity(e.target.value)}
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
                />
              </div>
              <div className="sm:col-span-2">
                <label className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Per-Unit Budget</label>
                <input
                  type="text"
                  placeholder="e.g. ₹401 – ₹500"
                  value={budget}
                  onChange={(e) => setBudget(e.target.value)}
                  className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
                />
              </div>
              {errorMsg && (
                <p className="sm:col-span-2 text-xs font-semibold text-[#D32027]">{errorMsg}</p>
              )}
              <div className="sm:col-span-2 pt-1">
                <MarketingOptIn checked={marketingOptIn} onChange={setMarketingOptIn} />
                <button type="submit" disabled={submitting} className={buttonClasses('primary', 'md')}>
                  {submitting ? 'Submitting...' : 'Submit Bulk Enquiry'}
                </button>
              </div>
            </form>
          )}
        </div>
      </div>
    </section>
  );
}
