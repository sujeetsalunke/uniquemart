<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-6xl mx-auto">
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <Link href="/leads" class="text-xs text-slate-500 hover:text-slate-900 font-bold inline-flex items-center gap-1.5 transition-colors">
          <ArrowLeft class="w-4 h-4" />
          <span>Back to Leads Pipeline</span>
        </Link>

        <!-- Action Buttons Group -->
        <div class="flex flex-wrap items-center gap-2">
          <UiButton
            v-if="!lead.customer_id"
            variant="primary"
            size="sm"
            @click="convertToCustomer"
          >
            <template #prefix><Building2 class="w-4 h-4" /></template>
            <span>Convert to Customer</span>
          </UiButton>

          <UiButton
            variant="secondary"
            size="sm"
            @click="showMergeModal = true"
          >
            <template #prefix><GitMerge class="w-4 h-4" /></template>
            <span>Merge Duplicate</span>
          </UiButton>

          <UiButton
            variant="outline"
            size="sm"
            @click="showFollowupModal = true"
          >
            <template #prefix><CalendarPlus class="w-4 h-4" /></template>
            <span>Schedule Follow-up</span>
          </UiButton>

          <UiButton
            variant="dark"
            size="sm"
            @click="showNoteModal = true"
          >
            <template #prefix><FileText class="w-4 h-4" /></template>
            <span>Log Call Note</span>
          </UiButton>
        </div>
      </div>

      <!-- Lead Details Banner Card -->
      <UiCard :padding="false">
        <div class="p-6 border-b border-slate-100">
          <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
              <div class="flex flex-wrap items-center gap-3">
                <span class="font-mono text-emerald-800 font-extrabold text-xs bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                  {{ lead.lead_code }}
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
                  {{ lead.company_name || lead.contact_name }}
                </h1>
                <UiBadge v-if="lead.customer_id" variant="purple" size="sm" dot>
                  Converted Customer
                </UiBadge>
              </div>
              <p class="text-xs text-slate-500 mt-1">
                Primary Contact: <span class="font-bold text-slate-700">{{ lead.contact_name }}</span>
                <span v-if="lead.phone"> • <a :href="`tel:${lead.phone}`" class="text-emerald-600 hover:underline">{{ lead.phone }}</a></span>
              </p>
            </div>

            <!-- Estimated Value & Stage Switcher -->
            <div class="flex items-center gap-4 self-end md:self-auto">
              <div class="text-right">
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-heading">Estimated Budget</p>
                <p class="text-xl sm:text-2xl font-extrabold text-slate-900 font-heading">
                  ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
                </p>
              </div>

              <!-- Stage Status Dropdown -->
              <div class="relative">
                <select
                  :value="lead.status_id"
                  @change="onStatusChange($event.target.value)"
                  class="px-3.5 py-2 bg-emerald-50/80 text-emerald-900 font-bold text-xs rounded-xl border border-emerald-200 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none cursor-pointer"
                >
                  <option v-for="st in statuses" :key="st.id" :value="st.id">
                    Stage: {{ st.name }}
                  </option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- SLA Breach Alert (if active) -->
        <div v-if="lead.sla_breached_at" class="p-4 bg-rose-50 border-b border-rose-200/80 flex items-center justify-between text-xs">
          <div class="flex items-center gap-2.5 text-rose-900 font-bold">
            <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-ping"></span>
            <span>Response SLA Breached (&gt; 2 business hours untouched since intake).</span>
          </div>
          <span class="text-[11px] text-rose-700 font-mono">Breached at {{ lead.sla_breached_at }}</span>
        </div>

        <!-- Metadata Attributes Grid -->
        <div class="p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs bg-slate-50/40">
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Phone & Channels</p>
            <p class="font-bold text-slate-800 mt-0.5">{{ lead.phone }}</p>
            <p v-if="lead.whatsapp_number" class="text-[10px] text-emerald-700 font-semibold mt-0.5">
              WA: {{ lead.whatsapp_number }}
            </p>
          </div>
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Email Address</p>
            <p class="font-bold text-slate-800 mt-0.5 truncate">{{ lead.email || 'Not provided' }}</p>
          </div>
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Inbound Source</p>
            <p class="font-bold text-slate-800 mt-0.5">{{ lead.source?.name || 'Direct Inquiry' }}</p>
          </div>
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Assigned Owner</p>
            <p class="font-bold text-slate-800 mt-0.5">{{ lead.owner?.name || 'Unassigned' }}</p>
          </div>
        </div>
      </UiCard>

      <!-- 360° Interaction & Activity Timeline Feed -->
      <UiCard title="360° Activity & Audit Timeline" :subtitle="`${lead.activities?.length || 0} event(s) recorded for this lead journey`">
        <!-- Connected Timeline Stream -->
        <div class="relative space-y-6 before:absolute before:inset-0 before:left-4 before:w-0.5 before:bg-slate-200">
          <div
            v-for="act in lead.activities"
            :key="act.id"
            class="relative flex items-start gap-4 pl-10 group"
          >
            <!-- Timeline Event Icon Node -->
            <div
              :class="[
                'absolute left-1.5 top-0.5 w-6 h-6 rounded-full flex items-center justify-center ring-4 ring-white shadow-2xs shrink-0',
                getEventColorClass(act.activity_type),
              ]"
            >
              <component :is="getEventIcon(act.activity_type)" class="w-3.5 h-3.5" />
            </div>

            <!-- Activity Card Content -->
            <div class="bg-slate-50/80 border border-slate-200/80 rounded-2xl p-4 flex-1 shadow-2xs hover:border-slate-300 transition-all">
              <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="font-bold text-xs text-slate-900 tracking-tight font-heading">
                  {{ formatEventType(act.activity_type) }}
                </span>
                <span class="text-[10px] text-slate-400 font-mono">{{ act.created_at }}</span>
              </div>
              <p class="text-xs text-slate-700 whitespace-pre-line leading-relaxed">{{ act.description }}</p>
              <div class="mt-2.5 pt-2 border-t border-slate-200/60 flex items-center justify-between text-[10px] text-slate-400">
                <span class="font-medium">Action by: <span class="text-slate-700 font-semibold">{{ act.action_by_name }}</span></span>
              </div>
            </div>
          </div>

          <div v-if="!lead.activities || lead.activities.length === 0" class="pl-10 text-xs text-slate-400 italic py-6">
            No activities recorded yet for this lead.
          </div>
        </div>
      </UiCard>

      <!-- MODALS -->

      <!-- 1. Log Call Note Modal -->
      <UiModal
        v-model="showNoteModal"
        title="Log Call / Interaction Note"
        subtitle="Record notes from phone conversations, meetings, or requirement updates."
        maxWidth="md"
      >
        <form @submit.prevent="submitNote" class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Call Summary & Client Remarks *</label>
            <textarea
              v-model="noteForm.note"
              rows="4"
              required
              placeholder="e.g. Discussed budget for 500 custom cotton polo t-shirts. Client requested samples by Thursday..."
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
            ></textarea>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showNoteModal = false">Cancel</UiButton>
          <UiButton variant="primary" size="sm" @click="submitNote">Save Note & Log Activity</UiButton>
        </template>
      </UiModal>

      <!-- 2. Schedule Follow-up Modal -->
      <UiModal
        v-model="showFollowupModal"
        title="Schedule Next Follow-up Call"
        subtitle="Queue an upcoming telecaller interaction on the work desk."
        maxWidth="md"
      >
        <form @submit.prevent="submitFollowup" class="space-y-4">
          <UiInput
            v-model="followupForm.scheduled_at"
            type="datetime-local"
            label="Follow-up Date & Time"
            required
          />

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Follow-up Objective / Agenda</label>
            <textarea
              v-model="followupForm.notes"
              rows="3"
              placeholder="e.g. Call client to verify logo vector artwork and sizing specs..."
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
            ></textarea>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showFollowupModal = false">Cancel</UiButton>
          <UiButton variant="primary" size="sm" @click="submitFollowup">Schedule Call</UiButton>
        </template>
      </UiModal>

      <!-- 3. Merge Duplicate Lead Modal -->
      <UiModal
        v-model="showMergeModal"
        title="Merge Duplicate Lead"
        :subtitle="`Merge duplicate inquiries into primary lead ${lead.lead_code}`"
        maxWidth="md"
      >
        <form @submit.prevent="submitMerge" class="space-y-4">
          <UiAlert variant="info" :dismissible="false">
            All activities, follow-ups, call notes, and quotations from the duplicate lead will be safely reassigned to <strong>{{ lead.lead_code }}</strong>.
          </UiAlert>

          <UiSelect
            v-model="mergeForm.secondary_lead_id"
            label="Select Duplicate Lead to Merge"
            required
          >
            <option value="" disabled>-- Select Duplicate Lead --</option>
            <option v-for="ol in otherLeads" :key="ol.id" :value="ol.id">
              {{ ol.lead_code }} — {{ ol.company_name || ol.contact_name }}
            </option>
          </UiSelect>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showMergeModal = false">Cancel</UiButton>
          <UiButton variant="danger" size="sm" @click="submitMerge">Confirm & Merge Duplicate</UiButton>
        </template>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import {
  ArrowLeft,
  Building2,
  GitMerge,
  CalendarPlus,
  FileText,
  PlusCircle,
  Calendar,
  RefreshCw,
  Award,
  AlertCircle,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';
import UiAlert from '@/Components/Ui/UiAlert.vue';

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

function formatEventType(type) {
  if (!type) return 'Activity Event';
  return type
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (l) => l.toUpperCase());
}

function getEventIcon(type) {
  switch (type) {
    case 'lead_created':
      return PlusCircle;
    case 'followup_scheduled':
      return Calendar;
    case 'status_changed':
      return RefreshCw;
    case 'converted_to_customer':
      return Award;
    case 'lead_merged':
      return GitMerge;
    default:
      return FileText;
  }
}

function getEventColorClass(type) {
  switch (type) {
    case 'lead_created':
      return 'bg-emerald-100 text-emerald-700';
    case 'converted_to_customer':
      return 'bg-purple-100 text-purple-700';
    case 'status_changed':
      return 'bg-sky-100 text-sky-700';
    case 'followup_scheduled':
      return 'bg-amber-100 text-amber-700';
    case 'lead_merged':
      return 'bg-indigo-100 text-indigo-700';
    default:
      return 'bg-slate-100 text-slate-700';
  }
}
</script>
