<template>
  <AuthenticatedLayout>
    <div class="max-w-4xl mx-auto space-y-8">
      <!-- Header Banner -->
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Security & Active Sessions</h1>
        <p class="text-sm text-slate-500 mt-1">Manage your account password and review logged in devices.</p>
      </div>

      <!-- Password Change Card -->
      <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <h2 class="text-base font-semibold text-slate-800 mb-4">Change Account Password</h2>
        <form @submit.prevent="updatePassword" class="space-y-4 max-w-md">
          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Current Password</label>
            <input 
              v-model="passwordForm.current_password" 
              type="password" 
              required 
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">New Password</label>
            <input 
              v-model="passwordForm.password" 
              type="password" 
              required 
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Confirm New Password</label>
            <input 
              v-model="passwordForm.password_confirmation" 
              type="password" 
              required 
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
            />
          </div>

          <button 
            type="submit" 
            :disabled="passwordForm.processing" 
            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-xl text-xs transition-all shadow-sm disabled:opacity-50"
          >
            Update Password
          </button>
        </form>
      </div>

      <!-- Active Browser Sessions List -->
      <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="text-base font-semibold text-slate-800">Active Browser Sessions</h2>
            <p class="text-xs text-slate-500 mt-0.5">Manage and revoke your active sessions on other browsers and devices.</p>
          </div>
          <button @click="revokeOtherSessions" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 font-medium rounded-xl text-xs transition-all border border-rose-200">
            Revoke Other Sessions
          </button>
        </div>

        <div class="divide-y divide-slate-100">
          <div class="py-3 flex items-center justify-between">
            <div class="flex items-center gap-3">
              <span class="text-2xl">💻</span>
              <div>
                <p class="text-xs font-semibold text-slate-800">Mac OS - Chrome (This Device)</p>
                <p class="text-[10px] text-slate-400">127.0.0.1 • Last Active: Just now</p>
              </div>
            </div>
            <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 font-semibold text-[10px] rounded-full border border-emerald-200">
              Active Now
            </span>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});

const updatePassword = () => {
  passwordForm.put('/profile/password', {
    onSuccess: () => passwordForm.reset(),
  });
};

const revokeOtherSessions = () => {
  if (confirm('Are you sure you want to revoke all other active sessions?')) {
    // Revoke action
  }
};
</script>
