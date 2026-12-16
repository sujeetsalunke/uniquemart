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
            Generated on {{ new Date(quotation.created_at).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) }} • Valid until {{ quotation.valid_until ? new Date(quotation.valid_until).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : 'N/A' }}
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

          <a v-if="canShare"
            :href="whatsappShareUrl"
            target="_blank"
            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center gap-1.5 font-heading"
          >
            <Share2 class="w-4 h-4" />
            <span>Share link</span>
          </a>
          <button v-if="can('whatsapp', 'create')" type="button" :disabled="!canShare"
            class="px-3.5 py-2 bg-emerald-700 text-white font-bold rounded-xl text-xs disabled:opacity-40"
            @click="showWhatsappModal = true">Send WhatsApp</button>

          <button
            v-if="can('email', 'create') && canShare"
            type="button"
            @click="showEmailModal = true"
            class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition-all shadow-sm flex items-center gap-1.5 font-heading"
          >
            <Mail class="w-4 h-4" />
            <span>Send Email</span>
          </button>

          <Link
            v-if="quotation.order"
            :href="`/orders/${quotation.order.id}`"
            class="px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-sky-600/20 flex items-center gap-1.5 font-heading"
          >
            <span>View Order {{ quotation.order.order_number }}</span>
          </Link>
          <Link
            v-else-if="quotation.customer_acceptance === 'accepted' && can('orders', 'create')"
            :href="`/orders/create?quotation_id=${quotation.id}`"
            class="px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-sky-600/20 flex items-center gap-1.5 font-heading"
          >
            <span>Convert to Confirmed Order →</span>
          </Link>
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
            <div class="text-slate-500 mt-0.5">GSTIN: <span class="font-mono">{{ quotation.customer?.gstin || quotation.lead?.gst_number || 'Unregistered' }}</span></div>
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
                  <div v-if="item.print_position_name" class="text-[10px] text-blue-700 font-bold mt-0.5">
                    📍 Placement: {{ item.print_position_name }}
                  </div>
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

        <!-- Commercial Terms & Bank Settlement Info -->
        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
          <div v-if="bankAccount" class="p-4 bg-emerald-50/60 border border-emerald-100 rounded-2xl flex flex-col justify-between gap-2">
            <div>
              <div class="font-bold text-emerald-900 font-heading">Settlement Bank Account (Pillar 6)</div>
              <div class="text-slate-600 mt-1">
                <strong>{{ bankAccount.bank_name }}</strong> • A/c: <span class="font-mono font-bold">{{ bankAccount.account_number }}</span><br/>
                IFSC: <span class="font-mono font-bold">{{ bankAccount.ifsc_code }}</span> ({{ bankAccount.branch_name }})
              </div>
            </div>
            <span v-if="bankAccount.upi_id" class="px-2.5 py-1 bg-white border border-emerald-200 rounded-xl font-bold font-mono text-emerald-800 text-[10px] self-start shadow-2xs">
              UPI: {{ bankAccount.upi_id }}
            </span>
          </div>

          <div class="p-4 bg-slate-50/80 border border-slate-200/80 rounded-2xl space-y-2">
            <div class="font-bold text-slate-900 font-heading">Commercial Delivery & Terms</div>
            <div class="text-slate-600 space-y-1">
              <div><strong>Payment Mode:</strong> {{ quotation.payment_mode?.name || 'Standard 50% Advance with PO, Balance on Dispatch' }}</div>
              <div><strong>Dispatch Logistics:</strong> {{ quotation.dispatch_method?.name || 'Standard Commercial Transport / Courier' }}</div>
              <div><strong>Quote Validity:</strong> Valid until {{ quotation.valid_until ? new Date(quotation.valid_until).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) : 'N/A' }}</div>
              <div v-if="quotation.terms_and_conditions_snapshot" class="pt-1.5 mt-1.5 border-t border-slate-200/70 whitespace-pre-line text-[11px] text-slate-600">
                <strong>Terms &amp; Conditions:</strong><br />{{ quotation.terms_and_conditions_snapshot }}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="whatsappLogs.length" class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-3">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-heading">WhatsApp Delivery History</h3>
        <div class="divide-y divide-slate-100 text-xs">
          <div v-for="log in whatsappLogs" :key="log.id" class="py-2.5 flex items-center justify-between gap-4">
            <div>
              <p class="font-bold text-slate-900">To: {{ log.phone_number }}</p>
              <p v-if="log.error_message" class="text-rose-700">{{ log.error_message }}</p>
            </div>
            <div class="text-right">
              <span class="font-bold uppercase text-slate-700">{{ log.status === 'sent' ? 'Accepted by Meta' : log.status }}</span>
              <p v-if="log.read_at || log.delivered_at || log.sent_at" class="text-[10px] text-slate-500">
                {{ new Date(log.read_at || log.delivered_at || log.sent_at).toLocaleString('en-IN') }}
              </p>
            </div>
          </div>
        </div>
      </div>
      <!-- Email History Card -->
      <div v-if="emailLogs.length" class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-3">
        <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider font-heading">Email Dispatch History ({{ emailLogs.length }})</h3>
        <div class="divide-y divide-slate-100 text-xs">
          <div v-for="log in emailLogs" :key="log.id" class="py-2.5 flex items-center justify-between gap-4">
            <div class="min-w-0">
              <p class="font-bold text-slate-900 truncate">{{ log.subject }}</p>
              <p class="text-[11px] text-slate-500">To: {{ log.to_email }} • By {{ log.sender?.name || 'System' }}</p>
            </div>
            <div class="text-right shrink-0">
              <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase', log.status === 'sent' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700']">{{ log.status }}</span>
              <p class="text-[10px] text-slate-400 mt-0.5">{{ log.sent_at ? new Date(log.sent_at).toLocaleString('en-IN') : '' }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <SendEmailModal
      :show="showEmailModal"
      @close="showEmailModal = false"
      :templates="emailTemplates"
      :defaultTo="quotation.customer?.email || quotation.lead?.email || ''"
      defaultCategory="quotation_send"
      :quotationId="quotation.id"
      :leadId="quotation.lead_id"
      :customerId="quotation.customer_id"
      :defaultAttachQuotation="true"
      :mergeVars="{
        customer_name: clientName,
        quotation_number: quotation.quotation_number,
        grand_total: Number(quotation.total_amount || 0).toLocaleString('en-IN'),
        public_quote_url: publicUrl,
        company_name: $page.props.auth?.user?.company?.name || 'Unique World',
      }"
    />
    <SendQuotationWhatsappModal :show="showWhatsappModal" :quotation="quotation" @close="showWhatsappModal = false" />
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
  Mail,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SendEmailModal from '@/Components/SendEmailModal.vue';
