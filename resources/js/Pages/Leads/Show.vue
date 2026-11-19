<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-6xl mx-auto">
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <Link href="/leads" class="text-xs text-slate-500 hover:text-slate-800 font-semibold flex items-center gap-1">
          ← Back to Leads Pipeline
        </Link>
        <div class="flex flex-wrap items-center gap-2">
          <button 
            v-if="!lead.customer_id"
            @click="convertToCustomer" 
            class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-xl text-xs transition-all shadow-sm flex items-center gap-1.5"
          >
            <span>🏢</span> Convert to Customer
          </button>
          <button 
            @click="showMergeModal = true" 
            class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium rounded-xl text-xs transition-all border border-slate-200 flex items-center gap-1.5"
          >
            <span>🔗</span> Merge Duplicate
          </button>
          <button 
            @click="showFollowupModal = true" 
            class="px-3 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 font-medium rounded-xl text-xs transition-all border border-amber-200 flex items-center gap-1.5"
          >
            <span>📅</span> Schedule Follow-up
          </button>
          <button 
            @click="showNoteModal = true" 
            class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-sm flex items-center gap-1.5"
          >
            <span>+</span> Log Call Note
          </button>
        </div>
      </div>

      <!-- Lead Details Banner Card -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-4">
          <div>
            <div class="flex items-center gap-3">
              <span class="font-mono text-emerald-700 font-bold text-sm bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-100">
                {{ lead.lead_code }}
              </span>
              <h1 class="text-xl font-bold text-slate-900">
                {{ lead.company_name || lead.contact_name }}
              </h1>
              <span v-if="lead.customer_id" class="px-2.5 py-0.5 bg-indigo-50 text-indigo-700 font-bold text-[10px] rounded-lg border border-indigo-200">
                Converted Customer
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
              Contact Person: <span class="font-semibold text-slate-700">{{ lead.contact_name }}</span>
            </p>
          </div>

          <div class="flex items-center gap-4">
            <div class="text-right">
              <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Estimated Value</p>
              <p class="text-lg font-bold text-slate-900">
                ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
              </p>
            </div>
            
            <!-- Stage Selector Dropdown -->
            <div class="relative">
              <select 
                :value="lead.status_id" 
                @change="onStatusChange($event.target.value)"
                class="px-3 py-1.5 bg-emerald-50 text-emerald-800 font-bold text-xs rounded-xl border border-emerald-200 focus:ring-2 focus:ring-emerald-500 cursor-pointer"
              >
                <option v-for="st in statuses" :key="st.id" :value="st.id">
                  {{ st.name }}
                </option>
              </select>
            </div>
          </div>
        </div>

        <!-- SLA Warning Alert Banner if Breached -->
        <div v-if="lead.sla_breached_at" class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl p-3 px-4 text-xs font-semibold flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 bg-rose-600 rounded-full animate-ping"></span>
            <span>Response SLA Breached (&gt; 2 business hours untouched since intake).</span>
          </div>
          <span class="text-[11px] text-rose-600 font-mono">Flagged at {{ lead.sla_breached_at }}</span>
        </div>

        <!-- Metadata Attributes Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs pt-2">
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase">Phone & WhatsApp</p>
            <p class="font-semibold text-slate-800 mt-0.5">{{ lead.phone }}</p>
            <p v-if="lead.whatsapp_number" class="text-[10px] text-emerald-600 font-medium">WA: {{ lead.whatsapp_number }}</p>
          </div>
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase">Email Address</p>
            <p class="font-semibold text-slate-800 mt-0.5">{{ lead.email || 'Not provided' }}</p>
          </div>
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase">Lead Source</p>
            <p class="font-semibold text-slate-800 mt-0.5">{{ lead.source?.name || 'Direct' }}</p>
          </div>
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase">Assigned Owner</p>
            <p class="font-semibold text-slate-800 mt-0.5">{{ lead.owner?.name || 'Unassigned' }}</p>
          </div>
        </div>
      </div>

      <!-- Activity Timeline & Audit Log -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h2 class="text-sm font-bold text-slate-900">360° Interaction & Activity Timeline</h2>
          <span class="text-xs text-slate-400 font-medium">{{ lead.activities?.length || 0 }} logged event(s)</span>
        </div>

        <!-- Timeline Stream -->
        <div class="space-y-4 relative before:absolute before:inset-0 before:left-3.5 before:w-0.5 before:bg-slate-200">
          <div 
            v-for="act in lead.activities" 
            :key="act.id" 
            class="relative flex items-start gap-4 pl-8"
          >
            <span class="absolute left-0 top-1.5 w-7 h-7 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center text-xs font-bold ring-4 ring-white">
              ⚡
            </span>
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex-1 shadow-sm">
              <div class="flex items-center justify-between mb-1">
                <span class="font-bold text-xs text-slate-900 uppercase tracking-wide">
                  {{ act.activity_type.replace(/_/g, ' ') }}
                </span>
                <span class="text-[10px] text-slate-400">{{ act.created_at }}</span>
              </div>
              <p class="text-xs text-slate-600 whitespace-pre-line">{{ act.description }}</p>
              <div class="mt-2 pt-2 border-t border-slate-200/60 flex items-center gap-1.5 text-[10px] text-slate-400 font-medium">
                <span>👤</span>
                <span>By {{ act.action_by_name }}</span>
              </div>
            </div>
          </div>

          <div v-if="!lead.activities || lead.activities.length === 0" class="pl-8 text-xs text-slate-400 italic py-4">
            No activities recorded yet.
          </div>
        </div>
      </div>
    </div>

    <!-- Modals -->
    <!-- Log Call Note Modal -->
    <div v-if="showNoteModal" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl">
        <div class="flex justify-between items-center border-b pb-3">
          <h3 class="font-bold text-slate-900 text-sm">+ Log Call / Interaction Note</h3>
          <button @click="showNoteModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
        </div>
        <form @submit.prevent="submitNote" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Call Notes & Remarks</label>
            <textarea 
              v-model="noteForm.note" 
              rows="4" 
              required
              placeholder="Enter client conversation summary, budget, requirements..."
              class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 p-3"
            ></textarea>
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="showNoteModal = false" class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-medium rounded-xl">
              Cancel
            </button>
            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-sm hover:bg-emerald-500">
              Save Note
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Schedule Follow-up Modal -->
    <div v-if="showFollowupModal" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl">
        <div class="flex justify-between items-center border-b pb-3">
          <h3 class="font-bold text-slate-900 text-sm">📅 Schedule Next Follow-up</h3>
          <button @click="showFollowupModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
        </div>
        <form @submit.prevent="submitFollowup" class="space-y-4">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Follow-up Date & Time</label>
            <input 
              v-model="followupForm.scheduled_at" 
              type="datetime-local" 
              required
              class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 p-2.5"
            />
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Notes / Agenda</label>
            <textarea 
              v-model="followupForm.notes" 
              rows="3" 
              placeholder="e.g. Call for quotation follow-up and sample approval..."
              class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 p-3"
            ></textarea>
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="showFollowupModal = false" class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-medium rounded-xl">
              Cancel
            </button>
            <button type="submit" class="px-4 py-2 bg-amber-600 text-white text-xs font-bold rounded-xl shadow-sm hover:bg-amber-500">
              Schedule Follow-up
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Merge Duplicate Lead Modal -->
    <div v-if="showMergeModal" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 p-4">
      <div class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl">
        <div class="flex justify-between items-center border-b pb-3">
          <h3 class="font-bold text-slate-900 text-sm">🔗 Merge Duplicate Lead</h3>
          <button @click="showMergeModal = false" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
        </div>
        <form @submit.prevent="submitMerge" class="space-y-4">
          <p class="text-xs text-slate-500">
            Select the duplicate lead to merge into <strong>{{ lead.lead_code }}</strong>. All activities, follow-ups, notes, and quotations will be safely reassigned here.
          </p>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Duplicate Lead</label>
            <select 
              v-model="mergeForm.secondary_lead_id" 
              required
              class="w-full text-xs rounded-xl border-slate-300 focus:ring-emerald-500 focus:border-emerald-500 p-2.5"
            >
              <option value="" disabled>-- Select Duplicate Lead --</option>
              <option v-for="ol in otherLeads" :key="ol.id" :value="ol.id">
                {{ ol.lead_code }} — {{ ol.company_name || ol.contact_name }}
              </option>
            </select>
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <button type="button" @click="showMergeModal = false" class="px-4 py-2 bg-slate-100 text-slate-600 text-xs font-medium rounded-xl">
              Cancel
            </button>
            <button type="submit" class="px-4 py-2 bg-rose-600 text-white text-xs font-bold rounded-xl shadow-sm hover:bg-rose-500">
              Confirm Merge
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  lead: { type: Object, required: true },
  statuses: { type: Array, default: () => [] },
  lostReasons: { type: Array, default: () => [] },
  otherLeads: { type: Array, default: () => [] },
});

