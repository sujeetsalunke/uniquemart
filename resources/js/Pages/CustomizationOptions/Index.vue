<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Customization & Branding Options Master</h1>
          <p class="text-sm text-slate-500 mt-1">Configure Screen Printing, Embroidery, Laser Engraving setup costs and unit print charges.</p>
        </div>

        <button @click="showModal = true" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
          <span>+</span>
          <span>Add Branding Option</span>
        </button>
      </div>

      <!-- Options Grid -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div v-for="item in options" :key="item.id" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3">
          <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <span class="font-bold text-slate-900 text-sm">{{ item.name }}</span>
            <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 font-bold text-[10px] rounded-full uppercase">{{ item.type.replace('_', ' ') }}</span>
          </div>

          <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="p-2.5 bg-slate-50 border border-slate-200/80 rounded-xl">
              <div class="text-[10px] text-slate-400 font-semibold uppercase">Setup Fee</div>
              <div class="font-bold text-slate-900 mt-0.5">₹{{ Number(item.setup_cost).toLocaleString() }}</div>
            </div>
            <div class="p-2.5 bg-slate-50 border border-slate-200/80 rounded-xl">
              <div class="text-[10px] text-slate-400 font-semibold uppercase">Unit Print Cost</div>
              <div class="font-bold text-emerald-700 mt-0.5">₹{{ Number(item.unit_cost).toLocaleString() }}/pc</div>
            </div>
          </div>
        </div>

        <div v-if="!options.length" class="col-span-full bg-white border border-slate-200 rounded-2xl p-8 text-center text-slate-400 text-xs italic">
          No branding customization options created yet.
        </div>
      </div>

      <!-- Add Branding Option Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">Add Branding Option</h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
          </div>

          <form @submit.prevent="submitOption" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Option Name *</label>
              <input v-model="form.name" type="text" required placeholder="e.g. Chest Logo Screen Printing" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Branding Technique Type *</label>
              <select v-model="form.type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500">
                <option value="screen_printing">Screen Printing</option>
                <option value="embroidery">Embroidery</option>
                <option value="laser_engraving">Laser Engraving</option>
                <option value="uv_printing">UV Printing</option>
                <option value="embossing">Embossing</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Setup Cost (₹) *</label>
                <input v-model.number="form.setup_cost" type="number" step="0.01" min="0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Unit Cost (₹/pc) *</label>
                <input v-model.number="form.unit_cost" type="number" step="0.01" min="0" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
              </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : 'Add Branding Option' }}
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
  options: { type: Array, default: () => [] },
});

const showModal = ref(false);

const form = useForm({
  name: '',
  type: 'screen_printing',
  setup_cost: 500,
  unit_cost: 25,
});

const submitOption = () => {
  form.post('/customization-options', {
    onSuccess: () => {
      showModal.value = false;
      form.reset({
        name: '',
        type: 'screen_printing',
        setup_cost: 500,
        unit_cost: 25,
      });
    },
  });
};
</script>
