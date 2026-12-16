<template>
  <AuthenticatedLayout>
    <TelecallerDashboard
      v-if="roleName === 'telecaller'"
      :userName="userName"
      :stats="stats"
      :untouchedSlaLeads="untouched_sla_leads"
      :urgentFollowups="urgent_followups"
      :telecallerMetrics="telecaller_metrics"
      :targetProgress="targetProgress"
      :leaderboard="leaderboard"
    />
    <div v-else class="space-y-6">
      <!-- Top Welcome Hero Banner (Light Enterprise SaaS) -->
      <div class="p-6 sm:p-8 bg-gradient-to-r from-emerald-50/80 via-white to-teal-50/50 rounded-3xl shadow-xs relative overflow-hidden border border-emerald-100/90">
        <!-- Ambient Glow Elements -->
        <div class="absolute -right-16 -top-16 w-64 h-64 bg-emerald-100/50 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute right-40 -bottom-20 w-64 h-64 bg-teal-100/40 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100/80 border border-emerald-200/80 text-emerald-800 text-[11px] font-bold tracking-wide uppercase mb-3">
              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
              <span>B2B Pipeline Command Center</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight font-heading text-slate-900">
              Welcome back, {{ userName }} 👋
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 mt-1 max-w-xl leading-relaxed">
              Real-time snapshot of corporate gifting inquiries, telecaller follow-ups, and quotation proposals for {{ companyName }}.
            </p>
          </div>

          <!-- Quick Action Buttons on Hero -->
          <div class="flex flex-wrap items-center gap-2.5 shrink-0 pt-2 md:pt-0">
            <Link href="/leads">
              <UiButton variant="primary" size="sm">
                <template #prefix><Plus class="w-4 h-4" /></template>
                <span>New Lead</span>
              </UiButton>
            </Link>
            <Link href="/quotations/create">
              <UiButton variant="outline" size="sm">
                <template #prefix><FilePlus class="w-4 h-4" /></template>
                <span>Build Quote</span>
              </UiButton>
            </Link>
          </div>
        </div>
      </div>

      <!-- Quick Stats KPI Cards (4 Grid) -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <UiStatsCard
          title="Active Leads"
          :value="stats.active_leads ?? 0"
          subtitle="Inbound Pipeline Inquiries"
          :icon="TrendingUp"
          variant="brand"
        />

        <UiStatsCard
          title="SLA Breaches (>2h)"
          :value="stats.sla_breaches ?? 0"
          subtitle="Untouched leads needing calls"
          :icon="AlertTriangle"
          :variant="stats.sla_breaches > 0 ? 'danger' : 'neutral'"
          :trend="stats.sla_breaches > 0 ? 'Urgent' : 'Compliant'"
          :trendPositive="stats.sla_breaches === 0"
        />

        <UiStatsCard
          title="Pending Quotations"
          :value="stats.pending_quotes ?? 0"
          subtitle="Proposals awaiting client / approval"
          :icon="FileText"
          variant="info"
        />

        <UiStatsCard
          title="Corporate Customers"
          :value="stats.active_customers ?? 0"
          subtitle="Converted Accounts (Won)"
          :icon="Building2"
          variant="purple"
        />
      </div>

      <!-- Two-Column Workspaces Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Recent Inbound Leads Pipeline (7 Cols) -->
        <div class="lg:col-span-7">
          <UiCard title="Recent Inbound Leads" subtitle="Latest inquiries received across corporate channels">
            <template #actions>
              <Link href="/leads" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 inline-flex items-center gap-1">
                <span>View All Leads</span>
                <span>→</span>
              </Link>
            </template>

            <div class="divide-y divide-slate-100">
              <div
                v-for="lead in recentLeads"
                :key="lead.id"
                class="py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/80 -mx-5 px-5 sm:-mx-6 sm:px-6 transition-colors"
              >
                <div class="min-w-0 flex items-center gap-3">
                  <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200/80 flex items-center justify-center font-bold text-xs text-slate-700 shrink-0 font-heading">
                    {{ (lead.company_name || lead.contact_name).substring(0, 2).toUpperCase() }}
                  </div>
                  <div class="min-w-0">
                    <div class="flex items-center gap-2">
                      <Link :href="`/leads/${lead.id}`" class="font-bold text-slate-900 text-xs sm:text-sm hover:text-emerald-600 truncate font-heading">
                        {{ lead.company_name || lead.contact_name }}
                      </Link>
                      <span class="font-mono text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-100 shrink-0">
                        {{ lead.lead_code }}
                      </span>
                    </div>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5">
                      Contact: <span class="text-slate-700 font-medium">{{ lead.contact_name }}</span>
                      <span v-if="lead.phone"> • {{ lead.phone }}</span>
                    </p>
                  </div>
                </div>

                <div class="text-right shrink-0">
                  <p class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                    ₹{{ Number(lead.estimated_value || 0).toLocaleString() }}
                  </p>
                  <UiBadge :variant="lead.sla_breached_at ? 'danger' : 'brand'" size="xs" :dot="Boolean(lead.sla_breached_at)">
                    {{ lead.status?.name || 'Inquiry' }}
                  </UiBadge>
                </div>
              </div>

              <div v-if="!recentLeads.length" class="py-8 text-center text-slate-400 text-xs italic">
                No leads recorded yet. Click "New Lead" to add your first client inquiry!
              </div>
            </div>
          </UiCard>
        </div>

        <!-- Right: Urgent Telecaller Call Queue (5 Cols) -->
        <div class="lg:col-span-5 space-y-6">
          <UiCard title="Telecaller Follow-up Queue" subtitle="Pending customer interactions & scheduled calls">
            <template #actions>
              <Link href="/followups" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 inline-flex items-center gap-1">
                <span>Open Desk</span>
                <span>→</span>
              </Link>
            </template>

            <div class="divide-y divide-slate-100">
              <div
                v-for="item in urgentFollowups"
                :key="item.id"
                class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 -mx-5 px-5 sm:-mx-6 sm:px-6 transition-colors"
              >
                <div class="min-w-0">
                  <p class="font-bold text-slate-900 text-xs truncate font-heading">
                    {{ item.lead?.company_name || item.lead?.contact_name }}
                  </p>
                  <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                    <span class="font-medium text-emerald-700">{{ formatDateTime(item.scheduled_at) }}</span>
                    <span v-if="item.lead?.phone"> • {{ item.lead?.phone }}</span>
                  </p>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                  <a
                    v-if="item.lead?.phone"
                    :href="`tel:${item.lead.phone}`"
                    class="px-2 py-1 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 text-[10px] font-bold border border-sky-200"
                    title="Call Client"
                  >
                    Call
                  </a>
                  <a
                    v-if="item.lead?.whatsapp_number || item.lead?.phone"
                    :href="`https://wa.me/${String(item.lead.whatsapp_number || item.lead.phone).replace(/[^0-9]/g, '').length === 10 ? '91' + String(item.lead.whatsapp_number || item.lead.phone).replace(/[^0-9]/g, '') : String(item.lead.whatsapp_number || item.lead.phone).replace(/[^0-9]/g, '')}`"
                    target="_blank"
                    class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[10px] font-bold border border-emerald-200"
                    title="Chat on WhatsApp"
                  >
                    WA
                  </a>
                  <Link :href="`/leads/${item.lead_id}`">
                    <UiButton variant="outline" size="xs">
                      <template #prefix><Headset class="w-3.5 h-3.5" /></template>
                      <span>Follow up</span>
                    </UiButton>
                  </Link>
                </div>
              </div>

              <div v-if="!urgentFollowups.length" class="py-8 text-center text-slate-400 text-xs italic">
                All scheduled follow-ups are up to date! Good job.
              </div>
            </div>
          </UiCard>

          <!-- Quick Navigation Shortcuts Card -->
          <UiCard title="Platform Shortcuts" subtitle="Fast access to key CRM modules">
            <div class="grid grid-cols-2 gap-3">
              <Link href="/followups" class="p-3 bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 rounded-2xl transition-all group">
                <Headset class="w-5 h-5 text-emerald-600 mb-1.5 group-hover:scale-110 transition-transform" />
                <p class="font-bold text-xs text-slate-900 font-heading">Telecaller Desk</p>
                <p class="text-[10px] text-slate-500 mt-0.5">SLA Call Queues</p>
              </Link>

              <Link href="/quotations" class="p-3 bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 rounded-2xl transition-all group">
                <FileText class="w-5 h-5 text-emerald-600 mb-1.5 group-hover:scale-110 transition-transform" />
                <p class="font-bold text-xs text-slate-900 font-heading">Quotations</p>
                <p class="text-[10px] text-slate-500 mt-0.5">GST Calculations</p>
              </Link>

              <Link href="/products" class="p-3 bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 rounded-2xl transition-all group">
                <Shirt class="w-5 h-5 text-emerald-600 mb-1.5 group-hover:scale-110 transition-transform" />
                <p class="font-bold text-xs text-slate-900 font-heading">Merchandise</p>
                <p class="text-[10px] text-slate-500 mt-0.5">Products & MOQ</p>
              </Link>

              <Link href="/customers" class="p-3 bg-slate-50 hover:bg-emerald-50/60 border border-slate-200/80 rounded-2xl transition-all group">
                <Building2 class="w-5 h-5 text-emerald-600 mb-1.5 group-hover:scale-110 transition-transform" />
                <p class="font-bold text-xs text-slate-900 font-heading">Customers</p>
                <p class="text-[10px] text-slate-500 mt-0.5">Active Directory</p>
              </Link>
            </div>
          </UiCard>

          <!-- Personal Targets & Operations Snapshot -->
          <UiCard
            :title="roleName === 'telecaller' ? 'My Daily Calling Targets' : 'My Targets &amp; Operations'"
            :subtitle="roleName === 'telecaller' ? 'Daily calls &amp; quotation conversion progress' : 'Daily call progress &amp; live order pipeline'"
          >
            <div class="space-y-3 text-xs">
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <div class="flex justify-between font-semibold text-slate-700">
                  <span>Daily Calls Completed</span>
                  <span class="font-mono text-slate-900">{{ targetProgress.daily_calls_done }} / {{ targetProgress.daily_calls_target }}</span>
                </div>
                <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                  <div
                    class="h-full bg-emerald-500 rounded-full"
                    :style="{ width: `${Math.min(100, Math.round((targetProgress.daily_calls_done / Math.max(1, targetProgress.daily_calls_target)) * 100))}%` }"
                  ></div>
                </div>
              </div>

              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <div class="flex justify-between font-semibold text-slate-700">
                  <span>Monthly Quotations</span>
                  <span class="font-mono text-slate-900">{{ targetProgress.monthly_quotes_done }} / {{ targetProgress.monthly_quotes_target }}</span>
                </div>
                <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                  <div
                    class="h-full bg-sky-500 rounded-full"
                    :style="{ width: `${Math.min(100, Math.round((targetProgress.monthly_quotes_done / Math.max(1, targetProgress.monthly_quotes_target)) * 100))}%` }"
                  ></div>
                </div>
              </div>

              <div v-if="roleName !== 'telecaller'" class="grid grid-cols-3 gap-2 pt-1 text-center">
                <div class="p-2 rounded-xl bg-sky-50 border border-sky-100">
                  <p class="text-[10px] font-bold text-sky-700">Confirmed</p>
                  <p class="text-sm font-extrabold text-sky-900">{{ opsSnapshot.orders_confirmed }}</p>
                </div>
                <div class="p-2 rounded-xl bg-amber-50 border border-amber-100">
                  <p class="text-[10px] font-bold text-amber-700">Production</p>
                  <p class="text-sm font-extrabold text-amber-900">{{ opsSnapshot.production_pending }}</p>
                </div>
                <div class="p-2 rounded-xl bg-indigo-50 border border-indigo-100">
                  <p class="text-[10px] font-bold text-indigo-700">Dispatch</p>
                  <p class="text-sm font-extrabold text-indigo-900">{{ opsSnapshot.dispatch_pending }}</p>
                </div>
              </div>
              <div v-else class="grid grid-cols-2 gap-2 pt-1">
                <Link href="/followups" class="p-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-center font-bold text-emerald-800 text-[11px]">
                  Start Calling Queue →
                </Link>
                <a href="/products/catalog/pdf" target="_blank" class="p-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-center font-bold text-sky-800 text-[11px]">
                  Share Catalog PDF
                </a>
              </div>
            </div>
          </UiCard>

          <!-- Monthly Team Leaderboard -->
          <UiCard v-if="leaderboard.length" title="Monthly Team Leaderboard" subtitle="Top performers by closed order value">
            <div class="divide-y divide-slate-100 text-xs">
              <div
                v-for="(rep, idx) in leaderboard"
                :key="rep.id"
                class="py-2.5 flex items-center justify-between gap-2"
              >
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="w-5 h-5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px] flex items-center justify-center shrink-0">
                    {{ idx + 1 }}
                  </span>
                  <div class="min-w-0">
                    <p class="font-bold text-slate-900 truncate">{{ rep.name }}</p>
                    <p class="text-[10px] text-slate-500">{{ rep.won_leads }} won • {{ rep.calls_done }} calls</p>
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
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import {
  TrendingUp,
  AlertTriangle,
  FileText,
  Building2,
  Plus,
  FilePlus,
  Headset,
  Shirt,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiStatsCard from '@/Components/Ui/UiStatsCard.vue';
import TelecallerDashboard from '@/Components/TelecallerDashboard.vue';

const props = defineProps({
  roleName: {
    type: String,
    default: 'admin',
  },
  stats: {
    type: Object,
    default: () => ({
      active_leads: 0,
      sla_breaches: 0,
      pending_quotes: 0,
      active_customers: 0,
    }),
  },
  recent_leads: {
    type: Array,
    default: () => [],
  },
  urgent_followups: {
    type: Array,
    default: () => [],
  },
  untouched_sla_leads: {
    type: Array,
    default: () => [],
  },
  telecaller_metrics: {
    type: Object,
    default: () => ({ overdue_followups: 0, due_today_followups: 0, untouched_count: 0 }),
  },
  opsSnapshot: {
    type: Object,
    default: () => ({ orders_confirmed: 0, production_pending: 0, dispatch_pending: 0 }),
  },
  targetProgress: {
    type: Object,
    default: () => ({
      daily_calls_done: 0,
      daily_calls_target: 20,
      monthly_quotes_done: 0,
      monthly_quotes_target: 25,
      monthly_revenue_done: 0,
      monthly_revenue_target: 500000,
    }),
  },
  leaderboard: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();

const userName = computed(() => page.props.auth?.user?.name || 'System User');
const companyName = computed(() => page.props.auth?.user?.company?.name || 'Unique Mart');
const recentLeads = computed(() => props.recent_leads || []);
const urgentFollowups = computed(() => props.urgent_followups || []);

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
</script>
