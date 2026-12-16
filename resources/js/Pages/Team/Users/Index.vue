<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Team Directory & Accounts</h1>
          <p class="text-sm text-slate-500 mt-1">Manage employee profiles, designations, assigned roles, and organizational reporting hierarchy.</p>
        </div>

        <button
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20"
        >
          <span>+</span>
          <span>Add New Employee</span>
        </button>
      </div>

      <!-- Quick Metrics Summary -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Team Size</div>
            <div class="text-xl font-bold text-slate-900 mt-0.5">{{ users.length }} Members</div>
          </div>
          <span class="text-2xl">👥</span>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active Accounts</div>
            <div class="text-xl font-bold text-emerald-600 mt-0.5">
              {{ users.filter(u => u.status === 'active').length }} Active
            </div>
          </div>
          <span class="text-2xl">🟢</span>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Deactivated / Inactive</div>
            <div class="text-xl font-bold text-slate-500 mt-0.5">
              {{ users.filter(u => u.status !== 'active').length }} Inactive
            </div>
          </div>
          <span class="text-2xl">⏸️</span>
        </div>
      </div>

      <!-- Team Members Table -->
      <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase tracking-wider">
              <tr>
                <th class="px-6 py-3.5">Employee Name & Email</th>
                <th class="px-6 py-3.5">Assigned Role</th>
                <th class="px-6 py-3.5">Department & Title</th>
                <th class="px-6 py-3.5">Reporting Manager</th>
                <th class="px-6 py-3.5">Account Status</th>
                <th class="px-6 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium">
              <tr v-for="user in users" :key="user.id" class="hover:bg-slate-50/80 transition-all">
                <!-- Name & Contact -->
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 font-bold flex items-center justify-center text-xs border border-emerald-200">
                      {{ user.name.charAt(0) }}
                    </div>
                    <div>
                      <p class="font-bold text-slate-900 text-sm">{{ user.name }}</p>
                      <p class="text-slate-500 text-[11px]">{{ user.email }}</p>
                      <p v-if="user.phone" class="text-slate-400 text-[10px]">{{ user.phone }}</p>
                    </div>
                  </div>
                </td>

                <!-- Role Badge -->
                <td class="px-6 py-4">
                  <span class="px-2.5 py-1 bg-emerald-50 text-emerald-800 font-bold text-[10px] rounded-lg border border-emerald-200">
                    {{ user.role?.name || 'Administrator' }}
                  </span>
                </td>

                <!-- Department & Designation -->
                <td class="px-6 py-4">
                  <p class="font-semibold text-slate-800">{{ user.employee?.designation || 'Staff Member' }}</p>
                  <p class="text-slate-400 text-[10px]">{{ user.employee?.department || 'General Operations' }}</p>
                </td>

                <!-- Reporting Manager -->
                <td class="px-6 py-4">
                  <span v-if="user.employee?.reporting_manager" class="text-slate-700 font-medium">
                    {{ user.employee.reporting_manager.name }}
                  </span>
                  <span v-else class="text-slate-400 italic text-[11px]">Direct Report (Top Level)</span>
                </td>

                <!-- Status Badge -->
                <td class="px-6 py-4">
                  <span
                    :class="[
                      'px-2.5 py-1 text-[10px] font-bold rounded-full uppercase border',
                      user.status === 'active'
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-rose-50 text-rose-700 border-rose-200'
                    ]"
                  >
                    ● {{ user.status }}
                  </span>
                </td>

                <!-- Actions Menu -->
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end gap-1.5">
                    <!-- Edit Button -->
                    <button
                      type="button"
                      @click="openEditModal(user)"
                      class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition-all"
                      title="Edit Employee Details"
                    >
                      ✏️ Edit
                    </button>

                    <!-- Toggle Status Button -->
                    <button
                      type="button"
                      @click="toggleUserStatus(user)"
                      :class="[
                        'px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition-all border',
                        user.status === 'active'
                          ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200'
                          : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200'
                      ]"
                      :title="user.status === 'active' ? 'Deactivate Account' : 'Activate Account'"
                    >
                      {{ user.status === 'active' ? '⏸️ Deactivate' : '▶️ Activate' }}
                    </button>

                    <!-- Reset Password Button -->
                    <button
                      type="button"
                      @click="resetUserPassword(user)"
                      class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-[11px] font-medium transition-all"
                      title="Send a password reset link"
                    >
                      ✉️ Reset Link
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add New Employee Modal -->
      <div v-if="showCreateModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">Add New Team Member</h3>
            <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitCreateUser" class="space-y-4 text-xs">
            <div v-if="Object.keys(createForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
              <p v-for="(msg, field) in createForm.errors" :key="field">{{ msg }}</p>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
              <input v-model="createForm.name" type="text" required placeholder="e.g. Priya Sharma" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Corporate Email Address *</label>
              <input v-model="createForm.email" type="email" required placeholder="priya@uniquemart.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Mobile Phone</label>
                <input v-model="createForm.phone" type="text" placeholder="+91 9876543210" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Assign Role *</label>
                <select v-model="createForm.role_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800">
                  <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.display_name || r.name }}</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Department</label>
                <input v-model="createForm.department" type="text" placeholder="Corporate Gifting" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Designation Title</label>
                <input v-model="createForm.designation" type="text" placeholder="Senior Sales Executive" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Reporting Manager (Optional)</label>
              <select v-model="createForm.reporting_manager_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800">
                <option :value="null">-- None (Top Level Direct) --</option>
                <option v-for="m in managers" :key="m.id" :value="m.id">{{ m.name }} ({{ m.email }})</option>
              </select>
            </div>

            <div class="p-3 bg-emerald-50/70 border border-emerald-200 rounded-xl text-[11px] text-emerald-800">
              ℹ️ A time-limited password setup link will be emailed to this member. SMTP must be configured first.
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showCreateModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="createForm.processing" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ createForm.processing ? 'Saving...' : 'Create Employee Account' }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Edit Employee Modal -->
      <div v-if="showEditModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
              <h3 class="font-bold text-slate-900 text-base">Edit Employee Profile</h3>
              <p class="text-[11px] text-slate-400">{{ selectedUser?.email }}</p>
            </div>
            <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitEditUser" class="space-y-4 text-xs">
            <div v-if="Object.keys(editForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
              <p v-for="(msg, field) in editForm.errors" :key="field">{{ msg }}</p>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
              <input v-model="editForm.name" type="text" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Mobile Phone</label>
                <input v-model="editForm.phone" type="text" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Assigned Role *</label>
                <select v-model="editForm.role_id" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800">
                  <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.display_name || r.name }}</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Department</label>
                <input v-model="editForm.department" type="text" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Designation Title</label>
                <input v-model="editForm.designation" type="text" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Reporting Manager</label>
              <select v-model="editForm.reporting_manager_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800">
                <option :value="null">-- None (Top Level Direct) --</option>
                <option v-for="m in managers.filter(x => x.id !== selectedUser?.id)" :key="m.id" :value="m.id">
                  {{ m.name }} ({{ m.email }})
                </option>
              </select>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showEditModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="editForm.processing" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ editForm.processing ? 'Saving Changes...' : 'Update Employee' }}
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
import { useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  users: { type: Array, default: () => [] },
  roles: { type: Array, default: () => [] },
  managers: { type: Array, default: () => [] },
});

