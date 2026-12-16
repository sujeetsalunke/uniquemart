<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
              Telecaller Follow-up Work Desk
            </h1>
            <UiBadge variant="brand" size="sm">SLA Driven</UiBadge>
          </div>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Manage scheduled corporate client calls, log immediate call outcomes, and respond to overdue SLA reminders.
          </p>
        </div>

        <!-- Overdue SLA Alert & Search -->
        <div class="flex flex-wrap items-center gap-3">
          <div class="w-64">
            <UiInput
              v-model="searchQuery"
              placeholder="Search client, phone, telecaller..."
              :prefixIcon="Search"
            />
          </div>
          <UiBadge v-if="overdueCount > 0" variant="danger" size="md" dot>
            {{ overdueCount }} Overdue Follow-up(s)
          </UiBadge>
        </div>
      </div>

      <!-- Navigation Urgency Tabs -->
      <div class="flex border-b border-slate-200 gap-1.5 overflow-x-auto select-none">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          @click="activeTab = tab.id"
          :class="[
            'px-4 py-2.5 font-bold text-xs rounded-t-xl transition-all border-b-2 whitespace-nowrap inline-flex items-center gap-2 font-heading',
            activeTab === tab.id
              ? 'border-emerald-600 text-emerald-700 bg-emerald-50/60'
              : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/50',
          ]"
        >
          <span>{{ tab.name }}</span>
          <UiBadge
            :variant="tab.badgeVariant"
            size="xs"
            :dot="tab.id === 'overdue' && overdueCount > 0"
          >
            {{ getTabFollowups(tab.id).length }}
          </UiBadge>
        </button>
      </div>

      <!-- Follow-up Items Table inside UiCard -->
      <UiCard :padding="false">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider font-heading">
              <tr>
                <th class="px-6 py-3.5">Scheduled Time</th>
                <th class="px-6 py-3.5">Client & Lead Code</th>
                <th class="px-6 py-3.5">Contact Details</th>
                <th class="px-6 py-3.5">Telecaller</th>
                <th class="px-6 py-3.5">Agenda / Outcome</th>
                <th class="px-6 py-3.5 text-right">Quick Desk Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium text-slate-800">
              <tr
                v-for="item in currentTabFollowups"
                :key="item.id"
                class="hover:bg-slate-50/80 transition-colors"
              >
                <!-- Scheduled Time Column -->
                <td class="px-6 py-4">
                  <p class="font-bold text-slate-900 font-heading text-xs sm:text-sm">
                    {{ formatDateTime(item.scheduled_at) }}
                  </p>
                  <span v-if="item.completed_at" class="text-[10px] text-emerald-600 font-mono block mt-0.5">
                    Completed at {{ formatDateTime(item.completed_at) }}
                  </span>
                </td>

                <!-- Client & Lead Code -->
                <td class="px-6 py-4">
                  <p class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                    {{ item.lead?.company_name || item.lead?.contact_name }}
                  </p>
                  <span class="font-mono text-emerald-700 text-[10px] font-bold bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-100 inline-block mt-0.5">
                    {{ item.lead?.lead_code }}
                  </span>
                </td>

                <!-- Contact Details -->
                <td class="px-6 py-4">
                  <p class="font-semibold text-slate-900">{{ item.lead?.contact_name }}</p>
                  <div class="flex items-center gap-2 mt-0.5 text-slate-500 text-[11px]">
                    <span>{{ item.lead?.phone }}</span>
                  </div>
                </td>

                <!-- Telecaller -->
                <td class="px-6 py-4 text-slate-600">
                  <span class="font-medium text-slate-700">{{ item.action_by_name || 'System' }}</span>
                </td>

                <!-- Agenda / Notes -->
                <td class="px-6 py-4 max-w-xs">
                  <p class="text-slate-600 italic truncate" :title="item.notes">
                    {{ item.notes || 'No agenda notes provided' }}
                  </p>
                  <UiBadge
                    v-if="item.outcome && item.outcome !== 'pending'"
                    variant="neutral"
                    size="xs"
                    class="mt-1"
                  >
                    {{ item.outcome.replace(/_/g, ' ') }}
                  </UiBadge>
                </td>

                <!-- Quick Desk Actions -->
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <!-- Direct Click to Call -->
                    <a
                      v-if="item.lead?.phone"
                      :href="`tel:${item.lead.phone}`"
                      class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 transition-colors"
                      title="Click to Call Client"
                    >
                      <Phone class="w-3.5 h-3.5" />
                    </a>

                    <!-- Quick WhatsApp Follow-up (Pillar 8 Dynamic Template) -->
                    <a
                      v-if="item.lead?.phone || item.lead?.whatsapp_number"
                      :href="getWhatsAppFollowupUrl(item)"
                      target="_blank"
                      class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:text-emerald-700 hover:bg-emerald-50 transition-colors"
                      title="Send WhatsApp Follow-up Template"
                    >
                      <MessageSquare class="w-3.5 h-3.5" />
                    </a>

                    <!-- Direct Log Outcome Button (if pending) -->
                    <UiButton
                      v-if="item.outcome === 'pending'"
                      variant="primary"
                      size="xs"
                      @click="openCompleteModal(item)"
                    >
                      <template #prefix><CheckCircle2 class="w-3.5 h-3.5" /></template>
                      <span>Log Call</span>
                    </UiButton>

                    <!-- View 360° Lead -->
                    <Link :href="`/leads/${item.lead_id}`">
                      <UiButton variant="outline" size="xs">
                        <span>360°</span>
                        <template #suffix><ArrowRight class="w-3 h-3" /></template>
                      </UiButton>
                    </Link>
                  </div>
                </td>
              </tr>

              <tr v-if="!currentTabFollowups.length">
                <td colspan="6" class="text-center py-12 text-slate-400 text-xs italic">
                  No follow-ups in this queue. Great job staying on top of calls!
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </UiCard>

      <!-- Direct Complete Call Outcome Modal -->
      <UiModal
        v-model="showCompleteModal"
        title="Record Call Interaction Outcome"
        :subtitle="`Recording outcome for ${selectedFollowup?.lead?.company_name || selectedFollowup?.lead?.contact_name} (${selectedFollowup?.lead?.lead_code})`"
        maxWidth="md"
      >
        <form @submit.prevent="submitCompleteOutcome" class="space-y-4">
          <div v-if="Object.keys(completeForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in completeForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <!-- Call Outcome Selector -->
          <UiSelect
            v-model="completeForm.outcome"
            label="Call Outcome Status *"
            required
          >
            <option value="called_connected">Called & Connected (Discussion Held)</option>
            <option value="called_no_answer">Called - No Answer / Switched Off</option>
            <option value="meeting_scheduled">Meeting Scheduled with Client</option>
            <option value="quote_requested">Quote / Price Revision Requested</option>
            <option value="postponed">Postponed / Client Busy</option>
            <option value="cancelled">Cancelled / Lead Disqualified</option>
          </UiSelect>

          <!-- Interaction Notes -->
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Call Notes & Remarks</label>
            <textarea
              v-model="completeForm.notes"
              rows="3"
              placeholder="e.g. Client agreed on initial quote, wants formal proposal sent via WhatsApp..."
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
            ></textarea>
          </div>

          <!-- Auto Next Follow-up Picker -->
          <UiInput
            v-model="completeForm.next_followup_at"
            type="datetime-local"
            label="Auto-Schedule Next Follow-up (Optional)"
            helper="If set, this creates the next pending interaction on the desk automatically."
          />
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showCompleteModal = false">
            Cancel
          </UiButton>
          <UiButton
            variant="primary"
            size="sm"
            :loading="completeForm.processing"
            @click="submitCompleteOutcome"
          >
            Save Outcome & Complete Call
          </UiButton>
        </template>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage, Link } from '@inertiajs/vue3';
