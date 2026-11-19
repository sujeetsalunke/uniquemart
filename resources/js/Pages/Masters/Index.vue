<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Master Data Configurator</h1>
          <p class="text-sm text-slate-500 mt-1">Manage core lookup tables: lead sources, pipeline status stages, lost reasons, payment modes, and dispatch couriers.</p>
        </div>

        <button
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20"
        >
          <span>+</span>
          <span>Add {{ currentTabConfig.singular }}</span>
        </button>
      </div>

      <!-- Master Tabs Selector -->
      <div class="bg-white border border-slate-200 rounded-2xl p-1.5 shadow-sm flex flex-wrap gap-1">
        <button
          v-for="tab in masterTabs"
          :key="tab.id"
          type="button"
          @click="activeTab = tab.id"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === tab.id
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>{{ tab.icon }}</span>
          <span>{{ tab.label }}</span>
          <span class="px-1.5 py-0.2 text-[10px] rounded-full bg-slate-100 text-slate-600 font-mono">
            {{ getItemsForTab(tab.id).length }}
          </span>
        </button>
      </div>

      <!-- Table Container -->
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
          <div>
            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2">
              <span>{{ currentTabConfig.icon }}</span>
              <span>{{ currentTabConfig.label }} List</span>
            </h3>
            <p class="text-[11px] text-slate-500 mt-0.5">{{ currentTabConfig.description }}</p>
          </div>
          <span class="text-xs font-medium text-slate-500">
            Total Records: <strong class="text-slate-900">{{ currentItems.length }}</strong>
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-6 py-3.5"># ID</th>
                <th class="px-6 py-3.5">{{ activeTab === 'lost_reasons' ? 'Reason Description' : 'Name / Title' }}</th>
                <th v-if="activeTab === 'statuses'" class="px-6 py-3.5">Sort Order</th>
                <th v-if="activeTab === 'statuses'" class="px-6 py-3.5">Stage Type</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="item in currentItems" :key="item.id" class="hover:bg-slate-50/80 transition-all">
                <td class="px-6 py-4 font-mono text-slate-400">#{{ item.id }}</td>

                <!-- Name / Reason -->
                <td class="px-6 py-4 font-bold text-slate-800">
                  {{ activeTab === 'lost_reasons' ? item.reason : item.name }}
                </td>

                <!-- Status Specific: Sort Order -->
                <td v-if="activeTab === 'statuses'" class="px-6 py-4 font-mono text-slate-600">
                  {{ item.sort_order }}
                </td>

                <!-- Status Specific: Stage Type -->
                <td v-if="activeTab === 'statuses'" class="px-6 py-4">
                  <span
                    :class="[
                      'px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase',
                      item.is_won
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                        : item.is_lost
                        ? 'bg-rose-50 text-rose-800 border-rose-200'
                        : 'bg-amber-50 text-amber-800 border-amber-200'
                    ]"
                  >
                    {{ item.is_won ? '🏆 Deal Won' : item.is_lost ? '❌ Deal Lost' : '⏳ In Pipeline' }}
                  </span>
                </td>

                <!-- Active / Inactive Badge -->
                <td class="px-6 py-4">
                  <span
                    :class="[
                      'px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase',
                      (item.is_active === 1 || item.is_active === true || activeTab === 'statuses')
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-slate-100 text-slate-600 border-slate-200'
                    ]"
                  >
                    {{ (item.is_active === 1 || item.is_active === true || activeTab === 'statuses') ? '● Active' : '○ Inactive' }}
                  </span>
                </td>

                <!-- Actions -->
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <button
                      type="button"
                      @click="openEditModal(item)"
                      class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-all"
                      title="Edit Item"
                    >
                      ✏️ Edit
                    </button>
                    <button
                      type="button"
                      @click="deleteItem(item)"
                      class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold transition-all"
                      title="Delete Item"
                    >
                      🗑️ Delete
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!currentItems.length">
                <td :colspan="activeTab === 'statuses' ? 6 : 4" class="px-6 py-8 text-center text-slate-400 italic">
                  No records found for {{ currentTabConfig.label }}. Click "Add {{ currentTabConfig.singular }}" to create one!
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Unified Modal (Create & Edit) -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">
              {{ isEditing ? 'Edit' : 'Add' }} {{ currentTabConfig.singular }}
            </h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitForm" class="space-y-4 text-xs">
            <!-- Name or Reason input -->
            <div>
              <label class="block font-semibold text-slate-700 mb-1">
                {{ activeTab === 'lost_reasons' ? 'Reason Description *' : 'Name / Title *' }}
              </label>
              <input
                v-if="activeTab === 'lost_reasons'"
                v-model="modalForm.reason"
                type="text"
                required
                placeholder="e.g. Budget Constraint / Too Expensive"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              />
              <input
                v-else
                v-model="modalForm.name"
                type="text"
                required
                :placeholder="'e.g. ' + (activeTab === 'sources' ? 'Google Search' : activeTab === 'payment_modes' ? 'NEFT / RTGS Wire' : 'Blue Dart Courier')"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              />
            </div>

            <!-- Pipeline Status Specific Fields -->
            <div v-if="activeTab === 'statuses'" class="space-y-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Pipeline Stage Sort Order *</label>
                <input
                  v-model.number="modalForm.sort_order"
                  type="number"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
                />
              </div>

              <div class="grid grid-cols-2 gap-3 pt-1">
                <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                  <input v-model="modalForm.is_won" type="checkbox" class="w-4 h-4 text-emerald-600 rounded" />
                  <span class="font-bold text-slate-800 text-[11px]">Mark as Won Stage</span>
                </label>

                <label class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer">
                  <input v-model="modalForm.is_lost" type="checkbox" class="w-4 h-4 text-rose-600 rounded" />
                  <span class="font-bold text-slate-800 text-[11px]">Mark as Lost Stage</span>
                </label>
              </div>
            </div>

            <!-- Active Toggle (for entities that have is_active) -->
            <div v-if="activeTab !== 'statuses'" class="flex items-center gap-2 pt-1">
              <input v-model="modalForm.is_active" type="checkbox" id="item_is_active" class="w-4 h-4 text-emerald-600 rounded" />
              <label for="item_is_active" class="font-bold text-slate-800 cursor-pointer">Active and selectable across CRM forms</label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="modalForm.processing" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ modalForm.processing ? 'Saving...' : (isEditing ? 'Save Changes' : 'Create Record') }}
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
import { useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  leadSources: { type: Array, default: () => [] },
  leadStatuses: { type: Array, default: () => [] },
  lostReasons: { type: Array, default: () => [] },
  paymentModes: { type: Array, default: () => [] },
  dispatchMethods: { type: Array, default: () => [] },
  documentTypes: { type: Array, default: () => [] },
});

