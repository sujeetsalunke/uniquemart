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
        <div class="bg-white rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 shadow-2xl space-y-4 border border-slate-100">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-slate-900 text-base">
              {{ isEditing ? 'Edit Category' : 'Add New Category' }}
            </h3>
            <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
          </div>

          <form @submit.prevent="submitCategory" class="space-y-4 text-xs">
            <div v-if="Object.keys(form.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
              <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
            </div>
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

            <!-- Dynamic Category Behavior Profile -->
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
              <p class="text-[11px] font-bold text-slate-700 uppercase tracking-wider">Product Form Behavior (Dynamic Template)</p>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">Default UOM</label>
                  <select v-model="form.default_uom" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                    <option value="PCS">PCS (Pieces)</option>
                    <option value="SET">SET (Gift Set / Kit)</option>
                    <option value="BOX">BOX (Box)</option>
                    <option value="PAIR">PAIR (Pair)</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">Variant Option Label</label>
                  <input v-model="form.variant_dimension_label" type="text" placeholder="e.g. Size, Capacity, Model" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">Default HSN Code</label>
                  <input v-model="form.default_hsn_code" type="text" placeholder="e.g. 8507, 9617" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-mono" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">Default GST (%)</label>
                  <input v-model.number="form.default_gst_rate" type="number" step="0.01" min="0" max="28" placeholder="18" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                </div>
              </div>
              <div class="flex flex-wrap gap-4 pt-1">
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                  <input v-model="form.show_fabric_spec" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                  <span>Needs Fabric / Material Spec</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                  <input v-model="form.is_kit" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
                  <span>Combo / Gift Kit</span>
                </label>
              </div>
            </div>

            <!-- Website Storefront & SEO Settings -->
            <div class="p-3.5 bg-sky-50/50 border border-sky-200 rounded-2xl space-y-3">
              <p class="text-[11px] font-bold text-sky-900 uppercase tracking-wider">Website Storefront & SEO</p>
              <div class="flex flex-wrap gap-4">
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                  <input v-model="form.is_customizable" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                  <span>Customizable (Logo / Print)</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                  <input v-model="form.show_print_position" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                  <span>Show Print Position Selector</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-semibold text-slate-700">
                  <input v-model="form.is_featured" type="checkbox" class="rounded border-slate-300 text-sky-600" />
                  <span>Featured on Homepage</span>
                </label>
              </div>

              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">Default Spec Labels (comma-separated)</label>
                <input
                  v-model="specLabelsText"
                  type="text"
                  placeholder="e.g. Material, GSM, Print Area, Packaging"
                  class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">Category Banner Image (JPG/PNG/WebP, max 2MB)</label>
                <input
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  @change="onBannerChange"
                  class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-100 file:text-sky-800 hover:file:bg-sky-200"
                />
                <p v-if="selectedCategory?.banner_path" class="text-[10px] text-slate-500 mt-1">
                  Current banner: <span class="font-mono">{{ selectedCategory.banner_path }}</span>
                </p>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Title</label>
                  <input v-model="form.meta_title" type="text" maxlength="191" placeholder="Custom Corporate Apparel | Unique World" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Keywords</label>
                  <input v-model="form.meta_keywords" type="text" maxlength="255" placeholder="corporate polo, custom tshirts, bulk gifting" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Description</label>
                <textarea v-model="form.meta_description" rows="2" maxlength="500" placeholder="Short search engine summary for this category..." class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs"></textarea>
              </div>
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
const specLabelsText = ref('');

const form = useForm({
  name: '',
  parent_id: null,
  description: '',
  default_uom: 'PCS',
  show_fabric_spec: false,
  variant_dimension_label: 'Size / Spec',
  default_hsn_code: '',
  default_gst_rate: 18,
  is_kit: false,
  is_customizable: true,
  show_print_position: false,
  is_featured: false,
  default_spec_labels_json: [],
  meta_title: '',
  meta_description: '',
  meta_keywords: '',
  banner: null,
});

const onBannerChange = (e) => {
  const file = e.target.files?.[0] || null;
  form.banner = file;
};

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
  form.default_uom = 'PCS';
  form.variant_dimension_label = 'Size / Spec';
  form.default_gst_rate = 18;
  form.is_customizable = true;
  form.show_print_position = false;
  form.is_featured = false;
  form.banner = null;
  specLabelsText.value = '';
  showModal.value = true;
};

const openEditModal = (cat) => {
  isEditing.value = true;
  selectedCategory.value = cat;
  form.name = cat.name;
  form.parent_id = cat.parent_id || null;
  form.description = cat.description || '';
  form.default_uom = cat.default_uom || 'PCS';
  form.show_fabric_spec = Boolean(cat.show_fabric_spec);
  form.variant_dimension_label = cat.variant_dimension_label ?? '';
  form.default_hsn_code = cat.default_hsn_code || '';
  form.default_gst_rate = cat.default_gst_rate ?? 18;
  form.is_kit = Boolean(cat.is_kit);
  form.is_customizable = cat.is_customizable !== undefined ? Boolean(cat.is_customizable) : true;
  form.show_print_position = Boolean(cat.show_print_position);
  form.is_featured = Boolean(cat.is_featured);
  form.default_spec_labels_json = Array.isArray(cat.default_spec_labels_json) ? cat.default_spec_labels_json : [];
  specLabelsText.value = form.default_spec_labels_json.join(', ');
  form.meta_title = cat.meta_title || '';
  form.meta_description = cat.meta_description || '';
  form.meta_keywords = cat.meta_keywords || '';
  form.banner = null;
  showModal.value = true;
};

const submitCategory = () => {
  form.default_spec_labels_json = specLabelsText.value
    .split(',')
    .map(s => s.trim())
    .filter(Boolean);

  if (isEditing.value && selectedCategory.value) {
    form.transform((data) => ({ ...data, _method: 'put' })).post(`/products/categories/${selectedCategory.value.id}`, {
      forceFormData: true,
      onSuccess: () => {
        showModal.value = false;
        selectedCategory.value = null;
      },
    });
  } else {
    form.post('/products/categories', {
      forceFormData: true,
      onSuccess: () => {
        showModal.value = false;
        form.reset();
        specLabelsText.value = '';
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