const showNoteModal = ref(false);
const showFollowupModal = ref(false);
const showMergeModal = ref(false);

const noteForm = ref({ note: '' });
const followupForm = ref({ scheduled_at: '', notes: '' });
const mergeForm = ref({ secondary_lead_id: '' });

const onStatusChange = (newStatusId) => {
  router.post(`/leads/${props.lead.id}/status`, {
    status_id: newStatusId,
  });
};

const submitNote = () => {
  router.post(`/leads/${props.lead.id}/notes`, noteForm.value, {
    onSuccess: () => {
      showNoteModal.value = false;
      noteForm.value.note = '';
    },
  });
};

const submitFollowup = () => {
  router.post(`/leads/${props.lead.id}/followup`, followupForm.value, {
    onSuccess: () => {
      showFollowupModal.value = false;
      followupForm.value = { scheduled_at: '', notes: '' };
    },
  });
};

const submitMerge = () => {
  router.post(`/leads/${props.lead.id}/merge`, mergeForm.value, {
    onSuccess: () => {
      showMergeModal.value = false;
      mergeForm.value.secondary_lead_id = '';
    },
  });
};

const convertToCustomer = () => {
  if (confirm('Convert this lead to an active Customer account?')) {
    router.post(`/leads/${props.lead.id}/convert`);
  }
};
</script>
