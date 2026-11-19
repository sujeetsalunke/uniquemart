<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Merchandise Product Categories</h1>
          <p class="text-sm text-slate-500 mt-1">Organize products into parent-child category hierarchies with SEO slugs and commercial metadata.</p>
        </div>

        <button
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20"
        >
          <span>+</span>
          <span>Add New Category</span>
        </button>
      </div>

      <!-- Categories Tree View Card -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-7 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div>
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
              <span>📁</span> Category Structure & Hierarchy
            </h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Primary parent groups and nested sub-category lines.</p>
          </div>
          <span class="text-xs font-semibold text-slate-500">
            Total Top-Level: <strong class="text-slate-900">{{ categories.length }}</strong>
          </span>
        </div>

        <div class="space-y-4 pt-2">
          <div
            v-for="cat in categories"
            :key="cat.id"
            class="border border-slate-200 rounded-2xl p-5 space-y-3 bg-slate-50/40 hover:bg-slate-50/80 transition-all"
          >
            <!-- Parent Category Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
              <div class="flex items-center gap-3">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-sm font-bold border border-emerald-200">
                  📁
                </span>
                <div>
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-900 text-sm">{{ cat.name }}</span>
                    <span class="font-mono text-[10px] text-slate-400">({{ cat.slug }})</span>
                    <span class="px-2 py-0.5 bg-emerald-50 text-emerald-800 font-bold text-[10px] rounded-full border border-emerald-200">
                      Parent Group
                    </span>
                  </div>
                  <p v-if="cat.description" class="text-xs text-slate-500 mt-0.5">{{ cat.description }}</p>
                </div>
              </div>

              <!-- Actions for Parent Category -->
              <div class="flex items-center gap-1.5 self-end sm:self-center">
                <button
                  type="button"
                  @click="openEditModal(cat)"
                  class="px-2.5 py-1.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition-all"
                >
                  ✏️ Edit
                </button>
                <button
                  type="button"
                  @click="deleteCategory(cat)"
                  class="px-2.5 py-1.5 bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-semibold transition-all"
                >
                  🗑️ Delete
                </button>
              </div>
            </div>

            <!-- Sub-Categories Hierarchy -->
            <div v-if="cat.children && cat.children.length" class="ml-4 sm:ml-8 pl-4 border-l-2 border-emerald-200 space-y-2 pt-2">
              <div
                v-for="child in cat.children"
                :key="child.id"
                class="flex items-center justify-between p-3 bg-white border border-slate-200/80 rounded-xl text-xs hover:border-slate-300 transition-all shadow-xs"
              >
                <div class="flex items-center gap-2">
                  <span class="text-slate-400">└─</span>
                  <span class="font-bold text-slate-800">{{ child.name }}</span>
                  <span class="text-slate-400 font-mono text-[10px]">({{ child.slug }})</span>
                </div>

                <div class="flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="openEditModal(child)"
                    class="px-2 py-1 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[10px] font-semibold transition-all"
                  >
                    ✏️ Edit
                  </button>
                  <button
                    type="button"
                    @click="deleteCategory(child)"
                    class="px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[10px] font-semibold transition-all"
                  >
                    🗑️ Delete
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="ml-4 sm:ml-8 text-[11px] text-slate-400 italic">
              No sub-categories linked to this parent.
            </div>
          </div>

          <div v-if="!categories.length" class="text-center py-12 text-slate-400 text-xs italic">
            No merchandise categories configured yet. Click "Add New Category" to establish your product taxonomy.
          </div>
        </div>
      </div>

      <!-- Add / Edit Category Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">
              {{ isEditing ? 'Edit Category' : 'Add New Category' }}
            </h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitCategory" class="space-y-4 text-xs">
            <div>
              <label class="block font-semibold text-slate-700 mb-1">Category Name *</label>
              <input
                v-model="form.name"
                type="text"
                required
                placeholder="e.g. Corporate Apparel & Uniforms"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              />
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Parent Category (Optional)</label>
              <select
                v-model="form.parent_id"
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              >
                <option :value="null">-- None (Root Parent Level) --</option>
                <option
                  v-for="c in availableParentCategories"
                  :key="c.id"
                  :value="c.id"
                >
                  {{ c.name }}
                </option>
              </select>
              <span class="text-[10px] text-slate-400 mt-1 block">Leave as None if this is a top-level parent category.</span>
            </div>

            <div>
              <label class="block font-semibold text-slate-700 mb-1">Description / Summary</label>
              <textarea
                v-model="form.description"
                rows="2"
                placeholder="Brief category details..."
                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"
              ></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
              <button type="button" @click="showModal = false" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl">Cancel</button>
              <button type="submit" :disabled="form.processing" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-md">
                {{ form.processing ? 'Saving...' : (isEditing ? 'Save Changes' : 'Create Category') }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  allCategories: { type: Array, default: () => [] },
});

const showModal = ref(false);
const isEditing = ref(false);
const selectedCategory = ref(null);

const form = useForm({
  name: '',
  parent_id: null,
  description: '',
});

const availableParentCategories = computed(() => {
  if (!isEditing.value || !selectedCategory.value) {
    return props.allCategories.filter(c => !c.parent_id);
  }
  return props.allCategories.filter(c => !c.parent_id && c.id !== selectedCategory.value.id);
});

const openCreateModal = () => {
  isEditing.value = false;
  selectedCategory.value = null;
  form.reset();
  form.parent_id = null;
  showModal.value = true;
};

const openEditModal = (cat) => {
  isEditing.value = true;
  selectedCategory.value = cat;
  form.name = cat.name;
  form.parent_id = cat.parent_id || null;
  form.description = cat.description || '';
  showModal.value = true;
};

const submitCategory = () => {
  if (isEditing.value && selectedCategory.value) {
    form.put(`/products/categories/${selectedCategory.value.id}`, {
      onSuccess: () => {
        showModal.value = false;
        selectedCategory.value = null;
      },
    });
  } else {
    form.post('/products/categories', {
      onSuccess: () => {
        showModal.value = false;
        form.reset();
      },
    });
  }
};

const deleteCategory = (cat) => {
  if (confirm(`Are you sure you want to delete category '${cat.name}'?`)) {
    router.delete(`/products/categories/${cat.id}`);
  }
};
</script>