import {
  Phone,
  MessageSquare,
  CheckCircle2,
  ArrowRight,
  Search,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';

const props = defineProps({
  followups: { type: Array, default: () => [] },
  whatsappTemplates: { type: Array, default: () => [] },
});

const page = usePage();
const companyName = computed(() => page.props.auth?.user?.company?.name || 'Unique World');

const getWhatsAppFollowupUrl = (item) => {
  const phone = item.lead?.whatsapp_number || item.lead?.phone || '';
  const digits = phone.replace(/[^0-9]/g, '');
  const cleanPhone = digits.length === 10 ? `91${digits}` : digits;
  const tmpl = props.whatsappTemplates.find(t => t.code === 'FOLLOWUP_REMINDER') || props.whatsappTemplates[0];
  let msg = '';
  if (tmpl) {
    msg = tmpl.template_body
      .replaceAll('{contact_name}', item.lead?.contact_name || 'Client')
      .replaceAll('{company_name}', companyName.value)
      .replaceAll('{client_company}', item.lead?.company_name || '')
      .replaceAll('{quote_code}', item.lead?.lead_code || '')
      .replaceAll('{lead_code}', item.lead?.lead_code || '')
      .replaceAll('{inquiry}', item.lead?.product_category_inquiry || 'corporate merchandise');
  } else {
    msg = `Hello ${item.lead?.contact_name || 'Client'}, greetings from ${companyName.value}! Following up regarding your inquiry ${item.lead?.lead_code || ''}...`;
  }
  return `https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`;
};

const activeTab = ref('overdue');
const searchQuery = ref('');
const showCompleteModal = ref(false);
const selectedFollowup = ref(null);

const completeForm = useForm({
  outcome: 'called_connected',
  notes: '',
  next_followup_at: '',
});

const tabs = [
  { id: 'overdue', name: 'Overdue SLA Reminders', badgeVariant: 'danger' },
  { id: 'today', name: 'Due Today', badgeVariant: 'warning' },
  { id: 'upcoming', name: 'Upcoming Queue', badgeVariant: 'info' },
  { id: 'completed', name: 'Completed Calls', badgeVariant: 'success' },
];

const startOfToday = () => {
  const d = new Date();
  d.setHours(0, 0, 0, 0);
  return d;
};

const endOfToday = () => {
  const d = new Date();
  d.setHours(23, 59, 59, 999);
  return d;
};

const overdueCount = computed(() => {
  const start = startOfToday();
  return props.followups.filter((f) => f.outcome === 'pending' && new Date(f.scheduled_at) < start).length;
});

const getTabFollowups = (tabId) => {
  if (tabId === 'completed') {
    return props.followups.filter((f) => f.outcome !== 'pending');
  }
  const start = startOfToday();
  const end = endOfToday();
  const pending = props.followups.filter((f) => f.outcome === 'pending');

  if (tabId === 'overdue') {
    return pending.filter((f) => new Date(f.scheduled_at) < start);
  }
  if (tabId === 'today') {
    return pending.filter((f) => {
      const dt = new Date(f.scheduled_at);
      return dt >= start && dt <= end;
    });
  }
  return pending.filter((f) => new Date(f.scheduled_at) > end);
};

const formatDateTime = (dt) => {
  if (!dt) return '—';
  const d = new Date(dt);
  if (Number.isNaN(d.getTime())) return dt;
  return d.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  });
};

