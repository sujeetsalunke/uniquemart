<template>
  <AuthenticatedLayout>
    <div class="max-w-4xl mx-auto space-y-6 font-sans">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider font-heading">
              Catalog Creator
            </span>
            <span class="text-xs text-slate-400">• Works for Any Corporate Gift or Merchandise</span>
          </div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading mt-1">
            Add New Product
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">
            Select a category first — the form automatically adapts its units, specs, and options.
          </p>
        </div>

        <Link
          href="/products"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-xs border border-slate-200 shadow-2xs transition-all font-heading"
        >
          <ArrowLeft class="w-3.5 h-3.5 text-slate-400" />
          <span>Back to Catalog</span>
        </Link>
      </div>

      <!-- Main Form Card -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 sm:p-8 shadow-xs space-y-8">
        <form @submit.prevent="submitProduct" class="space-y-8 text-xs">
          <div v-if="Object.keys(form.errors).length" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p class="font-bold">Please fix the following validation errors:</p>
            <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
          </div>
          <!-- Step 1: What are you adding? -->
          <div class="space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                  1
                </div>
                <h3 class="font-bold text-slate-900 text-sm font-heading">What are you adding?</h3>
              </div>
              <Link href="/products/categories" class="text-[11px] font-semibold text-sky-600 hover:underline">
                + Manage Categories
              </Link>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <!-- Category First -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Category *</label>
                <select
                  v-model="form.category_id"
                  @change="onCategoryChange"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                >
                  <option value="">-- Choose Category --</option>
                  <template v-for="cat in categories" :key="cat.id">
                    <optgroup v-if="cat.children && cat.children.length > 0" :label="cat.name">
                      <option v-for="child in cat.children" :key="child.id" :value="child.id">
                        {{ child.name }}
                      </option>
                    </optgroup>
                    <option v-else :value="cat.id">
                      {{ cat.name }}
                    </option>
                  </template>
                </select>
                <p v-if="form.errors.category_id" class="text-rose-600 text-[11px] mt-1">{{ form.errors.category_id }}</p>
              </div>

              <!-- Brand -->
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Brand (Optional)</label>
                <select
                  v-model="form.brand_id"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                >
                  <option :value="null">-- Unbranded / Generic --</option>
                  <option v-for="b in brands" :key="b.id" :value="b.id">
                    {{ b.name }}
                  </option>
                </select>
                <p v-if="form.errors.brand_id" class="text-rose-600 text-[11px] mt-1">{{ form.errors.brand_id }}</p>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Product Name *</label>
                <input
                  v-model="form.name"
                  type="text"
                  required
                  placeholder="e.g. Insulated Steel Bottle / Cotton Polo / Gift Hamper"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                />
                <p v-if="form.errors.name" class="text-rose-600 text-[11px] mt-1">{{ form.errors.name }}</p>
              </div>

              <!-- SKU with Auto-Generate -->
              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="font-semibold text-slate-700">SKU Code *</label>
                  <button type="button" @click="generateSku" class="text-[11px] font-bold text-sky-600 hover:underline">
                    Auto-Generate SKU
                  </button>
                </div>
                <input
                  v-model="form.sku"
                  type="text"
                  required
                  placeholder="e.g. UW-PRD-001"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-mono"
                />
                <p v-if="form.errors.sku" class="text-rose-600 text-[11px] mt-1">{{ form.errors.sku }}</p>
              </div>

              <!-- Unit of Measure + MOQ -->
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Unit (UOM) *</label>
                  <select
                    v-model="form.uom"
                    class="w-full px-3 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold"
                  >
                    <option v-for="u in uoms" :key="u.id" :value="u.code">
                      {{ u.name }} ({{ u.code }})
                    </option>
                    <option v-if="!uoms.length" value="PCS">Pieces (PCS)</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Min. Order Qty *</label>
                  <input
                    v-model.number="form.moq"
                    type="number"
                    min="1"
                    required
                    class="w-full px-3 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold"
                  />
                </div>
              </div>

              <!-- Dynamic Fabric/Material Spec (Only shown when Category Profile enables it) -->
              <div v-if="activeProfile.show_fabric_spec">
                <label class="block font-semibold text-slate-700 mb-1">Fabric / Material Specification</label>
                <select
                  v-model="form.fabric_id"
                  @change="onFabricSelect"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500"
                >
                  <option :value="null">-- Optional: Select Material / Fabric --</option>
                  <option v-for="fab in fabrics" :key="fab.id" :value="fab.id">
                    {{ fab.name }} ({{ fab.gsm }} • {{ fab.composition }})
                  </option>
                </select>
              </div>

              <!-- Optional Product Photo -->
              <div :class="activeProfile.show_fabric_spec ? '' : 'sm:col-span-2'">
                <label class="block font-semibold text-slate-700 mb-1">Product Photo (Optional)</label>
                <div class="flex items-center gap-3">
                  <input
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp"
                    @change="onPhotoSelect"
                    class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100"
                  />
                  <img v-if="photoPreview" :src="photoPreview" alt="Preview" class="w-11 h-11 rounded-xl object-cover border border-slate-200 shrink-0" />
                </div>
                <div v-if="form.photo" class="mt-2">
                  <label class="block font-semibold text-slate-600 text-[11px] mb-1">Photo Color Tag (Optional)</label>
                  <select
                    v-model="form.photo_color"
                    class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900"
                  >
                    <option :value="null">-- All Colors / Default --</option>
                    <option v-for="c in colors" :key="c.id" :value="c.name">{{ c.name }}</option>
                  </select>
                </div>
                <p v-if="form.errors.photo" class="text-rose-600 text-[11px] mt-1">{{ form.errors.photo }}</p>
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">
                  {{ activeProfile.is_kit ? 'Kit / Hamper Contents & Description (Optional)' : 'Specifications / Description (Optional)' }}
                </label>
                <textarea
                  v-model="form.short_description"
                  rows="2"
                  :placeholder="activeProfile.is_kit ? 'e.g. Includes 1 Metal Pen, 1 A5 Diary, 1 Vacuum Flask in Magnetic Gift Box' : 'Key specifications, material, finish, or packaging details...'"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500"
                ></textarea>
              </div>
            </div>
          </div>

          <!-- Step 2: Price & GST -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
              <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                2
              </div>
              <h3 class="font-bold text-slate-900 text-sm font-heading">Price & GST</h3>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Purchase Cost (₹) *</label>
                <input
                  v-model.number="form.base_cost"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Selling Price (₹) *</label>
                <input
                  v-model.number="form.selling_price"
                  type="number"
                  step="0.01"
                  min="0"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold text-emerald-700"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">HSN Code *</label>
                <input
                  v-model="form.hsn_code"
                  type="text"
                  required
                  placeholder="e.g. 9617"
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-mono"
                />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">GST Rate (%) *</label>
                <input
                  v-model.number="form.gst_rate"
                  type="number"
                  step="0.01"
                  min="0"
                  max="28"
                  required
                  class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-bold"
                />
              </div>

              <div class="col-span-2 sm:col-span-4">
                <label class="block font-semibold text-slate-500 text-[11px] mb-1">Quick Fill from HSN Tax Master (Optional)</label>
                <select
                  v-model="selectedTaxSlabId"
                  @change="onTaxSlabSelect"
                  class="w-full px-3.5 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-700"
                >
                  <option value="">-- Optional: Pick HSN Preset --</option>
                  <option v-for="ts in taxSlabs" :key="ts.id" :value="ts.id">
                    HSN {{ ts.hsn_code }} - {{ ts.description }} ({{ ts.gst_rate }}% GST)
                  </option>
                </select>
              </div>
            </div>

            <div class="p-3 bg-emerald-50/60 border border-emerald-100 rounded-2xl flex items-center justify-between text-xs">
              <span class="text-slate-600">Estimated Gross Profit Margin:</span>
              <span class="font-bold text-emerald-800 font-heading">
                {{ profitMargin.toFixed(1) }}% (₹{{ (Number(form.selling_price || 0) - Number(form.base_cost || 0)).toFixed(2) }} / {{ form.uom || 'PCS' }})
              </span>
            </div>
          </div>

          <!-- Step 3: Optional Variants & Bulk Discounts -->
          <div class="space-y-4 pt-4 border-t border-slate-100">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
              <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs font-heading">
                3
              </div>
              <h3 class="font-bold text-slate-900 text-sm font-heading">Optional Extras (Variants & Bulk Discounts)</h3>
            </div>

            <!-- Toggle 1: Variants -->
            <div class="p-4 bg-slate-50/80 border border-slate-200 rounded-2xl space-y-3">
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                  <input v-model="hasVariants" type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="font-bold text-slate-800 text-xs">
                    Does this product have multiple options (Color / {{ activeProfile.variant_dimension_label || 'Size / Spec' }})?
                  </span>
                </label>

                <button
                  v-if="hasVariants"
                  type="button"
                  @click="addVariantRow"
                  class="inline-flex items-center gap-1 px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-800 font-bold rounded-xl text-xs"
                >
                  <Plus class="w-3.5 h-3.5" />
                  <span>Add Option</span>
                </button>
              </div>

              <datalist id="variant-dimension-suggestions">
                <option v-for="s in sizes" :key="s.id" :value="s.code">{{ s.name }}</option>
              </datalist>

              <div v-if="hasVariants" class="space-y-2.5 pt-2">
                <div
                  v-for="(v, index) in form.variants"
                  :key="index"
                  class="p-3 bg-white border border-slate-200 rounded-xl grid grid-cols-2 sm:grid-cols-5 gap-2.5 items-end"
                >
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Color</label>
                    <select v-if="colors.length > 0" v-model="v.color" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                      <option value="">Any / Standard</option>
                      <option v-for="c in colors" :key="c.id" :value="c.name">{{ c.name }}</option>
                    </select>
                    <input v-else v-model="v.color" type="text" placeholder="e.g. Black" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">{{ activeProfile.variant_dimension_label || 'Size / Capacity' }}</label>
                    <input
                      v-model="v.size"
                      type="text"
                      list="variant-dimension-suggestions"
                      placeholder="Type or select (e.g. XL, 500ML, A5)"
                      class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono"
                    />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Variant SKU</label>
                    <input v-model="v.variant_sku" type="text" placeholder="Auto" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Extra Price (+₹)</label>
                    <input v-model.number="v.price_modifier" type="number" step="0.01" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold" />
                  </div>
                  <div class="flex items-end gap-2">
                    <div class="flex-1">
                      <label class="block font-semibold text-slate-600 text-[11px] mb-1">Stock</label>
                      <input v-model.number="v.stock_quantity" type="number" min="0" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs" />
                    </div>
                    <button type="button" @click="removeVariantRow(index)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg">
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Toggle 2: Bulk Discounts -->
            <div class="p-4 bg-slate-50/80 border border-slate-200 rounded-2xl space-y-3">
              <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                  <input v-model="hasBulkPricing" type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                  <span class="font-bold text-slate-800 text-xs">Add Bulk Quantity Discounts?</span>
                </label>

                <button
                  v-if="hasBulkPricing"
                  type="button"
                  @click="addBulkTierRow"
                  class="inline-flex items-center gap-1 px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-800 font-bold rounded-xl text-xs"
                >
                  <Plus class="w-3.5 h-3.5" />
                  <span>Add Tier</span>
                </button>
              </div>

              <div v-if="hasBulkPricing" class="space-y-2.5 pt-2">
                <div
                  v-for="(bp, index) in form.bulk_pricing"
                  :key="index"
                  class="p-3 bg-white border border-slate-200 rounded-xl grid grid-cols-2 sm:grid-cols-4 gap-3 items-end"
                >
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Min Qty *</label>
                    <input v-model.number="bp.min_qty" type="number" min="1" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Max Qty</label>
                    <input v-model.number="bp.max_qty" type="number" placeholder="Optional" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-600 text-[11px] mb-1">Discount Type</label>
                    <select v-model="bp.discount_type" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs">
                      <option value="percentage">Percentage (%)</option>
                      <option value="flat_price">Flat Price (₹)</option>
                    </select>
                  </div>
                  <div class="flex items-end gap-2">
                    <div class="flex-1">
                      <label class="block font-semibold text-slate-600 text-[11px] mb-1">Value *</label>
                      <input v-model.number="bp.discount_value" type="number" step="0.01" min="0" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-emerald-700" />
                    </div>
                    <button type="button" @click="removeBulkTierRow(index)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg">
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Website Storefront, Technical Specs & SEO -->
          <div class="p-4 sm:p-5 bg-sky-50/40 border border-sky-200/80 rounded-2xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-sky-100 pb-3">
              <div>
                <h3 class="text-xs font-bold text-sky-900 uppercase tracking-wider">Website Storefront, Specifications &amp; SEO</h3>
                <p class="text-[11px] text-slate-500 mt-0.5">Configure occasions, key-value specifications, and search engine metadata for uniqueworldmart.com.</p>
              </div>
              <button
                v-if="activeProfile?.default_spec_labels_json?.length"
                type="button"
                @click="prefillCategorySpecs"
                class="px-3 py-1.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 rounded-xl text-[11px] font-semibold transition-all self-start sm:self-center"
              >
                + Load Category Spec Template
              </button>
            </div>

            <!-- Occasions Checkboxes -->
            <div>
              <label class="block font-semibold text-slate-700 text-xs mb-2">Gifting Occasions</label>
              <div class="flex flex-wrap gap-3">
                <label
                  v-for="occ in occasionOptions"
                  :key="occ"
                  class="inline-flex items-center gap-2 px-3 py-1.5 bg-white border border-slate-200 rounded-xl cursor-pointer text-xs font-medium text-slate-700 hover:border-sky-300"
                >
                  <input type="checkbox" :value="occ" v-model="form.occasions_json" class="rounded border-slate-300 text-sky-600" />
                  <span>{{ occ }}</span>
                </label>
              </div>
            </div>

            <!-- Specs Key-Value Builder -->
            <div class="space-y-2">
              <div class="flex items-center justify-between">
                <label class="block font-semibold text-slate-700 text-xs">Technical Specifications</label>
                <button type="button" @click="addSpecRow" class="inline-flex items-center gap-1 px-2.5 py-1 bg-sky-600 hover:bg-sky-500 text-white rounded-lg text-[11px] font-semibold">
                  <Plus class="w-3.5 h-3.5" /> Add Spec
                </button>
              </div>
              <div v-if="specRows.length" class="space-y-2">
                <div v-for="(row, idx) in specRows" :key="idx" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                  <input v-model="row.key" type="text" placeholder="Label (e.g. Capacity, GSM, Material)" class="sm:col-span-5 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                  <input v-model="row.value" type="text" placeholder="Value (e.g. 500 ml, 220 GSM, Stainless Steel)" class="sm:col-span-6 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                  <button type="button" @click="specRows.splice(idx, 1)" class="sm:col-span-1 p-2 text-rose-500 hover:bg-rose-50 rounded-xl flex items-center justify-center">
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </div>
              <p v-else class="text-[11px] text-slate-400 italic">No custom specifications added yet. Click "Add Spec" to add key-value rows.</p>
            </div>

            <!-- SEO Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-sky-100">
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">Website Price Visibility</label>
                <select v-model="form.show_price" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                  <option :value="null">Inherit Global Website Setting</option>
                  <option :value="true">Always Show Price</option>
                  <option :value="false">Hide Price (Show "Price on Request")</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Title</label>
                <input v-model="form.meta_title" type="text" maxlength="191" placeholder="Custom Printed Corporate Bottle | Unique World" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Keywords</label>
                <input v-model="form.meta_keywords" type="text" maxlength="255" placeholder="corporate bottle, laser engraved flask, bulk gift" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
              </div>
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 text-[11px] mb-1">SEO Meta Description</label>
                <textarea v-model="form.meta_description" rows="2" maxlength="500" placeholder="Short search engine description for this product..." class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs"></textarea>
              </div>
            </div>
          </div>

          <!-- Submit Button -->
          <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <Link href="/products" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition-all">
              Cancel
            </Link>
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-lg shadow-emerald-600/25 transition-all disabled:opacity-50 font-heading"
            >
              {{ form.processing ? 'Saving Product...' : 'Save Product to Catalog' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ArrowLeft, Plus, Trash2 } from 'lucide-vue-next';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  brands: { type: Array, default: () => [] },
  fabrics: { type: Array, default: () => [] },
  sizes: { type: Array, default: () => [] },
  colors: { type: Array, default: () => [] },
  uoms: { type: Array, default: () => [] },
  taxSlabs: { type: Array, default: () => [] },
});

