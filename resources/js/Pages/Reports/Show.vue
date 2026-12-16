<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Breadcrumb & Export -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1">
          <Link
            href="/reports"
            class="inline-flex items-center gap-1.5 text-xs font-bold text-sky-700 hover:underline"
          >
            <ArrowLeft class="w-3.5 h-3.5" />
            <span>Back to All Reports</span>
          </Link>
          <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
            {{ report.title }}
          </h1>
          <p class="text-xs sm:text-sm text-slate-500">{{ report.subtitle }}</p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
          <select
            :value="activeSlug"
            @change="switchReport($event.target.value)"
            class="px-3 py-2 text-xs font-semibold bg-white border border-slate-200 rounded-xl focus:border-sky-500"
            aria-label="Jump to another report"
          >
            <optgroup v-for="suite in suites" :key="suite.id" :label="suite.label">
              <option v-for="rep in suite.reports" :key="rep.slug" :value="rep.slug">
                {{ rep.label }}
              </option>
            </optgroup>
          </select>

          <a
            :href="exportUrl"
            class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 whitespace-nowrap"
          >
            <Download class="w-4 h-4" />
            <span>Export CSV</span>
          </a>
        </div>
      </div>

      <!-- Filter Bar -->
      <UiCard :padding="false">
        <div class="p-4 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
          <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] font-bold text-slate-500 mr-1">Quick Range:</span>
            <button
              v-for="preset in datePresets"
              :key="preset.id"
              type="button"
              @click="applyPreset(preset.id)"
              class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold border border-slate-200 bg-slate-50 hover:bg-sky-50 hover:text-sky-700 hover:border-sky-200 transition-colors"
            >
              {{ preset.label }}
            </button>
          </div>

          <div class="flex flex-wrap items-end gap-3">
            <div>
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From</label>
              <input
                v-model="localFilters.from"
                type="date"
                class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500"
              />
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To</label>
              <input
                v-model="localFilters.to"
                type="date"
                class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500"
              />
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Team Member</label>
              <select
                v-model="localFilters.owner_id"
                class="px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-sky-500"
              >
                <option value="">All Team Members</option>
                <option v-for="o in owners" :key="o.id" :value="o.id">{{ o.name }}</option>
              </select>
            </div>
            <UiButton variant="primary" size="sm" @click="reloadReport()">
              Apply Filters
            </UiButton>
          </div>
        </div>
      </UiCard>

      <!-- KPI Strip -->
      <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div
          v-for="kpi in report.kpis"
          :key="kpi.label"
          class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs"
        >
          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate">{{ kpi.label }}</p>
          <p :class="['text-base sm:text-lg font-extrabold mt-1 truncate', toneClass(kpi.tone)]">
            {{ kpi.value }}
          </p>
        </div>
      </div>

      <!-- Visual Bar Breakdown -->
      <UiCard v-if="report.chart && report.chart.length" title="Visual Breakdown" subtitle="Proportional distribution across key rows">
        <div class="space-y-2.5">
          <div v-for="bar in report.chart" :key="bar.label" class="space-y-1">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-slate-700 truncate max-w-md">{{ bar.label }}</span>
              <span class="font-mono font-bold text-slate-900">{{ bar.display }}</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
              <div
                class="h-full bg-sky-600 rounded-full transition-all duration-300"
                :style="{ width: `${barPercent(bar.value)}%` }"
              ></div>
            </div>
          </div>
        </div>
      </UiCard>

      <!-- Detailed Data Table -->
      <UiCard :padding="false">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider font-heading">
              <tr>
                <th
                  v-for="col in report.columns"
                  :key="col.key"
                  :class="['px-5 py-3.5 whitespace-nowrap', col.align === 'right' ? 'text-right' : 'text-left']"
                >
                  {{ col.label }}
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium text-slate-800">
              <tr v-for="(row, idx) in report.rows" :key="idx" class="hover:bg-slate-50/80 transition-colors">
                <td
                  v-for="col in report.columns"
                  :key="col.key"
                  :class="['px-5 py-3.5', col.align === 'right' ? 'text-right font-mono' : 'text-left']"
                >
                  <Link
                    v-if="col.linkKey && row[col.linkKey]"
                    :href="row[col.linkKey]"
                    class="font-bold text-sky-700 hover:underline font-mono"
                  >
                    {{ formatCell(row[col.key], col) }}
                  </Link>
                  <span v-else>
                    {{ formatCell(row[col.key], col) }}
                  </span>
                </td>
              </tr>

              <tr v-if="!report.rows || report.rows.length === 0">
                <td :colspan="report.columns.length" class="text-center py-12 text-slate-400 text-xs italic">
                  No records match the selected date range and filters.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </UiCard>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { reactive, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Download } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiCard from '@/Components/Ui/UiCard.vue';