const currentTabFollowups = computed(() => {
  const list = getTabFollowups(activeTab.value);
  if (!searchQuery.value.trim()) return list;
  const q = searchQuery.value.toLowerCase();
  return list.filter((item) => {
    const company = (item.lead?.company_name || '').toLowerCase();
    const contact = (item.lead?.contact_name || '').toLowerCase();
    const code = (item.lead?.lead_code || '').toLowerCase();
    const phone = (item.lead?.phone || '').toLowerCase();
    const caller = (item.action_by_name || '').toLowerCase();
    return company.includes(q) || contact.includes(q) || code.includes(q) || phone.includes(q) || caller.includes(q);
  });
});

function cleanPhone(phone) {
  if (!phone) return '';
  return phone.replace(/[^\d]/g, '');
}

function openCompleteModal(item) {
  completeForm.clearErrors();
  selectedFollowup.value = item;
  completeForm.outcome = 'called_connected';
  completeForm.notes = '';
  completeForm.next_followup_at = '';
  showCompleteModal.value = true;
}

function submitCompleteOutcome() {
  if (!selectedFollowup.value) return;

  completeForm.post(`/followups/${selectedFollowup.value.id}/complete`, {
    onSuccess: () => {
      showCompleteModal.value = false;
      selectedFollowup.value = null;
    },
  });
}
</script>
