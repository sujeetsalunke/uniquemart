<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner & Work Desk Toggle -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
              Leads Pipeline & Kanban Desk
            </h1>
            <UiBadge variant="brand" size="sm">Phase 1 Sales</UiBadge>
          </div>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Track incoming corporate gifting inquiries, monitor SLA response times (&lt;2h clock), and advance deals.
          </p>
        </div>

        <div class="flex items-center gap-3">
          <!-- View Toggle (Kanban / Table) -->
          <div class="flex bg-slate-200/80 p-1 rounded-xl shadow-2xs border border-slate-200">
            <button
              type="button"
              @click="viewMode = 'kanban'"
              :class="[
                'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all select-none',
                viewMode === 'kanban'
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900',
              ]"
            >
              <LayoutGrid class="w-3.5 h-3.5" />
              <span>Kanban</span>
            </button>
            <button
              type="button"
              @click="viewMode = 'table'"
              :class="[
                'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all select-none',
                viewMode === 'table'
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900',
              ]"
            >
              <List class="w-3.5 h-3.5" />
              <span>List Table</span>
            </button>
          </div>

          <!-- Add New Lead Trigger Button -->
          <UiButton variant="primary" size="sm" @click="showCreateModal = true">
            <template #prefix><Plus class="w-4 h-4" /></template>
            <span>Add Inbound Lead</span>
          </UiButton>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <UiCard :padding="false">
        <div class="p-3.5 flex flex-col sm:flex-row items-center justify-between gap-3">
          <div class="w-full sm:max-w-md">
            <UiInput
              v-model="searchQuery"
              placeholder="Filter by Lead Code, Company, Contact Person..."
              :prefixIcon="Search"
            />
          </div>

          <div class="flex items-center gap-2 self-end sm:self-auto text-xs text-slate-500 font-medium">
            <span>Total Leads:</span>
            <span class="font-bold text-slate-900 font-heading bg-slate-100 px-2 py-0.5 rounded-md">
              {{ filteredLeads.length }}
            </span>
          </div>
        </div>
      </UiCard>

      <!-- Mode 1: Dynamic Kanban Board View -->
      <div v-if="viewMode === 'kanban'" class="flex gap-4 overflow-x-auto pb-4 items-start select-none">
        <div
          v-for="col in columns"
          :key="col.id"
          class="w-80 shrink-0 bg-slate-100/80 border border-slate-200/90 rounded-2xl p-3.5 space-y-3"
        >
          <!-- Column Header -->
          <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
              <h3 class="font-bold text-xs text-slate-800 uppercase tracking-wider font-heading">
                {{ col.name }}
              </h3>
            </div>
            <span class="px-2 py-0.5 bg-slate-200 text-slate-700 text-[10px] font-bold rounded-full font-mono">
              {{ getLeadsByStatus(col.id).length }}
            </span>
          </div>

          <!-- Lead Cards inside Column -->
          <div class="space-y-2.5">
            <div
              v-for="lead in getLeadsByStatus(col.id)"
              :key="lead.id"
              class="p-4 bg-white border border-slate-200/90 rounded-xl shadow-card hover:shadow-card-hover hover:border-slate-300 transition-all space-y-2.5 group"
            >
              <div class="flex items-center justify-between">
                <span class="px-2 py-0.5 bg-emerald-50 text-emerald-800 font-mono text-[10px] font-bold rounded border border-emerald-200/60">
                  {{ lead.lead_code }}
                </span>

                <UiBadge
                  v-if="lead.sla_breached_at"
                  variant="danger"
                  size="xs"
                  dot
                  title="Touched after 2h SLA boundary"
                >
                  SLA Alert
                </UiBadge>
                <span v-else class="text-[10px] text-slate-400 font-medium">Active</span>
              </div>

              <div>
                <Link
                  :href="`/leads/${lead.id}`"
                  class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-600 transition-colors block truncate font-heading"
                >
                  {{ lead.company_name || lead.contact_name }}
                </Link>
                <p class="text-[11px] text-slate-500 truncate mt-0.5">
                  <span class="font-medium text-slate-700">{{ lead.contact_name }}</span>
                  <span v-if="lead.phone"> • {{ lead.phone }}</span>
                </p>
              </div>

              <div class="flex items-center justify-between pt-2.5 border-t border-slate-100 text-[11px]">
                <span class="font-bold text-slate-900 font-heading">
                  ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
                </span>
                <Link
                  :href="`/leads/${lead.id}`"
                  class="text-xs text-emerald-600 font-bold hover:underline inline-flex items-center gap-1"
                >
                  <span>360°</span>
                  <ArrowRight class="w-3 h-3" />
                </Link>
              </div>
            </div>

            <!-- Empty Column State -->
            <div
              v-if="getLeadsByStatus(col.id).length === 0"
              class="text-center py-8 text-slate-400 text-xs italic bg-white/50 border border-dashed border-slate-200 rounded-xl"
            >
              No leads in this stage
            </div>
          </div>
        </div>
      </div>

      <!-- Mode 2: Dynamic Table List View -->
      <div v-else>
        <UiCard :padding="false">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider font-heading">
                <tr>
                  <th class="px-6 py-3.5">Lead Code & Company</th>
                  <th class="px-6 py-3.5">Contact Person</th>
                  <th class="px-6 py-3.5">Source</th>
                  <th class="px-6 py-3.5">Stage Status</th>
                  <th class="px-6 py-3.5">Est. Value</th>
                  <th class="px-6 py-3.5">Assigned Owner</th>
                  <th class="px-6 py-3.5 text-right">Quick Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-medium text-slate-800">
                <tr
                  v-for="lead in filteredLeads"
                  :key="lead.id"
                  class="hover:bg-slate-50/80 transition-colors"
                >
                  <td class="px-6 py-4">
                    <p class="font-mono text-emerald-700 font-bold text-xs">{{ lead.lead_code }}</p>
                    <Link
                      :href="`/leads/${lead.id}`"
                      class="font-bold text-slate-900 text-xs sm:text-sm hover:text-emerald-600 font-heading"
                    >
                      {{ lead.company_name || lead.contact_name }}
                    </Link>
                  </td>
                  <td class="px-6 py-4">
                    <p class="font-semibold text-slate-900">{{ lead.contact_name }}</p>
                    <p class="text-slate-400 text-[11px]">{{ lead.phone }}</p>
                  </td>
                  <td class="px-6 py-4 text-slate-600">
                    <UiBadge variant="neutral" size="xs">{{ lead.source?.name || 'Direct Inbound' }}</UiBadge>
                  </td>
                  <td class="px-6 py-4">
                    <UiBadge
                      :variant="lead.status?.is_won ? 'success' : (lead.status?.is_lost ? 'danger' : 'warning')"
                      size="xs"
                      :dot="Boolean(lead.sla_breached_at)"
                    >
                      {{ lead.status?.name || 'Inquiry' }}
                    </UiBadge>
                  </td>
                  <td class="px-6 py-4 font-bold text-slate-900 font-heading text-xs sm:text-sm">
                    ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
                  </td>
                  <td class="px-6 py-4 text-slate-600">{{ lead.owner?.name || 'Unassigned' }}</td>
                  <td class="px-6 py-4 text-right">
                    <Link :href="`/leads/${lead.id}`">
                      <UiButton variant="outline" size="xs">
                        <span>View 360°</span>
                        <template #suffix><ArrowRight class="w-3 h-3" /></template>
                      </UiButton>
                    </Link>
                  </td>
                </tr>

                <tr v-if="!filteredLeads.length">
                  <td colspan="7" class="text-center py-12 text-slate-400 text-xs italic">
                    No leads found matching your search. Try adjusting the filter.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </UiCard>
      </div>

      <!-- Add New Lead Modal via UiModal -->
      <UiModal
        v-model="showCreateModal"
        title="Add Inbound Corporate Lead"
        subtitle="Capture new B2B merchandising inquiry and initialize SLA clock."
        maxWidth="lg"
      >
        <form @submit.prevent="submitCreateLead" class="space-y-4">
          <UiInput
            v-model="form.contact_name"
            label="Contact Person Name"
            placeholder="e.g. Rajesh Kumar"
            required
            :error="form.errors.contact_name"
          />

          <UiInput
            v-model="form.company_name"
            label="Corporate / Company Trade Name"
            placeholder="e.g. Reliance Retail Ltd."
            :error="form.errors.company_name"
          />

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <UiInput
              v-model="form.phone"
              label="Phone Number"
              placeholder="+91 9876543210"
              required
              :error="form.errors.phone"
            />
            <UiInput
              v-model="form.email"
              type="email"
              label="Corporate Email Address"
              placeholder="procurement@company.com"
              :error="form.errors.email"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <UiInput
              v-model.number="form.estimated_value"
              type="number"
              step="0.01"
              label="Estimated Order Budget (₹)"
              placeholder="150000"
              :error="form.errors.estimated_value"
            />

            <UiSelect
              v-model="form.source_id"
              label="Lead Source Channel"
              required
            >
              <option v-for="s in sources" :key="s.id" :value="s.id">{{ s.name }}</option>
            </UiSelect>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showCreateModal = false">
            Cancel
          </UiButton>
          <UiButton
            variant="primary"
            size="sm"
            :loading="form.processing"
            @click="submitCreateLead"
          >
            Create Lead & Start SLA
          </UiButton>
        </template>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import {
  LayoutGrid,
  List,
  Plus,
  Search,
  ArrowRight,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';

const props = defineProps({
  leads: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
  sources: { type: Array, default: () => [] },
});

const viewMode = ref('kanban');
const searchQuery = ref('');
const showCreateModal = ref(false);

const form = useForm({
  contact_name: '',
  company_name: '',
  phone: '',
  email: '',
  estimated_value: '',
  source_id: props.sources[0]?.id || 1,
  status_id: props.columns[0]?.id || 1,
});

const getLeadsByStatus = (statusId) => {
  return filteredLeads.value.filter((lead) => lead.status_id === statusId);
};

const filteredLeads = computed(() => {
  if (!searchQuery.value) return props.leads;
  const q = searchQuery.value.toLowerCase();
  return props.leads.filter(
    (l) =>
      l.lead_code.toLowerCase().includes(q) ||
      (l.company_name && l.company_name.toLowerCase().includes(q)) ||
      l.contact_name.toLowerCase().includes(q)
  );
});

const submitCreateLead = () => {
  form.post('/leads', {
    onSuccess: () => {
      showCreateModal.value = false;
      form.reset();
    },
  });
};
</script>
