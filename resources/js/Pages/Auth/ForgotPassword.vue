<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-hidden font-sans">
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-emerald-100/70 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-teal-100/60 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10">
      <div class="text-center mb-8">
        <div class="inline-block bg-white p-3.5 rounded-2xl shadow-sm border border-slate-200/80 mb-3">
          <img src="/images/unique-world-logo.jpg" alt="Unique World Logo" class="h-16 w-auto mx-auto object-contain" />
        </div>
        <UniqueStripe size="sm" :rounded="true" class="max-w-[220px] mx-auto mb-3" />
        <h1 class="text-xl font-black text-slate-900 tracking-tight font-heading">Password Recovery</h1>
        <p class="text-xs text-slate-500 mt-1">Enter your corporate email to receive a password reset link</p>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60 text-center">
        <div v-if="$page.props.flash?.status" class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold text-left">
          {{ $page.props.flash.status }}
        </div>

        <form @submit.prevent="submit" class="space-y-4 text-left">
          <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Corporate Email</label>
            <input
              v-model="form.email"
              type="email"
              required
              placeholder="admin@uniqueworld.com"
              class="w-full px-4 py-3 bg-slate-50/70 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all"
            />
            <p v-if="form.errors.email" class="text-xs text-rose-600 mt-1 font-medium">{{ form.errors.email }}</p>
          </div>
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-sm transition-all shadow-md shadow-emerald-600/25 flex items-center justify-center gap-2 font-heading disabled:opacity-50"
          >
            {{ form.processing ? 'Sending...' : 'Send Recovery Link ➔' }}
          </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100">
          <Link href="/login" class="text-xs text-slate-500 hover:text-emerald-600 font-semibold transition-colors">
            ← Back to Login
          </Link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import UniqueStripe from '@/Components/UniqueStripe.vue';

const form = useForm({
  email: '',
});

const submit = () => {
  form.post('/forgot-password');
};
</script>
