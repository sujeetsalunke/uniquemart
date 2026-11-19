<template>
  <AuthenticatedLayout>
    <div class="max-w-5xl mx-auto space-y-6">
      <!-- Header Actions -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-bold text-slate-900">Quotation {{ quotation.quotation_number }}</h1>
            <span class="px-2.5 py-0.5 bg-slate-100 text-slate-800 font-mono font-bold text-xs rounded-md">v{{ quotation.version_number }}</span>
          </div>
          <p class="text-sm text-slate-500 mt-1">
            Generated on {{ new Date(quotation.created_at).toLocaleDateString() }} | Valid until {{ quotation.valid_until }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <a :href="`/quotations/${quotation.id}/pdf`" 
             target="_blank" 
             class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition-all border border-slate-200 flex items-center gap-1.5 shadow-xs">
            <span>📄</span> Download PDF
          </a>
          <Link :href="`/quotations/${quotation.id}/revision`" method="post" as="button" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-medium rounded-xl text-xs transition-all">
            + Create Revision (v{{ quotation.version_number + 1 }})
          </Link>
          <a :href="`https://wa.me/?text=Dear%20Client,%20please%20review%20your%20commercial%20proposal%20${quotation.quotation_number}%20here:%20${publicUrl}`" 
             target="_blank" 
             class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center gap-1.5">
            <span>💬</span> Share on WhatsApp
          </a>
        </div>
      </div>

      <!-- Internal Discount Approval Alert (if pending) -->
      <div v-if="quotation.internal_approval_status === 'pending'" class="p-4 bg-amber-50 border border-amber-200 rounded-2xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs shadow-xs">
        <div class="flex items-center gap-3">
          <span class="text-xl">⚠️</span>
          <div>
            <p class="font-bold text-amber-900">Internal Discount Approval Required</p>
            <p class="text-amber-700">Line item discounts exceed 10%. Requires sales manager sign-off before order conversion.</p>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <Link :href="`/quotations/${quotation.id}/reject-discount`" method="post" as="button" class="px-3.5 py-1.5 bg-white text-rose-700 font-bold rounded-xl border border-rose-200 hover:bg-rose-50 transition-all">
            Reject Discount
          </Link>
          <Link :href="`/quotations/${quotation.id}/approve-discount`" method="post" as="button" class="px-4 py-1.5 bg-amber-600 text-white font-bold rounded-xl shadow-xs hover:bg-amber-500 transition-all">
            Approve Discount
          </Link>
        </div>
      </div>

      <!-- Public Client Acceptance Portal Link Box -->
      <div class="bg-indigo-50/60 border border-indigo-100 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div class="space-y-0.5">
          <p class="font-bold text-indigo-950 flex items-center gap-1.5">
            <span>🌐</span> Client Acceptance Link (No Login Required)
          </p>
          <p class="text-indigo-600/80 text-[11px]">Send this public link to client to view itemized pricing, accept, or request edits.</p>
        </div>
        <div class="flex items-center gap-2">
          <button @click="copyLink" class="px-3.5 py-2 bg-white text-indigo-700 font-semibold rounded-xl border border-indigo-200 hover:bg-indigo-50 shadow-xs flex items-center gap-1.5">
            <span>{{ copied ? '✓ Copied!' : '📋 Copy Link' }}</span>
          </button>
          <a :href="`/q/${quotation.acceptance_token}`" target="_blank" class="px-3.5 py-2 bg-indigo-600 text-white font-semibold rounded-xl hover:bg-indigo-500 shadow-xs">
            Open Portal ↗
          </a>
        </div>
      </div>

      <!-- 360° Quotation Details Card -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-6">
        <!-- Client Info & GST Summary -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4 bg-slate-50 rounded-2xl border border-slate-200/80 text-xs">
          <div>
            <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">CLIENT DETAILS</div>
            <div class="font-bold text-slate-900 text-sm mt-0.5">{{ quotation.customer?.company_name || quotation.lead?.company_name || quotation.lead?.contact_name || 'Corporate Client' }}</div>
            <div class="text-slate-500 mt-1">Contact: {{ quotation.customer?.contact_person || quotation.lead?.contact_name }}</div>
            <div class="text-slate-500 mt-0.5">GSTIN: {{ quotation.customer?.gstin || quotation.lead?.gstin || 'N/A' }}</div>
          </div>

          <div class="text-left md:text-right">
            <div class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">TAX & ACCEPTANCE STATUS</div>
            <div class="font-bold text-purple-700 text-sm mt-0.5">{{ quotation.is_igst ? 'Inter-State IGST (18%)' : 'Intra-State CGST (9%) + SGST (9%)' }}</div>
            <div class="mt-1 flex items-center md:justify-end gap-2">
              <span class="text-slate-500">Customer Acceptance:</span>
              <span :class="[
                'uppercase font-bold px-2 py-0.5 rounded-md text-[10px]',
                quotation.customer_acceptance === 'accepted' ? 'bg-emerald-100 text-emerald-800' : 
                quotation.customer_acceptance === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-800'
              ]">
                {{ quotation.customer_acceptance }}
              </span>
            </div>
            <div v-if="quotation.customer_acceptance_evidence_path" class="text-[10px] text-emerald-700 mt-1">
              {{ quotation.customer_acceptance_evidence_path }}
            </div>
          </div>
        </div>

        <!-- Line Items Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-slate-400 font-semibold uppercase text-[10px]">
                <th class="py-2.5 px-3">Item / Description</th>
                <th class="py-2.5 px-3">HSN Code</th>
                <th class="py-2.5 px-3 text-center">Qty</th>
                <th class="py-2.5 px-3 text-right">Unit Price</th>
                <th class="py-2.5 px-3 text-center">Disc%</th>
                <th class="py-2.5 px-3 text-right">Taxable</th>
                <th class="py-2.5 px-3 text-right">Line Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="item in quotation.items" :key="item.id">
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900">{{ item.product_name_snapshot }}</div>
                  <div class="text-[10px] text-slate-400 font-mono">SKU: {{ item.sku_snapshot }}</div>
                  <div v-if="item.customization_setup_cost > 0 || item.customization_unit_cost > 0" class="text-[10px] text-emerald-700 mt-0.5">
                    + Branding: Setup ₹{{ Number(item.customization_setup_cost).toLocaleString() }} + ₹{{ Number(item.customization_unit_cost).toLocaleString() }}/pc
                  </div>
                </td>
                <td class="py-3 px-3 text-slate-600 font-mono">{{ item.hsn_code }}</td>
                <td class="py-3 px-3 text-center font-bold text-slate-800">{{ item.quantity }}</td>
                <td class="py-3 px-3 text-right text-slate-700">₹{{ Number(item.unit_price).toLocaleString() }}</td>
                <td class="py-3 px-3 text-center text-slate-600">{{ item.discount_percent > 0 ? item.discount_percent + '%' : '-' }}</td>
                <td class="py-3 px-3 text-right font-semibold text-slate-800">₹{{ Number(item.taxable_amount || (item.quantity * item.unit_price)).toLocaleString() }}</td>
                <td class="py-3 px-3 text-right font-bold text-slate-900">₹{{ Number(item.total_amount).toLocaleString() }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Financial Totals Breakdown -->
        <div class="flex justify-end pt-4 border-t border-slate-100">
          <div class="w-full max-w-xs space-y-2 text-xs">
            <div class="flex items-center justify-between text-slate-600">
              <span>Taxable Subtotal:</span>
              <span class="font-bold text-slate-800">₹{{ Number(quotation.subtotal_amount).toLocaleString() }}</span>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>GST Amount:</span>
              <span class="font-bold text-slate-800">₹{{ Number(quotation.tax_amount).toLocaleString() }}</span>
            </div>
            <div class="flex items-center justify-between text-base font-bold text-slate-900 pt-2 border-t border-slate-200">
              <span>Grand Total:</span>
              <span class="text-emerald-600">₹{{ Number(quotation.total_amount).toLocaleString() }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  quotation: { type: Object, required: true },
});

const copied = ref(false);

const publicUrl = computed(() => {
  if (typeof window !== 'undefined') {
    return `${window.location.origin}/q/${props.quotation.acceptance_token}`;
  }
  return `/q/${props.quotation.acceptance_token}`;
});

const copyLink = () => {
  navigator.clipboard.writeText(publicUrl.value).then(() => {
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2500);
  });
};
</script>
