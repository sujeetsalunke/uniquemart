<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Role & Permission Matrix</h1>
          <p class="text-sm text-slate-500 mt-1">Multi-Tenant RBAC: Inspect system roles, module-level access rules, and granular scope controls.</p>
        </div>

        <div class="flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-800 text-xs font-semibold rounded-full border border-emerald-200">
            <span>🛡️</span>
            <span>Role-Based Access Control (RBAC)</span>
          </span>
        </div>
      </div>

      <!-- Roles Grid -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div
          v-for="role in roles"
          :key="role.id"
          @click="selectedRole = role"
          :class="[
            'border rounded-2xl p-5 shadow-sm space-y-3 cursor-pointer transition-all',
            selectedRole?.id === role.id
              ? 'bg-emerald-50/40 border-emerald-500 ring-2 ring-emerald-500/20'
              : 'bg-white border-slate-200 hover:border-slate-300'
          ]"
        >
          <div class="flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-1.5">
              <span>{{ role.name }}</span>
            </h3>
            <span
              :class="[
                'px-2 py-0.5 text-[10px] font-bold rounded-full border',
                role.is_system
                  ? 'bg-amber-50 text-amber-800 border-amber-200'
                  : 'bg-emerald-50 text-emerald-700 border-emerald-200'
              ]"
            >
              {{ role.is_system ? 'System Protected' : 'Custom Role' }}
            </span>
          </div>

          <p class="text-xs text-slate-500 leading-relaxed">{{ role.description || 'Enterprise role with customized module authorization rules.' }}</p>

          <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
            <div class="flex items-center gap-1.5 text-slate-400">
              <span>Key:</span>
              <span class="font-mono text-slate-700 font-semibold">{{ role.slug }}</span>
            </div>
            <span class="text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100">
              {{ role.permissions?.length || 0 }} Rules Active
            </span>
          </div>
        </div>
      </div>

      <!-- Granular Permission Matrix Viewer -->
      <div v-if="selectedRole" class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
          <div>
            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
              <span>📋</span> Permission Rules Matrix: <span class="text-emerald-700 font-mono">{{ selectedRole.name }}</span>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">Granular action permissions and multi-tenant data visibility scopes applied to this role.</p>
          </div>

          <span class="font-mono text-xs px-3 py-1 bg-slate-100 rounded-xl font-bold text-slate-700">
            SLUG: {{ selectedRole.slug }}
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-5 py-3">Module Resource</th>
                <th class="px-5 py-3">Permitted Action</th>
                <th class="px-5 py-3">Visibility Scope</th>
                <th class="px-5 py-3 text-right">Access Level</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="perm in selectedRole.permissions" :key="perm.id" class="hover:bg-slate-50/70 transition-all">
                <td class="px-5 py-3 font-bold text-slate-900 capitalize">
                  📦 {{ perm.module }}
                </td>
                <td class="px-5 py-3 font-mono text-slate-700 font-semibold uppercase">
                  {{ perm.action }}
                </td>
                <td class="px-5 py-3">
                  <span
                    :class="[
                      'px-2.5 py-0.5 rounded-full text-[10px] font-bold border uppercase font-mono',
                      perm.scope === 'company'
                        ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                        : perm.scope === 'team'
                        ? 'bg-blue-50 text-blue-700 border-blue-200'
                        : 'bg-slate-100 text-slate-700 border-slate-200'
                    ]"
                  >
                    {{ perm.scope }}
                  </span>
                </td>
                <td class="px-5 py-3 text-right">
                  <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-lg border border-emerald-100">
                    ✓ Authorized
                  </span>
                </td>
              </tr>
              <tr v-if="!selectedRole.permissions?.length">
                <td colspan="4" class="px-5 py-8 text-center text-slate-400 italic">
                  No explicit module permissions assigned to this role yet.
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
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  roles: { type: Array, default: () => [] },
  permissions: { type: Array, default: () => [] },
});

const selectedRole = ref(props.roles[0] || null);
</script>
