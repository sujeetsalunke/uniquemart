<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-4 sm:p-6 lg:p-8 font-sans">
    <div class="max-w-md w-full">
      <div class="text-center mb-8">
        <div class="inline-block bg-white p-3.5 rounded-2xl shadow-sm border border-slate-200/80 mb-3">
          <img src="/images/unique-world-logo.jpg" alt="Unique World Logo" class="h-16 w-auto mx-auto object-contain" />
        </div>
        <UniqueStripe size="sm" :rounded="true" class="max-w-[220px] mx-auto mb-3" />
        <h1 class="text-xl font-black text-slate-900 tracking-tight font-heading">Set New Password</h1>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60">
        <form @submit.prevent="submit" class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Email</label>
            <input v-model="form.email" type="email" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm" />
            <p v-if="form.errors.email" class="text-xs text-rose-600 mt-1">{{ form.errors.email }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">New Password</label>
            <input v-model="form.password" type="password" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm" />
            <p v-if="form.errors.password" class="text-xs text-rose-600 mt-1">{{ form.errors.password }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Confirm Password</label>
            <input v-model="form.password_confirmation" type="password" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm" />
          </div>
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-sm transition-all disabled:opacity-50"
          >
            {{ form.processing ? 'Resetting...' : 'Reset Password' }}
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import UniqueStripe from '@/Components/UniqueStripe.vue';

const props = defineProps({
  token: { type: String, required: true },
  email: { type: String, default: '' },
});

const form = useForm({
  token: props.token,
  email: props.email,
  password: '',
  password_confirmation: '',
});

const submit = () => {
  form.post('/reset-password');
};
</script>
