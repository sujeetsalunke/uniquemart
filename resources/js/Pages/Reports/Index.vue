<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header & Search -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
              Reports &amp; Business Intelligence
            </h1>
            <UiBadge variant="brand" size="sm">16 Reports</UiBadge>
          </div>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Choose any report below to view real-time metrics, filter by date or team member, and export to Excel CSV.
          </p>
        </div>

        <div class="w-full sm:w-72">
          <UiInput
            v-model="searchQuery"
            placeholder="Find a report (e.g. GST, Aging, Vendor)..."
            :prefixIcon="Search"
          />
        </div>
      </div>

      <!-- 6 Business Suites with All 16 Report Cards Visible -->
      <div v-for="suite in filteredSuites" :key="suite.id" class="space-y-3">
        <div class="flex items-baseline justify-between border-b border-slate-200 pb-2">
          <div>
            <h2 class="text-base font-extrabold text-slate-900 font-heading">{{ suite.label }}</h2>
            <p class="text-xs text-slate-500">{{ suite.description }}</p>
          </div>
          <span class="text-[11px] font-bold text-slate-400">{{ suite.reports.length }} Reports</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          <div
            v-for="rep in suite.reports"
            :key="rep.slug"
            class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs hover:border-sky-300 hover:shadow-md transition-all flex flex-col justify-between gap-4"
          >
            <div>
              <div class="flex items-start justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-900 font-heading leading-snug">{{ rep.label }}</h3>
                <BarChart3 class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" />
              </div>
              <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">{{ rep.description }}</p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
              <Link
                :href="`/reports/${rep.slug}`"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition-colors"
              >
                <span>Open Report</span>
                <ArrowRight class="w-3.5 h-3.5" />
              </Link>

              <a
                :href="`/reports/export?report=${rep.key}`"
                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 text-slate-600 text-[11px] font-semibold transition-colors"
                title="Download Excel CSV"
              >
                <Download class="w-3.5 h-3.5" />
                <span>CSV</span>
              </a>
            </div>
          </div>
        </div>
      </div>

      <div v-if="!filteredSuites.length" class="bg-white border border-slate-200 rounded-2xl p-12 text-center text-xs text-slate-400 italic">
        No reports match "{{ searchQuery }}". Try clearing the search box.
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Search, BarChart3, ArrowRight, Download } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiInput from '@/Components/Ui/UiInput.vue';

const props = defineProps({
  suites: { type: Array, default: () => [] },
});

const searchQuery = ref('');

const filteredSuites = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return props.suites;

  return props.suites
    .map((suite) => ({
      ...suite,
      reports: suite.reports.filter(
        (r) =>
          r.label.toLowerCase().includes(q) ||
          r.description.toLowerCase().includes(q) ||
          suite.label.toLowerCase().includes(q)
      ),
    }))
    .filter((suite) => suite.reports.length > 0);
});
</script>