const activeTab = ref('sources');
const showModal = ref(false);
const isEditing = ref(false);
const currentItem = ref(null);

const masterTabs = [
  { id: 'sources', label: 'Lead Sources', singular: 'Lead Source', icon: '🎯', description: 'Channels through which customer inquiries originate (e.g. Website, LinkedIn, Referral, Exhibition).' },
  { id: 'statuses', label: 'Pipeline Stages', singular: 'Pipeline Stage', icon: '📊', description: 'Step-by-step progress stages in the lead conversion pipeline.' },
  { id: 'lost_reasons', label: 'Lost Reasons', singular: 'Lost Reason', icon: '❌', description: 'Categorized reasons captured when a lead is tagged as lost/dead.' },
  { id: 'payment_modes', label: 'Payment Modes', singular: 'Payment Mode', icon: '💳', description: 'Accepted client settlement instruments (NEFT/RTGS, UPI, Cheque, Credit Card).' },
  { id: 'dispatch_methods', label: 'Dispatch Couriers', singular: 'Dispatch Method', icon: '🚚', description: 'Approved logistics and freight couriers for merchandise shipping.' },
  { id: 'document_types', label: 'Document Types', singular: 'Document Type', icon: '📄', description: 'Compliance paperwork required for PO billing (GST Certificate, MSME, NDA, Artwork Proof).' },
];

const currentTabConfig = computed(() => {
  return masterTabs.find(t => t.id === activeTab.value) || masterTabs[0];
});

const getItemsForTab = (tabId) => {
  switch (tabId) {
    case 'sources': return props.leadSources;
    case 'statuses': return props.leadStatuses;
    case 'lost_reasons': return props.lostReasons;
    case 'payment_modes': return props.paymentModes;
    case 'dispatch_methods': return props.dispatchMethods;
    case 'document_types': return props.documentTypes;
    default: return [];
  }
};

const currentItems = computed(() => getItemsForTab(activeTab.value));

const modalForm = useForm({
  name: '',
  reason: '',
  sort_order: 1,
  is_won: false,
  is_lost: false,
  is_active: true,
});

const openCreateModal = () => {
  isEditing.value = false;
  currentItem.value = null;
  modalForm.reset();
  modalForm.is_active = true;
  modalForm.sort_order = currentItems.value.length + 1;
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;
  currentItem.value = item;
  modalForm.name = item.name || '';
  modalForm.reason = item.reason || '';
  modalForm.sort_order = item.sort_order ?? 1;
  modalForm.is_won = Boolean(item.is_won);
  modalForm.is_lost = Boolean(item.is_lost);
  modalForm.is_active = Boolean(item.is_active !== 0);
  showModal.value = true;
};

const getEndpoint = (tabId, id = null) => {
  const routesMap = {
    sources: '/masters/sources',
    statuses: '/masters/statuses',
    lost_reasons: '/masters/lost-reasons',
    payment_modes: '/masters/payment-modes',
    dispatch_methods: '/masters/dispatch-methods',
    document_types: '/masters/document-types',
  };
  const base = routesMap[tabId];
  return id ? `${base}/${id}` : base;
};

const submitForm = () => {
  const endpoint = getEndpoint(activeTab.value, isEditing.value ? currentItem.value.id : null);
  
  if (isEditing.value) {
    modalForm.put(endpoint, {
      onSuccess: () => {
        showModal.value = false;
        currentItem.value = null;
      },
    });
  } else {
    modalForm.post(endpoint, {
      onSuccess: () => {
        showModal.value = false;
        modalForm.reset();
      },
    });
  }
};

const deleteItem = (item) => {
  const label = item.name || item.reason;
  if (confirm(`Are you sure you want to delete '${label}'?`)) {
    const endpoint = getEndpoint(activeTab.value, item.id);
    router.delete(endpoint);
  }
};
</script>