const selectedTaxSlabId = ref('');
const hasVariants = ref(false);
const hasBulkPricing = ref(false);
const photoPreview = ref(null);
const occasionOptions = [
  'Joining Kit',
  'Diwali & Festive',
  'Annual Day',
  'Client Appreciation',
  'Conference & Events',
  'Work From Home',
];
const specRows = ref([]);

const form = useForm({
  name: '',
  sku: '',
  category_id: '',
  brand_id: null,
  hsn_code: '6105',
  gst_rate: 12,
  base_cost: 0,
  selling_price: 0,
  show_price: null,
  moq: 50,
  uom: 'PCS',
  fabric_id: null,
  short_description: '',
  photo: null,
  photo_color: null,
  variants: [],
  bulk_pricing: [],
  specs_json: {},
  occasions_json: [],
  meta_title: '',
  meta_description: '',
  meta_keywords: '',
});

// Resolve Category Behavior Profile (supports subcategory inheriting from parent)
const activeProfile = computed(() => {
  const targetId = Number(form.category_id);
  if (!targetId) {
    return { default_uom: 'PCS', show_fabric_spec: false, variant_dimension_label: 'Size / Spec', default_hsn_code: '', default_gst_rate: null, is_kit: false };
  }

  for (const parent of props.categories) {
    if (parent.id === targetId) {
      return parent;
    }
    if (parent.children) {
      const child = parent.children.find(c => c.id === targetId);
      if (child) {
        return {
          default_uom: child.default_uom || parent.default_uom || 'PCS',
          show_fabric_spec: child.show_fabric_spec ?? parent.show_fabric_spec ?? false,
          variant_dimension_label: child.variant_dimension_label || parent.variant_dimension_label || 'Size / Spec',
          default_hsn_code: child.default_hsn_code || parent.default_hsn_code || '',
          default_gst_rate: child.default_gst_rate ?? parent.default_gst_rate ?? null,
          is_kit: child.is_kit ?? parent.is_kit ?? false,
        };
      }
    }
  }

  return { default_uom: 'PCS', show_fabric_spec: false, variant_dimension_label: 'Size / Spec', default_hsn_code: '', default_gst_rate: null, is_kit: false };
});

