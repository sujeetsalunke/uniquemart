import type { Metadata } from 'next';
import Image from 'next/image';
import Link from 'next/link';
import { Star } from 'lucide-react';
import { getClients, getHomeData, resolveCrmMediaUrl } from '@/lib/crm-api';
import { buttonClasses } from '@/components/ui/Button';

export const metadata: Metadata = {
  title: 'Our Corporate Clients & Testimonials',
  description:
    'Trusted by HR, Procurement, and Admin teams across India for employee onboarding kits, custom apparel, and festive corporate gifting.',
  alternates: { canonical: '/clients' },
};

export default async function ClientsPage() {
  const [clients, home] = await Promise.all([getClients(), getHomeData()]);
  const clientList = clients.length > 0 ? clients : home.clients;

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-14">
      <div className="border-b border-[#E2E4E7] pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div className="space-y-1.5">
          <p className="text-sm font-heading font-semibold text-[#0077B6]">Trusted B2B Partnerships</p>
          <h1 className="font-heading text-3xl sm:text-4xl font-bold text-[#181A1C]">
            Clients &amp; Procurement Stories
          </h1>
          <p className="text-sm sm:text-[15px] text-[#66686D]">
            Organizations that rely on Unique World for recurring employee kits, uniforms, and corporate events.
          </p>
        </div>
        <Link href="/quote-basket" className={buttonClasses('primary', 'md')}>
          Request Bulk Quote
        </Link>
      </div>

      {/* Client Logos */}
      {clientList.length > 0 && (
        <section className="space-y-5">
          <h2 className="font-heading text-2xl font-bold text-[#181A1C]">Brands We Serve</h2>
          <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            {clientList.map((client) => {
              const logo = resolveCrmMediaUrl(client.logo_url || client.logo_path);
              return (
                <div
                  key={client.id}
                  className="h-20 px-4 rounded-xl border border-[#E2E4E7] bg-white flex items-center justify-center"
                >
                  {logo ? (
                    <Image
                      src={logo}
                      alt={client.name}
                      width={130}
                      height={48}
                      className="max-h-10 w-auto object-contain"
                    />
                  ) : (
                    <span className="font-heading font-semibold text-sm text-[#181A1C] text-center truncate">
                      {client.name}
                    </span>
                  )}
                </div>
              );
            })}
          </div>
        </section>
      )}

      {/* Testimonials */}
      {home.testimonials.length > 0 && (
        <section className="space-y-5">
          <h2 className="font-heading text-2xl font-bold text-[#181A1C]">What Procurement &amp; HR Teams Say</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {home.testimonials.map((item) => (
              <blockquote
                key={item.id}
                className="rounded-2xl border border-[#E2E4E7] bg-white p-6 flex flex-col justify-between gap-4"
              >
                <div className="space-y-3">
                  <div className="flex gap-1 text-[#F5B800]">
                    {Array.from({ length: item.rating || 5 }).map((_, i) => (
                      <Star key={i} className="w-4 h-4 fill-current" />
                    ))}
                  </div>
                  <p className="text-sm sm:text-[15px] text-[#5D5E61] leading-relaxed">&ldquo;{item.quote}&rdquo;</p>
                </div>
                <footer className="pt-3 border-t border-[#E2E4E7]">
                  <p className="font-heading font-bold text-sm text-[#181A1C]">{item.client_name}</p>
                  <p className="text-[13px] text-[#66686D]">
                    {[item.designation, item.company_name].filter(Boolean).join(', ')}
                  </p>
                </footer>
              </blockquote>
            ))}
          </div>
        </section>
      )}
    </div>
  );
}
