import type { Metadata } from 'next';
import Link from 'next/link';
import { getFaqs } from '@/lib/crm-api';
import type { WebFaqItem } from '@/types/crm';
import { FaqAccordion } from '@/components/FaqAccordion';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'Frequently Asked Questions — Corporate Gifting & Branding',
  description:
    'Answers on MOQ, 24-hour digital logo mockups, physical pre-production samples, GST invoicing, and pan-India corporate delivery.',
  alternates: { canonical: '/faqs' },
};

const FALLBACK_FAQS: WebFaqItem[] = [
  {
    id: 1,
    category: 'Ordering & MOQ',
    question: 'What is the minimum order quantity (MOQ) for customized corporate gifts?',
    answer: 'Most drinkware, apparel, and joining kits start at MOQ 25 to 50 units, while select economy giveaways start at MOQ 100 units.',
    sort_order: 1,
  },
  {
    id: 2,
    category: 'Logo Branding',
    question: 'How long does it take to receive a digital logo mockup?',
    answer: 'We share digital logo placement proofs within 24 hours of receiving your PNG, JPG, WEBP, or PDF artwork.',
    sort_order: 2,
  },
  {
    id: 3,
    category: 'Samples & QC',
    question: 'Can we approve a physical sample before bulk production?',
    answer: 'Yes. You can toggle "Request 1 Physical Sample" on any product page or quote enquiry before approving the full bulk run.',
    sort_order: 3,
  },
  {
    id: 4,
    category: 'Billing & GST',
    question: 'Do you provide 100% GST-compliant tax invoices?',
    answer: 'Yes. Every B2B order includes a formal GST tax invoice with HSN codes so your organization can claim full Input Tax Credit.',
    sort_order: 4,
  },
];

export default async function FaqsPage() {
  const crmFaqs = await getFaqs();
  const faqs = crmFaqs.length > 0 ? crmFaqs : FALLBACK_FAQS;

  const jsonLd = {
    '@context': 'https://schema.org',
    '@type': 'FAQPage',
    mainEntity: faqs.map((f) => ({
      '@type': 'Question',
      name: f.question,
      acceptedAnswer: { '@type': 'Answer', text: f.answer },
    })),
  };

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }} />

      <div className="border-b border-[#E2E4E7] pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div className="space-y-1.5">
          <p className="text-sm font-heading font-semibold text-[#0077B6]">Procurement Help Center</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Frequently Asked Questions
          </h1>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Everything HR and procurement teams need to know about bulk corporate gifting.
          </p>
        </div>
        <Link href="/quote-basket" className={buttonClasses('primary', 'md')}>
          Request Quote
        </Link>
      </div>

      <FaqAccordion faqs={faqs} />
    </div>
  );
}
