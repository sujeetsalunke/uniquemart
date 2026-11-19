<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner & Work Desk Toggle -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Leads Pipeline & Kanban Workspace</h1>
          <p class="text-sm text-slate-500 mt-1">Track incoming corporate gifting inquiries, monitor SLA response times, and update stage transitions.</p>
        </div>

        <div class="flex items-center gap-3">
          <!-- View Toggle (Kanban / Table) -->
          <div class="flex bg-slate-200 p-1 rounded-xl">
            <button 
              @click="viewMode = 'kanban'" 
              :class="[
                'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all',
                viewMode === 'kanban' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'
              ]"
            >
              📋 Kanban Board
            </button>
            <button 
              @click="viewMode = 'table'" 
              :class="[
                'px-3 py-1.5 rounded-lg text-xs font-semibold transition-all',
                viewMode === 'table' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'
              ]"
            >
              📄 List Table
            </button>
          </div>

          <button @click="showCreateModal = true" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
            <span>+</span>
            <span>Add New Lead</span>
          </button>
        </div>
      </div>

      <!-- Filters & Search Bar -->
      <div class="bg-white p-4 border border-slate-200 rounded-2xl shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="relative max-w-md w-full">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">🔍</span>
          <input 
            v-model="searchQuery" 
            type="text" 
            aria-label="Search leads by code, company, or contact"
            placeholder="Search by Lead Code, Company Name, Contact..." 
            class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:border-emerald-500 focus:outline-none"
          />
        </div>
      </div>

      <!-- Mode 1: Dynamic Kanban Board View -->
      <div v-if="viewMode === 'kanban'" class="flex gap-4 overflow-x-auto pb-4 items-start">
        <div v-for="col in columns" :key="col.id" class="w-80 shrink-0 bg-slate-100/70 border border-slate-200 rounded-2xl p-3 space-y-3">
          <div class="flex items-center justify-between px-1">
            <h3 class="font-bold text-xs text-slate-800 uppercase tracking-wider">{{ col.name }}</h3>
            <span class="px-2 py-0.5 bg-slate-200 text-slate-700 text-[10px] font-bold rounded-full">
              {{ getLeadsByStatus(col.id).length }}
            </span>
          </div>

          <!-- Dynamic Lead Cards -->
          <div 
            v-for="lead in getLeadsByStatus(col.id)" 
            :key="lead.id"
            class="p-4 bg-white border border-slate-200 rounded-xl shadow-sm hover:shadow-md transition-all cursor-pointer space-y-2"
          >
            <div class="flex items-center justify-between">
              <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 font-mono text-[10px] font-bold rounded border border-emerald-100">{{ lead.lead_code }}</span>
              <Link :href="`/leads/${lead.id}`" class="text-xs text-emerald-600 font-bold hover:underline">View 360° ➔</Link>
            </div>

            <div>
              <p class="font-bold text-xs text-slate-900">{{ lead.company_name || lead.contact_name }}</p>
              <p class="text-[11px] text-slate-500">Contact: {{ lead.contact_name }} ({{ lead.phone }})</p>
            </div>

            <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[10px]">
              <span class="font-bold text-slate-700">Est: ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}</span>
              <span class="text-slate-400">Owner: {{ lead.owner?.name || 'Unassigned' }}</span>
            </div>
          </div>

          <div v-if="getLeadsByStatus(col.id).length === 0" class="text-center py-6 text-slate-400 text-xs italic">
            No leads in stage
          </div>
        </div>
      </div>

      <!-- Mode 2: Dynamic Table List View -->
      <div v-else class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
            <tr>
              <th class="px-6 py-3.5">Lead Code & Company</th>
              <th class="px-6 py-3.5">Contact Person</th>
              <th class="px-6 py-3.5">Source</th>
              <th class="px-6 py-3.5">Stage Status</th>
              <th class="px-6 py-3.5">Estimated Value</th>
              <th class="px-6 py-3.5">Owner / Telecaller</th>
              <th class="px-6 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 font-medium">
            <tr v-for="lead in filteredLeads" :key="lead.id" class="hover:bg-slate-50 transition-all">
              <td class="px-6 py-4">
                <p class="font-mono text-emerald-700 font-bold">{{ lead.lead_code }}</p>
                <p class="font-semibold text-slate-900">{{ lead.company_name || lead.contact_name }}</p>
              </td>
              <td class="px-6 py-4">
                <p class="text-slate-900 font-semibold">{{ lead.contact_name }}</p>
                <p class="text-slate-400 text-[10px]">{{ lead.phone }}</p>
              </td>
              <td class="px-6 py-4 text-slate-600">{{ lead.source?.name || 'Direct' }}</td>
              <td class="px-6 py-4">
                <span class="px-2.5 py-1 bg-amber-50 text-amber-700 font-semibold text-[10px] rounded-lg border border-amber-200">
                  {{ lead.status?.name || 'New' }}
                </span>
              </td>
              <td class="px-6 py-4 font-bold text-slate-900">₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}</td>
              <td class="px-6 py-4 text-slate-600">{{ lead.owner?.name || 'Unassigned' }}</td>
              <td class="px-6 py-4 text-right">
                <Link :href="`/leads/${lead.id}`" class="text-emerald-600 hover:text-emerald-900 font-semibold">View 360° ➔</Link>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Add New Lead Modal -->
      <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">Add New Corporate Lead</h3>
            <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
          </div>

          <form @submit.prevent="submitCreateLead" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Contact Person Name *</label>
              <input v-model="form.contact_name" type="text" required placeholder="e.g. Rajesh Kumar" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Company Name</label>
              <input v-model="form.company_name" type="text" placeholder="e.g. Reliance Retail Ltd." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Phone Number *</label>
                <input v-model="form.phone" type="text" required placeholder="+91 9876543210" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Email Address</label>
                <input v-model="form.email" type="email" placeholder="client@company.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Estimated Order Value (₹)</label>
              <input v-model="form.estimated_value" type="number" step="0.01" placeholder="150000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showCreateModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : 'Create Lead' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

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
  source_id: 1,
  status_id: 1,
});

const getLeadsByStatus = (statusId) => {
  return props.leads.filter(lead => lead.status_id === statusId);
};

const filteredLeads = computed(() => {
  if (!searchQuery.value) return props.leads;
  const q = searchQuery.value.toLowerCase();
  return props.leads.filter(l => 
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
