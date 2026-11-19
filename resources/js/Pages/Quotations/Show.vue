<template>
  <AuthenticatedLayout>
    <div class="max-w-5xl mx-auto space-y-6 font-sans">
      <!-- Header Actions -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 font-heading">Quotation {{ quotation.quotation_number }}</h1>
            <span class="px-2.5 py-0.5 bg-slate-100 text-slate-800 font-mono font-bold text-xs rounded-md">
              v{{ quotation.version_number }}
            </span>
            <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider', statusBadgeClass]">
              {{ quotation.customer_acceptance }}
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            Generated on {{ new Date(quotation.created_at).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) }} • Valid until {{ quotation.valid_until }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <a
            :href="`/quotations/${quotation.id}/pdf`"
            target="_blank"
            class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-xs transition-all border border-slate-200 flex items-center gap-1.5 shadow-2xs"
          >
            <FileDown class="w-4 h-4 text-slate-500" />
            <span>Download PDF</span>
          </a>

          <Link
            :href="`/quotations/${quotation.id}/revision`"
            method="post"
            as="button"
            class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-xs transition-all border border-slate-200 flex items-center gap-1.5 shadow-2xs"
          >
            <GitBranch class="w-4 h-4 text-emerald-600" />
            <span>Create Revision (v{{ quotation.version_number + 1 }})</span>
          </Link>

          <a
            :href="`https://wa.me/?text=Dear%20Client,%20please%20review%20your%20commercial%20proposal%20${quotation.quotation_number}%20here:%20${encodeURIComponent(publicUrl)}`"
            target="_blank"
            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center gap-1.5 font-heading"
          >
            <Share2 class="w-4 h-4" />
            <span>Share on WhatsApp</span>
          </a>
        </div>
      </div>

      <!-- 1. Visual Stage Progress Stepper -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs">
        <div class="flex items-center justify-between text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">
          <span class="font-heading">Client Acceptance Stepper</span>
          <span v-if="quotation.customer_acceptance === 'accepted'" class="text-emerald-700 font-bold lowercase first-letter:uppercase">
            ✓ Accepted on {{ quotation.accepted_at ? new Date(quotation.accepted_at).toLocaleDateString() : 'Confirmed' }}
          </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 sm:gap-4 relative">
          <!-- Step 1: Draft -->
          <div :class="['p-3 rounded-2xl border text-center transition-all', currentStepIndex >= 1 ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400']">
            <div class="w-6 h-6 mx-auto mb-1.5 rounded-full flex items-center justify-center font-bold text-[10px]" :class="currentStepIndex >= 1 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">
              1
            </div>
            <div class="font-bold text-xs font-heading">Draft Created</div>
            <div class="text-[10px] text-slate-400 mt-0.5">By Sales Desk</div>
          </div>

          <!-- Step 2: Sent -->
          <div :class="['p-3 rounded-2xl border text-center transition-all', currentStepIndex >= 2 ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400']">
            <div class="w-6 h-6 mx-auto mb-1.5 rounded-full flex items-center justify-center font-bold text-[10px]" :class="currentStepIndex >= 2 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">
              2
            </div>
            <div class="font-bold text-xs font-heading">Sent to Client</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Link / WhatsApp</div>
          </div>

          <!-- Step 3: Viewed -->
          <div :class="['p-3 rounded-2xl border text-center transition-all', currentStepIndex >= 3 ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400']">
            <div class="w-6 h-6 mx-auto mb-1.5 rounded-full flex items-center justify-center font-bold text-[10px]" :class="currentStepIndex >= 3 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">
              3
            </div>
            <div class="font-bold text-xs font-heading">Client Viewed</div>
            <div class="text-[10px] text-slate-400 mt-0.5">{{ quotation.viewed_at ? new Date(quotation.viewed_at).toLocaleDateString() : 'Awaiting View' }}</div>
          </div>

          <!-- Step 4: Accepted -->
          <div :class="['p-3 rounded-2xl border text-center transition-all', currentStepIndex >= 4 ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400']">
            <div class="w-6 h-6 mx-auto mb-1.5 rounded-full flex items-center justify-center font-bold text-[10px]" :class="currentStepIndex >= 4 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">
              4
            </div>
            <div class="font-bold text-xs font-heading">Signed / Accepted</div>
            <div class="text-[10px] text-slate-400 mt-0.5">PO Signatory Verified</div>
          </div>

          <!-- Step 5: Production -->
          <div :class="['p-3 rounded-2xl border text-center transition-all', currentStepIndex >= 5 ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400']">
            <div class="w-6 h-6 mx-auto mb-1.5 rounded-full flex items-center justify-center font-bold text-[10px]" :class="currentStepIndex >= 5 ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600'">
              5
            </div>
            <div class="font-bold text-xs font-heading">In Production</div>
            <div class="text-[10px] text-slate-400 mt-0.5">Order Dispatched</div>
          </div>
        </div>

        <!-- Rejection Notice Banner (if rejected) -->
        <div v-if="quotation.customer_acceptance === 'rejected'" class="mt-4 p-4 bg-rose-50 border border-rose-200 rounded-2xl text-xs text-rose-800 space-y-1">
          <div class="font-bold flex items-center gap-1.5">
            <AlertCircle class="w-4 h-4 text-rose-600" />
            <span>Quotation Rejected / Revision Requested by Client</span>
          </div>
          <p class="text-rose-700">{{ quotation.rejection_reason || 'Client requested modifications before signing.' }}</p>
        </div>
      </div>

      <!-- 2. Dual Managerial Discount Approval Banner (if pending) -->
      <div v-if="quotation.internal_approval_status === 'pending'" class="p-5 bg-amber-50/90 border border-amber-200 rounded-3xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-xs shadow-xs">
        <div class="flex items-start gap-3">
          <div class="w-9 h-9 rounded-xl bg-amber-100 border border-amber-300 text-amber-800 flex items-center justify-center font-bold shrink-0">
            ⚠️
          </div>
          <div>
            <h4 class="font-bold text-amber-950 font-heading text-sm">Managerial Sign-off Required: Discount Exceeds 10%</h4>
            <p class="text-amber-800/90 mt-0.5 leading-relaxed">
              This quotation contains custom discount concessions exceeding standard threshold limits. An authorized manager must approve or reject.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <Link
            :href="`/quotations/${quotation.id}/reject-discount`"
            method="post"
            as="button"
            class="px-4 py-2 bg-white text-rose-700 font-bold rounded-xl border border-rose-200 hover:bg-rose-50 transition-all font-heading shadow-2xs"
          >
            Reject Concession
          </Link>
          <Link
            :href="`/quotations/${quotation.id}/approve-discount`"
            method="post"
            as="button"
            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-md shadow-emerald-600/20 transition-all font-heading"
          >
            Approve & Authorize ➔
          </Link>
        </div>
      </div>

      <!-- If Discount already approved -->
      <div v-else-if="quotation.internal_approval_status === 'approved'" class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-2 text-xs text-emerald-800">
        <CheckCircle2 class="w-4 h-4 text-emerald-600" />
        <span class="font-bold">Discount Concessions Approved</span>
        <span class="text-emerald-600">• Authorized by Management</span>
      </div>

      <!-- 3. Public Client Link Box with 1-Click "Copied!" Tooltip -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs shadow-xs">
        <div class="space-y-1">
          <div class="flex items-center gap-2">
            <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-bold">Public Portal</span>
            <span class="font-bold text-slate-900 font-heading">Client Acceptance Link (No Login Required)</span>
          </div>
          <p class="text-slate-500 text-[11px] font-mono break-all">{{ publicUrl }}</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <button
            type="button"
            @click="copyLink"
            :class="[
              'px-4 py-2 font-bold rounded-xl text-xs transition-all flex items-center gap-1.5 font-heading shadow-2xs border',
              copied ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'
            ]"
          >
            <Check v-if="copied" class="w-3.5 h-3.5" />
            <Copy v-else class="w-3.5 h-3.5 text-slate-400" />
            <span>{{ copied ? 'Copied to Clipboard!' : 'Copy Public Link' }}</span>
          </button>

          <a
            :href="`/q/${quotation.acceptance_token}`"
            target="_blank"
            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold rounded-xl text-xs transition-all inline-flex items-center gap-1 font-heading"
          >
            <span>Open Portal</span>
            <ExternalLink class="w-3.5 h-3.5 text-slate-500" />
          </a>
        </div>
      </div>

      <!-- 4. 360° Quotation Details Card -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-6">
        <!-- Client Profile & Taxation Header Card -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-4 bg-slate-50/70 rounded-2xl border border-slate-200/80 text-xs">
          <div>
            <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-heading">TARGET CLIENT ACCOUNT</div>
            <div class="font-black text-slate-900 text-sm mt-0.5 font-heading">
              {{ quotation.customer?.company_name || quotation.lead?.company_name || quotation.lead?.contact_name || 'Corporate Client' }}
            </div>
            <div class="text-slate-600 mt-1">Contact: {{ quotation.customer?.contact_person || quotation.lead?.contact_name }}</div>
            <div class="text-slate-500 mt-0.5">GSTIN: <span class="font-mono">{{ quotation.customer?.gstin || quotation.lead?.gstin || 'Unregistered' }}</span></div>
          </div>

          <div class="text-left md:text-right">
            <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-heading">TAX REGIME & SIGNATORY</div>
            <div class="font-bold text-slate-900 text-sm mt-0.5 font-heading">
              {{ quotation.is_igst ? 'Inter-State IGST (18%)' : 'Intra-State CGST (9%) + SGST (9%)' }}
            </div>
            <div v-if="quotation.customer_acceptance_evidence_path" class="text-[11px] text-emerald-700 font-semibold mt-1">
              ✓ {{ quotation.customer_acceptance_evidence_path }}
            </div>
            <div v-else class="text-[11px] text-slate-400 mt-1">Awaiting digital acceptance proof</div>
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
                <th class="py-2.5 px-3 text-center">Discount</th>
                <th class="py-2.5 px-3 text-right">Taxable</th>
                <th class="py-2.5 px-3 text-right">Line Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="item in quotation.items" :key="item.id" class="hover:bg-slate-50/50">
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900 font-heading">{{ item.product_name_snapshot }}</div>
                  <div class="text-[10px] text-slate-400 font-mono">SKU: {{ item.sku_snapshot }}</div>
                  <div v-if="item.customization_setup_cost > 0 || item.customization_unit_cost > 0" class="text-[10px] text-emerald-700 mt-0.5">
                    + Branding: Setup ₹{{ Number(item.customization_setup_cost).toLocaleString() }} + ₹{{ Number(item.customization_unit_cost).toLocaleString() }}/pc
                  </div>
                </td>
                <td class="py-3 px-3 text-slate-600 font-mono">{{ item.hsn_code }}</td>
                <td class="py-3 px-3 text-center font-bold text-slate-900">{{ item.quantity }}</td>
                <td class="py-3 px-3 text-right text-slate-700">₹{{ Number(item.unit_price).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</td>
                <td class="py-3 px-3 text-center text-slate-600">
                  <span v-if="item.discount_percent > 0" class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-bold text-[10px]">
                    {{ item.discount_percent }}%
                  </span>
                  <span v-else class="text-slate-300">-</span>
                </td>
                <td class="py-3 px-3 text-right font-semibold text-slate-800">
                  ₹{{ Number(item.taxable_amount || (item.quantity * item.unit_price)).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                </td>
                <td class="py-3 px-3 text-right font-bold text-slate-900 font-heading">
                  ₹{{ Number(item.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Financial Totals Summary -->
        <div class="flex justify-end pt-4 border-t border-slate-100">
          <div class="w-full max-w-sm space-y-2 text-xs">
            <div class="flex items-center justify-between text-slate-600">
              <span>Taxable Subtotal:</span>
              <span class="font-bold text-slate-800 font-heading">₹{{ Number(quotation.subtotal_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>GST Tax Amount ({{ quotation.is_igst ? 'IGST 18%' : 'CGST 9% + SGST 9%' }}):</span>
              <span class="font-bold text-slate-800 font-heading">₹{{ Number(quotation.tax_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
            </div>
            <div class="flex items-center justify-between text-base font-black text-slate-900 pt-3 border-t border-slate-200">
              <span class="font-heading">Grand Total:</span>
              <span class="text-emerald-700 font-heading">₹{{ Number(quotation.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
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
import {
  FileDown,
  GitBranch,
  Share2,
  AlertCircle,
  CheckCircle2,
  Copy,
  Check,
  ExternalLink,
} from 'lucide-vue-next';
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

const currentStepIndex = computed(() => {
  const status = props.quotation.customer_acceptance;
  if (status === 'accepted') return 4;
  if (status === 'viewed') return 3;
  if (status === 'sent') return 2;
  return 1; // draft
});

const statusBadgeClass = computed(() => {
  const status = props.quotation.customer_acceptance;
  if (status === 'accepted') return 'bg-emerald-100 text-emerald-800 border border-emerald-200';
  if (status === 'rejected') return 'bg-rose-100 text-rose-800 border border-rose-200';
  if (status === 'viewed') return 'bg-blue-100 text-blue-800 border border-blue-200';
  if (status === 'sent') return 'bg-purple-100 text-purple-800 border border-purple-200';
  return 'bg-amber-100 text-amber-800 border border-amber-200';
});
</script>
