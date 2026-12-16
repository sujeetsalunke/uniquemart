<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Customer Directory &amp; 360° View</h1>
          <p class="text-sm text-slate-500 mt-1">
            Directory of accounts auto-created from won leads, direct corporate accounts, and duplicate merge utility.
          </p>
        </div>

        <div class="flex items-center gap-3 shrink-0">
          <div class="w-64">
            <UiInput
              v-model="searchQuery"
              placeholder="Search code, company, phone, GSTIN..."
              :prefixIcon="Search"
            />
          </div>
          <UiButton v-if="can('customers', 'create')" variant="primary" size="sm" class="whitespace-nowrap" @click="openCreateModal">
            <template #prefix><Plus class="w-4 h-4" /></template>
            <span>Add Customer</span>
          </UiButton>
        </div>
      </div>

      <!-- Dynamic Customers Table -->
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-6 py-3.5">Customer Code &amp; Company</th>
                <th class="px-6 py-3.5">Primary Contact</th>
                <th class="px-6 py-3.5">GSTIN / State</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="cust in filteredCustomers" :key="cust.id" class="hover:bg-slate-50 transition-all">
                <td class="px-6 py-4">
                  <Link :href="`/customers/${cust.id}`" class="font-mono text-emerald-700 font-bold hover:underline">
                    {{ cust.customer_code }}
                  </Link>
                  <p class="font-semibold text-slate-900">
                    <Link :href="`/customers/${cust.id}`" class="hover:text-sky-700 hover:underline">{{ cust.company_name }}</Link>
                  </p>
                  <p v-if="cust.billing_address" class="text-slate-400 text-[11px] truncate max-w-xs mt-0.5">
                    {{ cust.billing_address }} <span v-if="cust.pincode">• PIN: {{ cust.pincode }}</span>
                  </p>
                </td>
                <td class="px-6 py-4">
                  <p class="text-slate-900 font-semibold">{{ cust.contact_person }}</p>
                  <p class="text-slate-400 text-[10px]">{{ cust.phone }} • {{ cust.email || 'No email' }}</p>
                </td>
                <td class="px-6 py-4">
                  <p class="text-slate-800 font-mono">{{ cust.gstin || 'N/A' }}</p>
                  <p class="text-slate-400 text-[10px]">State Code: {{ cust.state_code || '—' }}</p>
                </td>
                <td class="px-6 py-4">
                  <span
                    :class="[
                      'px-2.5 py-1 font-semibold text-[10px] rounded-full border uppercase',
                      cust.status === 'merged'
                        ? 'bg-slate-100 text-slate-500 border-slate-200'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    ]"
                  >
                    {{ cust.status }}
                  </span>
                </td>
                <td class="px-6 py-4 text-right">
                  <div class="inline-flex items-center gap-2">
                    <Link
                      :href="`/quotations/create?customer_id=${cust.id}`"
                      class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-[11px]"
                    >
                      New Quote
                    </Link>
                    <button
                      v-if="cust.status !== 'merged' && activeCustomers.length > 1"
                      type="button"
                      @click="openMergeModal(cust)"
                      class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 font-semibold text-[11px]"
                    >
                      <GitMerge class="w-3 h-3" />
                      <span>Merge</span>
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="filteredCustomers.length === 0">
                <td colspan="5" class="text-center py-8 text-slate-400 text-xs italic">
                  {{ searchQuery ? 'No matching customers found.' : 'No customers yet. Won leads auto-convert here or click "Add Customer".' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Create Customer Modal -->
      <UiModal
        v-model="showCreateModal"
        title="Add New Customer Account"
        subtitle="Create a B2B corporate account directly for quotations and orders."
        maxWidth="lg"
      >
        <form @submit.prevent="submitCreate" class="space-y-3">
          <div v-if="Object.keys(createForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in createForm.errors" :key="field">• {{ msg }}</p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <UiInput v-model="createForm.company_name" label="Company Name *" required placeholder="e.g. Apex Enterprises Pvt Ltd" />
            <UiInput v-model="createForm.contact_person" label="Primary Contact Person *" required placeholder="e.g. Rohan Deshmukh" />
            <UiInput v-model="createForm.phone" label="Phone Number *" required placeholder="9822012345" />
            <UiInput v-model="createForm.email" type="email" label="Email Address" placeholder="rohan@apex.in" />
            <UiInput v-model="createForm.gstin" label="GSTIN (15 chars)" maxlength="15" placeholder="27AABCA1234F1Z5" />
            <UiInput v-model="createForm.state_code" label="State Code (2 digits)" maxlength="2" placeholder="27" />
            <UiInput v-model="createForm.city" label="City" placeholder="Pune" />
            <UiInput v-model="createForm.pincode" label="Pincode" maxlength="10" placeholder="411001" />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Billing Address</label>
            <textarea
              v-model="createForm.billing_address"
              rows="2"
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-2.5 focus:bg-white focus:outline-none focus:border-emerald-600"
              placeholder="Office / Factory street address"
            ></textarea>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showCreateModal = false" :disabled="createForm.processing">
            Cancel
          </UiButton>
          <UiButton variant="primary" size="sm" :loading="createForm.processing" :disabled="createForm.processing" @click="submitCreate">
            Create Customer
          </UiButton>
        </template>
      </UiModal>

      <!-- Merge Duplicate Customer Modal -->
      <UiModal
        v-model="showMergeModal"
        title="Merge Duplicate Customer"
        :subtitle="`All leads, contacts, quotations, and orders of the duplicate account will move into ${primaryCustomer?.company_name || ''}.`"
        maxWidth="md"
      >
        <form @submit.prevent="submitMerge" class="space-y-4">
          <div v-if="Object.keys(mergeForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in mergeForm.errors" :key="field">• {{ msg }}</p>
          </div>

          <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
            <span class="text-slate-500">Primary Account (Kept):</span>
            <p class="font-bold text-slate-900 mt-0.5">{{ primaryCustomer?.customer_code }} — {{ primaryCustomer?.company_name }}</p>
          </div>

          <UiSelect v-model="mergeForm.secondary_customer_id" label="Select Duplicate Account to Merge & Archive *" required>
            <option value="">-- Choose duplicate customer --</option>
            <option v-for="c in mergeCandidates" :key="c.id" :value="c.id">
              {{ c.customer_code }} — {{ c.company_name }} ({{ c.phone }})
            </option>
          </UiSelect>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showMergeModal = false" :disabled="mergeForm.processing">
            Cancel
          </UiButton>
          <UiButton
            variant="primary"
            size="sm"
            :loading="mergeForm.processing"
            :disabled="mergeForm.processing || !mergeForm.secondary_customer_id"
            @click="submitMerge"
          >
            Confirm Merge
          </UiButton>
        </template>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Search, Plus, GitMerge } from 'lucide-vue-next';
import { usePermissions } from '@/composables/usePermissions';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';

const { can } = usePermissions();
import UiModal from '@/Components/Ui/UiModal.vue';

const props = defineProps({
  customers: { type: Array, default: () => [] },
});

const searchQuery = ref('');
const showCreateModal = ref(false);
const showMergeModal = ref(false);
const primaryCustomer = ref(null);

const activeCustomers = computed(() => props.customers.filter((c) => c.status !== 'merged'));

const filteredCustomers = computed(() => {
  if (!searchQuery.value.trim()) return props.customers;
  const q = searchQuery.value.toLowerCase();
  return props.customers.filter((c) => {
    return (
      (c.customer_code || '').toLowerCase().includes(q) ||
      (c.company_name || '').toLowerCase().includes(q) ||
      (c.contact_person || '').toLowerCase().includes(q) ||
      (c.phone || '').toLowerCase().includes(q) ||
      (c.gstin || '').toLowerCase().includes(q)
    );
  });
});

const mergeCandidates = computed(() => {
  if (!primaryCustomer.value) return [];
  return activeCustomers.value.filter((c) => c.id !== primaryCustomer.value.id);
});

const createForm = useForm({
  company_name: '',
  contact_person: '',
  phone: '',
  email: '',
  gstin: '',
  state_code: '27',
  city: '',
  pincode: '',
  billing_address: '',
});

const mergeForm = useForm({
  secondary_customer_id: '',
});

const openCreateModal = () => {
  createForm.clearErrors();
  createForm.reset();
  showCreateModal.value = true;
};

const submitCreate = () => {
  createForm.post('/customers', {
    onSuccess: () => {
      showCreateModal.value = false;
      createForm.reset();
    },
  });
};

const openMergeModal = (cust) => {
  mergeForm.clearErrors();
  mergeForm.reset();
  primaryCustomer.value = cust;
  showMergeModal.value = true;
};

const submitMerge = () => {
  if (!primaryCustomer.value) return;
  mergeForm.post(`/customers/${primaryCustomer.value.id}/merge`, {
    onSuccess: () => {
      showMergeModal.value = false;
      primaryCustomer.value = null;
    },
  });
};
</script>