import SendQuotationWhatsappModal from '@/Components/SendQuotationWhatsappModal.vue';
import { usePermissions } from '@/composables/usePermissions';
import { canShareQuotation } from '@/composables/useQuotationSharing';

const { can } = usePermissions();

const props = defineProps({
  quotation: { type: Object, required: true },
  bankAccount: { type: Object, default: null },
  whatsappTemplates: { type: Array, default: () => [] },
  emailTemplates: { type: Array, default: () => [] },
  emailLogs: { type: Array, default: () => [] },
  whatsappLogs: { type: Array, default: () => [] },
});

const copied = ref(false);
const showEmailModal = ref(false);
const showWhatsappModal = ref(false);
const canShare = computed(() => canShareQuotation(props.quotation));

const publicUrl = computed(() => {
  if (typeof window !== 'undefined') {
    return `${window.location.origin}/q/${props.quotation.acceptance_token}`;
  }
  return `/q/${props.quotation.acceptance_token}`;
});

const clientName = computed(() => {
  return props.quotation.customer?.contact_person || props.quotation.lead?.contact_name || 'Valued Client';
});

const clientPhone = computed(() => {
  const phone = props.quotation.customer?.phone || props.quotation.lead?.whatsapp_number || props.quotation.lead?.phone || '';
  const digits = phone.replace(/[^0-9]/g, '');
  return digits.length === 10 ? `91${digits}` : digits;
});

const whatsappMessage = computed(() => {
  const tmpl = props.whatsappTemplates.find(t => t.code === 'QUOTE_SHARED');
  if (tmpl) {
    const rendered = tmpl.template_body
      .replaceAll('{contact_name}', clientName.value)
      .replaceAll('{quote_code}', props.quotation.quotation_number)
      .replaceAll('{company_name}', props.quotation.company?.name || 'Unique World')
      .replaceAll('{quote_link}', publicUrl.value);
    if (!/\{[a-z_]+\}/i.test(rendered)) return rendered;
  }
  return `Dear ${clientName.value}, please review your commercial proposal ${props.quotation.quotation_number} here: ${publicUrl.value}`;
});

const whatsappShareUrl = computed(() => {
  const phoneParam = clientPhone.value ? `${clientPhone.value}` : '';
  return `https://wa.me/${phoneParam}?text=${encodeURIComponent(whatsappMessage.value)}`;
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
