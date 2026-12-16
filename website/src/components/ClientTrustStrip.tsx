import Image from 'next/image';
import type { WebClientItem } from '@/types/crm';
import { resolveCrmMediaUrl } from '@/lib/crm-api';

export function ClientTrustStrip({ clients }: { clients: WebClientItem[] }) {
  if (!clients || clients.length === 0) return null;

  return (
    <section className="bg-[#F3F5F7] border-b border-[#E2E4E7] py-8">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
        <p className="text-center font-heading text-sm sm:text-base font-semibold text-[#5D5E61]">
          Trusted by Corporate Procurement &amp; HR Teams Across India
        </p>

        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
          {clients.slice(0, 6).map((client) => {
            const logo = resolveCrmMediaUrl(client.logo_url || client.logo_path);
            return (
              <div
                key={client.id}
                className="h-14 px-4 rounded-xl bg-white border border-[#E2E4E7] flex items-center justify-center"
              >
                {logo ? (
                  <Image
                    src={logo}
                    alt={client.name}
                    width={120}
                    height={40}
                    loading="eager"
                    className="max-h-8 w-auto object-contain grayscale opacity-85 hover:grayscale-0 hover:opacity-100 transition-all"
                  />
                ) : (
                  <span className="text-xs font-heading font-semibold text-slate-700 truncate">{client.name}</span>
                )}
              </div>
            );
          })}
        </div>
      </div>
    </section>
  );
}
