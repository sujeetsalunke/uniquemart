<template>
  <div class="space-y-6">
    <!-- Telecaller Hero Banner -->
    <div class="p-6 sm:p-7 bg-gradient-to-r from-sky-50/90 via-white to-emerald-50/60 rounded-3xl shadow-xs border border-sky-100/90">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-100/80 border border-sky-200 text-sky-800 text-[11px] font-bold tracking-wide uppercase mb-2.5">
            <span class="w-1.5 h-1.5 rounded-full bg-sky-600 animate-ping"></span>
            <span>Telecaller Calling Command Center</span>
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight font-heading text-slate-900">
            Ready to call, {{ userName }} 📞
          </h1>
          <p class="text-xs sm:text-sm text-slate-600 mt-1">
            Focus on untouched &lt;2h SLA leads and overdue follow-ups first. Log every call outcome in 1 click.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
          <Link href="/followups">
            <UiButton variant="primary" size="sm">
              <template #prefix><Headset class="w-4 h-4" /></template>
              <span>Start Calling Queue →</span>
            </UiButton>
          </Link>
          <Link href="/leads">
            <UiButton variant="outline" size="sm">
              <template #prefix><Plus class="w-4 h-4" /></template>
              <span>+ Quick Lead</span>
            </UiButton>
          </Link>
        </div>
      </div>
    </div>

    <!-- 4 Telecaller-Specific KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <UiStatsCard
        title="Untouched Leads (<2h SLA)"
        :value="stats.sla_breaches ?? 0"
        subtitle="Need immediate first call"
        :icon="AlertTriangle"
        :variant="(stats.sla_breaches ?? 0) > 0 ? 'danger' : 'neutral'"
        :trend="(stats.sla_breaches ?? 0) > 0 ? 'Call Now' : 'On Track'"
        :trendPositive="(stats.sla_breaches ?? 0) === 0"
      />

      <UiStatsCard
        title="Overdue Follow-ups"
        :value="telecallerMetrics.overdue_followups ?? 0"
        :subtitle="`${telecallerMetrics.due_today_followups ?? 0} scheduled today`"
        :icon="Clock"
        :variant="(telecallerMetrics.overdue_followups ?? 0) > 0 ? 'warning' : 'neutral'"
      />

      <UiStatsCard
        title="Calls Done Today"
        :value="`${targetProgress.daily_calls_done ?? 0} / ${targetProgress.daily_calls_target ?? 20}`"
        subtitle="Daily calling target"
        :icon="PhoneCall"
        variant="brand"
      />

      <UiStatsCard
        title="My Active Leads"
        :value="stats.active_leads ?? 0"
        :subtitle="`${stats.pending_quotes ?? 0} pending quotes`"
        :icon="TrendingUp"
        variant="info"
      />
    </div>

    <!-- Main Split Calling Workspace -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <!-- Left (7 cols): Priority Calling Queue + Untouched SLA Leads -->
      <div class="lg:col-span-7 space-y-6">
        <!-- Untouched New Leads (<2h SLA Priority) -->
        <UiCard
          title="Untouched Leads (Call First)"
          :subtitle="`${untouchedSlaLeads.length} lead(s) awaiting first contact`"
        >
          <template #actions>
            <Link href="/leads" class="text-xs font-semibold text-sky-600 hover:text-sky-700">
              All Leads →
            </Link>
          </template>

          <div class="divide-y divide-slate-100">
            <div
              v-for="lead in untouchedSlaLeads"
              :key="lead.id"
              class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <Link :href="`/leads/${lead.id}`" class="font-bold text-slate-900 text-xs sm:text-sm hover:text-sky-600 truncate">
                    {{ lead.company_name || lead.contact_name }}
                  </Link>
                  <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 shrink-0">
                    {{ lead.lead_code }}
                  </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                  {{ lead.contact_name }} • <span class="font-mono text-slate-700">{{ lead.phone || 'No phone' }}</span>
                  <span v-if="lead.product_category_inquiry"> • {{ lead.product_category_inquiry }}</span>
                </p>
              </div>

              <div class="flex items-center gap-1.5 shrink-0">
                <a
                  v-if="lead.phone"
                  :href="`tel:${lead.phone}`"
                  class="px-2.5 py-1.5 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 text-[11px] font-bold border border-sky-200"
                >
                  📞 Call
                </a>
                <a
                  v-if="lead.whatsapp_number || lead.phone"
                  :href="waUrl(lead.whatsapp_number || lead.phone)"
                  target="_blank"
                  class="px-2.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[11px] font-bold border border-emerald-200"
                >
                  WA
                </a>
                <button
                  type="button"
                  @click="openQuickCallModal('lead', lead)"
                  class="px-2.5 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold"
                >
                  Log Call
                </button>
              </div>
            </div>

            <div v-if="!untouchedSlaLeads.length" class="py-6 text-center text-xs text-emerald-700 font-medium bg-emerald-50/40 rounded-2xl">
              ✓ Zero untouched leads! Great SLA compliance.
            </div>
          </div>
        </UiCard>

        <!-- Scheduled Follow-up Queue with 1-Click Call & Disposition -->
        <UiCard
          title="Priority Follow-up Queue"
          :subtitle="`${urgentFollowups.length} pending follow-up call(s)`"
        >
          <template #actions>
            <Link href="/followups" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">
              Full Calling Desk →
            </Link>
          </template>

          <div class="divide-y divide-slate-100">
            <div
              v-for="item in urgentFollowups"
              :key="item.id"
              class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <Link :href="`/leads/${item.lead_id}`" class="font-bold text-slate-900 text-xs sm:text-sm hover:text-emerald-600 truncate">
                    {{ item.lead?.company_name || item.lead?.contact_name }}
                  </Link>
                  <span
                    :class="[
                      'px-1.5 py-0.5 rounded text-[10px] font-bold',
                      isOverdue(item.scheduled_at) ? 'bg-rose-100 text-rose-700' : 'bg-sky-50 text-sky-700'
                    ]"
                  >
                    {{ isOverdue(item.scheduled_at) ? 'Overdue' : 'Scheduled' }}
                  </span>
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">
                  {{ formatDateTime(item.scheduled_at) }} • {{ item.lead?.phone || 'No phone' }}
                </p>
              </div>

              <div class="flex items-center gap-1.5 shrink-0">
                <a
                  v-if="item.lead?.phone"
                  :href="`tel:${item.lead.phone}`"
                  class="px-2.5 py-1.5 rounded-xl bg-sky-50 text-sky-700 hover:bg-sky-100 text-[11px] font-bold border border-sky-200"
                >
                  📞 Call
                </a>
                <a
                  v-if="item.lead?.whatsapp_number || item.lead?.phone"
                  :href="waUrl(item.lead.whatsapp_number || item.lead.phone)"
                  target="_blank"
                  class="px-2.5 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[11px] font-bold border border-emerald-200"
                >
                  WA
                </a>
                <button
                  type="button"
                  @click="openQuickCallModal('followup', item)"
                  class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold"
                >
                  Log Outcome
                </button>
              </div>
            </div>

            <div v-if="!urgentFollowups.length" class="py-6 text-center text-xs text-slate-400 italic">
              No pending follow-ups in your queue right now.
            </div>
          </div>
        </UiCard>
      </div>

      <!-- Right (5 cols): Daily Targets, Quick Tools & Team Leaderboard -->
      <div class="lg:col-span-5 space-y-6">
        <UiCard title="My Daily Calling Targets" subtitle="Real-time calls &amp; quotation conversion">
          <div class="space-y-3 text-xs">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
              <div class="flex justify-between font-semibold text-slate-700">
                <span>Daily Calls Completed</span>
                <span class="font-mono font-bold text-slate-900">{{ targetProgress.daily_calls_done }} / {{ targetProgress.daily_calls_target }}</span>
              </div>
              <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                <div
                  class="h-full bg-emerald-500 rounded-full transition-all"
                  :style="{ width: `${Math.min(100, Math.round((targetProgress.daily_calls_done / Math.max(1, targetProgress.daily_calls_target)) * 100))}%` }"
                ></div>
              </div>
            </div>

            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
              <div class="flex justify-between font-semibold text-slate-700">
                <span>Monthly Quotations Built</span>
                <span class="font-mono font-bold text-slate-900">{{ targetProgress.monthly_quotes_done }} / {{ targetProgress.monthly_quotes_target }}</span>
              </div>
              <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                <div
                  class="h-full bg-sky-500 rounded-full transition-all"
                  :style="{ width: `${Math.min(100, Math.round((targetProgress.monthly_quotes_done / Math.max(1, targetProgress.monthly_quotes_target)) * 100))}%` }"
                ></div>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-1">
              <Link href="/quotations/create" class="p-3 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-center font-bold text-sky-800 text-xs">
                + Build Quotation
              </Link>
              <a href="/products/catalog/pdf" target="_blank" class="p-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-center font-bold text-emerald-800 text-xs">
                📄 Catalog PDF
              </a>
            </div>
          </div>
        </UiCard>

        <!-- Monthly Team Leaderboard -->
        <UiCard title="Monthly Team Leaderboard" subtitle="Top performers this month">
          <div class="space-y-2 text-xs">
            <div
              v-for="(rep, idx) in leaderboard"
              :key="rep.id"
              class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100"
            >
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-[10px] font-bold flex items-center justify-center shrink-0">
                  #{{ idx + 1 }}
                </span>
                <div class="min-w-0">
                  <p class="font-bold text-slate-900 truncate">{{ rep.name }}</p>
                  <p class="text-[10px] text-slate-500">{{ rep.calls_done }} calls • {{ rep.won_leads }} won</p>
                </div>
              </div>
              <span class="font-mono font-bold text-emerald-700 shrink-0">
                ₹{{ Number(rep.revenue || 0).toLocaleString('en-IN') }}
              </span>
            </div>
          </div>
        </UiCard>
      </div>
    </div>

    <!-- 1-Click Quick Call Disposition Modal (No page navigation needed!) -->
    <UiModal
      v-model="showCallModal"
      :title="`Log Call — ${activeTargetName}`"
      subtitle="Record call outcome and optionally schedule next follow-up."
      maxWidth="md"
    >
      <form @submit.prevent="submitQuickCall" class="space-y-4 text-xs">
        <div v-if="callMode === 'followup'">
          <label class="block font-semibold text-slate-700 mb-1">Call Outcome *</label>
          <select v-model="callForm.outcome" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            <option value="called_connected">Connected — Spoke with Client</option>
            <option value="quote_requested">Interested — Quotation Requested</option>
            <option value="meeting_scheduled">Meeting / Demo Scheduled</option>
            <option value="called_no_answer">No Answer / Busy</option>
            <option value="postponed">Postponed / Callback Later</option>
          </select>
        </div>

        <div>
          <label class="block font-semibold text-slate-700 mb-1">Call Summary / Notes *</label>
          <textarea
            v-model="callForm.notes"
            rows="3"
            required
            placeholder="e.g. Client needs 300 polo t-shirts, asked for catalog & quote by evening."
            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"
          ></textarea>
        </div>

        <div v-if="callMode === 'followup'">
          <label class="block font-semibold text-slate-700 mb-1">Schedule Next Follow-up (Optional)</label>
          <input
            v-model="callForm.next_followup_at"
            type="datetime-local"
            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"
          />
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
          <UiButton type="button" variant="ghost" size="sm" @click="showCallModal = false">Cancel</UiButton>
          <UiButton type="submit" variant="primary" size="sm" :loading="callForm.processing">Save Call Log</UiButton>
        </div>
      </form>
    </UiModal>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import {
  AlertTriangle,
  Clock,
  Headset,
  PhoneCall,
  Plus,
  TrendingUp,
} from 'lucide-vue-next';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiStatsCard from '@/Components/Ui/UiStatsCard.vue';

