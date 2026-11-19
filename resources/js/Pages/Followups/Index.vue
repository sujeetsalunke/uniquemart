<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Telecaller Follow-up Work Desk</h1>
          <p class="text-sm text-slate-500 mt-1">Manage scheduled client calls, log call outcomes, and respond to overdue SLA reminders.</p>
        </div>
        <!-- Overdue SLA Alert Indicator -->
        <div v-if="overdueCount > 0" class="px-4 py-2 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center gap-3 text-xs font-bold shadow-sm">
          <span class="w-2.5 h-2.5 bg-rose-500 rounded-full animate-ping"></span>
          <span>{{ overdueCount }} Overdue SLA Breach (&lt; 2h)</span>
        </div>
      </div>

      <!-- Navigation Tabs -->
      <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
        <button 
          v-for="tab in tabs" 
          :key="tab.id" 
          @click="activeTab = tab.id"
          :class="[
            'px-4 py-2.5 font-medium text-xs rounded-t-xl transition-all border-b-2 whitespace-nowrap flex items-center gap-2',
            activeTab === tab.id ? 'border-emerald-600 text-emerald-600 bg-emerald-50/50 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700 hover:bg-slate-100/50'
          ]"
        >
          <span>{{ tab.name }}</span>
          <span :class="['px-2 py-0.5 text-[10px] font-bold rounded-full', tab.badgeClass]">{{ getTabFollowups(tab.id).length }}</span>
        </button>
      </div>

      <!-- Dynamic Follow-up Items Table -->
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-6 py-3.5">Scheduled Time</th>
                <th class="px-6 py-3.5">Client & Lead Code</th>
                <th class="px-6 py-3.5">Contact Details</th>
                <th class="px-6 py-3.5">Assigned Telecaller</th>
                <th class="px-6 py-3.5">Status / Notes</th>
                <th class="px-6 py-3.5 text-right">Quick Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="item in currentTabFollowups" :key="item.id" class="hover:bg-slate-50 transition-all">
                <td class="px-6 py-4">
                  <p class="font-bold text-slate-900">{{ item.scheduled_at }}</p>
                </td>
                <td class="px-6 py-4">
                  <p class="font-semibold text-slate-900">{{ item.lead?.company_name || item.lead?.contact_name }}</p>
                  <span class="font-mono text-emerald-700 text-[10px] font-bold">{{ item.lead?.lead_code }}</span>
                </td>
                <td class="px-6 py-4">
                  <p class="text-slate-900 font-semibold">{{ item.lead?.contact_name }}</p>
                  <p class="text-slate-400 text-[10px]">{{ item.lead?.phone }}</p>
                </td>
                <td class="px-6 py-4 text-slate-600">{{ item.action_by_name }}</td>
                <td class="px-6 py-4">
                  <p class="text-slate-700 italic">{{ item.notes || 'No call notes' }}</p>
                </td>
                <td class="px-6 py-4 text-right">
                  <Link :href="`/leads/${item.lead_id}`" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-xs shadow-sm transition-all inline-block">
                    Log Outcome ➔
                  </Link>
                </td>
              </tr>

              <tr v-if="currentTabFollowups.length === 0">
                <td colspan="6" class="text-center py-8 text-slate-400 text-xs italic">
                  No scheduled follow-ups in this queue.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  followups: { type: Array, default: () => [] },
});

const activeTab = ref('overdue');

const tabs = [
  { id: 'overdue', name: 'Overdue SLA Reminders', badgeClass: 'bg-rose-100 text-rose-800' },
  { id: 'today', name: 'Due Today', badgeClass: 'bg-amber-100 text-amber-800' },
  { id: 'upcoming', name: 'Upcoming', badgeClass: 'bg-slate-100 text-slate-800' },
  { id: 'completed', name: 'Completed History', badgeClass: 'bg-emerald-100 text-emerald-800' },
];

const overdueCount = computed(() => {
  return props.followups.filter(f => f.outcome === 'pending').length;
});

const getTabFollowups = (tabId) => {
  if (tabId === 'completed') {
    return props.followups.filter(f => f.outcome !== 'pending');
  }
  return props.followups.filter(f => f.outcome === 'pending');
};

const currentTabFollowups = computed(() => getTabFollowups(activeTab.value));
</script>
