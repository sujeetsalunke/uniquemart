<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-5xl mx-auto">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">System & Company Settings</h1>
          <p class="text-sm text-slate-500 mt-1">Configure corporate identity, GST tax codes, quotation bank details, and telecaller SLAs.</p>
        </div>

        <div class="flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-full border border-emerald-200">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Multi-Tenant Isolated (Company ID: #{{ company?.id || 1 }})
          </span>
        </div>
      </div>

      <!-- Settings Tabs Navigation -->
      <div class="bg-white border border-slate-200 rounded-2xl p-1.5 shadow-sm flex flex-wrap gap-1">
        <button
          type="button"
          @click="activeTab = 'profile'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'profile'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>🏢</span>
          <span>Corporate & GST Profile</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'bank'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'bank'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>🏦</span>
          <span>Bank & PDF Invoicing Details</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'commercial'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'commercial'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>📑</span>
          <span>Quotation & Commercial Defaults</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'sla'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'sla'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>⏱️</span>
          <span>Telecaller SLA & Workspaces</span>
        </button>
      </div>

      <!-- Settings Content Box -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
        <form @submit.prevent="submitSettings" class="space-y-6 text-xs">
          <!-- TAB 1: Corporate & GST Profile -->
          <div v-show="activeTab === 'profile'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>🏢</span> Legal Entity & Registered Trade Information
              </h3>
              <p class="text-slate-500 mt-1">This official entity data appears on commercial contracts, delivery challans, and GST e-invoices.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Company Trade Name *</label>
                <input v-model="form.name" type="text" required placeholder="e.g. Unique Mart & Merchandise" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Registered Legal Entity Name</label>
                <input v-model="form.trade_name" type="text" placeholder="e.g. Unique Enterprise Pvt Ltd" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Corporate Email Address *</label>
                <input v-model="form.email" type="email" required placeholder="billing@uniquemart.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Corporate Telephone / Helpline *</label>
                <input v-model="form.phone" type="text" required placeholder="+91 22 2847 0000" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Official Website URL</label>
                <input v-model="form.website" type="url" placeholder="https://uniquemart.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Authorized Signatory Name</label>
                <input v-model="form.authorized_signatory_name" type="text" placeholder="e.g. Sujeet Salunke" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
              <h4 class="text-xs font-bold text-slate-800 mb-3 uppercase tracking-wider">GST & Taxation Identification</h4>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">GSTIN Number (15 Digits) *</label>
                  <input v-model="form.gstin" type="text" maxlength="15" required placeholder="27AAACR1234F1Z5" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800 uppercase" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">PAN Number (10 Digits)</label>
                  <input v-model="form.pan_number" type="text" maxlength="10" placeholder="AAACR1234F" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800 uppercase" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">GST State Code *</label>
                  <input v-model="form.state_code" type="text" maxlength="2" required placeholder="27 (Maharashtra)" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800" />
                </div>

                <div class="sm:col-span-3">
                  <label class="block font-semibold text-slate-700 mb-1">Registered Billing Address</label>
                  <textarea v-model="form.address" rows="2" placeholder="Suite 401, Corporate Hub, Western Express Highway..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"></textarea>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">City</label>
                  <input v-model="form.city" type="text" placeholder="Mumbai" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Pincode</label>
                  <input v-model="form.pincode" type="text" maxlength="6" placeholder="400069" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">MSME Registration No</label>
                  <input v-model="form.msme_registration_no" type="text" placeholder="UDYAM-MH-01-0001234" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800 font-mono" />
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 2: Bank & PDF Invoicing Details -->
          <div v-show="activeTab === 'bank'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>🏦</span> Primary Banking Coordinates for Client Payment Wire Transfers
              </h3>
              <p class="text-slate-500 mt-1">These details are rendered directly on official PDF Quotations and Proforma Invoices so clients can release advance payments via NEFT/RTGS/UPI.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Bank Name *</label>
                <input v-model="form.bank_name" type="text" placeholder="e.g. HDFC Bank Ltd" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Bank Branch Location</label>
                <input v-model="form.bank_branch" type="text" placeholder="Andheri East Branch, Mumbai" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Current Account Number *</label>
                <input v-model="form.bank_account_no" type="text" placeholder="50200012345678" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">IFSC Code (11 Digits) *</label>
                <input v-model="form.bank_ifsc" type="text" maxlength="11" placeholder="HDFC0000123" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800 uppercase" />
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Corporate UPI ID / VPA</label>
                <input v-model="form.upi_id" type="text" placeholder="uniquemart@okhdfcbank" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800 font-mono" />
              </div>
            </div>

            <!-- Preview Card -->
            <div class="p-4 bg-emerald-50/50 border border-emerald-200 rounded-2xl flex items-start gap-3">
              <span class="text-xl">💡</span>
              <div class="text-xs text-emerald-900 leading-relaxed">
                <span class="font-bold">PDF Invoicing Integration Note:</span> Whenever a sales executive downloads or generates an official quotation PDF, the banking box will display:
                <br>
                <span class="font-semibold text-emerald-800">Bank: {{ form.bank_name || 'HDFC Bank' }} | A/C: {{ form.bank_account_no || 'Pending Setup' }} | IFSC: {{ form.bank_ifsc || 'HDFC0000123' }}</span>
              </div>
            </div>
          </div>

          <!-- TAB 3: Quotation & Commercial Defaults -->
          <div v-show="activeTab === 'commercial'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>📑</span> Default Quotation Terms & Financial Precision
              </h3>
              <p class="text-slate-500 mt-1">Configure standard quote lifespan, default advance payment terms, and legal delivery stipulations.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Default Quotation Validity (Days)</label>
                <input v-model.number="form.quote_validity_days" type="number" min="1" max="90" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-bold text-slate-800" />
                <span class="text-[10px] text-slate-400 mt-0.5 block">Standard commercial proposals expire after this many days.</span>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Standard Payment Terms</label>
                <input v-model="form.default_payment_terms" type="text" placeholder="50% Advance with PO, 50% Before Dispatch" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
                <span class="text-[10px] text-slate-400 mt-0.5 block">Pre-populated on new quotation drafts.</span>
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Standard Terms & Conditions Clause</label>
                <textarea v-model="form.default_terms_and_conditions" rows="4" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800 font-mono text-[11px]" placeholder="1. Delivery within 10-12 business days post artwork approval.&#10;2. Freight and logistics charges additional as actuals.&#10;3. Goods once delivered cannot be returned."></textarea>
              </div>

              <div class="sm:col-span-2 pt-2">
                <div class="flex items-center gap-3 p-3.5 bg-slate-50 border border-slate-200 rounded-xl">
                  <input v-model="form.round_off_totals" type="checkbox" id="round_off_toggle" class="w-4 h-4 text-emerald-600 rounded" />
                  <div>
                    <label for="round_off_toggle" class="font-bold text-slate-800 cursor-pointer">Automatic Rupee Round-Off on Grand Totals</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Rounds final invoice paise to nearest whole rupee (+/- ₹0.50) to simplify NEFT wire receipts.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 4: Telecaller SLA & Workspaces -->
          <div v-show="activeTab === 'sla'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>⏱️</span> Telecaller Response Clock & Shared Workspace Controls
              </h3>
              <p class="text-slate-500 mt-1">Configure SLA breach detection clocks and peer collaboration permissions.</p>
            </div>

            <div class="space-y-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Inbound Lead Response Target Clock (SLA Hours) *</label>
                <div class="flex items-center gap-3">
                  <input v-model.number="form.lead_sla_hours" type="number" min="1" max="72" required class="w-32 px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-bold text-slate-800" />
                  <span class="text-slate-600 font-medium">Hours</span>
                </div>
                <span class="text-[10px] text-slate-400 mt-1 block">New inbound inquiries not contacted within this time will trigger critical red SLA breach badges across the dashboard.</span>
              </div>

              <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                <div class="flex items-start gap-3">
                  <input v-model="form.telecaller_shared_leads_visibility" type="checkbox" id="shared_toggle_main" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="shared_toggle_main" class="font-bold text-slate-800 cursor-pointer">Enable Telecaller Shared Leads Visibility Mode</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">When enabled, telecallers can view teammates' pipeline leads during sick leave or emergency coverage. Every logged call and followup maintains name-tagged audit attribution.</p>
                  </div>
                </div>
              </div>

              <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                <div class="flex items-start gap-3">
                  <input v-model="form.auto_assign_leads_round_robin" type="checkbox" id="round_robin_toggle" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="round_robin_toggle" class="font-bold text-slate-800 cursor-pointer">Automatic Round-Robin Lead Assignment</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Distribute incoming website inquiries equally across active sales executives and telecallers.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Bottom Sticky Action Bar -->
          <div class="pt-6 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">Settings changes take effect immediately across all active sessions.</span>
            
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2"
            >
              <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ form.processing ? 'Saving Changes...' : 'Save Settings ➔' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  company: { type: Object, default: () => ({}) },
  settings: { type: Object, default: () => ({}) },
});

