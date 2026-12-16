'use client';

import { useState } from 'react';
import Link from 'next/link';
import { CheckCircle2, Clock, PackageCheck, Search, Truck } from 'lucide-react';
import { buttonClasses } from '@/components/ui/Button';

interface TrackResponse {
  reference_number?: string;
  type?: string;
  status?: string;
  updated_at?: string;
  milestones?: Array<{ label: string; completed: boolean; date?: string | null }>;
  message?: string;
}

export default function TrackOrderPage() {
  const [reference, setReference] = useState('');
  const [phone, setPhone] = useState('');
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [result, setResult] = useState<TrackResponse | null>(null);

  const handleTrack = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg(null);
    setResult(null);

    const refClean = reference.trim().toUpperCase();
    const phoneDigits = phone.replace(/\D/g, '');

    if (!refClean || refClean.length < 4) {
      setErrorMsg('Please enter a valid Lead or Order reference number (e.g. LD-2026-0001).');
      return;
    }
    if (phoneDigits.length < 8) {
      setErrorMsg('Please enter the registered 10-digit phone number.');
      return;
    }

    setLoading(true);
    try {
      const res = await fetch('/api/track', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ reference_number: refClean, phone: phone.trim() }),
      });
      const data = (await res.json()) as TrackResponse;
      if (!res.ok) {
        setErrorMsg(data.message || 'No matching order or quotation found for those details.');
      } else {
        setResult(data);
      }
    } catch {
      setErrorMsg('Unable to check order status right now. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  const defaultMilestones: Array<{ label: string; completed: boolean; date?: string | null }> = [
    { label: 'Enquiry Received', completed: true, date: null },
    { label: 'Logo Mockup & Sample', completed: false, date: null },
    { label: 'In-House Production', completed: false, date: null },
    { label: 'Pan-India GST Dispatch', completed: false, date: null },
  ];

  const milestones = result?.milestones && result.milestones.length > 0 ? result.milestones : defaultMilestones;

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-10">
      <div className="space-y-2 border-b border-[#E2E4E7] pb-6">
        <p className="text-sm font-heading font-semibold text-[#0077B6]">Live Order &amp; Quotation Tracker</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
          Track Your Bulk Order or Quote
        </h1>
        <p className="text-sm sm:text-[15px] text-[#66686D]">
          Enter your enquiry/order reference number and registered phone number to check live production &amp; dispatch status.
        </p>
      </div>

      <form onSubmit={handleTrack} className="rounded-2xl border border-[#E2E4E7] bg-[#F3F5F7] p-6 sm:p-8 grid grid-cols-1 sm:grid-cols-12 gap-4 items-end">
        <div className="sm:col-span-5">
          <label htmlFor="track-ref" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
            Reference Number *
          </label>
          <input
            id="track-ref"
            type="text"
            required
            value={reference}
            onChange={(e) => setReference(e.target.value)}
            placeholder="e.g. LD-2026-0001 or ORD-2026-001"
            className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
          />
        </div>

        <div className="sm:col-span-4">
          <label htmlFor="track-phone" className="block text-xs font-heading font-bold text-[#181A1C] mb-1.5">
            Registered Phone *
          </label>
          <input
            id="track-phone"
            type="tel"
            required
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            placeholder="9876543210"
            className="w-full h-11 px-4 rounded-xl border border-[#E2E4E7] bg-white text-sm text-[#181A1C] focus:border-[#0077B6] focus:outline-none"
          />
        </div>

        <div className="sm:col-span-3">
          <button type="submit" disabled={loading} className={buttonClasses('primary', 'md', 'w-full h-11')}>
            <Search className="w-4 h-4" />
            <span>{loading ? 'Checking...' : 'Check Status'}</span>
          </button>
        </div>
      </form>

      {errorMsg && (
        <div role="alert" className="rounded-2xl border border-[#D32027]/30 bg-[#FDECEC] p-5 text-sm font-semibold text-[#8F1419]">
          {errorMsg}
        </div>
      )}

      {result && (
        <div className="rounded-2xl border border-[#E2E4E7] bg-white p-6 sm:p-8 space-y-6">
          <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[#E2E4E7] pb-4">
            <div>
              <p className="text-xs font-heading font-semibold text-[#66686D]">Reference</p>
              <p className="font-heading text-xl font-bold text-[#181A1C] tabular-nums">
                {result.reference_number || reference.toUpperCase()}
              </p>
            </div>
            <span className="px-3.5 py-1.5 rounded-full bg-[#E8F7EE] text-[#0D632E] text-xs font-heading font-semibold">
              Status: {result.status || 'In Progress'}
            </span>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-4 gap-4">
            {milestones.map((m, idx) => {
              const Icons = [Clock, PackageCheck, CheckCircle2, Truck];
              const Icon = Icons[idx % Icons.length];
              return (
                <div
                  key={m.label}
                  className={`rounded-xl border p-4 space-y-2 ${
                    m.completed ? 'bg-[#E8F7EE]/60 border-[#159A49]/40' : 'bg-[#F3F5F7] border-[#E2E4E7]'
                  }`}
                >
                  <Icon className={`w-5 h-5 ${m.completed ? 'text-[#159A49]' : 'text-[#AAABAE]'}`} />
                  <p className="font-heading font-bold text-sm text-[#181A1C]">{m.label}</p>
                  {m.date && <p className="text-xs text-[#66686D] tabular-nums">{m.date}</p>}
                </div>
              );
            })}
          </div>
        </div>
      )}

      <div className="text-center pt-2">
        <Link href="/contact" className="text-sm font-heading font-semibold text-[#0077B6] hover:underline">
          Need urgent dispatch assistance? Contact our support desk →
        </Link>
      </div>
    </div>
  );
}
