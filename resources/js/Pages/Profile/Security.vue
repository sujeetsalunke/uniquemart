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
            <p v-if="passwordForm.errors.current_password" class="text-xs text-rose-600 mt-1 font-medium">
              {{ passwordForm.errors.current_password }}
            </p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">New Password</label>
            <input 
              v-model="passwordForm.password" 
              type="password" 
              required 
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
            />
            <p v-if="passwordForm.errors.password" class="text-xs text-rose-600 mt-1 font-medium">
              {{ passwordForm.errors.password }}
            </p>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Confirm New Password</label>
            <input 
              v-model="passwordForm.password_confirmation" 
              type="password" 
              required 
              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:border-indigo-500 focus:outline-none"
            />
            <p v-if="passwordForm.errors.password_confirmation" class="text-xs text-rose-600 mt-1 font-medium">
              {{ passwordForm.errors.password_confirmation }}
            </p>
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
            <h2 class="text-base font-semibold text-slate-800">Current Browser Session</h2>
            <p class="text-xs text-slate-500 mt-0.5">Your account is currently authenticated on this device.</p>
          </div>
          <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 font-semibold text-[10px] rounded-full border border-emerald-200">
            Active Now
          </span>
        </div>

        <div class="divide-y divide-slate-100">
          <div class="py-3 flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-slate-800">{{ $page.props.auth?.user?.name || 'Authenticated User' }}</p>
              <p class="text-[11px] text-slate-400">{{ $page.props.auth?.user?.email }}</p>
            </div>
            <span class="text-xs text-slate-500">Current Session</span>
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
  passwordForm.post('/profile/password', {
    onSuccess: () => passwordForm.reset(),
  });
};
</script>