const props = defineProps({
  userName: { type: String, default: '' },
  stats: { type: Object, default: () => ({}) },
  untouchedSlaLeads: { type: Array, default: () => [] },
  urgentFollowups: { type: Array, default: () => [] },
  telecallerMetrics: { type: Object, default: () => ({}) },
  targetProgress: { type: Object, default: () => ({}) },
  leaderboard: { type: Array, default: () => [] },
});

const showCallModal = ref(false);
const callMode = ref('followup'); // 'followup' | 'lead'
const activeTargetId = ref(null);
const activeTargetName = ref('');

const callForm = useForm({
  outcome: 'called_connected',
  notes: '',
  next_followup_at: '',
});

const openQuickCallModal = (mode, item) => {
  callMode.value = mode;
  if (mode === 'followup') {
    activeTargetId.value = item.id;
    activeTargetName.value = item.lead?.company_name || item.lead?.contact_name || 'Client';
  } else {
    activeTargetId.value = item.id;
    activeTargetName.value = item.company_name || item.contact_name || 'Client';
  }
  callForm.reset();
  showCallModal.value = true;
};

const submitQuickCall = () => {
  if (callMode.value === 'followup') {
    callForm.post(`/followups/${activeTargetId.value}/complete`, {
      preserveScroll: true,
      onSuccess: () => { showCallModal.value = false; },
    });
  } else {
    callForm.transform((data) => ({ note: data.notes })).post(`/leads/${activeTargetId.value}/notes`, {
      preserveScroll: true,
      onSuccess: () => { showCallModal.value = false; },
    });
  }
};

const waUrl = (phone) => {
  const digits = String(phone || '').replace(/[^0-9]/g, '');
  const num = digits.length === 10 ? `91${digits}` : digits;
  return `https://wa.me/${num}`;
};

const isOverdue = (dateStr) => {
  if (!dateStr) return false;
  return new Date(dateStr) < new Date();
};

const formatDateTime = (dateStr) => {
  if (!dateStr) return 'N/A';
  return new Date(dateStr).toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
  });
};
</script>
