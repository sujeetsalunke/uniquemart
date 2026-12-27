import Image from 'next/image';
import type { WebClientItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/crm-api';

export function ClientTrustStrip({ clients }: { clients: WebClientItem[] }) {
  if (!clients || clients.length === 0) return null;

  const marqueeItems = [...clients, ...clients];

  return (
    <section className="bg-[#F8FAFC] border-y border-[#E2E4E7] py-10 sm:py-12 overflow-hidden">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div className="space-y-1.5 text-center">
          <div className="flex items-center justify-center gap-4">
            <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
            <h2 className="font-heading text-xl sm:text-2xl font-bold text-[#0B192C]">
              Trusted by Industry Leaders
            </h2>
            <span className="h-[1.5px] flex-1 max-w-[120px] bg-[#F5B800]" aria-hidden="true" />
          </div>
          <p className="text-sm text-[#66686D] max-w-2xl mx-auto">
            Chosen by HR, Admin, and Procurement teams across India for reliability, branding precision, and on-time bulk delivery.
          </p>
        </div>

        <div className="relative overflow-hidden">
          <div className="animate-uw-marquee gap-4 py-1">
            {marqueeItems.map((client, idx) => {
              const logo = resolveCrmMediaUrl(client.logo_url || client.logo_path);
              return (
                <div
                  key={`${client.id}-${idx}`}
                  className="h-16 w-44 px-4 rounded-xl bg-white border border-[#E2E4E7] hover:border-[#F5B800] flex items-center justify-center shrink-0 transition-colors"
                >
                  {logo ? (
                    <Image
                      src={logo}
                      alt={client.name}
                      width={130}
                      height={42}
                      loading="eager"
                      className="max-h-9 w-auto object-contain grayscale opacity-80 hover:grayscale-0 hover:opacity-100 transition-all"
                    />
                  ) : (
                    <span className="text-xs font-heading font-bold text-[#0B192C] tracking-wide truncate">
                      {client.name}
                    </span>
                  )}
                </div>
              );
            })}
          </div>
        </div>
      </div>
    </section>
  );
}
