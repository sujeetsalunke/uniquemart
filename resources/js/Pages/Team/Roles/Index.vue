<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Role & Permission Matrix</h1>
          <p class="text-sm text-slate-500 mt-1">
            Multi-Tenant RBAC: Configure module-level actions and data visibility scopes across all 12 system roles.
          </p>
        </div>

        <div class="flex items-center gap-3">
          <input
            v-model="roleSearch"
            type="text"
            placeholder="Filter roles..."
            class="px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 w-48"
          />
          <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 text-emerald-800 text-xs font-semibold rounded-full border border-emerald-200">
            <span>RBAC Matrix</span>
          </span>
        </div>
      </div>

      <!-- Flash Messages -->
      <div
        v-if="flashSuccess"
        class="px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between"
      >
        <span>{{ flashSuccess }}</span>
      </div>
      <div
        v-if="errorMessage"
        class="px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between"
      >
        <span>{{ errorMessage }}</span>
      </div>

      <!-- Roles Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div
          v-for="role in filteredRoles"
          :key="role.id"
          @click="selectRole(role)"
          :class="[
            'border rounded-2xl p-4 shadow-sm space-y-2.5 cursor-pointer transition-all',
            selectedRoleId === role.id
              ? 'bg-emerald-50/50 border-emerald-500 ring-2 ring-emerald-500/20'
              : 'bg-white border-slate-200 hover:border-slate-300'
          ]"
        >
          <div class="flex items-center justify-between gap-2">
            <h3 class="font-bold text-sm text-slate-900 truncate">
              {{ role.display_name || role.name }}
            </h3>
            <span
              :class="[
                'px-2 py-0.5 text-[10px] font-bold rounded-full border shrink-0',
                ['super_admin', 'admin'].includes(role.name)
                  ? 'bg-amber-50 text-amber-800 border-amber-200'
                  : 'bg-emerald-50 text-emerald-700 border-emerald-200'
              ]"
            >
              {{ ['super_admin', 'admin'].includes(role.name) ? 'Admin' : 'Standard' }}
            </span>
          </div>

          <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="font-mono text-slate-600 font-semibold text-[11px]">{{ role.name }}</span>
            <span class="text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100">
              {{ countEnabledRules(role) }} / {{ totalPossibleRules }} Active
            </span>
          </div>
        </div>
      </div>

      <!-- Interactive Granular Permission Matrix -->
      <div v-if="selectedRole" class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-7 shadow-sm space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
          <div>
            <div class="flex items-center gap-2.5 flex-wrap">
              <h3 class="text-base font-bold text-slate-900">
                Permission Matrix:
                <span class="text-emerald-700">{{ selectedRole.display_name || selectedRole.name }}</span>
              </h3>
              <span class="font-mono text-[11px] px-2.5 py-0.5 bg-slate-100 rounded-lg font-bold text-slate-700">
                {{ selectedRole.name }}
              </span>
              <span
                v-if="isDirty && !isLockedRole"
                class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200"
              >
                Unsaved Changes
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
              Set visibility scope per module action: <span class="font-semibold">None</span> (blocked),
              <span class="font-semibold">Own</span> (creator/owner only),
              <span class="font-semibold">Team</span> (direct reports), or
              <span class="font-semibold">Company</span> (all tenant records).
            </p>
          </div>

          <div v-if="!isLockedRole" class="flex items-center gap-2.5 shrink-0">
            <button
              type="button"
              :disabled="saving"
              @click="resetToDefaults"
              class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 disabled:opacity-50 transition-all"
            >
              Reset to Defaults
            </button>
            <button
              type="button"
              :disabled="saving || !isDirty"
              @click="saveMatrix"
              class="px-4 py-2 text-xs font-bold text-white bg-emerald-600 rounded-xl hover:bg-emerald-700 disabled:opacity-50 shadow-sm transition-all"
            >
              {{ saving ? 'Saving...' : 'Save Changes' }}
            </button>
          </div>
        </div>

        <!-- Locked Notice for Super Admin -->
        <div
          v-if="isLockedRole"
          class="px-4 py-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-semibold"
        >
          System Owner (super_admin) permissions are permanently locked to full Company scope across all modules to prevent account lockout.
        </div>

        <!-- Matrix Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 text-slate-600 font-semibold border-y border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-4 py-3 min-w-[200px]">Module</th>
                <th v-for="act in actions" :key="act" class="px-3 py-3 text-center min-w-[115px]">
                  {{ act }}
                </th>
                <th v-if="!isLockedRole" class="px-4 py-3 text-right min-w-[150px]">Quick Row</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <template v-for="group in moduleGroups" :key="group.key">
                <tr class="bg-slate-50/70">
                  <td :colspan="actions.length + (isLockedRole ? 1 : 2)" class="px-4 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    {{ group.label }}
                  </td>
                </tr>
                <tr
                  v-for="(moduleLabel, moduleKey) in group.modules"
                  :key="moduleKey"
                  class="hover:bg-slate-50/60 transition-colors"
                >
                  <td class="px-4 py-2.5">
                    <div class="font-semibold text-slate-900">{{ moduleLabel }}</div>
                    <div class="font-mono text-[10px] text-slate-400">{{ moduleKey }}</div>
                  </td>

                  <td v-for="act in actions" :key="act" class="px-2 py-2 text-center">
                    <select
                      :value="getCellScope(moduleKey, act)"
                      :disabled="isLockedRole || saving"
                      @change="setCellScope(moduleKey, act, $event.target.value)"
                      :class="[
                        'px-2.5 py-1.5 rounded-lg text-[11px] font-bold border uppercase font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500/30 disabled:opacity-75 cursor-pointer',
                        scopeBadgeClass(getCellScope(moduleKey, act))
                      ]"
                    >
                      <option v-for="sc in scopes" :key="sc" :value="sc">
                        {{ sc }}
                      </option>
                    </select>
                  </td>

                  <td v-if="!isLockedRole" class="px-4 py-2 text-right whitespace-nowrap space-x-1">
                    <button
                      type="button"
                      @click="setRowScope(moduleKey, 'company')"
                      class="px-2 py-1 text-[10px] font-semibold rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100"
                    >
                      All
                    </button>
                    <button
                      type="button"
                      @click="setRowScope(moduleKey, 'own')"
                      class="px-2 py-1 text-[10px] font-semibold rounded-md bg-amber-50 text-amber-700 hover:bg-amber-100"
                    >
                      Own
                    </button>
                    <button
                      type="button"
                      @click="setRowScope(moduleKey, 'none')"
                      class="px-2 py-1 text-[10px] font-semibold rounded-md bg-slate-100 text-slate-600 hover:bg-slate-200"
                    >
                      Clear
                    </button>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  roles: { type: Array, default: () => [] },
  moduleGroups: { type: Array, default: () => [] },
  actions: { type: Array, default: () => ['view', 'create', 'update', 'delete', 'export'] },
  scopes: { type: Array, default: () => ['none', 'own', 'team', 'company'] },
});

