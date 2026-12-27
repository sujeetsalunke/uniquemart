<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-7xl mx-auto">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight font-heading">
              Dropdown & Setup Lists (Masters)
            </h1>
            <UiBadge variant="brand" size="sm">4 Simple Groups</UiBadge>
          </div>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Everything here controls the dropdown options across Leads, Products, Quotations, and Orders. Most lists are already pre-filled for you — edit only when you want to add your own options.
          </p>
        </div>

        <Link
          v-if="currentTableConfig.dedicatedUrl"
          :href="currentTableConfig.dedicatedUrl"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-indigo-600/20 font-heading shrink-0 whitespace-nowrap"
        >
          <span>Manage {{ currentTableConfig.label }} →</span>
        </Link>

        <button
          v-else
          type="button"
          @click="openCreateModal"
          class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 font-heading shrink-0 whitespace-nowrap"
        >
          <Plus class="w-4 h-4" />
          <span>Add {{ currentTableConfig.singular }}</span>
        </button>
      </div>

      <!-- 8 Pillars Main Navigation Bar -->
      <div class="bg-white border border-slate-200/90 rounded-2xl p-2 shadow-2xs overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
          <button
            v-for="pillar in pillars"
            :key="pillar.id"
            type="button"
            @click="selectPillar(pillar.id)"
            :class="[
              'px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 font-heading select-none',
              activePillar === pillar.id
                ? 'bg-slate-900 text-white shadow-xs'
                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/70'
            ]"
          >
            <span>{{ pillar.icon }}</span>
            <span>{{ pillar.label }}</span>
            <span
              :class="[
                'px-1.5 py-0.2 text-[10px] rounded-full font-mono',
                activePillar === pillar.id ? 'bg-slate-800 text-slate-200' : 'bg-slate-200/70 text-slate-600'
              ]"
            >
              {{ pillar.tables.length }}
            </span>
          </button>
        </div>
      </div>

      <!-- Sub-Pill Table Selector inside Active Pillar -->
      <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-100/80 p-2 rounded-2xl border border-slate-200/80">
        <div class="flex flex-wrap items-center gap-1.5">
          <button
            v-for="subTable in currentPillar.tables"
            :key="subTable.key"
            type="button"
            @click="activeTableKey = subTable.key"
            :class="[
              'px-3 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 select-none',
              activeTableKey === subTable.key
                ? 'bg-emerald-600 text-white shadow-2xs'
                : 'bg-white text-slate-700 hover:bg-slate-200 border border-slate-200/70'
            ]"
          >
            <span>{{ subTable.icon }}</span>
            <span>{{ subTable.label }}</span>
            <span
              :class="[
                'px-1.5 py-0.2 text-[9px] font-mono rounded-full',
                activeTableKey === subTable.key ? 'bg-emerald-700 text-emerald-100' : 'bg-slate-100 text-slate-600'
              ]"
            >
              {{ getItems(subTable.key).length }}
            </span>
          </button>
        </div>

        <!-- Search Toolbar -->
        <div class="w-full sm:w-64">
          <div class="relative">
            <Search class="w-3.5 h-3.5 absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Filter current table..."
              class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500"
            />
          </div>
        </div>
      </div>

      <!-- Plain-English Guide Banner for Active List -->
      <div class="bg-sky-50/70 border border-sky-200/90 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="space-y-0.5">
          <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-sky-950">{{ currentTableConfig.label }}</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-sky-800 border border-sky-200">
              {{ currentTableConfig.usedIn }}
            </span>
          </div>
          <p class="text-xs text-sky-800">{{ currentTableConfig.description }}</p>
        </div>
        <span :class="['px-2.5 py-1 rounded-xl text-[10px] font-bold shrink-0', currentTableConfig.isActionNeeded ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200']">
          {{ currentTableConfig.setupHint }}
        </span>
      </div>

      <!-- Master Data Table Container -->
      <div class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50/50">
          <div>
            <h3 class="font-bold text-sm text-slate-900 flex items-center gap-2 font-heading">
              <span>{{ currentTableConfig.icon }}</span>
              <span>{{ currentTableConfig.label }} Registry</span>
            </h3>
            <p class="text-[11px] text-slate-500 mt-0.5">{{ currentTableConfig.description }}</p>
          </div>
          <span class="text-xs font-semibold text-slate-500">
            Total Records: <strong class="text-slate-900 font-mono">{{ filteredItems.length }}</strong>
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider font-heading">
              <tr>
                <th class="px-6 py-3.5"># ID</th>
                <th class="px-6 py-3.5">Name / Code</th>
                <th class="px-6 py-3.5">Details & Attributes</th>
                <th class="px-6 py-3.5">Status</th>
                <th class="px-6 py-3.5 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium text-slate-800">
              <tr
                v-for="item in filteredItems"
                :key="item.id"
                class="hover:bg-slate-50/80 transition-colors"
              >
                <!-- ID -->
                <td class="px-6 py-4 font-mono text-slate-400 text-[11px]">#{{ item.id }}</td>

                <!-- Main Name / Code -->
                <td class="px-6 py-4 font-bold text-slate-900">
                  <div class="flex items-center gap-2">
                    <span
                      v-if="activeTableKey === 'colors' && item.hex_code"
                      class="w-4 h-4 rounded-full border border-slate-300 shrink-0 shadow-2xs"
                      :style="{ backgroundColor: item.hex_code }"
                    ></span>
                    <span>{{ item.name || item.title || item.hsn_code || item.vendor_code || item.stage_code || item.reason || item.code }}</span>
                  </div>
                  <div v-if="item.slug || item.vendor_code || item.stage_code" class="text-[10px] text-slate-400 font-mono mt-0.5">
                    {{ item.slug || item.vendor_code || item.stage_code }}
                  </div>
                </td>

                <!-- Attributes per Table Type -->
                <td class="px-6 py-4 text-slate-600">
                  <!-- Fabrics -->
                  <div v-if="activeTableKey === 'fabrics'" class="space-y-0.5 text-[11px]">
                    <span v-if="item.gsm" class="font-bold text-slate-800 font-mono">{{ item.gsm }}</span>
                    <span v-if="item.composition" class="text-slate-500"> • {{ item.composition }}</span>
                    <div v-if="item.suitable_for" class="text-[10px] text-emerald-700 font-medium">Use: {{ item.suitable_for }}</div>
                  </div>

                  <!-- Sizes -->
                  <div v-else-if="activeTableKey === 'sizes'" class="text-[11px]">
                    <span class="font-bold text-slate-800 uppercase bg-slate-100 px-1.5 py-0.5 rounded font-mono">{{ item.code }}</span>
                    <span v-if="item.chest_size_inches" class="ml-2 text-slate-600">Chest: {{ item.chest_size_inches }}"</span>
                    <span class="text-slate-400 text-[10px] ml-2 font-mono">({{ item.category_type }})</span>
                  </div>

                  <!-- Colors -->
                  <div v-else-if="activeTableKey === 'colors'" class="font-mono text-slate-700 text-xs">
                    {{ item.hex_code }}
                  </div>

                  <!-- Tax Slabs -->
                  <div v-else-if="activeTableKey === 'tax_slabs'" class="text-[11px]">
                    <span class="font-bold text-emerald-800 font-heading">GST: {{ item.gst_rate }}%</span>
                    <span class="text-slate-400 text-[10px] ml-1.5">(CGST {{ item.cgst_rate }}% + SGST {{ item.sgst_rate }}%)</span>
                    <div class="text-[10px] text-slate-500 mt-0.5">{{ item.description }}</div>
                  </div>

                  <!-- Bank Accounts -->
                  <div v-else-if="activeTableKey === 'bank_accounts'" class="text-[11px]">
                    <span class="font-bold text-slate-800">{{ item.bank_name }}</span>
                    <span class="text-slate-500 font-mono ml-1">A/C: {{ item.account_number }}</span>
                    <div class="text-[10px] text-slate-400 font-mono">IFSC: {{ item.ifsc_code }} • UPI: {{ item.upi_id || 'N/A' }}</div>
                  </div>

                  <!-- Vendors -->
                  <div v-else-if="activeTableKey === 'vendors'" class="text-[11px]">
                    <span class="px-1.5 py-0.5 bg-blue-50 text-blue-700 rounded text-[10px] font-bold">{{ item.service_type }}</span>
                    <span v-if="item.contact_person" class="ml-1.5 text-slate-700">{{ item.contact_person }} ({{ item.phone }})</span>
                    <div v-if="item.city" class="text-[10px] text-slate-400">{{ item.city }} <span v-if="item.gstin">• GST: {{ item.gstin }}</span></div>
                  </div>

                  <!-- Print Positions -->
                  <div v-else-if="activeTableKey === 'print_positions'" class="text-[11px]">
                    <span class="px-1.5 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] font-mono">{{ item.code }}</span>
                    <span v-if="item.max_print_width_cm" class="ml-2 text-slate-500 text-[10px]">
                      Max: {{ item.max_print_width_cm }}x{{ item.max_print_height_cm }} cm
                    </span>
                  </div>

                  <!-- WhatsApp Templates -->
                  <div v-else-if="activeTableKey === 'whatsapp_templates'" class="text-[11px] max-w-md space-y-1 text-slate-600">
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span v-if="item.meta_template_name" class="px-1.5 py-0.5 bg-slate-100 text-slate-700 rounded font-mono text-[10px]">
                        {{ item.meta_template_name }} ({{ item.meta_language || 'en' }})
                      </span>
                      <span
                        :class="[
                          'px-1.5 py-0.5 rounded text-[10px] font-bold uppercase',
                          item.meta_status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                          item.meta_status === 'rejected' ? 'bg-rose-50 text-rose-700 border border-rose-200' :
                          'bg-amber-50 text-amber-700 border border-amber-200'
                        ]"
                      >
                        Meta: {{ item.meta_status || 'pending' }}
                      </span>
                      <span v-if="item.meta_category" class="px-1.5 py-0.5 bg-sky-50 text-sky-700 rounded text-[10px] font-semibold">
                        {{ item.meta_category }}
                      </span>
                    </div>
                    <p class="truncate">{{ item.template_body }}</p>
                  </div>

                  <!-- Email Templates -->
                  <div v-else-if="activeTableKey === 'email_templates'" class="text-[11px] max-w-md truncate text-slate-600">
                    <span class="px-1.5 py-0.5 bg-sky-50 text-sky-700 rounded font-mono text-[10px] mr-1.5">{{ item.category }}</span>
                    <span class="font-medium text-slate-800">{{ item.subject }}</span>
                  </div>

                  <!-- Terms Presets -->
                  <div v-else-if="activeTableKey === 'terms_presets'" class="text-[11px] max-w-md truncate text-slate-600">
                    {{ item.terms_content }}
                  </div>

                  <!-- Generic / Default -->
                  <div v-else class="text-[11px] text-slate-500">
                    <span v-if="item.sort_order !== undefined" class="font-mono text-[10px] text-slate-400">Order: {{ item.sort_order }}</span>
                    <span v-if="item.is_won" class="ml-2 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-100 text-emerald-800">Won</span>
                    <span v-if="item.is_lost" class="ml-2 px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-100 text-rose-800">Lost</span>
                  </div>
                </td>

                <!-- Status Pill -->
                <td class="px-6 py-4">
                  <span
                    :class="[
                      'px-2 py-0.5 rounded-full text-[10px] font-bold border',
                      item.is_active === false || item.is_active === 0
                        ? 'bg-slate-100 text-slate-500 border-slate-200'
                        : 'bg-emerald-50 text-emerald-800 border-emerald-200/80'
                    ]"
                  >
                    {{ (item.is_active === false || item.is_active === 0) ? 'Inactive' : 'Active' }}
                  </span>
                  <span v-if="item.is_primary || item.is_default" class="ml-1 px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    Default
                  </span>
                </td>

                <!-- Actions -->
                <td class="px-6 py-4 text-right">
                  <div v-if="currentTableConfig.dedicatedUrl" class="inline-flex items-center">
                    <Link
                      :href="currentTableConfig.dedicatedUrl"
                      class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-indigo-600 hover:bg-indigo-50"
                    >
                      Manage →
                    </Link>
                  </div>
                  <div v-else class="inline-flex items-center gap-1.5">
                    <button
                      type="button"
                      @click="openEditModal(item)"
                      class="p-1.5 rounded-lg text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 transition-colors"
                      title="Edit Item"
                    >
                      <Pencil class="w-3.5 h-3.5" />
                    </button>
                    <button
                      type="button"
                      @click="deleteItem(item)"
                      class="p-1.5 rounded-lg text-slate-400 hover:text-rose-700 hover:bg-rose-50 transition-colors"
                      title="Delete Item"
                    >
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!filteredItems.length">
                <td colspan="5" class="text-center py-12 text-slate-400 text-xs italic">
                  No records found in this master table. Click "+ Add {{ currentTableConfig.singular }}" to create one.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Context-Aware Add/Edit Master Item Modal -->
      <UiModal
        v-model="showModal"
        :title="`${isEditing ? 'Edit' : 'Add New'} ${currentTableConfig.singular}`"
        :subtitle="`Update ${currentTableConfig.label} configuration parameters for Unique World.`"
        maxWidth="lg"
      >
        <form @submit.prevent="submitForm" class="space-y-4">
          <div v-if="Object.keys(modalForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in modalForm.errors" :key="field">• {{ msg }}</p>
          </div>

          <!-- Standard Name / Title / Reason Inputs -->
          <div v-if="activeTableKey === 'lost_reasons'">
            <UiInput
              v-model="modalForm.reason"
              label="Lost Reason Description"
              required
              placeholder="e.g. Budget Dropped by Client"
            />
          </div>

          <div v-else-if="activeTableKey === 'whatsapp_templates' || activeTableKey === 'terms_presets'">
            <UiInput
              v-model="modalForm.title"
              :label="getPrimaryLabel()"
              required
              :placeholder="`e.g. ${getPrimaryPlaceholder()}`"
            />
          </div>

          <div v-else-if="activeTableKey === 'bank_accounts'">
            <UiInput
              v-model="modalForm.account_title"
              :label="getPrimaryLabel()"
              required
              :placeholder="`e.g. ${getPrimaryPlaceholder()}`"
            />
          </div>

          <div v-else-if="activeTableKey !== 'tax_slabs'">
            <UiInput
              v-model="modalForm.name"
              :label="getPrimaryLabel()"
              required
              :placeholder="`e.g. ${getPrimaryPlaceholder()}`"
            />
          </div>

          <!-- Fabrics Context -->
          <div v-if="activeTableKey === 'fabrics'" class="grid grid-cols-2 gap-3">
            <UiInput v-model="modalForm.gsm" label="GSM Weight" placeholder="e.g. 220 GSM" />
            <UiInput v-model="modalForm.composition" label="Composition" placeholder="e.g. 100% Combed Cotton" />
            <div class="col-span-2">
              <UiInput v-model="modalForm.suitable_for" label="Suitable For" placeholder="e.g. Corporate Polo T-Shirts" />
            </div>
          </div>

          <!-- Sizes Context -->
          <div v-if="activeTableKey === 'sizes'" class="grid grid-cols-2 gap-3">
            <UiSelect v-model="modalForm.category_type" label="Size Category" required>
              <option value="apparel_adult">Apparel Adult</option>
              <option value="apparel_kids">Apparel Kids</option>
              <option value="free_size">Free Size</option>
              <option value="footwear">Footwear</option>
              <option value="capacity">Capacity (ML / Litre)</option>
              <option value="dimension">Dimension (A5 / A4 / Inches)</option>
            </UiSelect>
            <UiInput v-model="modalForm.code" label="Size Code" required placeholder="e.g. XL" />
            <div class="col-span-2">
              <UiInput v-model.number="modalForm.chest_size_inches" type="number" step="0.1" label="Chest Size (Inches)" placeholder="42.0" />
            </div>
          </div>

          <!-- Colors Context -->
          <div v-if="activeTableKey === 'colors'" class="grid grid-cols-2 gap-3 items-center">
            <UiInput v-model="modalForm.hex_code" label="Hex Color Code" required placeholder="#001F3F" />
            <div class="pt-4 flex items-center gap-2">
              <input type="color" v-model="modalForm.hex_code" class="w-9 h-9 rounded-lg border border-slate-300 cursor-pointer p-0.5" />
              <span class="text-xs text-slate-500 font-mono">{{ modalForm.hex_code }}</span>
            </div>
          </div>

          <!-- Tax Slabs Context -->
          <div v-if="activeTableKey === 'tax_slabs'" class="grid grid-cols-2 gap-3">
            <UiInput v-model="modalForm.hsn_code" label="HSN Code" required placeholder="6105" />
            <UiInput v-model.number="modalForm.gst_rate" type="number" step="0.01" label="GST Rate %" required placeholder="18" />
            <div class="col-span-2">
              <UiInput v-model="modalForm.description" label="Item Classification" required placeholder="e.g. Knitted Polo Shirts" />
            </div>
          </div>

          <!-- Bank Accounts Context -->
          <div v-if="activeTableKey === 'bank_accounts'" class="space-y-3">
            <UiInput v-model="modalForm.bank_name" label="Bank Name" required placeholder="HDFC Bank Ltd." />
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.account_number" label="Account Number" required placeholder="50200012345678" />
              <UiInput v-model="modalForm.ifsc_code" label="IFSC Code" required placeholder="HDFC0000123" />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.account_holder_name" label="Account Holder" required placeholder="Unique World" />
              <UiInput v-model="modalForm.upi_id" label="UPI VPA ID" placeholder="uniqueworld@hdfcbank" />
            </div>
            <label class="flex items-center gap-2 pt-1 cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_primary" class="rounded text-emerald-600 border-slate-300" />
              <span class="text-xs font-semibold text-slate-700">Set as Primary Account for Quotation & Invoice PDFs</span>
            </label>
          </div>

          <!-- Vendors Context -->
          <div v-if="activeTableKey === 'vendors'" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.vendor_code" label="Vendor Code" required placeholder="VND/005" />
              <UiSelect v-model="modalForm.service_type" label="Job-Work Service" required>
                <option value="screen_printing">Screen Printing</option>
                <option value="embroidery">Computerized Embroidery</option>
                <option value="fabric_supplier">Fabric Textile Mill</option>
                <option value="bag_manufacturing">Bag Manufacturing</option>
                <option value="packaging_supplier">Boxes & Packaging</option>
                <option value="readymade_blanks">Blanks / Readymade</option>
                <option value="laser_engraving">Laser Engraving</option>
                <option value="other">Other Vendor</option>
              </UiSelect>
            </div>
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.contact_person" label="Contact Person" placeholder="Ganesh Shinde" />
              <UiInput v-model="modalForm.phone" label="Phone" placeholder="9822000000" />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.city" label="City" placeholder="Pune" />
              <UiInput v-model="modalForm.gstin" label="GSTIN" placeholder="27ABCDE1234F1Z5" />
            </div>
          </div>

          <!-- Print Positions Context -->
          <div v-if="activeTableKey === 'print_positions'" class="grid grid-cols-2 gap-3">
            <UiSelect v-model="modalForm.applicable_category" label="Category" required>
              <option value="apparel">Apparel (T-Shirts/Uniforms)</option>
              <option value="drinkware">Drinkware (Bottles/Mugs)</option>
              <option value="bags">Bags & Luggage</option>
              <option value="stationery">Stationery (Diaries)</option>
              <option value="all">All Merchandise</option>
            </UiSelect>
            <UiInput v-model="modalForm.code" label="Position Code" required placeholder="POS_LEFT_CHEST" />
          </div>

          <!-- WhatsApp Templates Context -->
          <div v-if="activeTableKey === 'whatsapp_templates'" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.code" label="Template Code" required placeholder="LEAD_WELCOME" />
              <UiInput v-model="modalForm.meta_template_name" label="Meta Template Name (lowercase_underscore)" placeholder="lead_welcome_intro" />
            </div>
            <div class="grid grid-cols-3 gap-3">
              <UiInput v-model="modalForm.meta_language" label="Meta Language" placeholder="en" />
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Meta Category</label>
                <select v-model="modalForm.meta_category" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                  <option value="UTILITY">UTILITY</option>
                  <option value="MARKETING">MARKETING</option>
                  <option value="AUTHENTICATION">AUTHENTICATION</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Meta Approval Status</label>
                <select v-model="modalForm.meta_status" class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                  <option value="pending">Pending</option>
                  <option value="approved">Approved</option>
                  <option value="rejected">Rejected</option>
                </select>
              </div>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Message Body *</label>
              <textarea
                v-model="modalForm.template_body"
                rows="4"
                required
                class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
                placeholder="Hello {contact_name}, your quotation #{quote_code} is ready..."
              ></textarea>
              <p class="text-[10px] text-slate-400 mt-1 font-mono">
                Variables: {contact_name}, {company_name}, {quote_code}, {grand_total}, {quote_link}, {tracking_no}
              </p>
            </div>
          </div>

          <!-- Email Templates Context -->
          <div v-if="activeTableKey === 'email_templates'" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.code" label="Template Code" required placeholder="QUOTATION_SEND" />
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                <select v-model="modalForm.category" required class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                  <option value="lead_welcome">Lead Welcome</option>
                  <option value="quotation_send">Quotation Proposal</option>
                  <option value="catalog_share">Catalog Share</option>
                  <option value="order_confirmation">Order Confirmation</option>
                  <option value="reorder_reminder">90-Day Reorder</option>
                  <option value="general">General</option>
                </select>
              </div>
            </div>
            <UiInput v-model="modalForm.subject" label="Email Subject" required placeholder="Quotation {{quotation_number}} from {{company_name}}" />
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Email Body (HTML / Text) *</label>
              <textarea
                v-model="modalForm.body_html"
                rows="5"
                required
                class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-600"
                placeholder="<p>Dear {{customer_name}},</p><p>Please find attached our quotation...</p>"
              ></textarea>
              <p class="text-[10px] text-slate-400 mt-1 font-mono">
                Merge Tags: &#123;&#123;customer_name&#125;&#125;, &#123;&#123;lead_code&#125;&#125;, &#123;&#123;quotation_number&#125;&#125;, &#123;&#123;grand_total&#125;&#125;, &#123;&#123;order_number&#125;&#125;, &#123;&#123;company_name&#125;&#125;
              </p>
            </div>
          </div>

          <!-- Terms Presets Context -->
          <div v-if="activeTableKey === 'terms_presets'" class="space-y-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Terms & Conditions Content *</label>
              <textarea
                v-model="modalForm.terms_content"
                rows="5"
                required
                class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
                placeholder="1. 50% Advance with PO...\n2. Delivery within 10-12 days..."
              ></textarea>
            </div>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_default" class="rounded text-emerald-600 border-slate-300" />
              <span class="text-xs font-semibold text-slate-700">Set as Default Preset for Quotations</span>
            </label>
          </div>

          <!-- UOMs Context -->
          <div v-if="activeTableKey === 'uoms'" class="space-y-3">
            <UiInput v-model="modalForm.code" label="UOM Short Code" required placeholder="e.g. PCS, SET, BOX" />
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_fractional" class="rounded text-emerald-600 border-slate-300" />
              <span class="text-xs font-semibold text-slate-700">Allow Fractional Quantities (Decimals)</span>
            </label>
          </div>

          <!-- Production Stages Context -->
          <div v-if="activeTableKey === 'production_stages'" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.stage_code" label="Stage Code" required placeholder="e.g. PRINTING" />
              <UiInput v-model.number="modalForm.sort_order" type="number" label="Sort Order" placeholder="1" />
            </div>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_mandatory" class="rounded text-emerald-600 border-slate-300" />
              <span class="text-xs font-semibold text-slate-700">Mandatory Production Stage</span>
            </label>
          </div>

          <!-- Warehouses Context -->
          <div v-if="activeTableKey === 'warehouses'" class="space-y-3">
            <div class="grid grid-cols-2 gap-3">
              <UiInput v-model="modalForm.code" label="Warehouse Code" required placeholder="e.g. WH-PUNE-01" />
              <UiInput v-model="modalForm.city" label="City" placeholder="Pune" />
            </div>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" v-model="modalForm.is_default" class="rounded text-emerald-600 border-slate-300" />
              <span class="text-xs font-semibold text-slate-700">Set as Default Dispatch Warehouse</span>
            </label>
          </div>

          <!-- Packaging Types Context -->
          <div v-if="activeTableKey === 'packaging_types'">
            <UiInput v-model.number="modalForm.cost_per_unit" type="number" step="0.01" label="Cost Per Unit (₹)" required placeholder="0.00" />
          </div>

          <!-- Lead Statuses Context -->
          <div v-if="activeTableKey === 'statuses'" class="space-y-3">
            <UiInput v-model.number="modalForm.sort_order" type="number" label="Pipeline Column Order" placeholder="1" />
            <div class="flex items-center gap-5">
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" v-model="modalForm.is_won" class="rounded text-emerald-600 border-slate-300" />
                <span class="text-xs font-semibold text-slate-700">Marks Lead as Won</span>
              </label>
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" v-model="modalForm.is_lost" class="rounded text-rose-600 border-slate-300" />
                <span class="text-xs font-semibold text-slate-700">Marks Lead as Lost</span>
              </label>
            </div>
          </div>

          <!-- Active Status Toggle -->
          <div class="pt-2 flex items-center justify-between border-t border-slate-100">
            <label class="flex items-center gap-2 cursor-pointer">
              <input
                type="checkbox"
                v-model="modalForm.is_active"
                class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 w-4 h-4"
              />
              <span class="text-xs font-semibold text-slate-700">Active Record in System</span>
            </label>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showModal = false" :disabled="modalForm.processing">
            Cancel
          </UiButton>
          <UiButton variant="primary" size="sm" :loading="modalForm.processing" :disabled="modalForm.processing" @click="submitForm">
            {{ isEditing ? 'Save Changes' : 'Create Record' }}
          </UiButton>
        </template>
      </UiModal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, router, usePage } from '@inertiajs/vue3';
