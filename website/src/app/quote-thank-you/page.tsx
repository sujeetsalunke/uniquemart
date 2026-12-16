import Link from 'next/link';
import { CheckCircle2, MessageCircle, Search } from 'lucide-react';
import { getBootstrapData } from '@/lib/crm-api';
import { buttonClasses } from '@/components/ui/Button';

interface QuoteThankYouPageProps {
  searchParams: Promise<{ ref?: string }>;
}

export default async function QuoteThankYouPage({ searchParams }: QuoteThankYouPageProps) {
  const { ref } = await searchParams;
  const bootstrap = await getBootstrapData();
  const reference = ref || 'LD-RECEIVED';
  const phone = bootstrap.company?.whatsapp || bootstrap.company?.phone || '919876543210';
  const waDigits = phone.replace(/\D/g, '');
  const waHref = `https://wa.me/${waDigits}?text=${encodeURIComponent(
    `Hi Unique World, I just submitted a bulk quote request. Reference: ${reference}`
  )}`;

  return (
    <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20">
      <div className="rounded-2xl border border-[#E2E4E7] bg-white p-8 sm:p-12 text-center space-y-6">
        <div className="w-14 h-14 mx-auto rounded-full bg-[#E8F7EE] text-[#159A49] flex items-center justify-center">
          <CheckCircle2 className="w-8 h-8" />
        </div>

        <div className="space-y-2">
          <p className="text-sm font-heading font-semibold text-[#0D632E]">Quotation Request Confirmed</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Thank You! Your Bulk Enquiry Is Logged
          </h1>
          <p className="text-sm sm:text-base text-[#5D5E61] max-w-xl mx-auto">
            Our corporate gifting desk will share your 24-hour digital logo mockup and formal GST quotation shortly.
          </p>
        </div>

        <div className="inline-block rounded-xl bg-[#F3F5F7] border border-[#E2E4E7] px-6 py-4">
          <p className="text-xs font-heading font-semibold text-[#66686D]">Enquiry Reference Number</p>
          <p className="font-heading text-2xl font-bold text-[#181A1C] tabular-nums mt-1">{reference}</p>
        </div>

        <div className="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
          <a
            href={waHref}
            target="_blank"
            rel="noopener noreferrer"
            className={buttonClasses('success', 'lg')}
          >
            <MessageCircle className="w-4 h-4" />
            <span>Fast-Track on WhatsApp</span>
          </a>
          <Link href="/track-order" className={buttonClasses('secondary', 'lg')}>
            <Search className="w-4 h-4" />
            <span>Track Quotation Status</span>
          </Link>
        </div>
      </div>
    </div>
  );
}