const page = usePage();
const roleSearch = ref('');
const selectedRoleId = ref(props.roles[0]?.id || null);
const saving = ref(false);
const isDirty = ref(false);
const draftMatrix = reactive({});

const flashSuccess = computed(() => page.props.flash?.success || '');
const errorMessage = computed(() => {
  if (page.props.flash?.error) return page.props.flash.error;
  const errs = page.props.errors || {};
  return errs.permissions || Object.values(errs)[0] || '';
});

const allModuleKeys = computed(() => {
  const keys = [];
  for (const group of props.moduleGroups) {
    for (const modKey of Object.keys(group.modules || {})) {
      keys.push(modKey);
    }
  }
  return keys;
});

const totalPossibleRules = computed(() => allModuleKeys.value.length * props.actions.length);

const filteredRoles = computed(() => {
  const q = roleSearch.value.trim().toLowerCase();
  if (!q) return props.roles;
  return props.roles.filter((r) =>
    (r.display_name || '').toLowerCase().includes(q) || (r.name || '').toLowerCase().includes(q)
  );
});

const selectedRole = computed(() => props.roles.find((r) => r.id === selectedRoleId.value) || props.roles[0] || null);
const isLockedRole = computed(() => selectedRole.value?.name === 'super_admin');

function hydrateDraft(role) {
  for (const k of Object.keys(draftMatrix)) {
    delete draftMatrix[k];
  }
  const existing = {};
  for (const perm of role?.permissions || []) {
    existing[`${perm.module}:${perm.action}`] = perm.scope;
  }
  for (const modKey of allModuleKeys.value) {
    for (const act of props.actions) {
      const cellKey = `${modKey}:${act}`;
      draftMatrix[cellKey] = role?.name === 'super_admin' ? 'company' : (existing[cellKey] || 'none');
    }
  }
  isDirty.value = false;
}

watch(selectedRole, (role) => {
  if (role) hydrateDraft(role);
}, { immediate: true, deep: true });

function selectRole(role) {
  selectedRoleId.value = role.id;
}

function getCellScope(moduleKey, action) {
  return draftMatrix[`${moduleKey}:${action}`] || 'none';
}

function setCellScope(moduleKey, action, scope) {
  draftMatrix[`${moduleKey}:${action}`] = scope;
  isDirty.value = true;
}

function setRowScope(moduleKey, scope) {
  for (const act of props.actions) {
    draftMatrix[`${moduleKey}:${act}`] = scope;
  }
  isDirty.value = true;
}

function countEnabledRules(role) {
  if (role.name === 'super_admin') return totalPossibleRules.value;
  return (role.permissions || []).filter((p) => p.scope !== 'none').length;
}

function scopeBadgeClass(scope) {
  switch (scope) {
    case 'company':
      return 'bg-indigo-50 text-indigo-700 border-indigo-200';
    case 'team':
      return 'bg-blue-50 text-blue-700 border-blue-200';
    case 'own':
      return 'bg-amber-50 text-amber-700 border-amber-200';
    default:
      return 'bg-slate-100 text-slate-600 border-slate-200';
  }
}

function saveMatrix() {
  if (!selectedRole.value || isLockedRole.value) return;
  const payload = [];
  for (const modKey of allModuleKeys.value) {
    for (const act of props.actions) {
      payload.push({
        module: modKey,
        action: act,
        scope: getCellScope(modKey, act),
      });
    }
  }

  saving.value = true;
  router.put(
    `/team/roles/${selectedRole.value.id}/permissions`,
    { permissions: payload },
    {
      preserveScroll: true,
      onSuccess: () => {
        isDirty.value = false;
      },
      onFinish: () => {
        saving.value = false;
      },
    }
  );
}

function resetToDefaults() {
  if (!selectedRole.value || isLockedRole.value) return;
  saving.value = true;
  router.post(
    `/team/roles/${selectedRole.value.id}/reset-defaults`,
    {},
    {
      preserveScroll: true,
      onSuccess: () => {
        isDirty.value = false;
      },
      onFinish: () => {
        saving.value = false;
      },
    }
  );
}
</script>
