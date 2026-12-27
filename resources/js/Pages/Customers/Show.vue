<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-6xl mx-auto">
      <!-- Top Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <Link href="/customers" class="text-xs text-slate-500 hover:text-slate-900 font-bold inline-flex items-center gap-1.5">
          <ArrowLeft class="w-4 h-4" />
          <span>Back to Customer Directory</span>
        </Link>

        <div class="flex items-center gap-2">
          <EmailCenterHistoryLink type="customer" :id="customer.id" />
          <button
            type="button"
            @click="showEmailModal = true"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs shadow-sm"
          >
            <span>✉️ Send Email</span>
          </button>
          <Link
            :href="`/quotations/create?customer_id=${customer.id}`"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-sm"
          >
            <Plus class="w-3.5 h-3.5" />
            <span>New Quotation</span>
          </Link>
        </div>
      </div>

      <!-- Profile Header Card -->
      <UiCard>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div>
            <div class="flex items-center gap-2">
              <span class="px-2.5 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 font-mono font-bold text-xs border border-emerald-200">
                {{ customer.customer_code }}
              </span>
              <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] uppercase">
                {{ customer.status }}
              </span>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 mt-2 font-heading">{{ customer.company_name }}</h1>
            <p class="text-xs text-slate-600 mt-1">
              Primary Contact: <strong>{{ customer.contact_person }}</strong> • {{ customer.phone }}
              <span v-if="customer.email"> • {{ customer.email }}</span>
            </p>
            <p class="text-xs text-slate-500 mt-1">
              GSTIN: <span class="font-mono font-semibold text-slate-800">{{ customer.gstin || 'Unregistered' }}</span>
              <span v-if="customer.billing_address"> • {{ customer.billing_address }} {{ customer.pincode }}</span>
            </p>
          </div>

          <div class="grid grid-cols-3 gap-3 shrink-0 text-center">
            <div class="px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200">
              <p class="text-[10px] font-bold text-slate-400 uppercase">Orders</p>
              <p class="text-lg font-extrabold text-slate-900">{{ customer.orders?.length || 0 }}</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200">
              <p class="text-[10px] font-bold text-slate-400 uppercase">Quotes</p>
              <p class="text-lg font-extrabold text-slate-900">{{ customer.quotations?.length || 0 }}</p>
            </div>
            <div class="px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200">
              <p class="text-[10px] font-bold text-slate-400 uppercase">Documents</p>
              <p class="text-lg font-extrabold text-slate-900">{{ customer.documents?.length || 0 }}</p>
            </div>
          </div>
        </div>
      </UiCard>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Orders & Quotations History -->
        <div class="lg:col-span-7 space-y-6">
          <UiCard title="Order History" :subtitle="`${customer.orders?.length || 0} order(s)`">
            <div class="space-y-2.5 text-xs">
              <div
                v-for="ord in customer.orders"
                :key="ord.id"
                class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between"
              >
                <div>
                  <Link :href="`/orders/${ord.id}`" class="font-mono font-bold text-sky-700 hover:underline">
                    {{ ord.order_number }}
                  </Link>
                  <p class="text-[11px] text-slate-500 mt-0.5 capitalize">
                    Status: {{ ord.status.replace(/_/g, ' ') }} • Payment: {{ ord.payment_status.replace(/_/g, ' ') }}
                  </p>
                </div>
                <div class="text-right">
                  <p class="font-bold text-slate-900">₹{{ Number(ord.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</p>
                  <p v-if="Number(ord.balance_amount) > 0" class="text-[11px] text-rose-600 font-semibold">
                    Due: ₹{{ Number(ord.balance_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </p>
                </div>
              </div>
              <div v-if="!customer.orders?.length" class="py-6 text-center text-slate-400 italic text-xs">
                No orders recorded for this customer yet.
              </div>
            </div>
          </UiCard>

          <UiCard title="Quotation History" :subtitle="`${customer.quotations?.length || 0} quotation(s)`">
            <div class="space-y-2.5 text-xs">
              <div
                v-for="qt in customer.quotations"
                :key="qt.id"
                class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between"
              >
                <div>
                  <Link :href="`/quotations/${qt.id}`" class="font-mono font-bold text-emerald-700 hover:underline">
                    {{ qt.quotation_number }} (v{{ qt.version_number }})
                  </Link>
                  <p class="text-[11px] text-slate-500 mt-0.5 uppercase font-semibold">{{ qt.customer_acceptance }}</p>
                </div>
                <p class="font-bold text-slate-900">₹{{ Number(qt.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</p>
              </div>
              <div v-if="!customer.quotations?.length" class="py-6 text-center text-slate-400 italic text-xs">
                No quotations linked to this customer yet.
              </div>
            </div>
          </UiCard>
        </div>

        <!-- Right: Document Vault (GST Cert, Visiting Cards, Agreements) -->
        <div class="lg:col-span-5 space-y-6">
          <UiCard title="Document Vault" subtitle="GST certificates, visiting cards & agreements">
            <template #actions>
              <UiButton variant="primary" size="xs" @click="showDocModal = true">
                <template #prefix><Plus class="w-3.5 h-3.5" /></template>
                <span>Upload Document</span>
              </UiButton>
            </template>

            <div class="space-y-2.5 text-xs">
              <div
                v-for="doc in customer.documents"
                :key="doc.id"
                class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2"
              >
                <div class="min-w-0">
                  <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-50 text-indigo-700 uppercase">
                    {{ doc.document_type }}
                  </span>
                  <p class="font-bold text-slate-900 truncate mt-1">{{ doc.title }}</p>
                  <p class="text-[11px] text-slate-500 truncate">{{ doc.file_name }}</p>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                  <a
                    :href="`/storage/${doc.file_path}`"
                    target="_blank"
                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-sky-700 font-semibold hover:bg-sky-50"
                  >
                    View
                  </a>
                  <button
                    type="button"
                    @click="deleteDocument(doc.id)"
                    class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <div v-if="!customer.documents?.length" class="py-6 text-center text-slate-400 italic text-xs">
                No documents uploaded yet.
              </div>
            </div>
          </UiCard>

          <!-- Email History -->
          <UiCard v-if="customer.email_logs?.length" title="Email History" :subtitle="`${customer.email_logs.length} email(s)`">
            <div class="divide-y divide-slate-100 text-xs">
              <div v-for="log in customer.email_logs" :key="log.id" class="py-2 flex items-center justify-between gap-2">
                <div class="min-w-0">
                  <p class="font-bold text-slate-900 truncate">{{ log.subject }}</p>
                  <p class="text-[11px] text-slate-500 truncate">To: {{ log.to_email }}</p>
                </div>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0', log.status === 'sent' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700']">{{ log.status }}</span>
              </div>
            </div>
          </UiCard>
        </div>
      </div>

      <!-- 2-Way WhatsApp Conversation Panel -->
      <WhatsappChatPanel
        :phone="customer.phone || ''"
        :messages="customer.whatsapp_messages || []"
        :templates="whatsappTemplates"
        :waConfigured="waConfigured"
        :customerId="customer.id"
        :mergeVars="{
          contact_name: customer.contact_person || customer.company_name,
          company_name: customer.company_name,
        }"
      />

      <SendEmailModal
        :show="showEmailModal"
        @close="showEmailModal = false"
        :templates="emailTemplates"
        :defaultTo="customer.email || ''"
        defaultCategory="catalog_share"
        :customerId="customer.id"
        :mergeVars="{
          customer_name: customer.contact_person || customer.company_name,
          company_name: $page.props.auth?.user?.company?.name || 'Unique World',
        }"
      />

      <!-- Upload Customer Document Modal -->
      <UiModal
        v-model="showDocModal"
        title="Upload Customer Document"
        subtitle="Store GST Certificate, Visiting Card, PO Copy, or Agreement."
        maxWidth="md"
      >
        <form @submit.prevent="submitDocument" class="space-y-4">
          <div v-if="Object.keys(docForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in docForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <UiSelect v-model="docForm.document_type" label="Document Type *">
            <option value="GST Certificate">GST Certificate</option>
            <option value="Visiting Card">Visiting Card</option>
            <option value="Agreement / NDA">Agreement / NDA</option>
            <option value="PO / Work Order">PO / Work Order</option>
            <option value="Other">Other Document</option>
          </UiSelect>
          <UiInput v-model="docForm.title" label="Document Title *" required placeholder="e.g. Apex GST Certificate 2026" />
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Select File (PDF, Image, Office — max 10 MB) *</label>
            <input
              type="file"
              accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
              @input="docForm.file = $event.target.files[0]"
              class="w-full text-xs text-slate-600"
            />
          </div>
        </form>
        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showDocModal = false" :disabled="docForm.processing">Cancel</UiButton>
          <UiButton variant="primary" size="sm" :loading="docForm.processing" :disabled="docForm.processing || !docForm.file" @click="submitDocument">
            Upload Document
          </UiButton>
        </template>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import EmailCenterHistoryLink from '@/Components/EmailCenterHistoryLink.vue';
import { ArrowLeft, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';
import SendEmailModal from '@/Components/SendEmailModal.vue';
import WhatsappChatPanel from '@/Components/WhatsappChatPanel.vue';

const props = defineProps({
  customer: { type: Object, required: true },
  emailTemplates: { type: Array, default: () => [] },
  whatsappTemplates: { type: Array, default: () => [] },
  waConfigured: { type: Boolean, default: false },
});

const showDocModal = ref(false);
const showEmailModal = ref(false);
const docForm = useForm({
  document_type: 'GST Certificate',
  title: '',
  file: null,
});

const submitDocument = () => {
  docForm.post(`/customers/${props.customer.id}/documents`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showDocModal.value = false;
      docForm.reset();
    },
  });
};

const deleteDocument = (docId) => {
  if (confirm('Delete this document permanently?')) {
    router.delete(`/customers/${props.customer.id}/documents/${docId}`, { preserveScroll: true });
  }
};
</script>