const showCreateModal = ref(false);
const showEditModal = ref(false);
const selectedUser = ref(null);

const createForm = useForm({
  name: '',
  email: '',
  phone: '',
  role_id: props.roles[0]?.id || 1,
  department: '',
  designation: '',
  reporting_manager_id: null,
});

const editForm = useForm({
  name: '',
  phone: '',
  role_id: 1,
  department: '',
  designation: '',
  reporting_manager_id: null,
});

const openCreateModal = () => {
  createForm.clearErrors();
  createForm.reset();
  createForm.role_id = props.roles[0]?.id || '';
  showCreateModal.value = true;
};

const openEditModal = (user) => {
  editForm.clearErrors();
  selectedUser.value = user;
  editForm.name = user.name;
  editForm.phone = user.phone || '';
  editForm.role_id = user.role_id;
  editForm.department = user.employee?.department || '';
  editForm.designation = user.employee?.designation || '';
  editForm.reporting_manager_id = user.employee?.reporting_manager_id || null;
  showEditModal.value = true;
};

const submitCreateUser = () => {
  createForm.post('/team/users', {
    onSuccess: () => {
      showCreateModal.value = false;
      createForm.reset();
    },
  });
};

const submitEditUser = () => {
  if (!selectedUser.value) return;
  editForm.put(`/team/users/${selectedUser.value.id}`, {
    onSuccess: () => {
      showEditModal.value = false;
      selectedUser.value = null;
    },
  });
};

const toggleUserStatus = (user) => {
  const actionText = user.status === 'active' ? 'deactivate' : 'activate';
  if (confirm(`Are you sure you want to ${actionText} employee account for ${user.name}?`)) {
    router.post(`/team/users/${user.id}/toggle-status`);
  }
};

const resetUserPassword = (user) => {
  if (confirm(`Send a time-limited password reset link to ${user.email}?`)) {
    router.post(`/team/users/${user.id}/reset-password`);
  }
};
</script>
