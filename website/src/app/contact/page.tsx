import type { Metadata } from 'next';
import { Mail, MapPin, MessageCircle, Phone } from 'lucide-react';
import { getBootstrapData } from '@/lib/crm-api';
import { ContactForm } from '@/components/ContactForm';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'Contact Unique World — Corporate Gifting Desk',
  description:
    'Get in touch with Unique World for bulk corporate gifting quotations, custom logo mockups, physical samples, and pan-India dispatch.',
  alternates: { canonical: '/contact' },
};

export default async function ContactPage() {
  const bootstrap = await getBootstrapData();
  const company = bootstrap.company;
  const phone = company?.phone || '+91 98765 43210';
  const email = company?.email || 'sales@uniqueworldstore.in';
  const waDigits = (company?.whatsapp || phone).replace(/\D/g, '');
  const address = [company?.address, company?.city, company?.state, company?.pincode].filter(Boolean).join(', ') || 'Mumbai, Maharashtra, India';

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-10">
      <div className="space-y-1.5 border-b border-[#E2E4E7] pb-6">
        <p className="text-sm font-heading font-semibold text-[#0077B6]">Procurement Support</p>
        <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
          Contact Our Corporate Gifting Desk
        </h1>
        <p className="text-sm sm:text-[15px] text-[#66686D]">
          Speak directly with our account team for bulk pricing, physical samples, and custom hamper curation.
        </p>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div className="lg:col-span-5 space-y-4">
          <div className="rounded-2xl border border-[#E2E4E7] bg-[#F3F5F7] p-6 space-y-5">
            <div className="flex items-start gap-3">
              <Phone className="w-5 h-5 text-[#D32027] shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-heading font-bold text-[#66686D]">Phone</p>
                <a href={`tel:${phone.replace(/\s+/g, '')}`} className="font-heading font-bold text-base text-[#181A1C] hover:text-[#D32027]">
                  {phone}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-3">
              <Mail className="w-5 h-5 text-[#0077B6] shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-heading font-bold text-[#66686D]">Email</p>
                <a href={`mailto:${email}`} className="font-heading font-bold text-base text-[#181A1C] hover:text-[#0077B6]">
                  {email}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-3">
              <MapPin className="w-5 h-5 text-[#159A49] shrink-0 mt-0.5" />
              <div>
                <p className="text-xs font-heading font-bold text-[#66686D]">Office &amp; Studio</p>
                <p className="text-sm text-[#181A1C] leading-relaxed">{address}</p>
                {company?.gst_number && (
                  <p className="text-xs font-semibold text-[#0D632E] mt-1">GSTIN: {company.gst_number}</p>
                )}
              </div>
            </div>

            <a
              href={`https://wa.me/${waDigits}?text=${encodeURIComponent('Hi Unique World, I would like to discuss a corporate gifting requirement.')}`}
              target="_blank"
              rel="noopener noreferrer"
              className={buttonClasses('success', 'md', 'w-full')}
            >
              <MessageCircle className="w-4 h-4" />
              <span>Chat on WhatsApp</span>
            </a>
          </div>
        </div>

        <div className="lg:col-span-7">
          <ContactForm />
        </div>
      </div>
    </div>
  );
}
