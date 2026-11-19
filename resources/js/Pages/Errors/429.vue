<template>
  <div class="min-h-screen bg-slate-900 flex items-center justify-center p-6">
    <div class="max-w-md w-full text-center bg-slate-800/80 backdrop-blur border border-slate-700/60 rounded-2xl p-8 shadow-2xl">
      <div class="w-16 h-16 bg-orange-500/10 text-orange-500 rounded-full flex items-center justify-center mx-auto mb-6 border border-orange-500/20">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
        </svg>
      </div>
      <h1 class="text-3xl font-bold text-white mb-2">429 - Too Many Requests</h1>
      <p class="text-slate-400 mb-6 text-sm">You have exceeded the rate limit threshold. Please wait a few moments before retrying.</p>
      <button @click="reloadPage" class="inline-flex items-center justify-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-xl text-sm transition-all shadow-lg shadow-indigo-600/30">
        Retry Now
      </button>
    </div>
  </div>
</template>

<script setup>
const reloadPage = () => {
  window.location.reload();
};
</script>
