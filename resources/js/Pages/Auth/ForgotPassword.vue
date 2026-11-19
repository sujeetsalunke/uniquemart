<template>
  <div class="min-h-screen bg-slate-900 flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-slate-800/80 backdrop-blur border border-slate-700/60 rounded-3xl p-8 shadow-2xl text-center">
      <h1 class="text-2xl font-bold text-white mb-2">Password Recovery</h1>
      <p class="text-xs text-slate-400 mb-6">Enter your corporate email to receive a password reset link.</p>
      
      <div class="space-y-4">
        <input type="email" placeholder="admin@uniquemart.com" class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-sm text-white focus:outline-none focus:border-emerald-500" />
        <button class="w-full py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-sm transition-all shadow-lg shadow-emerald-600/30">
          Send Recovery Link
        </button>
      </div>

      <div class="mt-6 pt-4 border-t border-slate-700/50">
        <Link href="/login" class="text-xs text-slate-400 hover:text-white font-medium">← Back to Login</Link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';
</script>
