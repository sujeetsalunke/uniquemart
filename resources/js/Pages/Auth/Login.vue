<template>
  <div class="min-h-screen bg-slate-900 flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-hidden">
    <!-- Emerald Background Glows -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-emerald-600/20 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-teal-600/20 rounded-full blur-3xl"></div>

    <div class="max-w-md w-full relative z-10">
      <!-- Brand Logo Header -->
      <div class="text-center mb-8">
        <div class="w-14 h-14 bg-emerald-600 text-white rounded-2xl flex items-center justify-center font-black text-2xl mx-auto shadow-xl shadow-emerald-600/30 mb-4 border border-emerald-400/30">
          U
        </div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Unique Merchandise CRM</h1>
        <p class="text-xs text-slate-400 mt-1">Sign in to access your B2B Workspace</p>
      </div>

      <!-- Glassmorphic Card -->
      <div class="bg-slate-800/80 backdrop-blur-xl border border-slate-700/60 rounded-3xl p-6 sm:p-8 shadow-2xl">
        <!-- Error Alert -->
        <div v-if="form.errors.email || form.errors.password" class="mb-6 p-4 bg-rose-500/10 border border-rose-500/20 rounded-xl text-rose-400 text-xs">
          <p v-if="form.errors.email">{{ form.errors.email }}</p>
          <p v-if="form.errors.password">{{ form.errors.password }}</p>
        </div>

        <form @submit.prevent="submit" class="space-y-5">
          <!-- Email Input -->
          <div>
            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Corporate Email</label>
            <input 
              v-model="form.email" 
              type="email" 
              required 
              placeholder="admin@uniquemart.com" 
              class="w-full px-4 py-3 bg-slate-900/60 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-all"
            />
          </div>

          <!-- Password Input -->
          <div>
            <div class="flex items-center justify-between mb-2">
              <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider">Password</label>
              <Link href="/forgot-password" class="text-xs text-emerald-400 hover:text-emerald-300 font-medium">Forgot Password?</Link>
            </div>
            <div class="relative">
              <input 
                v-model="form.password" 
                :type="showPassword ? 'text' : 'password'" 
                required 
                placeholder="••••••••" 
                class="w-full px-4 py-3 bg-slate-900/60 border border-slate-700 rounded-xl text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-all pr-10"
              />
              <button 
                type="button" 
                @click="showPassword = !showPassword" 
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-200 text-xs"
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
              class="w-4 h-4 text-emerald-600 bg-slate-900 border-slate-700 rounded focus:ring-emerald-500"
            />
            <label for="remember" class="ml-2.5 block text-xs text-slate-300">Remember me on this device</label>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit" 
            :disabled="form.processing"
            class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-sm transition-all shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2 disabled:opacity-50"
          >
            <span v-if="form.processing">Signing in...</span>
            <span v-else>Sign In to Workspace ➔</span>
          </button>
        </form>

        <!-- Security Footer Badge -->
        <div class="mt-6 pt-6 border-t border-slate-700/50 flex items-center justify-center gap-2 text-slate-400 text-xs">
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
