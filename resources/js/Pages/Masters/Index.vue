<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Master Data Configurator</h1>
          <p class="text-sm text-slate-500 mt-1">Configure Lead Sources, Lead Stages, Lost Reasons, Payment Modes, Dispatch Courier Methods, and Document Types.</p>
        </div>

        <button @click="showModal = true" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
          <span>+</span>
          <span>Add Lead Source</span>
        </button>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Lead Sources -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">🎯 Lead Sources</h3>
          <div class="space-y-2">
            <div v-for="item in leadSources" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs">
              <span class="font-semibold text-slate-800">{{ item.name }}</span>
              <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-full">Active</span>
            </div>
          </div>
        </div>

        <!-- Lead Statuses -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">📊 Pipeline Status Stages</h3>
          <div class="space-y-2">
            <div v-for="item in leadStatuses" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs">
              <span class="font-semibold text-slate-800">{{ item.name }}</span>
              <span :class="['px-2 py-0.5 text-[10px] font-bold rounded-full', item.is_won ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800']">
                {{ item.is_won ? 'Won Stage' : 'In Pipeline' }}
              </span>
            </div>
          </div>
        </div>

        <!-- Lost Reasons -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">❌ Lost Reasons</h3>
          <div class="space-y-2">
            <div v-for="item in lostReasons" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs">
              <span class="font-semibold text-slate-800">{{ item.reason }}</span>
              <span class="px-2 py-0.5 bg-rose-50 text-rose-700 text-[10px] font-bold rounded-full">Reason</span>
            </div>
          </div>
        </div>

        <!-- Payment Modes -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">💳 Payment Modes</h3>
          <div class="space-y-2">
            <div v-for="item in paymentModes" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs">
              <span class="font-semibold text-slate-800">{{ item.name }}</span>
              <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-full">Active</span>
            </div>
          </div>
        </div>

        <!-- Dispatch Courier Methods -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">🚚 Dispatch Courier Methods</h3>
          <div class="space-y-2">
            <div v-for="item in dispatchMethods" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs">
              <span class="font-semibold text-slate-800">{{ item.name }}</span>
              <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-full">Courier</span>
            </div>
            <div v-if="!dispatchMethods?.length" class="text-xs text-slate-400 italic">No dispatch methods configured.</div>
          </div>
        </div>

        <!-- Document Types -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2">📄 Document Types</h3>
          <div class="space-y-2">
            <div v-for="item in documentTypes" :key="item.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200/80 rounded-xl text-xs">
              <span class="font-semibold text-slate-800">{{ item.name }}</span>
              <span class="px-2 py-0.5 bg-slate-200 text-slate-700 text-[10px] font-bold rounded-full">Document</span>
            </div>
            <div v-if="!documentTypes?.length" class="text-xs text-slate-400 italic">No document types configured.</div>
          </div>
        </div>
      </div>

      <!-- Add Lead Source Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">Add Lead Source</h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
          </div>

          <form @submit.prevent="submitSource" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Source Name *</label>
              <input v-model="form.name" type="text" required placeholder="e.g. LinkedIn Ads" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : 'Add Source' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

defineProps({
  leadSources: { type: Array, default: () => [] },
  leadStatuses: { type: Array, default: () => [] },
  lostReasons: { type: Array, default: () => [] },
  paymentModes: { type: Array, default: () => [] },
  dispatchMethods: { type: Array, default: () => [] },
  documentTypes: { type: Array, default: () => [] },
});

const showModal = ref(false);

const form = useForm({
  name: '',
});

const submitSource = () => {
  form.post('/masters/sources', {
    onSuccess: () => {
      showModal.value = false;
      form.reset();
    },
  });
};
</script>