import {
  Plus,
  Pencil,
  Trash2,
  Search,
  CheckCircle2,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';

const props = defineProps({
  masters: { type: Object, default: () => ({}) },
  // Backward compatibility
  leadSources: { type: Array, default: () => [] },
  leadStatuses: { type: Array, default: () => [] },
  lostReasons: { type: Array, default: () => [] },
  paymentModes: { type: Array, default: () => [] },
  dispatchMethods: { type: Array, default: () => [] },
  documentTypes: { type: Array, default: () => [] },
});

const page = usePage();
const requestedTable = new URLSearchParams((page.url || '').split('?')[1] || '').get('table');
const activePillar = ref('sales');
const activeTableKey = ref(requestedTable === 'email_templates' ? 'email_templates' : 'sources');
const searchQuery = ref('');
const showModal = ref(false);
const isEditing = ref(false);
const currentItem = ref(null);

// 8 Pillars Structure
const pillars = [
  {
    id: 'sales',
    label: '1. Sales & Leads',
    icon: '🎯',
    tables: [
      { key: 'sources', label: 'Lead Sources', singular: 'Lead Source', icon: '🎯', usedIn: 'Used in: Add Lead', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Where inquiries come from (Website, IndiaMART, WhatsApp, Referral).' },
      { key: 'statuses', label: 'Pipeline Stages', singular: 'Pipeline Stage', icon: '📊', usedIn: 'Used in: Leads Board', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Step-by-step stages from New Inquiry to Won or Lost.' },
      { key: 'industries', label: 'Industry Sectors', singular: 'Industry Sector', icon: '🏢', usedIn: 'Used in: Add Lead', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Client business types (Schools, IT Companies, Hospitals, Factories).' },
      { key: 'lost_reasons', label: 'Lost Reasons', singular: 'Lost Reason', icon: '❌', usedIn: 'Used in: Lead Profile', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Reasons recorded when a deal is lost (Price too high, Delayed delivery).' },
      { key: 'whatsapp_templates', label: 'WhatsApp Templates', singular: 'WhatsApp Message Template', icon: '💬', usedIn: 'Used in: Leads & Quotes', setupHint: 'Customize Anytime', isActionNeeded: false, description: 'Ready-made WhatsApp message drafts for quick client follow-ups.' },
      { key: 'email_templates', label: 'Email Templates', singular: 'Email Template', icon: '✉️', usedIn: 'Used in: Leads, Quotes & Orders', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'HTML/Text email drafts with merge tags for quotations, catalogs, and reorder reminders.' },
    ],
  },
  {
    id: 'products',
    label: '2. Products & Pricing',
    icon: '📦',
    tables: [
      { key: 'categories', label: 'Product Categories', singular: 'Product Category', icon: '📁', dedicatedUrl: '/products/categories', usedIn: 'Used in: Add Product & Leads', setupHint: 'Managed in Categories Page', isActionNeeded: false, description: 'Product groups and subcategories. Each category controls how Add Product behaves.' },
      { key: 'brands', label: 'Brands', singular: 'Brand', icon: '🏢', usedIn: 'Used in: Add Product & Website Filters', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Corporate gifting brands (Unique World, Milton, Wildcraft, boAt, Parker, etc.).' },
      { key: 'sizes', label: 'Sizes & Capacities', singular: 'Size / Capacity', icon: '📏', usedIn: 'Used in: Product Variants', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Apparel sizes (S, M, L, XL) plus Bottle capacities (500ML, 1L) and Diary formats (A5, A4).' },
      { key: 'colors', label: 'Color Swatches', singular: 'Color Swatch', icon: '🎨', usedIn: 'Used in: Product Variants', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Standard product colors with HEX codes.' },
      { key: 'fabrics', label: 'Fabrics & Materials', singular: 'Fabric Specification', icon: '🧵', usedIn: 'Used in: Apparel & Bags', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Textile fabrics, GSM weights, and compositions (only shown for Apparel/Bags).' },
      { key: 'uoms', label: 'Units (UOM)', singular: 'Unit of Measure', icon: '⚖️', usedIn: 'Used in: Add Product & Quotes', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'How items are counted and billed (PCS, SET, BOX, PAIR).' },
      { key: 'customization_options', label: 'Branding Types', singular: 'Branding Type', icon: '✨', dedicatedUrl: '/customization-options', usedIn: 'Used in: Quotations', setupHint: 'Managed in Branding Options', isActionNeeded: false, description: 'Logo printing/branding methods with default setup and per-piece rates.' },
      { key: 'print_positions', label: 'Logo Positions', singular: 'Print Position', icon: '📍', usedIn: 'Used in: Quotations & Orders', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Where the logo goes (Left Chest, Front Pocket, Center Laser Engrave).' },
      { key: 'tax_slabs', label: 'HSN & GST Slabs', singular: 'HSN Tax Slab', icon: '🏷️', usedIn: 'Used in: Add Product', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Standard HSN codes and GST % presets for quick product setup.' },
    ],
  },
  {
    id: 'operations',
    label: '3. Production & Dispatch',
    icon: '🏭',
    tables: [
      { key: 'production_stages', label: 'Production Stages', singular: 'Production Stage', icon: '⚙️', usedIn: 'Used in: Orders 360°', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Workflow steps tracked on every custom order (Cutting, Printing, QC, Packing).' },
      { key: 'vendors', label: 'Job-Work Vendors', singular: 'Vendor / Job-Worker', icon: '🤝', usedIn: 'Used in: Orders Production Tab', setupHint: 'Add Your Own Vendors', isActionNeeded: true, description: 'Your outsourced screen printers, embroiderers, and suppliers.' },
      { key: 'dispatch_methods', label: 'Couriers & Dispatch', singular: 'Courier / Freight Partner', icon: '🚚', usedIn: 'Used in: Quotations & Challans', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Courier and transport partners (Blue Dart, DTDC, Porter, Self-Delivery).' },
      { key: 'packaging_types', label: 'Packaging Types', singular: 'Packaging Specification', icon: '📦', usedIn: 'Used in: Delivery Challans', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Cartons, polybags, and rigid gift boxes used during dispatch.' },
      { key: 'warehouses', label: 'Warehouses', singular: 'Warehouse Location', icon: '🏬', usedIn: 'Used in: Delivery Challans', setupHint: 'Verify Your Locations', isActionNeeded: true, description: 'Your godowns or offices from where goods are dispatched.' },
      { key: 'sample_statuses', label: 'Sample Stages', singular: 'Sample Lifecycle Stage', icon: '🧪', usedIn: 'Used in: Sample Tracking', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Tracking states for pre-production physical samples.' },
    ],
  },
  {
    id: 'billing',
    label: '4. Billing & Banking',
    icon: '💳',
    tables: [
      { key: 'bank_accounts', label: 'Company Bank A/Cs', singular: 'Company Bank Account', icon: '🏦', usedIn: 'Used in: Quotation PDFs & Receipts', setupHint: 'Verify Your Bank Details', isActionNeeded: true, description: 'Your company bank accounts printed on official Quotations and Payment Receipts.' },
      { key: 'payment_modes', label: 'Payment Modes', singular: 'Payment Mode', icon: '💳', usedIn: 'Used in: Quotations & Order Payments', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Accepted payment methods (NEFT/RTGS, UPI, Cheque, Cash).' },
      { key: 'terms_presets', label: 'Terms & Conditions', singular: 'Terms Preset', icon: '📜', usedIn: 'Used in: Quotations', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Ready-made commercial terms templates for quotations.' },
      { key: 'document_types', label: 'Document Types', singular: 'Document Type', icon: '📄', usedIn: 'Used in: Compliance', setupHint: 'Pre-configured — Edit if needed', isActionNeeded: false, description: 'Standard B2B document labels (PO Copy, GST Certificate, Delivery Challan).' },
    ],
  },
];

const currentPillar = computed(() => {
  return pillars.find(p => p.id === activePillar.value) || pillars[0];
});

const currentTableConfig = computed(() => {
  return currentPillar.value.tables.find(t => t.key === activeTableKey.value) || currentPillar.value.tables[0];
});

const selectPillar = (pillarId) => {
  activePillar.value = pillarId;
  const targetPillar = pillars.find(p => p.id === pillarId);
  if (targetPillar && targetPillar.tables.length > 0) {
    activeTableKey.value = targetPillar.tables[0].key;
  }
};

const getItems = (key) => {
  return props.masters[key] || [];
};

const filteredItems = computed(() => {
  const items = getItems(activeTableKey.value);
  if (!searchQuery.value) return items;
  const q = searchQuery.value.toLowerCase();

  return items.filter(item => {
    const name = (item.name || item.title || item.hsn_code || item.vendor_code || item.reason || '').toLowerCase();
    const details = (item.description || item.code || item.city || item.service_type || '').toLowerCase();
    return name.includes(q) || details.includes(q);
  });
});

const modalForm = useForm({
  name: '',
  title: '',
  reason: '',
  code: '',
  gsm: '',
  composition: '',
  suitable_for: '',
  category_type: 'apparel_adult',
  chest_size_inches: null,
  hex_code: '#001F3F',
  is_fractional: false,
  applicable_category: 'apparel',
  max_print_width_cm: null,
  max_print_height_cm: null,
  stage_code: '',
  color_tag: 'sky',
  is_mandatory: true,
  vendor_code: '',
  service_type: 'screen_printing',
  contact_person: '',
  phone: '',
  email: '',
  gstin: '',
  city: 'Pune',
  address: '',
  payment_terms_days: 0,
  cost_per_unit: 0,
  hsn_code: '',
  gst_rate: 18,
  description: '',
  bank_name: '',
  account_title: '',
  account_holder_name: 'Unique World',
  account_number: '',
  ifsc_code: '',
  branch_name: '',
  upi_id: '',
  is_primary: false,
  meta_template_name: '',
  meta_language: 'en',
  meta_category: 'UTILITY',
  meta_status: 'pending',
  template_body: '',
  terms_content: '',
  is_default: false,
  sort_order: 1,
  is_active: true,
});

const openCreateModal = () => {
  isEditing.value = false;
  currentItem.value = null;
  modalForm.clearErrors();
  modalForm.reset();
  modalForm.is_active = true;
  modalForm.hex_code = '#001F3F';
  modalForm.gst_rate = 18;
  showModal.value = true;
};

const openEditModal = (item) => {
  isEditing.value = true;
  currentItem.value = item;
  modalForm.clearErrors();
  modalForm.reset();

  Object.keys(item).forEach(k => {
    if (k in modalForm) {
      modalForm[k] = item[k];
    }
  });

  if (item.is_active !== undefined) {
    modalForm.is_active = Boolean(item.is_active !== 0 && item.is_active !== false);
  }
  showModal.value = true;
};

const getPrimaryLabel = () => {
  switch (activeTableKey.value) {
    case 'tax_slabs': return 'HSN Code *';
    case 'bank_accounts': return 'Account Title *';
    case 'vendors': return 'Vendor / Firm Name *';
    case 'whatsapp_templates':
    case 'terms_presets': return 'Preset Title *';
    case 'sizes': return 'Size Display Name *';
    case 'warehouses': return 'Warehouse Facility Name *';
    default: return `${currentTableConfig.value.singular} Name *`;
  }
};

const getPrimaryPlaceholder = () => {
  switch (activeTableKey.value) {
    case 'brands': return 'Milton';
    case 'fabrics': return '100% Super Combed Bio-Wash';
    case 'sizes': return 'Large (42 Chest)';
    case 'colors': return 'Navy Blue';
    case 'tax_slabs': return '6105';
    case 'bank_accounts': return 'HDFC Current A/C (Billing)';
    case 'vendors': return 'Om Screen Art Printers';
    case 'whatsapp_templates': return 'Lead Welcome Message';
    case 'email_templates': return 'Quotation Proposal Email';
    case 'terms_presets': return 'Standard Apparel Terms';
    default: return 'Name';
  }
};

const submitForm = () => {
  const endpoint = `/masters/${activeTableKey.value}` + (isEditing.value ? `/${currentItem.value.id}` : '');

  if (isEditing.value) {
    modalForm.put(endpoint, {
      onSuccess: () => {
        showModal.value = false;
        currentItem.value = null;
      },
    });
  } else {
    modalForm.post(endpoint, {
      onSuccess: () => {
        showModal.value = false;
        modalForm.reset();
      },
    });
  }
};

const deleteItem = (item) => {
  const label = item.name || item.title || item.hsn_code || item.vendor_code || item.reason || 'this record';
  if (confirm(`Are you sure you want to delete '${label}'?`)) {
    router.delete(`/masters/${activeTableKey.value}/${item.id}`);
  }
};
</script>
