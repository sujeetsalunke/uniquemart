<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Role & Permission Matrix</h1>
        <p class="text-sm text-slate-500 mt-1">12 System Roles & 21 Module Level Granular Permission Matrix with Scope Controls (None, Own, Team, Company).</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div v-for="role in roles" :key="role.id" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-900">{{ role.name }}</h3>
            <span :class="['px-2 py-0.5 text-[10px] font-bold rounded-full', role.is_system ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200']">
              {{ role.is_system ? 'System Role' : 'Custom Role' }}
            </span>
          </div>
          <p class="text-xs text-slate-500">{{ role.description || 'No description provided.' }}</p>
          <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400 font-medium">Assigned Scope</span>
            <span class="font-mono text-emerald-700 font-bold uppercase">{{ role.slug }}</span>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  roles: { type: Array, default: () => [] },
});
</script>
