<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Welcome Banner -->
      <div class="p-6 bg-gradient-to-r from-emerald-900 via-teal-950 to-slate-900 rounded-3xl text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10">
          <h1 class="text-2xl font-bold">Welcome back, {{ userName }} 👋</h1>
          <p class="text-emerald-200 text-xs mt-1">Here is what is happening across your corporate gifting pipeline today.</p>
        </div>
      </div>

      <!-- Quick Stats Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-sm">
          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Active Leads</p>
          <p class="text-2xl font-bold text-slate-900 mt-1">0</p>
          <span class="text-[11px] text-emerald-600 font-medium">Ready for Phase 1</span>
        </div>

        <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-sm">
          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pending Quotes</p>
          <p class="text-2xl font-bold text-slate-900 mt-1">0</p>
          <span class="text-[11px] text-emerald-600 font-medium">Ready for Phase 2</span>
        </div>

        <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-sm">
          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Orders in Production</p>
          <p class="text-2xl font-bold text-slate-900 mt-1">0</p>
          <span class="text-[11px] text-amber-600 font-medium">Ready for Phase 3</span>
        </div>

        <div class="p-5 bg-white border border-slate-200 rounded-2xl shadow-sm">
          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">System Status</p>
          <p class="text-2xl font-bold text-slate-900 mt-1">Phase 0 Ready</p>
          <span class="text-[11px] text-emerald-600 font-medium">100% Operational</span>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const page = usePage();
const userName = computed(() => page.props.auth?.user?.name || 'System Owner');
</script>
