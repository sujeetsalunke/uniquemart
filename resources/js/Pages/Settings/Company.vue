<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-4xl mx-auto">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">System & Company Settings</h1>
        <p class="text-sm text-slate-500 mt-1">Configure company details, financial year prefix, GST defaults, and Telecaller Shared Workspace controls.</p>
      </div>

      <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm space-y-6">
        <form @submit.prevent="submitSettings" class="space-y-6 text-xs">
          <!-- Section 1: Company Profile -->
          <div>
            <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-2 mb-4">🏢 Company Profile & Tax Info</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Company Trade Name</label>
                <input v-model="form.company_name" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Company GSTIN Number</label>
                <input v-model="form.gstin" type="text" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
            </div>
          </div>

          <!-- Section 2: Telecaller Shared Leads Toggle -->
          <div class="pt-4 border-t border-slate-100">
            <h3 class="font-bold text-slate-900 text-sm mb-2">📞 Shared Telecaller Workspace</h3>
            <p class="text-slate-500 mb-3">When enabled, telecallers can view and log follow-ups for team members during leave coverage, with full name-tagged audit attribution.</p>
            <div class="flex items-center gap-3">
              <input v-model="form.telecaller_shared_leads_visibility" type="checkbox" id="shared_toggle" class="w-4 h-4 text-emerald-600 rounded" />
              <label for="shared_toggle" class="font-bold text-slate-800">Enable Telecaller Shared Leads Visibility Mode</label>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="pt-4 border-t border-slate-100 flex items-center justify-end">
            <button type="submit" :disabled="form.processing" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-md transition-all">
              {{ form.processing ? 'Saving Settings...' : 'Save System Settings ➔' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  company: { type: Object, default: () => ({}) },
  settings: { type: Object, default: () => ({}) },
});

const form = useForm({
  company_name: props.company?.name || 'Unique Mart & Merchandise',
  gstin: props.company?.gstin || '27AAACR1234F1Z5',
  telecaller_shared_leads_visibility: props.settings?.telecaller_shared_leads_visibility === '1',
});

const submitSettings = () => {
  form.post('/settings/company');
};
</script>