const props = defineProps({
  suites: { type: Array, default: () => [] },
  activeSlug: { type: String, required: true },
  activeReportKey: { type: String, required: true },
  report: { type: Object, required: true },
  filters: { type: Object, default: () => ({}) },
  owners: { type: Array, default: () => [] },
});

const localFilters = reactive({
  from: props.filters.from || '',
  to: props.filters.to || '',
  owner_id: props.filters.owner_id || '',
});

const datePresets = [
  { id: 'this_month', label: 'This Month' },
  { id: 'last_30', label: 'Last 30 Days' },
  { id: 'last_90', label: 'Last 90 Days' },
  { id: 'this_fy', label: 'This FY (Apr–Mar)' },
];

const exportUrl = computed(() => {
  const params = new URLSearchParams({
    report: props.activeReportKey,
    from: localFilters.from || '',
    to: localFilters.to || '',
    owner_id: localFilters.owner_id || '',
  });
  return `/reports/export?${params.toString()}`;
});

const maxChartValue = computed(() => {
  if (!props.report.chart?.length) return 1;
  const max = Math.max(...props.report.chart.map((c) => Number(c.value || 0)));
  return max > 0 ? max : 1;
});

const barPercent = (val) => {
  return Math.max(2, Math.round((Number(val || 0) / maxChartValue.value) * 100));
};

const reloadReport = (slug = props.activeSlug) => {
  router.get(`/reports/${slug}`, {
    from: localFilters.from,
    to: localFilters.to,
    owner_id: localFilters.owner_id,
  }, {
    preserveScroll: true,
  });
};

const switchReport = (slug) => {
  reloadReport(slug);
};

const applyPreset = (presetId) => {
  const now = new Date();
  const toStr = now.toISOString().slice(0, 10);
  let fromDate = new Date(now);

  if (presetId === 'this_month') {
    fromDate = new Date(now.getFullYear(), now.getMonth(), 1);
  } else if (presetId === 'last_30') {
    fromDate.setDate(now.getDate() - 30);
  } else if (presetId === 'last_90') {
    fromDate.setDate(now.getDate() - 90);
  } else if (presetId === 'this_fy') {
    const fyYear = now.getMonth() >= 3 ? now.getFullYear() : now.getFullYear() - 1;
    fromDate = new Date(fyYear, 3, 1);
  }

  localFilters.from = fromDate.toISOString().slice(0, 10);
  localFilters.to = toStr;
  reloadReport();
};

const toneClass = (tone) => {
  switch (tone) {
    case 'success': return 'text-emerald-700';
    case 'warning': return 'text-amber-700';
    case 'danger': return 'text-rose-700';
    case 'info': return 'text-sky-700';
    case 'brand': return 'text-indigo-700';
    default: return 'text-slate-900';
  }
};

const formatCell = (val, col) => {
  if (val === null || val === undefined || val === '') return '—';
  if (col.format === 'currency') {
    return `₹${Number(val).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }
  return val;
};
</script>
