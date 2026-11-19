<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Team Directory & Accounts</h1>
          <p class="text-sm text-slate-500 mt-1">Manage employee accounts, reporting managers, and assigned roles.</p>
        </div>

        <button @click="showCreateModal = true" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
          <span>+</span>
          <span>Add New Employee</span>
        </button>
      </div>

      <!-- Dynamic Users Table -->
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-6 py-3.5">Employee Name & Email</th>
                <th class="px-6 py-3.5">Assigned Role</th>
                <th class="px-6 py-3.5">Phone Number</th>
                <th class="px-6 py-3.5">Account Status</th>
                <th class="px-6 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="user in users" :key="user.id" class="hover:bg-slate-50 transition-all">
                <td class="px-6 py-4">
                  <p class="font-bold text-slate-900">{{ user.name }}</p>
                  <p class="text-slate-400 text-[10px]">{{ user.email }}</p>
                </td>
                <td class="px-6 py-4">
                  <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 font-bold text-[10px] rounded-lg border border-emerald-100">
                    {{ user.role?.name || 'Super Admin' }}
                  </span>
                </td>
                <td class="px-6 py-4 text-slate-600">{{ user.phone || 'N/A' }}</td>
                <td class="px-6 py-4">
                  <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 font-semibold text-[10px] rounded-full border border-emerald-200 uppercase">
                    {{ user.status }}
                  </span>
                </td>
                <td class="px-6 py-4 text-right">
                  <span class="text-slate-400 font-medium">Active Member</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add New Employee Modal -->
      <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">Add New Team Member</h3>
            <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
          </div>

          <form @submit.prevent="submitCreateUser" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
              <input v-model="form.name" type="text" required placeholder="e.g. Priya Sharma" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Corporate Email Address *</label>
              <input v-model="form.email" type="email" required placeholder="priya@uniquemart.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Phone Number</label>
                <input v-model="form.phone" type="text" placeholder="+91 9876543210" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Assign Role *</label>
                <select v-model="form.role_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500">
                  <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                </select>
              </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showCreateModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : 'Create Employee Account' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  users: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
});

const showCreateModal = ref(false);

const form = useForm({
  name: '',
  email: '',
  phone: '',
  role_id: props.roles[0]?.id || 1,
});

const submitCreateUser = () => {
  form.post('/team/users', {
    onSuccess: () => {
      showCreateModal.value = false;
      form.reset();
    },
  });
};
</script>
