<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Customization & Branding Options Master</h1>
          <p class="text-sm text-slate-500 mt-1">Configure screen printing, embroidery, laser engraving, UV printing, and embossing commercial rate cards.</p>
        </div>

        <button
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20"
        >
          <span>+</span>
          <span>Add Branding Technique</span>
        </button>
      </div>

      <!-- Quick Metrics Summary -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Branding Techniques</div>
            <div class="text-xl font-bold text-slate-900 mt-0.5">{{ options.length }} Methods</div>
          </div>
          <span class="text-2xl">🎨</span>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active Rate Cards</div>
            <div class="text-xl font-bold text-emerald-600 mt-0.5">
              {{ options.filter(o => o.is_active).length }} Active
            </div>
          </div>
          <span class="text-2xl">🟢</span>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex items-center justify-between">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Average Unit Cost</div>
            <div class="text-xl font-bold text-slate-800 mt-0.5">
              ₹{{ options.length ? Math.round(options.reduce((acc, curr) => acc + Number(curr.unit_cost), 0) / options.length) : 0 }}/pc
            </div>
          </div>
          <span class="text-2xl">🏷️</span>
        </div>
      </div>

      <!-- Options Grid -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div
          v-for="item in options"
          :key="item.id"
          class="bg-white border border-slate-200 rounded-3xl p-5 shadow-sm space-y-4 hover:border-slate-300 transition-all"
        >
          <div class="flex items-start justify-between border-b border-slate-100 pb-3">
            <div>
              <span class="font-bold text-slate-900 text-sm block">{{ item.name }}</span>
              <span
                :class="[
                  'inline-block mt-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full uppercase border',
                  item.type === 'embroidery'
                    ? 'bg-purple-50 text-purple-700 border-purple-200'
                    : item.type === 'laser_engraving'
                    ? 'bg-amber-50 text-amber-700 border-amber-200'
                    : item.type === 'uv_printing'
                    ? 'bg-blue-50 text-blue-700 border-blue-200'
                    : 'bg-emerald-50 text-emerald-700 border-emerald-200'
                ]"
              >
                {{ item.type.replace('_', ' ') }}
              </span>
            </div>

            <span
              :class="[
                'px-2 py-0.5 text-[10px] font-bold rounded-full border',
                item.is_active
                  ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                  : 'bg-slate-100 text-slate-600 border-slate-200'
              ]"
            >
              {{ item.is_active ? 'Active' : 'Disabled' }}
            </span>
          </div>

          <!-- Pricing Grid -->
          <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl">
              <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Setup Fixed Fee</div>
              <div class="font-bold text-slate-900 mt-1 text-sm">₹{{ Number(item.setup_cost).toLocaleString() }}</div>
              <div class="text-[10px] text-slate-400 mt-0.5">Screen / Die Making</div>
            </div>

            <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl">
              <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Unit Print Cost</div>
              <div class="font-bold text-emerald-700 mt-1 text-sm">₹{{ Number(item.unit_cost).toLocaleString() }}</div>
              <div class="text-[10px] text-slate-400 mt-0.5">Per Merchandise Piece</div>
            </div>
          </div>

          <!-- Card Action Buttons -->
          <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
            <button
              type="button"
              @click="openEditModal(item)"
              class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition-all"
            >
              ✏️ Edit
            </button>
            <button
              type="button"
              @click="deleteOption(item)"
              class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold transition-all"
            >
              🗑️ Delete
            </button>
          </div>
        </div>

        <div v-if="!options.length" class="col-span-full bg-white border border-slate-200 rounded-3xl p-12 text-center text-slate-400 text-xs italic">
          No branding customization options configured yet. Click "Add Branding Technique" to configure setup and print fees.
        </div>
      </div>

      <!-- Add / Edit Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">
              {{ isEditing ? 'Edit Branding Option' : 'Add Branding Option' }}
            </h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitOption" class="space-y-4 text-xs">
            <div v-if="Object.keys(form.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
              <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
            </div>
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Technique Name *</label>
              <input
                v-model="form.name"
                type="text"
                required
                placeholder="e.g. Left Chest Multi-Color Embroidery"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Branding Technique Type *</label>
              <select
                v-model="form.type"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              >
                <option value="screen_printing">Screen Printing (Silkscreen)</option>
                <option value="embroidery">Computerized Embroidery</option>
                <option value="laser_engraving">Laser Engraving / Etching</option>
                <option value="uv_printing">Digital UV Flatbed Printing</option>
                <option value="embossing">Debossing & Foil Stamping</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Setup Fixed Fee (₹) *</label>
                <input
                  v-model.number="form.setup_cost"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
                />
                <span class="text-[10px] text-slate-400 mt-0.5 block">One-time per order.</span>
              </div>
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Unit Print Cost (₹/pc) *</label>
                <input
                  v-model.number="form.unit_cost"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
                />
                <span class="text-[10px] text-slate-400 mt-0.5 block">Per item imprint fee.</span>
              </div>
            </div>

            <div class="flex items-center gap-2 pt-1">
              <input v-model="form.is_active" type="checkbox" id="option_is_active" class="w-4 h-4 text-emerald-600 rounded" />
              <label for="option_is_active" class="font-bold text-slate-800 cursor-pointer">Active and selectable in Quotation Studio</label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : (isEditing ? 'Save Changes' : 'Add Technique') }}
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
import { useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  options: { type: Array, default: () => [] },
});

const showModal = ref(false);
const isEditing = ref(false);
const selectedOption = ref(null);

const form = useForm({
  name: '',
  type: 'screen_printing',
  setup_cost: 0,
  unit_cost: 0,
  is_active: true,
});

const openCreateModal = () => {
  isEditing.value = false;
  selectedOption.value = null;
  form.reset();
  form.type = 'screen_printing';
  form.setup_cost = 500;
  form.unit_cost = 15;
  form.is_active = true;
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;
  selectedOption.value = item;
  form.name = item.name;
  form.type = item.type;
  form.setup_cost = Number(item.setup_cost);
  form.unit_cost = Number(item.unit_cost);
  form.is_active = Boolean(item.is_active);
  showModal.value = true;
};

const submitOption = () => {
  if (isEditing.value && selectedOption.value) {
    form.put(`/customization-options/${selectedOption.value.id}`, {
      onSuccess: () => {
        showModal.value = false;
        selectedOption.value = null;
      },
    });
  } else {
    form.post('/customization-options', {
      onSuccess: () => {
        showModal.value = false;
        form.reset();
      },
    });
  }
};

const deleteOption = (item) => {
  if (confirm(`Are you sure you want to delete '${item.name}'?`)) {
    router.delete(`/customization-options/${item.id}`);
  }
};
</script>
