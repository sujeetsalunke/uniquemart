<template>
  <div class="min-h-screen bg-slate-900 flex items-center justify-center p-6">
    <div class="max-w-md w-full text-center bg-slate-800/80 backdrop-blur border border-slate-700/60 rounded-2xl p-8 shadow-2xl">
      <div class="w-16 h-16 bg-rose-500/10 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-6 border border-rose-500/20">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m0 0v2m0-2h2m-2 0H10m4-6a4 4 0 10-8 0 4 4 0 008 0zM5 11h14a2 2 0 012 2v7a2 2 0 01-2 2H5a2 2 0 01-2-2v-7a2 2 0 012-2z" />
        </svg>
      </div>
      <h1 class="text-3xl font-bold text-white mb-2">403 - Access Forbidden</h1>
      <p class="text-slate-400 mb-6 text-sm">You do not have permission to access this resource or feature. Please contact your system administrator.</p>
      <a href="/dashboard" class="inline-flex items-center justify-center px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-medium rounded-xl text-sm transition-all shadow-lg shadow-indigo-600/30">
        Back to Dashboard
      </a>
    </div>
  </div>
</template>
