<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-6 font-sans">
    <div class="max-w-md w-full text-center bg-white border border-slate-200/90 rounded-3xl p-8 shadow-xl shadow-slate-200/60">
      <div class="w-16 h-16 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center mx-auto mb-6 border border-rose-200/80">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
        </svg>
      </div>
      <h1 class="text-2xl font-bold text-slate-900 mb-2 font-heading">403 - Access Forbidden</h1>
      <p class="text-slate-500 mb-6 text-xs leading-relaxed">You do not have administrative permission or role scope to view this resource.</p>
      <a href="/dashboard" class="inline-flex items-center justify-center px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 font-heading">
        Return to Dashboard ➔
      </a>
    </div>
  </div>
</template>
