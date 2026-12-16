<template>
  <AuthenticatedLayout>
    <div class="space-y-6 font-sans">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider font-heading">
              Commercial Engine
            </span>
            <span class="text-xs text-slate-400">• B2B Proposals & Revisions</span>
          </div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading mt-1">
            Quotations & Proposal Studio
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">
            Create GST-compliant corporate quotations, track revisions (v1, v2), and share PDF proposals.
          </p>
        </div>

        <Link
          v-if="can('quotations', 'create')"
          href="/quotations/create"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/25 font-heading"
        >
          <Plus class="w-4 h-4" />
          <span>Build Quotation</span>
        </Link>
      </div>

      <!-- Quotations Table Card -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-4">
        <!-- Search and Filter Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2">
          <div class="relative max-w-sm w-full">
            <Search class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search by quote #, client name..."
              class="w-full pl-10 pr-4 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 placeholder-slate-400 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
            />
          </div>

          <div class="text-xs text-slate-500">
            Total Quotations: <strong class="text-slate-900">{{ filteredQuotations.length }}</strong>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-400 font-semibold uppercase text-[10px]">
                <th class="py-3 px-4">Quote Number</th>
                <th class="py-3 px-4">Client Name</th>
                <th class="py-3 px-4 text-center">Version</th>
                <th class="py-3 px-4">Tax Regime</th>
                <th class="py-3 px-4 text-right">Total Amount</th>
                <th class="py-3 px-4 text-center">Acceptance Status</th>
                <th class="py-3 px-4 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr
                v-for="q in filteredQuotations"
                :key="q.id"
                class="hover:bg-slate-50/70 transition-colors group"
              >
                <td class="py-3.5 px-4 font-bold text-slate-900 font-heading">
                  <Link :href="`/quotations/${q.id}`" class="text-emerald-700 hover:text-emerald-900 hover:underline">
                    {{ q.quotation_number }}
                  </Link>
                </td>
                <td class="py-3.5 px-4 font-semibold text-slate-800">
                  {{ q.customer?.company_name || q.lead?.company_name || q.lead?.contact_name || 'Individual Client' }}
                </td>
                <td class="py-3.5 px-4 text-center">
                  <span class="px-2 py-0.5 bg-slate-100 text-slate-700 font-mono font-bold text-[10px] rounded-md">
                    v{{ q.version_number }}
                  </span>
                </td>
                <td class="py-3.5 px-4">
                  <span :class="['px-2 py-0.5 font-bold text-[10px] rounded-md', q.is_igst ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800']">
                    {{ q.is_igst ? 'IGST (18%)' : 'CGST+SGST (9%+9%)' }}
                  </span>
                </td>
                <td class="py-3.5 px-4 text-right font-black text-slate-900 font-heading">
                  ₹{{ Number(q.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                </td>
                <td class="py-3.5 px-4 text-center">
                  <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider', getStatusClass(q.customer_acceptance)]">
                    {{ q.customer_acceptance }}
                  </span>
                </td>
                <td class="py-3.5 px-4 text-right">
                  <div class="flex flex-wrap justify-end gap-2">
                    <Link
                    :href="`/quotations/${q.id}`"
                    class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-xs transition-colors font-heading"
                    >View 360° ➔</Link>
                    <button v-if="can('email', 'create')" type="button" :disabled="!canShare(q)"
                      class="px-3 py-1.5 bg-slate-900 text-white font-bold rounded-lg disabled:opacity-40"
                      @click="emailQuote = q">Send Email</button>
                    <button v-if="can('whatsapp', 'create')" type="button" :disabled="!canShare(q)"
                      class="px-3 py-1.5 bg-emerald-700 text-white font-bold rounded-lg disabled:opacity-40"
                      @click="whatsappQuote = q">Send WhatsApp</button>
                  </div>
                </td>
              </tr>

              <tr v-if="!filteredQuotations.length">
                <td colspan="7" class="py-12 text-center text-slate-400 text-xs italic">
                  No quotations found matching your search.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <SendEmailModal v-if="emailQuote" :show="true" @close="emailQuote = null"
      :templates="emailTemplates" defaultCategory="quotation_send"
      :defaultTo="emailQuote.customer?.email || emailQuote.lead?.email || ''"
      :quotationId="emailQuote.id" :leadId="emailQuote.lead_id" :customerId="emailQuote.customer_id"
      :defaultAttachQuotation="true" :mergeVars="emailMergeVars" />
    <SendQuotationWhatsappModal :show="!!whatsappQuote" :quotation="whatsappQuote" @close="whatsappQuote = null" />
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';
import { canShareQuotation } from '@/composables/useQuotationSharing';
import { usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SendEmailModal from '@/Components/SendEmailModal.vue';
import SendQuotationWhatsappModal from '@/Components/SendQuotationWhatsappModal.vue';

const props = defineProps({
  quotations: { type: Array, default: () => [] },
  emailTemplates: { type: Array, default: () => [] },
});

const { can } = usePermissions();
const page = usePage();
const searchQuery = ref('');
const emailQuote = ref(null);
const whatsappQuote = ref(null);
const canShare = canShareQuotation;
const emailMergeVars = computed(() => {
  const q = emailQuote.value;
  if (!q) return {};
  return {
    customer_name: q.customer?.contact_person || q.lead?.contact_name || 'Valued Client',
    quotation_number: q.quotation_number,
    grand_total: Number(q.total_amount || 0).toLocaleString('en-IN'),
    company_name: page.props.auth?.user?.company?.name || '',
    public_quote_url: `${window.location.origin}/q/${q.acceptance_token}`,
  };
});

const filteredQuotations = computed(() => {
  if (!searchQuery.value) return props.quotations;
  const q = searchQuery.value.toLowerCase();
  return props.quotations.filter((quote) => {
    const num = quote.quotation_number.toLowerCase();
    const client = (quote.customer?.company_name || quote.lead?.company_name || quote.lead?.contact_name || '').toLowerCase();
    return num.includes(q) || client.includes(q);
  });
});

const getStatusClass = (status) => {
  if (status === 'accepted') return 'bg-emerald-100 text-emerald-800';
  if (status === 'rejected') return 'bg-rose-100 text-rose-800';
  if (status === 'viewed') return 'bg-blue-100 text-blue-800';
  if (status === 'sent') return 'bg-purple-100 text-purple-800';
  return 'bg-amber-100 text-amber-800';
};
</script>
