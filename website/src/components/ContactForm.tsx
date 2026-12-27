'use client';

import { useState } from 'react';
import { MarketingOptIn } from './MarketingOptIn';
import { CheckCircle2 } from 'lucide-react';
import { buttonClasses } from './ui/Button';

export function ContactForm() {
  const [companyName, setCompanyName] = useState('');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [marketingOptIn, setMarketingOptIn] = useState(false);
  const [phone, setPhone] = useState('');
  const [message, setMessage] = useState('');
  const [honeypot, setHoneypot] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [submittedRef, setSubmittedRef] = useState<string | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg(null);
    if (!name.trim() || !email.trim() || !phone.trim() || !message.trim()) {
      setErrorMsg('Please fill in your name, email, phone number, and message.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await fetch('/api/quote', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          company_name: companyName.trim() || name.trim(),
          contact_name: name.trim(),
          email: email.trim(),
          marketing_opt_in: marketingOptIn,
          phone: phone.trim(),
          notes: message.trim(),
          website_url: honeypot,
        }),
      });
      const data = (await res.json()) as { lead_code?: string; lead_number?: string; message?: string };
      if (!res.ok) {
        setErrorMsg(data.message || 'Unable to send your message. Please try again.');
      } else {
        setSubmittedRef(data.lead_code || data.lead_number || 'RECEIVED');
      }
    } catch {
      setErrorMsg('Network error. Please call or email our sales desk.');
    } finally {
      setSubmitting(false);
    }
  };

  if (submittedRef) {
    return (
      <div className="rounded-2xl border border-[#159A49]/40 bg-[#E8F7EE] p-6 space-y-2">
        <div className="flex items-center gap-2 font-heading font-bold text-base text-[#0D632E]">
          <CheckCircle2 className="w-5 h-5" />
          <span>Message Received ({submittedRef})</span>
        </div>
        <p className="text-sm text-[#181A1C]">
          Thank you for reaching out. Our corporate account manager will contact you within 1 business day.
        </p>
      </div>
    );
  }

  return (
    <form onSubmit={handleSubmit} className="rounded-2xl border border-[#E2E4E7] bg-white p-6 sm:p-8 space-y-4">
      <h2 className="font-heading font-bold text-xl text-[#181A1C]">Send Us a Message</h2>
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
          <label htmlFor="c-name" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Your Name *</label>
          <input
            id="c-name"
            type="text"
            required
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Rohan Deshmukh"
            className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
        </div>
        <div>
          <label htmlFor="c-company" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Company Name</label>
          <input
            id="c-company"
            type="text"
            value={companyName}
            onChange={(e) => setCompanyName(e.target.value)}
            placeholder="Apex Precision Engineering"
            className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
        </div>
        <div>
          <label htmlFor="c-email" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Work Email *</label>
          <input
            id="c-email"
            type="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="procurement@company.com"
            className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
        </div>
        <div>
          <label htmlFor="c-phone" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Phone / WhatsApp *</label>
          <input
            id="c-phone"
            type="tel"
            required
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            placeholder="+91 98765 43210"
            className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm focus:bg-white focus:border-[#0077B6] focus:outline-none"
          />
        </div>
      </div>

      <div>
        <label htmlFor="c-msg" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">Requirement / Message *</label>
        <textarea
          id="c-msg"
          rows={4}
          required
          value={message}
          onChange={(e) => setMessage(e.target.value)}
          placeholder="Tell us about your event, gift quantity, or sample request..."
          className="w-full p-4 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] text-sm focus:bg-white focus:border-[#0077B6] focus:outline-none"
        />
      </div>

      {errorMsg && (
        <p role="alert" className="text-xs font-semibold text-[#D32027]">
          {errorMsg}
        </p>
      )}

      <MarketingOptIn checked={marketingOptIn} onChange={setMarketingOptIn} />
      <button type="submit" disabled={submitting} className={buttonClasses('primary', 'md')}>
        {submitting ? 'Sending...' : 'Send Enquiry'}
      </button>
    </form>
  );
}