const onCategoryChange = () => {
  const prof = activeProfile.value;
  if (prof.default_uom) form.uom = prof.default_uom;
  if (prof.default_hsn_code) form.hsn_code = prof.default_hsn_code;
  if (prof.default_gst_rate !== null && prof.default_gst_rate !== undefined) form.gst_rate = Number(prof.default_gst_rate);
  if (!prof.show_fabric_spec) form.fabric_id = null;
};

watch(hasVariants, (enabled) => {
  if (enabled && form.variants.length === 0) {
    addVariantRow();
  }
});

watch(hasBulkPricing, (enabled) => {
  if (enabled && form.bulk_pricing.length === 0) {
    addBulkTierRow();
  }
});

const generateSku = () => {
  const cleanName = (form.name || 'PROD').replace(/[^a-zA-Z0-9]/g, '').toUpperCase().slice(0, 4) || 'PROD';
  const rand = Math.floor(100 + Math.random() * 900);
  form.sku = `UW-${cleanName}-${rand}`;
};

const onPhotoSelect = (event) => {
  const file = event.target.files[0];
  form.photo = file || null;
  photoPreview.value = file ? URL.createObjectURL(file) : null;
};

const onFabricSelect = () => {
  const fab = props.fabrics.find(f => f.id === form.fabric_id);
  if (fab && !form.short_description) {
    form.short_description = `${fab.gsm} ${fab.name} (${fab.composition})`;
  }
};