const activeTab = ref('profile');

const form = useForm({
  // Company Profile
  name: props.company?.name || 'Unique Mart & Merchandise',
  trade_name: props.company?.trade_name || '',
  email: props.company?.email || 'admin@uniquemart.com',
  phone: props.company?.phone || '+91 9876543210',
  website: props.company?.website || 'https://uniquemart.com',
  authorized_signatory_name: props.company?.authorized_signatory_name || 'Authorized Signatory',
  gstin: props.company?.gstin || '27AAACR1234F1Z5',
  pan_number: props.company?.pan_number || 'AAACR1234F',
  state_code: props.company?.state_code || '27',
  address: props.company?.address || '101, Business Galleria, S.V. Road',
  city: props.company?.city || 'Mumbai',
  pincode: props.company?.pincode || '400053',
  msme_registration_no: props.company?.msme_registration_no || '',

  // Bank Account Coordinates
  bank_name: props.company?.bank_name || 'HDFC Bank Ltd',
  bank_branch: props.company?.bank_branch || 'Andheri East Branch',
  bank_account_no: props.company?.bank_account_no || '50200012345678',
  bank_ifsc: props.company?.bank_ifsc || 'HDFC0000123',
  upi_id: props.company?.upi_id || 'uniquemart@okhdfcbank',

  // Quotation Defaults
  quote_validity_days: Number(props.settings?.quote_validity_days || 15),
  default_payment_terms: props.settings?.default_payment_terms || '50% Advance with PO, 50% Before Dispatch',
  default_terms_and_conditions: props.settings?.default_terms_and_conditions || '1. Delivery within 10-12 business days post artwork approval.\n2. Taxes applicable as per prevailing GST slabs.\n3. Custom branded merchandise cannot be returned once approved.',
  round_off_totals: props.settings?.round_off_totals === '1',

  // SLA & Controls
  lead_sla_hours: Number(props.settings?.lead_sla_hours || 2),
  telecaller_shared_leads_visibility: props.settings?.telecaller_shared_leads_visibility === '1',
  auto_assign_leads_round_robin: props.settings?.auto_assign_leads_round_robin === '1',
});

const submitSettings = () => {
  form.post('/settings/company');
};
</script>
