<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-4 sm:p-6 lg:p-8 relative overflow-hidden font-sans">
    <!-- Subtle Emerald Background Glows -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-emerald-100/70 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-teal-100/60 rounded-full blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full relative z-10">
      <!-- Brand Logo Header -->
      <div class="text-center mb-8">
        <div class="w-14 h-14 bg-gradient-to-tr from-emerald-600 to-teal-500 text-white rounded-2xl flex items-center justify-center font-black text-2xl mx-auto shadow-lg shadow-emerald-600/25 mb-4 border border-emerald-400/30 font-heading">
          U
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading">Password Recovery</h1>
        <p class="text-xs text-slate-500 mt-1">Enter your corporate email to receive a password reset link</p>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-200/60 text-center">
        <form class="space-y-4 text-left">
          <div>
            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Corporate Email</label>
            <input 
              type="email" 
              placeholder="admin@uniquemart.com" 
              class="w-full px-4 py-3 bg-slate-50/70 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" 
            />
          </div>
          <button 
            type="button"
            class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-sm transition-all shadow-md shadow-emerald-600/25 flex items-center justify-center gap-2 font-heading"
          >
            Send Recovery Link ➔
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
import { Link } from '@inertiajs/vue3';
</script>
