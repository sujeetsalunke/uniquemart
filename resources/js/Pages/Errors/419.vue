<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-6 font-sans">
    <div class="max-w-md w-full text-center bg-white border border-slate-200/90 rounded-3xl p-8 shadow-xl shadow-slate-200/60">
      <div class="w-16 h-16 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-blue-200/80">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-slate-900 mb-2 font-heading">419 - Page Expired</h1>
      <p class="text-slate-500 mb-6 text-xs leading-relaxed">Your session security token has expired. Please refresh the page or sign in again.</p>
      <a href="/login" class="inline-flex items-center justify-center px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 font-heading">
        Sign In Again ➔
      </a>
    </div>
  </div>
</template>
