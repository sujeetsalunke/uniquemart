<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Multi-Level Product Categories</h1>
          <p class="text-sm text-slate-500 mt-1">Organize products into parent-child category hierarchies with SEO meta fields.</p>
        </div>

        <button @click="showModal = true" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-medium rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20">
          <span>+</span>
          <span>Add Category</span>
        </button>
      </div>

      <!-- Categories Tree List -->
      <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
        <h3 class="font-bold text-slate-900 text-sm border-b border-slate-100 pb-3">📁 Category Tree Structure</h3>
        
        <div v-for="cat in categories" :key="cat.id" class="border border-slate-200 rounded-xl p-4 space-y-3 bg-slate-50/50">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
              <span class="text-lg">📁</span>
              <span class="font-bold text-slate-900 text-sm">{{ cat.name }}</span>
              <span class="font-mono text-[10px] text-slate-400">({{ cat.slug }})</span>
            </div>
            <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 font-bold text-[10px] rounded-full border border-emerald-200">Parent Category</span>
          </div>

          <!-- Child Sub-Categories -->
          <div v-if="cat.children && cat.children.length" class="ml-6 pl-4 border-l-2 border-slate-200 space-y-2">
            <div v-for="child in cat.children" :key="child.id" class="flex items-center justify-between p-2.5 bg-white border border-slate-200/80 rounded-lg text-xs">
              <span class="font-medium text-slate-800">└─ {{ child.name }}</span>
              <span class="text-slate-400 font-mono text-[10px]">{{ child.slug }}</span>
            </div>
          </div>
        </div>

        <div v-if="!categories.length" class="text-center py-8 text-slate-400 text-xs italic">
          No product categories created yet. Click "Add Category" to create one!
        </div>
      </div>

      <!-- Create Category Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">Add Product Category</h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
          </div>

          <form @submit.prevent="submitCategory" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Category Name *</label>
              <input v-model="form.name" type="text" required placeholder="e.g. Corporate Apparel" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500" />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Parent Category (Optional)</label>
              <select v-model="form.parent_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500">
                <option :value="null">-- None (Root Parent) --</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Description</label>
              <textarea v-model="form.description" rows="2" placeholder="Brief category summary..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : 'Create Category' }}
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
  categories: { type: Array, default: () => [] },
});

const showModal = ref(false);

const form = useForm({
  name: '',
  parent_id: null,
  description: '',
});

const submitCategory = () => {
  form.post('/products/categories', {
    onSuccess: () => {
      showModal.value = false;
      form.reset();
    },
  });
};
</script>
