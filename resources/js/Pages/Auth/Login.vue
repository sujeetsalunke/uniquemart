<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-hidden font-sans">
    <!-- Subtle Emerald Background Glows (Light Theme) -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-emerald-100/70 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-teal-100/60 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10">
      <!-- Brand Logo Header -->
      <div class="text-center mb-8">
        <div class="inline-block bg-white p-3.5 rounded-2xl shadow-sm border border-slate-200/80 mb-3">
          <img src="/images/unique-world-logo.jpg" alt="Unique World Logo" class="h-16 w-auto mx-auto object-contain" />
        </div>
        <UniqueStripe size="sm" :rounded="true" class="max-w-[220px] mx-auto mb-3" />
        <h1 class="text-xl font-black text-slate-900 tracking-tight font-heading">Unique World CRM</h1>
        <p class="text-xs text-slate-500 mt-1">B2B Corporate Gifting, Customized Uniforms & Merchandise</p>
      </div>

      <!-- Clean White Card -->
      <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60">
        <!-- Error Alert -->
        <div v-if="form.errors.email || form.errors.password" class="mb-6 p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs font-medium">
          <p v-if="form.errors.email">{{ form.errors.email }}</p>
          <p v-if="form.errors.password">{{ form.errors.password }}</p>
        </div>

        <form @submit.prevent="submit" class="space-y-5">
          <!-- Email Input -->
          <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Corporate Email</label>
            <input 
              v-model="form.email" 
              type="email" 
              required 
              placeholder="admin@uniqueworld.com" 
              class="w-full px-4 py-3 bg-slate-50/70 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all"
            />
          </div>

          <!-- Password Input -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Password</label>
              <Link href="/forgot-password" class="text-xs text-emerald-600 hover:text-emerald-700 font-semibold">Forgot Password?</Link>
            </div>
            <div class="relative">
              <input 
                v-model="form.password" 
                :type="showPassword ? 'text' : 'password'" 
                required 
                placeholder="••••••••" 
                class="w-full px-4 py-3 bg-slate-50/70 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all pr-10"
              />
              <button 
                type="button" 
                @click="showPassword = !showPassword" 
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 text-xs font-medium"
              >
                {{ showPassword ? 'Hide' : 'Show' }}
              </button>
            </div>
          </div>

          <!-- Remember Me -->
          <div class="flex items-center">
            <input 
              v-model="form.remember" 
              id="remember" 
              type="checkbox" 
              class="w-4 h-4 text-emerald-600 bg-white border-slate-300 rounded focus:ring-emerald-500"
            />
            <label for="remember" class="ml-2.5 block text-xs font-medium text-slate-600">Remember me on this device</label>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit" 
            :disabled="form.processing"
            class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-sm transition-all shadow-md shadow-emerald-600/25 flex items-center justify-center gap-2 disabled:opacity-50 font-heading"
          >
            <span v-if="form.processing">Signing in...</span>
            <span v-else>Sign In to Workspace ➔</span>
          </button>
        </form>

        <!-- Security Footer Badge -->
        <div class="mt-6 pt-6 border-t border-slate-100 flex items-center justify-center gap-2 text-slate-400 text-xs">
          <span>🔒</span>
          <span>Protected by 256-Bit SSL & Rate Limit Guards</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import UniqueStripe from '@/Components/UniqueStripe.vue';

const showPassword = ref(false);

const form = useForm({
  email: '',
  password: '',
  remember: false,
});

const submit = () => {
  form.post('/login', {
    onFinish: () => form.reset('password'),
  });
};
</script>
