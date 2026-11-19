<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-6 font-sans">
    <div class="max-w-md w-full text-center bg-white border border-slate-200/90 rounded-3xl p-8 shadow-xl shadow-slate-200/60">
      <div class="w-16 h-16 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-rose-200/80">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-slate-900 mb-2 font-heading">500 - Server Error</h1>
      <p class="text-slate-500 mb-6 text-xs leading-relaxed">An internal server error occurred while processing your request. Our engineering team has been notified.</p>
      <a href="/dashboard" class="inline-flex items-center justify-center px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 font-heading">
        Return to Dashboard ➔
      </a>
    </div>
  </div>
</template>