const onTaxSlabSelect = () => {
  const slab = props.taxSlabs.find(s => s.id === Number(selectedTaxSlabId.value));
  if (slab) {
    form.hsn_code = slab.hsn_code;
    form.gst_rate = Number(slab.gst_rate);
  }
};

const profitMargin = computed(() => {
  const selling = Number(form.selling_price || 0);
  if (selling <= 0) return 0;
  return ((selling - Number(form.base_cost || 0)) / selling) * 100;
});

const addVariantRow = () => {
  form.variants.push({ variant_sku: '', color: '', size: '', price_modifier: 0, stock_quantity: 100 });
};

const removeVariantRow = (index) => {
  form.variants.splice(index, 1);
  if (form.variants.length === 0) hasVariants.value = false;
};

const addBulkTierRow = () => {
  form.bulk_pricing.push({ min_qty: 100, max_qty: null, discount_type: 'percentage', discount_value: 5 });
};

const removeBulkTierRow = (index) => {
  form.bulk_pricing.splice(index, 1);
  if (form.bulk_pricing.length === 0) hasBulkPricing.value = false;
};

const addSpecRow = () => {
  specRows.value.push({ key: '', value: '' });
};

const prefillCategorySpecs = () => {
  const labels = activeProfile.value?.default_spec_labels_json || [];
  const existingKeys = new Set(specRows.value.map(r => r.key.trim().toLowerCase()));
  for (const label of labels) {
    if (!existingKeys.has(String(label).trim().toLowerCase())) {
      specRows.value.push({ key: String(label), value: '' });
    }
  }
};

const submitProduct = () => {
  if (!hasVariants.value) form.variants = [];
  if (!hasBulkPricing.value) form.bulk_pricing = [];

  const specsObj = {};
  for (const row of specRows.value) {
    const k = (row.key || '').trim();
    const v = (row.value || '').trim();
    if (k && v) specsObj[k] = v;
  }
  form.specs_json = specsObj;

  form.post('/products', {
    forceFormData: true,
  });
};
</script>
