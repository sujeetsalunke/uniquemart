<template>
  <AuthenticatedLayout>
    <div class="max-w-6xl mx-auto space-y-6 font-sans">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider font-heading">
              Wave 4 Studio
            </span>
            <span class="text-xs text-slate-400">• Concurrency-Safe QT Engine</span>
          </div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading mt-1">
            Interactive Quotation Studio & Live GST Engine
          </h1>
          <p class="text-xs text-slate-500 mt-0.5">
            Craft customized commercial proposals, configure branding/printing add-ons, and calculate real-time GST breakdowns.
          </p>
        </div>

        <Link
          href="/quotations"
          class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 font-semibold rounded-xl text-xs border border-slate-200 shadow-2xs transition-all"
        >
          <ArrowLeft class="w-3.5 h-3.5 text-slate-400" />
          <span>Back to Quotations</span>
        </Link>
      </div>

      <!-- Pre-filled Inbound Lead Bridge Alert Banner -->
      <div v-if="initialLead" class="p-4 bg-emerald-50/80 border border-emerald-200 rounded-2xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs shadow-2xs">
        <div class="flex items-start sm:items-center gap-3">
          <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold shrink-0">
            <FileCheck class="w-4 h-4" />
          </div>
          <div>
            <div class="font-bold text-slate-900 font-heading text-sm">
              Pre-filled from Lead: {{ initialLead.lead_code }} • {{ initialLead.company_name || initialLead.contact_name }}
            </div>
            <div class="text-slate-600 mt-0.5">
              Contact: <span class="font-semibold text-slate-800">{{ initialLead.contact_name }}</span> ({{ initialLead.phone }})
              <span v-if="initialLead.product_category_inquiry"> • Inquiry: <span class="font-semibold text-emerald-800">{{ initialLead.product_category_inquiry }}</span></span>
              <span v-if="initialLead.moq"> • Target MOQ: <span class="font-semibold text-slate-800">{{ initialLead.moq }} pcs</span></span>
            </div>
            <div v-if="initialLead.requirement_description" class="text-slate-600 text-[11px] mt-1.5 bg-white/90 p-2 rounded-lg border border-emerald-200/70">
              <span class="font-semibold text-slate-700">Requirement Notes:</span> {{ initialLead.requirement_description }}
            </div>
          </div>
        </div>
        <span class="inline-flex items-center px-3 py-1 bg-white border border-emerald-300 rounded-xl font-bold text-emerald-800 text-[11px] shrink-0 self-start sm:self-auto shadow-2xs">
          Active Lead Bridge ✓
        </span>
      </div>

      <form @submit.prevent="submitQuotation">
        <div v-if="Object.keys(form.errors).length" class="mb-4 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
          <p class="font-bold">Please fix the following quotation errors:</p>
          <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
          <!-- Left Main Column (8 cols): Client Selection & Line Items -->
          <div class="lg:col-span-8 space-y-6">
            <!-- 1. Client Picker: Lead vs Customer Segmented Cards -->
            <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-4">
              <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                  <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                    1
                  </div>
                  <h3 class="font-bold text-slate-900 text-sm font-heading">Target Client Selection</h3>
                </div>

                <!-- Segmented Type Selector -->
                <div class="inline-flex p-1 bg-slate-100/80 rounded-xl text-xs font-semibold">
                  <button
                    type="button"
                    @click="setClientType('lead')"
                    :class="[
                      'px-3.5 py-1.5 rounded-lg transition-all',
                      clientType === 'lead' ? 'bg-white text-emerald-800 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'
                    ]"
                  >
                    Pipeline Lead
                  </button>
                  <button
                    type="button"
                    @click="setClientType('customer')"
                    :class="[
                      'px-3.5 py-1.5 rounded-lg transition-all',
                      clientType === 'customer' ? 'bg-white text-emerald-800 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'
                    ]"
                  >
                    Existing Customer
                  </button>
                </div>
              </div>

              <!-- When 'lead' is chosen -->
              <div v-if="clientType === 'lead'" class="space-y-3">
                <label class="block text-xs font-semibold text-slate-700">Select Pipeline Inbound Lead *</label>
                <div class="relative">
                  <select
                    v-model="form.lead_id"
                    @change="onLeadSelect"
                    required
                    class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                  >
                    <option :value="null">-- Select a Lead from Pipeline --</option>
                    <option v-for="l in leads" :key="l.id" :value="l.id">
                      {{ l.lead_code }} • {{ l.contact_name }} ({{ l.company_name || 'Individual' }}) — ₹{{ Number(l.estimated_value || 0).toLocaleString() }}
                    </option>
                  </select>
                </div>

                <!-- Selected Lead Summary Card -->
                <div v-if="selectedLead" class="p-3.5 bg-emerald-50/50 border border-emerald-100 rounded-2xl flex items-center justify-between text-xs">
                  <div>
                    <span class="font-bold text-slate-900 font-heading">{{ selectedLead.company_name || selectedLead.contact_name }}</span>
                    <span class="text-slate-500 ml-2">Contact: {{ selectedLead.contact_name }} • {{ selectedLead.phone }}</span>
                  </div>
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md font-mono text-[10px] font-bold bg-white border border-emerald-200 text-emerald-800">
                      State: {{ selectedLead.state_code || '27 (MH)' }}
                    </span>
                    <span :class="['px-2 py-0.5 rounded-md text-[10px] font-bold', isIgst ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800']">
                      {{ isIgst ? 'Inter-State (IGST 18%)' : 'Intra-State (CGST+SGST 9%+9%)' }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- When 'customer' is chosen -->
              <div v-else class="space-y-3">
                <label class="block text-xs font-semibold text-slate-700">Select Verified Customer Account *</label>
                <div class="relative">
                  <select
                    v-model="form.customer_id"
                    @change="onCustomerSelect"
                    required
                    class="w-full px-3.5 py-2.5 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20"
                  >
                    <option :value="null">-- Select Verified Corporate Customer --</option>
                    <option v-for="c in customers" :key="c.id" :value="c.id">
                      {{ c.customer_code }} • {{ c.company_name }} (GSTIN: {{ c.gstin || 'Unregistered' }})
                    </option>
                  </select>
                </div>

                <!-- Selected Customer Summary Card -->
                <div v-if="selectedCustomer" class="p-3.5 bg-emerald-50/50 border border-emerald-100 rounded-2xl flex items-center justify-between text-xs">
                  <div>
                    <span class="font-bold text-slate-900 font-heading">{{ selectedCustomer.company_name }}</span>
                    <span class="text-slate-500 ml-2">GSTIN: {{ selectedCustomer.gstin || 'N/A' }} • State: {{ selectedCustomer.state_code || '27' }}</span>
                  </div>
                  <span :class="['px-2 py-0.5 rounded-md text-[10px] font-bold', isIgst ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800']">
                    {{ isIgst ? 'Inter-State (IGST 18%)' : 'Intra-State (CGST+SGST 9%+9%)' }}
                  </span>
                </div>
              </div>
            </div>

            <!-- 2. Quotation Line Items Table Editor -->
            <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-4">
              <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                  <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                    2
                  </div>
                  <div>
                    <h3 class="font-bold text-slate-900 text-sm font-heading">Merchandise Line Items</h3>
                    <p class="text-[11px] text-slate-400">Configure products, variants, branding setups, and quantity tiers.</p>
                  </div>
                </div>

                <button
                  type="button"
                  @click="addLineItem"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold rounded-xl text-xs border border-emerald-200 transition-all font-heading"
                >
                  <Plus class="w-3.5 h-3.5" />
                  <span>Add Line Item</span>
                </button>
              </div>

              <!-- Line Items List -->
              <div class="space-y-4">
                <div
                  v-for="(item, index) in form.items"
                  :key="index"
                  class="p-4 bg-slate-50/70 border border-slate-200/90 rounded-2xl space-y-3.5 transition-all hover:border-slate-300"
                >
                  <!-- Top Row: Product Selector & Remove -->
                  <div class="flex items-center justify-between gap-3">
                    <span class="px-2 py-0.5 bg-white border border-slate-200 rounded-md text-[10px] font-bold text-slate-500 font-mono">
                      Item #{{ index + 1 }}
                    </span>

                    <button
                      type="button"
                      v-if="form.items.length > 1"
                      @click="removeLineItem(index)"
                      class="text-rose-500 hover:text-rose-700 text-xs font-bold inline-flex items-center gap-1 p-1 hover:bg-rose-50 rounded-lg transition-colors"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                      <span>Remove</span>
                    </button>
                  </div>

                  <!-- Grid 1: Product, Variant & Quantity -->
                  <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs">
                    <!-- Product Dropdown (6 cols) -->
                    <div class="sm:col-span-6">
                      <label class="block font-semibold text-slate-700 mb-1">Product Item *</label>
                      <select
                        v-model="item.product_id"
                        @change="onProductSelect(index)"
                        required
                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 focus:border-emerald-500"
                      >
                        <option value="">-- Choose Product from Catalog --</option>
                        <option v-for="p in products" :key="p.id" :value="p.id">
                          {{ p.name }} (SKU: {{ p.sku }} | Base: ₹{{ p.selling_price }} | MOQ: {{ p.moq }})
                        </option>
                      </select>
                    </div>

                    <!-- Variant Selection (3 cols) -->
                    <div class="sm:col-span-3">
                      <label class="block font-semibold text-slate-700 mb-1">Variant (Color / Size)</label>
                      <select
                        v-model="item.variant_id"
                        @change="onVariantSelect(index)"
                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 focus:border-emerald-500"
                      >
                        <option :value="null">Standard / Default</option>
                        <option
                          v-for="v in getVariantsForProduct(item.product_id)"
                          :key="v.id"
                          :value="v.id"
                        >
                          {{ v.color || '' }} {{ v.size ? `(${v.size})` : '' }} {{ v.price_modifier > 0 ? `+₹${v.price_modifier}` : '' }}
                        </option>
                      </select>
                    </div>

                    <!-- Quantity with MOQ Check (3 cols) -->
                    <div class="sm:col-span-3">
                      <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold text-slate-700">Quantity *</label>
                        <span v-if="getProductMoq(item.product_id) > 0" class="text-[9px] font-bold text-slate-400">
                          MOQ: {{ getProductMoq(item.product_id) }}
                        </span>
                      </div>
                      <input
                        v-model.number="item.quantity"
                        type="number"
                        min="1"
                        required
                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 focus:border-emerald-500 font-bold"
                      />
                    </div>
                  </div>

                  <!-- Grid 2: Unit Price, Branding Add-on, Discount % -->
                  <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 text-xs pt-2 border-t border-slate-200/60">
                    <!-- Unit Price (3 cols) -->
                    <div class="sm:col-span-3">
                      <label class="block font-semibold text-slate-700 mb-1">Unit Price (₹) *</label>
                      <input
                        v-model.number="item.unit_price"
                        type="number"
                        step="0.01"
                        min="0"
                        required
                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 focus:border-emerald-500 font-bold"
                      />
                    </div>

                    <!-- Branding / Printing Add-on (5 cols) -->
                    <div class="sm:col-span-5">
                      <label class="block font-semibold text-slate-700 mb-1">Branding / Printing Add-on</label>
                      <select
                        v-model="item.customization_option_id"
                        @change="onCustomizationSelect(index)"
                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 focus:border-emerald-500"
                      >
                        <option :value="null">None (Plain Merchandise)</option>
                        <option v-for="opt in customizationOptions" :key="opt.id" :value="opt.id">
                          {{ opt.name }} (Setup: ₹{{ opt.setup_cost }} | +₹{{ opt.unit_cost }}/pc)
                        </option>
                      </select>
                    </div>

                    <!-- Discount % (4 cols) -->
                    <div class="sm:col-span-4">
                      <div class="flex items-center justify-between mb-1">
                        <label class="font-semibold text-slate-700">Discount (%)</label>
                        <span v-if="item.discount_percent > 10" class="text-[9px] font-bold text-amber-600 animate-pulse">
                          ⚠️ Needs Sign-off
                        </span>
                      </div>
                      <input
                        v-model.number="item.discount_percent"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        placeholder="0"
                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-900 focus:border-emerald-500 font-bold"
                      />
                    </div>

                    <!-- Print / Branding Position (from Master Pillar 3) -->
                    <div v-if="item.customization_option_id && printPositions.length > 0" class="sm:col-span-12 bg-emerald-50/60 p-2.5 rounded-xl border border-emerald-100 flex flex-wrap items-center justify-between gap-2">
                      <div class="flex items-center gap-2">
                        <span class="text-[11px] font-bold text-emerald-900 font-heading">📍 Branding Print Position:</span>
                        <select
                          v-model="item.print_position_id"
                          class="px-2.5 py-1 bg-white border border-emerald-200 rounded-lg text-xs text-slate-800 font-semibold focus:border-emerald-500"
                        >
                          <option :value="null">-- Standard Default Position --</option>
                          <option v-for="pos in printPositions" :key="pos.id" :value="pos.id">
                            {{ pos.name }} (Max: {{ pos.max_print_width_cm }}x{{ pos.max_print_height_cm }} cm)
                          </option>
                        </select>
                      </div>
                      <span class="text-[10px] text-emerald-700 italic">Branding position printed on work-order</span>
                    </div>
                  </div>

                  <!-- Item Line Summary Footer -->
                  <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/50 text-[11px] text-slate-500">
                    <div class="flex items-center gap-3 flex-wrap">
                      <span>HSN: <strong class="text-slate-800 font-mono">{{ item.hsn_code }}</strong></span>
                      <span>GST: <strong class="text-slate-800 font-bold">{{ item.gst_rate }}%</strong></span>
                      <div v-if="taxSlabs && taxSlabs.length > 0" class="flex items-center gap-1">
                        <span class="text-[10px] text-slate-400">Override Slab:</span>
                        <select
                          @change="applyTaxSlab(index, $event.target.value)"
                          class="px-1.5 py-0.5 bg-white border border-slate-200 rounded text-[10px] text-slate-700"
                        >
                          <option value="">Catalog Default</option>
                          <option v-for="ts in taxSlabs" :key="ts.id" :value="ts.id">
                            {{ ts.hsn_code }} ({{ ts.gst_rate }}% - {{ ts.description }})
                          </option>
                        </select>
                      </div>
                      <span v-if="item.customization_setup_cost > 0" class="text-emerald-700 font-medium">
                        Setup Fee: ₹{{ item.customization_setup_cost }} • Print: ₹{{ item.customization_unit_cost }}/pc
                      </span>
                    </div>

                    <div class="font-bold text-slate-900 text-xs">
                      Line Total: <span class="text-emerald-700">₹{{ calculateLineTotal(item).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- 3. Commercial Terms & Validity -->
            <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs space-y-4">
              <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-xs font-heading">
                  3
                </div>
                <h3 class="font-bold text-slate-900 text-sm font-heading">Commercial Terms, Banking & Proposal Validity</h3>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Quotation Valid Until *</label>
                  <input
                    v-model="form.valid_until"
                    type="date"
                    required
                    class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500"
                  />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Settlement Bank Account (Pillar 6)</label>
                  <select
                    v-model="form.bank_account_id"
                    class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500 font-semibold"
                  >
                    <option v-for="ba in bankAccounts" :key="ba.id" :value="ba.id">
                      {{ ba.bank_name }} - {{ ba.account_number }} ({{ ba.account_title }}) {{ ba.is_primary ? '★ Primary' : '' }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Payment Mode / Terms (Pillar 6)</label>
                  <select
                    v-model="form.payment_mode_id"
                    class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500"
                  >
                    <option value="">-- Standard B2B Advance & Balance --</option>
                    <option v-for="pm in paymentModes" :key="pm.id" :value="pm.id">
                      {{ pm.name }}
                    </option>
                  </select>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Dispatch & Delivery Method (Pillar 7)</label>
                  <select
                    v-model="form.dispatch_method_id"
                    class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500"
                  >
                    <option value="">-- Standard Courier / Transport --</option>
                    <option v-for="dm in dispatchMethods" :key="dm.id" :value="dm.id">
                      {{ dm.name }}
                    </option>
                  </select>
                </div>

                <div class="md:col-span-2">
                  <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-slate-700">Standard Terms & Conditions Snapshot</label>
                    <div v-if="termsPresets && termsPresets.length > 0" class="flex items-center gap-1.5">
                      <span class="text-[10px] text-slate-400 font-heading">Load Terms Preset:</span>
                      <select
                        @change="applyTermsPreset($event.target.value)"
                        class="px-2 py-1 text-[11px] bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-lg font-semibold focus:outline-none"
                      >
                        <option value="">-- Choose Terms Preset --</option>
                        <option v-for="t in termsPresets" :key="t.id" :value="t.terms_content">
                          {{ t.title }} {{ t.is_default ? '(Default)' : '' }}
                        </option>
                      </select>
                    </div>
                  </div>
                  <textarea
                    v-model="form.terms_and_conditions"
                    rows="3"
                    class="w-full px-3 py-2 bg-slate-50/70 border border-slate-200 rounded-xl text-xs text-slate-900 focus:bg-white focus:border-emerald-500"
                  ></textarea>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Sticky Column (4 cols): Live Sticky GST Financial Summary -->
          <div class="lg:col-span-4 sticky top-24 space-y-4">
            <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-sm space-y-5">
              <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-slate-900 text-sm font-heading flex items-center gap-2">
                  <Calculator class="w-4 h-4 text-emerald-600" />
                  <span>GST Financial Summary</span>
                </h3>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                  {{ isIgst ? 'IGST' : 'CGST+SGST' }}
                </span>
              </div>

              <!-- Financial Breakdown List -->
              <div class="space-y-3 text-xs">
                <div class="flex items-center justify-between text-slate-600">
                  <span>Gross Merchandise Value:</span>
                  <span class="font-bold text-slate-900 font-heading">
                    ₹{{ grossMerchandiseTotal.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </span>
                </div>

                <div class="flex items-center justify-between text-slate-600">
                  <span>Branding & Setup Fees:</span>
                  <span class="font-semibold text-slate-800">
                    + ₹{{ totalCustomizationFees.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </span>
                </div>

                <div v-if="totalDiscountAmount > 0" class="flex items-center justify-between text-emerald-700">
                  <span>Commercial Discount:</span>
                  <span class="font-semibold">
                    - ₹{{ totalDiscountAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </span>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-slate-900 font-bold">
                  <span>Net Taxable Amount:</span>
                  <span class="font-heading">
                    ₹{{ netTaxableAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </span>
                </div>

                <!-- GST Tax Split Breakdown -->
                <div class="p-3 bg-slate-50 border border-slate-200/80 rounded-2xl space-y-2 text-[11px]">
                  <div v-if="isIgst" class="flex items-center justify-between text-purple-900 font-medium">
                    <span>Integrated GST (IGST 18%):</span>
                    <span class="font-bold">₹{{ totalTaxAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
                  </div>
                  <template v-else>
                    <div class="flex items-center justify-between text-slate-700">
                      <span>Central GST (CGST 9%):</span>
                      <span class="font-semibold">₹{{ (totalTaxAmount / 2).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-700">
                      <span>State GST (SGST 9%):</span>
                      <span class="font-semibold">₹{{ (totalTaxAmount / 2).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}</span>
                    </div>
                  </template>
                </div>

                <!-- Grand Total -->
                <div class="pt-3 border-t border-slate-200">
                  <div class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Final Quotation Total</div>
                  <div class="text-2xl font-black text-emerald-700 font-heading mt-0.5">
                    ₹{{ grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </div>
                  <p class="text-[10px] text-slate-400 mt-0.5">Includes all taxes, setup fees & rounding</p>
                </div>
              </div>

              <!-- Manager Approval Warning Card if > 10% Discount -->
              <div v-if="requiresManagerApproval" class="p-3.5 bg-amber-50 border border-amber-200 rounded-2xl space-y-1">
                <div class="flex items-center gap-1.5 text-amber-900 font-bold text-xs">
                  <AlertTriangle class="w-4 h-4 text-amber-600 shrink-0" />
                  <span>Management Sign-off Required</span>
                </div>
                <p class="text-[11px] text-amber-700 leading-relaxed">
                  One or more items carry > 10% discount. This proposal will be placed into 'Pending Internal Approval' upon submission.
                </p>
              </div>

              <!-- Submit Actions -->
              <div class="space-y-2 pt-2">
                <button
                  type="submit"
                  :disabled="form.processing"
                  class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/25 flex items-center justify-center gap-2 font-heading disabled:opacity-50"
                >
                  <FileCheck class="w-4 h-4" />
                  <span v-if="form.processing">Submitting Proposal...</span>
                  <span v-else>Generate GST Quotation ➔</span>
                </button>

                <Link
                  href="/quotations"
                  class="block w-full py-2.5 text-center text-xs text-slate-500 hover:text-slate-800 font-semibold"
                >
                  Discard & Cancel
                </Link>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import {
  ArrowLeft,
  Plus,
  Trash2,
  Calculator,
  AlertTriangle,
  FileCheck,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  leads: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  products: { type: Array, default: () => [] },
  customizationOptions: { type: Array, default: () => [] },
  initialLead: { type: Object, default: null },
  initialCustomerId: { type: Number, default: null },
  taxSlabs: { type: Array, default: () => [] },
  termsPresets: { type: Array, default: () => [] },
  bankAccounts: { type: Array, default: () => [] },
  paymentModes: { type: Array, default: () => [] },
  dispatchMethods: { type: Array, default: () => [] },
  printPositions: { type: Array, default: () => [] },
});

const clientType = ref(props.initialCustomerId ? 'customer' : 'lead'); // 'lead' | 'customer'

// Pre-fill default terms from termsPresets master if available
const defaultTermsPreset = props.termsPresets.find(t => t.is_default)?.terms_content;
const initialTerms = defaultTermsPreset || (props.initialLead?.requirement_description
  ? `Client Requirement: ${props.initialLead.requirement_description}\n\n1. 50% Advance with Purchase Order, 50% before dispatch.\n2. Delivery within 10-12 business days from digital artwork approval.\n3. Quotation valid for 15 days.`
  : "1. 50% Advance with Purchase Order, 50% before dispatch.\n2. Delivery within 10-12 business days from digital artwork approval.\n3. Quotation valid for 15 days.");

const form = useForm({
  lead_id: props.initialCustomerId ? null : (props.initialLead?.id || props.leads[0]?.id || null),
  customer_id: props.initialCustomerId || null,
  bank_account_id: props.bankAccounts.find(b => b.is_primary)?.id || props.bankAccounts[0]?.id || null,
  payment_mode_id: props.paymentModes[0]?.id || null,
  dispatch_method_id: props.dispatchMethods[0]?.id || null,
  valid_until: new Date(Date.now() + 15 * 86400000).toISOString().split('T')[0],
  terms_and_conditions: initialTerms,
  items: (props.initialLead?.items && props.initialLead.items.length > 0)
    ? props.initialLead.items.map(it => {
        const matchedProd = (it.category_id && props.products.find(p => p.category_id === it.category_id)) || props.products[0];
        return {
          product_id: matchedProd?.id || '',
          variant_id: null,
          customization_option_id: null,
          print_position_id: null,
          print_position_name: '',
          product_name_snapshot: it.item_name || matchedProd?.name || '',
          sku_snapshot: matchedProd?.sku || '',
          quantity: it.quantity || props.initialLead?.moq || matchedProd?.moq || 50,
          unit_price: Number(it.target_budget || matchedProd?.selling_price || 350),
          discount_percent: 0,
          customization_setup_cost: 0,
          customization_unit_cost: 0,
          hsn_code: matchedProd?.hsn_code || '6105',
          gst_rate: Number(matchedProd?.gst_rate || 18),
        };
      })
    : [
      {
        product_id: props.products[0]?.id || '',
        variant_id: null,
        customization_option_id: null,
        print_position_id: null,
        print_position_name: '',
        product_name_snapshot: props.products[0]?.name || '',
        sku_snapshot: props.products[0]?.sku || '',
        quantity: props.initialLead?.moq || props.products[0]?.moq || 50,
        unit_price: Number(props.products[0]?.selling_price || 350),
        discount_percent: 0,
        customization_setup_cost: 0,
        customization_unit_cost: 0,
        hsn_code: props.products[0]?.hsn_code || '6105',
        gst_rate: Number(props.products[0]?.gst_rate || 18),
      },
    ],
});

const applyTermsPreset = (content) => {
  if (content) {
    form.terms_and_conditions = content;
  }
};

const applyTaxSlab = (index, slabId) => {
  if (!slabId) return;
  const slab = props.taxSlabs.find(s => s.id === Number(slabId));
  if (slab) {
    form.items[index].hsn_code = slab.hsn_code;
    form.items[index].gst_rate = Number(slab.gst_rate);
  }
};

const setClientType = (type) => {
  clientType.value = type;
  if (type === 'lead') {
    form.customer_id = null;
    form.lead_id = props.initialLead?.id || props.leads[0]?.id || null;
  } else {
    form.lead_id = null;
    form.customer_id = props.customers[0]?.id || null;
  }
};

const onLeadSelect = () => {
  form.customer_id = null;
};

const onCustomerSelect = () => {
  form.lead_id = null;
};

const selectedLead = computed(() => {
  return props.leads.find(l => l.id === form.lead_id) || (props.initialLead?.id === form.lead_id ? props.initialLead : null);
});

const selectedCustomer = computed(() => {
  return props.customers.find(c => c.id === form.customer_id);
});

const page = usePage();
const companyStateCode = computed(() => page.props.auth?.user?.company?.state_code || '27');

// Detect Inter-State (IGST) vs Intra-State (CGST + SGST)
const isIgst = computed(() => {
  const stateCode = selectedCustomer.value?.state_code || selectedLead.value?.state_code || companyStateCode.value;
  return stateCode !== companyStateCode.value;
});

const getVariantsForProduct = (productId) => {
  const prod = props.products.find(p => p.id === productId);
  return prod?.variants || [];
};

const getProductMoq = (productId) => {
  const prod = props.products.find(p => p.id === productId);
  return prod?.moq || 1;
};

const onProductSelect = (index) => {
  const selectedProd = props.products.find(p => p.id === form.items[index].product_id);
  if (selectedProd) {
    form.items[index].product_name_snapshot = selectedProd.name;
    form.items[index].sku_snapshot = selectedProd.sku;
    form.items[index].unit_price = Number(selectedProd.selling_price);
    form.items[index].hsn_code = selectedProd.hsn_code;
    form.items[index].gst_rate = Number(selectedProd.gst_rate);
    form.items[index].quantity = Math.max(selectedProd.moq, form.items[index].quantity || 1);
    form.items[index].variant_id = null;
  }
};

const onVariantSelect = (index) => {
  const variants = getVariantsForProduct(form.items[index].product_id);
  const selectedVariant = variants.find(v => v.id === form.items[index].variant_id);
  if (selectedVariant) {
    const prod = props.products.find(p => p.id === form.items[index].product_id);
    const basePrice = Number(prod?.selling_price || 0);
    const modifier = Number(selectedVariant.price_modifier || 0);
    form.items[index].unit_price = basePrice + modifier;
    form.items[index].sku_snapshot = selectedVariant.variant_sku || prod.sku;
  }
};

const onCustomizationSelect = (index) => {
  const selectedOpt = props.customizationOptions.find(o => o.id === form.items[index].customization_option_id);
  if (selectedOpt) {
    form.items[index].customization_setup_cost = Number(selectedOpt.setup_cost);
    form.items[index].customization_unit_cost = Number(selectedOpt.unit_cost);
  } else {
    form.items[index].customization_setup_cost = 0;
    form.items[index].customization_unit_cost = 0;
  }
};

const addLineItem = () => {
  const defaultProd = props.products[0];
  form.items.push({
    product_id: defaultProd?.id || '',
    variant_id: null,
    customization_option_id: null,
    print_position_id: null,
    print_position_name: '',
    product_name_snapshot: defaultProd?.name || '',
    sku_snapshot: defaultProd?.sku || '',
    quantity: defaultProd?.moq || 50,
    unit_price: Number(defaultProd?.selling_price || 0),
    discount_percent: 0,
    customization_setup_cost: 0,
    customization_unit_cost: 0,
    hsn_code: defaultProd?.hsn_code || '6105',
    gst_rate: Number(defaultProd?.gst_rate || 18),
  });
};

const removeLineItem = (index) => {
  if (form.items.length > 1) {
    form.items.splice(index, 1);
  }
};

const calculateLineTotal = (item) => {
  const base = item.quantity * item.unit_price;
  const setup = Number(item.customization_setup_cost || 0);
  const print = Number(item.customization_unit_cost || 0) * item.quantity;
  const subtotal = base + setup + print;
  const discount = (subtotal * Number(item.discount_percent || 0)) / 100;
  const taxable = subtotal - discount;
  const tax = (taxable * Number(item.gst_rate || 18)) / 100;
  return taxable + tax;
};

// Live Real-Time Financial Totals
const grossMerchandiseTotal = computed(() => {
  return form.items.reduce((acc, item) => acc + (item.quantity * item.unit_price), 0);
});

const totalCustomizationFees = computed(() => {
  return form.items.reduce((acc, item) => {
    const setup = Number(item.customization_setup_cost || 0);
    const unit = Number(item.customization_unit_cost || 0) * item.quantity;
    return acc + setup + unit;
  }, 0);
});

const totalDiscountAmount = computed(() => {
  return form.items.reduce((acc, item) => {
    const subtotal = (item.quantity * item.unit_price) + Number(item.customization_setup_cost || 0) + (Number(item.customization_unit_cost || 0) * item.quantity);
    return acc + ((subtotal * Number(item.discount_percent || 0)) / 100);
  }, 0);
});

const netTaxableAmount = computed(() => {
  return grossMerchandiseTotal.value + totalCustomizationFees.value - totalDiscountAmount.value;
});

const totalTaxAmount = computed(() => {
  return form.items.reduce((acc, item) => {
    const subtotal = (item.quantity * item.unit_price) + Number(item.customization_setup_cost || 0) + (Number(item.customization_unit_cost || 0) * item.quantity);
    const lineDiscount = (subtotal * Number(item.discount_percent || 0)) / 100;
    const taxable = subtotal - lineDiscount;
    return acc + ((taxable * Number(item.gst_rate || 18)) / 100);
  }, 0);
});

const grandTotal = computed(() => {
  return Math.round(netTaxableAmount.value + totalTaxAmount.value);
});

const requiresManagerApproval = computed(() => {
  return form.items.some(item => Number(item.discount_percent || 0) > 10);
});

const submitQuotation = () => {
  form.items.forEach(it => {
    if (it.print_position_id && props.printPositions.length > 0) {
      const pos = props.printPositions.find(p => p.id === it.print_position_id);
      if (pos) {
        it.print_position_name = pos.name;
      }
    }
  });
  form.post('/quotations');
};
</script>
