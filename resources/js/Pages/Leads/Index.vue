<template>
  <AuthenticatedLayout>
    <div class="space-y-6">
      <!-- Header Banner & Work Desk Toggle -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight font-heading">
              Leads Pipeline & Inquiry Desk
            </h1>
            <UiBadge variant="brand" size="sm">Corporate Sales</UiBadge>
          </div>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Track corporate gifting and uniform inquiries, monitor SLA response times (&lt;2h clock), and seamlessly convert inquiries into GST quotations.
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
          <!-- View Toggle (Kanban / Table) -->
          <div class="flex bg-slate-200/80 p-1 rounded-xl shadow-2xs border border-slate-200">
            <button
              type="button"
              @click="viewMode = 'kanban'"
              :class="[
                'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all select-none whitespace-nowrap',
                viewMode === 'kanban'
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900',
              ]"
            >
              <LayoutGrid class="w-3.5 h-3.5" />
              <span>Kanban</span>
            </button>
            <button
              type="button"
              @click="viewMode = 'table'"
              :class="[
                'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all select-none whitespace-nowrap',
                viewMode === 'table'
                  ? 'bg-white text-slate-900 shadow-xs'
                  : 'text-slate-600 hover:text-slate-900',
              ]"
            >
              <List class="w-3.5 h-3.5" />
              <span>List Table</span>
            </button>
          </div>

          <!-- Export CSV Button -->
          <a
            v-if="can('leads', 'export')"
            :href="exportLeadsUrl"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs whitespace-nowrap transition-colors"
          >
            <Download class="w-3.5 h-3.5" />
            <span>Export CSV</span>
          </a>

          <!-- Import CSV Trigger Button -->
          <UiButton v-if="can('leads', 'create')" variant="secondary" size="sm" class="whitespace-nowrap" @click="showImportModal = true">
            <template #prefix><Upload class="w-4 h-4" /></template>
            <span>Import CSV</span>
          </UiButton>

          <!-- Add New Lead Trigger Button -->
          <UiButton v-if="can('leads', 'create')" variant="primary" size="sm" class="whitespace-nowrap" @click="showCreateModal = true">
            <template #prefix><Plus class="w-4 h-4" /></template>
            <span>Add Inbound Lead</span>
          </UiButton>
        </div>
      </div>

      <!-- Filters & Search Toolbar -->
      <UiCard :padding="false">
        <div class="p-3.5 flex flex-col sm:flex-row items-center justify-between gap-3">
          <div class="w-full sm:max-w-md">
            <UiInput
              v-model="searchQuery"
              placeholder="Search by Lead Code, Company, Contact, Product..."
              :prefixIcon="Search"
            />
          </div>

          <div class="flex items-center gap-3 self-end sm:self-auto text-xs text-slate-500 font-medium">
            <div class="flex items-center gap-1.5">
              <span class="text-slate-400">Filter by Priority:</span>
              <button
                type="button"
                @click="priorityFilter = ''"
                :class="['px-2 py-0.5 rounded text-[11px] font-bold transition-all', !priorityFilter ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200']"
              >
                All
              </button>
              <button
                type="button"
                @click="priorityFilter = 'hot'"
                :class="['px-2 py-0.5 rounded text-[11px] font-bold transition-all', priorityFilter === 'hot' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100']"
              >
                🔥 Hot
              </button>
              <button
                type="button"
                @click="priorityFilter = 'warm'"
                :class="['px-2 py-0.5 rounded text-[11px] font-bold transition-all', priorityFilter === 'warm' ? 'bg-amber-500 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100']"
              >
                ☀️ Warm
              </button>
              <button
                type="button"
                @click="priorityFilter = 'cold'"
                :class="['px-2 py-0.5 rounded text-[11px] font-bold transition-all', priorityFilter === 'cold' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200']"
              >
                ❄️ Cold
              </button>
            </div>

            <div class="h-4 w-px bg-slate-200"></div>

            <div class="flex items-center gap-1">
              <span>Total:</span>
              <span class="font-bold text-slate-900 font-heading bg-slate-100 px-2 py-0.5 rounded-md">
                {{ filteredLeads.length }}
              </span>
            </div>

            <button
              type="button"
              @click="showMoreFilters = !showMoreFilters"
              class="px-2.5 py-1 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] whitespace-nowrap"
            >
              {{ showMoreFilters ? '− Hide Filters' : '+ More Filters' }}
            </button>
          </div>
        </div>

        <!-- Expandable Advanced Filters -->
        <div v-if="showMoreFilters" class="px-3.5 pb-3.5 pt-2 border-t border-slate-100 grid grid-cols-2 sm:grid-cols-5 gap-2.5 text-xs">
          <select v-model="sourceFilter" aria-label="Filter by Lead Source" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <option value="">All Sources</option>
            <option v-for="s in sources" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>
          <select v-model="ownerFilter" aria-label="Filter by Executive" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <option value="">All Executives</option>
            <option v-for="o in owners" :key="o.id" :value="o.id">{{ o.name }}</option>
          </select>
          <select v-model="industryFilter" aria-label="Filter by Industry" class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <option value="">All Industries</option>
            <option v-for="ind in industries" :key="ind" :value="ind">{{ ind }}</option>
          </select>
          <input v-model="cityFilter" type="text" placeholder="Filter by City..." class="px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs" />
          <button
            type="button"
            @click="clearAllFilters"
            class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs"
          >
            Reset Filters
          </button>
        </div>
      </UiCard>

      <!-- Mode 1: Dynamic Kanban Board View -->
      <div v-if="viewMode === 'kanban'" class="flex gap-4 overflow-x-auto pb-4 items-start select-none">
        <div
          v-for="col in columns"
          :key="col.id"
          class="w-80 shrink-0 bg-slate-100/80 border border-slate-200/90 rounded-2xl p-3.5 space-y-3"
        >
          <!-- Column Header -->
          <div class="flex items-center justify-between px-1">
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
              <h3 class="font-bold text-xs text-slate-800 uppercase tracking-wider font-heading">
                {{ col.name }}
              </h3>
            </div>
            <span class="px-2 py-0.5 bg-slate-200 text-slate-700 text-[10px] font-bold rounded-full font-mono">
              {{ getLeadsByStatus(col.id).length }}
            </span>
          </div>

          <!-- Lead Cards inside Column -->
          <div class="space-y-2.5">
            <div
              v-for="lead in getLeadsByStatus(col.id)"
              :key="lead.id"
              class="p-4 bg-white border border-slate-200/90 rounded-xl shadow-card hover:shadow-card-hover hover:border-slate-300 transition-all space-y-2.5 group"
            >
              <!-- Card Header: Code & Badges -->
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                  <span class="px-2 py-0.5 bg-emerald-50 text-emerald-800 font-mono text-[10px] font-bold rounded border border-emerald-200/60">
                    {{ lead.lead_code }}
                  </span>
                  <!-- Priority Badge -->
                  <span
                    v-if="lead.lead_priority"
                    :class="[
                      'px-1.5 py-0.5 rounded text-[9px] font-bold border',
                      lead.lead_priority === 'hot' ? 'bg-rose-50 text-rose-700 border-rose-200' :
                      lead.lead_priority === 'warm' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                      'bg-slate-50 text-slate-600 border-slate-200'
                    ]"
                  >
                    {{ lead.lead_priority === 'hot' ? '🔥 Hot' : lead.lead_priority === 'warm' ? '☀️ Warm' : '❄️ Cold' }}
                  </span>
                </div>

                <UiBadge
                  v-if="lead.sla_breached_at"
                  variant="danger"
                  size="xs"
                  dot
                  title="Touched after 2h SLA boundary"
                >
                  SLA Alert
                </UiBadge>
                <span v-else class="text-[10px] text-slate-400 font-medium">Active</span>
              </div>

              <!-- Card Body: Company & Contact -->
              <div>
                <div class="flex items-start justify-between gap-1">
                  <Link
                    :href="`/leads/${lead.id}`"
                    class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-emerald-600 transition-colors block truncate font-heading"
                  >
                    {{ lead.company_name || lead.contact_name }}
                  </Link>
                  <span v-if="lead.industry" class="shrink-0 text-[9px] font-semibold text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">
                    {{ lead.industry }}
                  </span>
                </div>

                <p class="text-[11px] text-slate-500 truncate mt-0.5">
                  <span class="font-medium text-slate-700">{{ lead.contact_name }}</span>
                  <span v-if="lead.designation" class="text-slate-400"> ({{ lead.designation }})</span>
                </p>
              </div>

              <!-- Inquired Product Tag -->
              <div v-if="lead.product_category_inquiry" class="p-1.5 bg-slate-50 border border-slate-100 rounded-lg flex items-center justify-between text-[10px]">
                <span class="font-medium text-slate-700 truncate">📦 {{ lead.product_category_inquiry }}</span>
                <span v-if="lead.moq" class="font-bold text-slate-900 font-mono shrink-0 ml-1">{{ lead.moq }} pcs</span>
              </div>

              <!-- Card Footer: Budget & Fast Actions -->
              <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-[11px]">
                <div>
                  <span class="text-[9px] text-slate-400 block uppercase tracking-wider font-semibold">Est. Value</span>
                  <span class="font-bold text-slate-900 font-heading">
                    ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
                  </span>
                </div>

                <div class="flex items-center gap-1.5">
                  <!-- Quick WhatsApp -->
                  <a
                    :href="getWhatsAppLink(lead)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 hover:text-emerald-700 border border-slate-200 transition-all"
                    title="Chat on WhatsApp"
                  >
                    <MessageSquare class="w-3.5 h-3.5" />
                  </a>

                  <!-- Quick Generate Quotation Bridge -->
                  <Link
                    :href="`/quotations/create?lead_id=${lead.id}`"
                    class="px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-[10px] border border-emerald-200 transition-all inline-flex items-center gap-1"
                    title="Generate GST Quotation"
                  >
                    <span>Quote</span>
                    <ArrowRight class="w-3 h-3" />
                  </Link>

                  <!-- 360 View -->
                  <Link
                    :href="`/leads/${lead.id}`"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-800 hover:bg-slate-100 transition-all"
                    title="View 360 Profile"
                  >
                    <ExternalLink class="w-3.5 h-3.5" />
                  </Link>
                </div>
              </div>

              <!-- Quick 1-Click Stage Move -->
              <div class="pt-1.5">
                <select
                  :value="lead.status_id"
                  @change="quickChangeStage(lead.id, $event.target.value)"
                  class="w-full px-2 py-1 text-[10px] font-semibold bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:border-emerald-500"
                  title="Move lead stage"
                >
                  <option v-for="st in columns" :key="st.id" :value="st.id">
                    Move to: {{ st.name }}
                  </option>
                </select>
              </div>
            </div>

            <!-- Empty Column State -->
            <div
              v-if="getLeadsByStatus(col.id).length === 0"
              class="text-center py-8 text-slate-400 text-xs italic bg-white/50 border border-dashed border-slate-200 rounded-xl"
            >
              No leads in this stage
            </div>
          </div>
        </div>
      </div>

      <!-- Mode 2: Dynamic Table List View -->
      <div v-else>
        <UiCard :padding="false">
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider font-heading">
                <tr>
                  <th class="px-6 py-3.5">Lead Code & Company</th>
                  <th class="px-6 py-3.5">Contact Person</th>
                  <th class="px-6 py-3.5">Inquiry & Quantity</th>
                  <th class="px-6 py-3.5">Priority & Source</th>
                  <th class="px-6 py-3.5">Stage Status</th>
                  <th class="px-6 py-3.5">Est. Budget</th>
                  <th class="px-6 py-3.5 text-right">Actions</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-medium text-slate-800">
                <tr
                  v-for="lead in filteredLeads"
                  :key="lead.id"
                  class="hover:bg-slate-50/80 transition-colors"
                >
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-2">
                      <span class="font-mono text-emerald-800 text-[10px] font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                        {{ lead.lead_code }}
                      </span>
                      <span v-if="lead.industry" class="text-[9px] text-slate-400 bg-slate-100 px-1.5 py-0.2 rounded">
                        {{ lead.industry }}
                      </span>
                    </div>
                    <Link
                      :href="`/leads/${lead.id}`"
                      class="font-bold text-slate-900 hover:text-emerald-600 transition-colors block mt-1 font-heading text-xs sm:text-sm"
                    >
                      {{ lead.company_name || lead.contact_name }}
                    </Link>
                    <p v-if="lead.city" class="text-[10px] text-slate-400 mt-0.5">
                      {{ lead.city }}<span v-if="lead.pincode"> - {{ lead.pincode }}</span>
                    </p>
                  </td>

                  <td class="px-6 py-4">
                    <div class="font-bold text-slate-900">{{ lead.contact_name }}</div>
                    <div v-if="lead.designation" class="text-[10px] text-slate-500">{{ lead.designation }}</div>
                    <div class="flex items-center gap-2 mt-1">
                      <a :href="`tel:${lead.phone}`" class="text-[11px] text-slate-600 hover:text-emerald-700">
                        {{ lead.phone }}
                      </a>
                      <a
                        :href="getWhatsAppLink(lead)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-emerald-600 hover:text-emerald-700 text-[10px] font-bold inline-flex items-center gap-0.5"
                      >
                        <MessageSquare class="w-3 h-3" />
                        <span>WA</span>
                      </a>
                    </div>
                  </td>

                  <td class="px-6 py-4">
                    <div v-if="lead.product_category_inquiry" class="font-semibold text-slate-800">
                      {{ lead.product_category_inquiry }}
                    </div>
                    <div v-else class="text-slate-400 italic">Unspecified</div>
                    <div v-if="lead.moq" class="text-[11px] text-slate-500 font-mono mt-0.5">
                      MOQ: {{ lead.moq }} pcs
                    </div>
                  </td>

                  <td class="px-6 py-4">
                    <div class="flex items-center gap-1.5">
                      <span
                        v-if="lead.lead_priority"
                        :class="[
                          'px-2 py-0.5 rounded text-[10px] font-bold border',
                          lead.lead_priority === 'hot' ? 'bg-rose-50 text-rose-700 border-rose-200' :
                          lead.lead_priority === 'warm' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                          'bg-slate-50 text-slate-600 border-slate-200'
                        ]"
                      >
                        {{ lead.lead_priority === 'hot' ? '🔥 Hot' : lead.lead_priority === 'warm' ? '☀️ Warm' : '❄️ Cold' }}
                      </span>
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">
                      {{ lead.source?.name || 'Direct Inquiry' }}
                    </div>
                  </td>

                  <td class="px-6 py-4">
                    <UiBadge
                      :variant="lead.status?.slug === 'won' ? 'success' : lead.status?.slug === 'lost' ? 'danger' : 'neutral'"
                      size="xs"
                      :dot="Boolean(lead.sla_breached_at)"
                    >
                      {{ lead.status?.name || 'Inquiry' }}
                    </UiBadge>
                  </td>

                  <td class="px-6 py-4 font-bold text-slate-900 font-heading text-xs sm:text-sm">
                    ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
                  </td>

                  <td class="px-6 py-4 text-right">
                    <div class="inline-flex items-center gap-2">
                      <Link :href="`/quotations/create?lead_id=${lead.id}`">
                        <UiButton variant="primary" size="xs">
                          <span>Quote</span>
                          <template #suffix><ArrowRight class="w-3 h-3" /></template>
                        </UiButton>
                      </Link>
                      <Link :href="`/leads/${lead.id}`">
                        <UiButton variant="outline" size="xs">
                          <span>360°</span>
                        </UiButton>
                      </Link>
                    </div>
                  </td>
                </tr>

                <tr v-if="!filteredLeads.length">
                  <td colspan="7" class="text-center py-12 text-slate-400 text-xs italic">
                    No leads found matching your search. Try adjusting the filter.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </UiCard>
      </div>

      <!-- Add New Lead Modal (3 Structured Enterprise Sections) -->
      <UiModal
        v-model="showCreateModal"
        title="Add Inbound Corporate Inquiry"
        subtitle="Capture complete corporate client details, merchandise specs, and initialize SLA clock."
        maxWidth="3xl"
      >
        <form @submit.prevent="submitCreateLead" class="space-y-6">
          <div v-if="Object.keys(form.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
          </div>
          <!-- Section 1: Client & Contact Person -->
          <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-200/70 pb-2.5">
              <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                1
              </div>
              <h3 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                Company & Contact Person Details
              </h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <UiInput
                v-model="form.company_name"
                label="Corporate / Company Trade Name"
                placeholder="e.g. Cummins India Ltd."
                :error="form.errors.company_name"
              />

              <UiSelect
                v-model="form.industry"
                label="Industry Sector"
                :error="form.errors.industry"
              >
                <option value="">-- Select Industry --</option>
                <option v-for="ind in industries" :key="ind" :value="ind">{{ ind }}</option>
              </UiSelect>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <UiInput
                v-model="form.contact_name"
                label="Contact Person Name"
                placeholder="e.g. Rajesh Kumar"
                required
                :error="form.errors.contact_name"
              />

              <UiInput
                v-model="form.designation"
                label="Designation / Department"
                placeholder="e.g. Purchase Manager / HR Head"
                :error="form.errors.designation"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <UiInput
                v-model="form.phone"
                label="Mobile Phone Number"
                placeholder="9822012345"
                required
                :error="form.errors.phone"
                @input="onPhoneInput"
              />

              <div>
                <div class="flex items-center justify-between mb-1">
                  <label class="block text-xs font-semibold text-slate-700 tracking-tight">WhatsApp Number</label>
                  <button
                    type="button"
                    @click="copyPhoneToWhatsApp"
                    class="text-[10px] text-emerald-600 hover:text-emerald-700 font-bold hover:underline"
                  >
                    Same as Phone
                  </button>
                </div>
                <UiInput
                  v-model="form.whatsapp_number"
                  placeholder="9822012345"
                  :error="form.errors.whatsapp_number"
                />
              </div>

              <UiInput
                v-model="form.email"
                type="email"
                label="Corporate Email Address"
                placeholder="procurement@company.com"
                :error="form.errors.email"
              />
            </div>

            <!-- Collapsible Optional Business Address & GSTIN -->
            <div class="pt-1">
              <button
                type="button"
                @click="showOptionalAddress = !showOptionalAddress"
                class="text-[11px] font-bold text-sky-700 hover:underline flex items-center gap-1"
              >
                <span>{{ showOptionalAddress ? '− Hide' : '+ Add' }} GSTIN, Address & Alternate Phone (Optional)</span>
              </button>

              <div v-if="showOptionalAddress" class="mt-3 space-y-3 pt-3 border-t border-slate-200/80">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <UiInput
                    v-model="form.alternate_phone"
                    label="Alternate Phone / Landline"
                    placeholder="020-25412345"
                    :error="form.errors.alternate_phone"
                  />
                  <UiInput
                    v-model="form.gst_number"
                    label="GSTIN (15 Digits)"
                    placeholder="27ABCDE1234F1Z5"
                    :error="form.errors.gst_number"
                    maxlength="15"
                    class="uppercase"
                  />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                  <div class="sm:col-span-2">
                    <UiInput
                      v-model="form.address"
                      label="Office / Factory Address"
                      placeholder="e.g. Plot 45, MIDC Bhosari"
                      :error="form.errors.address"
                    />
                  </div>
                  <div class="grid grid-cols-2 gap-2">
                    <UiInput
                      v-model="form.city"
                      label="City"
                      placeholder="Pune"
                      :error="form.errors.city"
                    />
                    <UiInput
                      v-model="form.pincode"
                      label="Pincode"
                      placeholder="411026"
                      :error="form.errors.pincode"
                    />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Section 2: Merchandise & Customization Requirements -->
          <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5">
              <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                  2
                </div>
                <h3 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                  Inquired Merchandise Products / Packages
                </h3>
              </div>
              <button
                type="button"
                @click="addItemRow"
                class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-lg text-xs font-bold font-heading transition-all"
              >
                <Plus class="w-3.5 h-3.5" />
                <span>Add Product</span>
              </button>
            </div>

            <!-- Multi-Product Repeater Rows -->
            <div class="space-y-3">
              <div
                v-for="(it, idx) in form.items"
                :key="idx"
                class="p-3 bg-white border border-slate-200 rounded-xl space-y-2.5 shadow-2xs"
              >
                <div class="flex items-center justify-between">
                  <span class="text-[11px] font-bold text-slate-700 font-heading">
                    Item #{{ idx + 1 }}
                  </span>
                  <button
                    v-if="form.items.length > 1"
                    type="button"
                    @click="removeItemRow(idx)"
                    class="text-rose-500 hover:text-rose-700 text-[11px] font-semibold"
                  >
                    Remove
                  </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-xs">
                  <div class="sm:col-span-6">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Product Name / Type *</label>
                    <input
                      v-model="it.item_name"
                      type="text"
                      required
                      placeholder="e.g. 220 GSM Polo T-Shirts / Executive Laptop Backpack"
                      class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-emerald-500"
                    />
                  </div>

                  <div class="sm:col-span-3">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Target Qty (MOQ) *</label>
                    <input
                      v-model.number="it.quantity"
                      type="number"
                      min="1"
                      required
                      class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-emerald-500 font-bold"
                    />
                  </div>

                  <div class="sm:col-span-3">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-0.5">Target Budget (₹/pc)</label>
                    <input
                      v-model.number="it.target_budget"
                      type="number"
                      step="0.01"
                      placeholder="e.g. 350.00"
                      class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:border-emerald-500"
                    />
                  </div>

                  <div class="sm:col-span-12">
                    <input
                      v-model="it.specifications"
                      type="text"
                      placeholder="Specific requirements (e.g. Left chest embroidery, Navy Blue shade, required in 2 weeks)"
                      class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-600 focus:bg-white focus:border-emerald-500 text-[11px]"
                    />
                  </div>
                </div>
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-700 tracking-tight mb-1">
                General Notes & Event Details
              </label>
              <textarea
                v-model="form.requirement_description"
                rows="2"
                placeholder="e.g. Annual corporate conference on 15th next month. Client needs samples prior to production."
                class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all placeholder:text-slate-400"
              ></textarea>
              <p v-if="form.errors.requirement_description" class="text-[11px] text-rose-600 font-medium mt-1">
                • {{ form.errors.requirement_description }}
              </p>
            </div>
          </div>

          <!-- Section 3: Commercials & Pipeline Settings -->
          <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-200/70 pb-2.5">
              <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                3
              </div>
              <h3 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                Commercial Budget & Pipeline Tracking
              </h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <UiInput
                v-model.number="form.estimated_value"
                type="number"
                step="0.01"
                label="Estimated Budget (₹)"
                placeholder="45000"
                :error="form.errors.estimated_value"
              />

              <!-- Lead Priority Segment -->
              <div class="space-y-1">
                <label class="block text-xs font-semibold text-slate-700 tracking-tight">Lead Priority</label>
                <div class="grid grid-cols-3 gap-1 bg-slate-200/60 p-1 rounded-xl">
                  <button
                    type="button"
                    @click="form.lead_priority = 'hot'"
                    :class="[
                      'py-1.5 rounded-lg text-xs font-bold transition-all',
                      form.lead_priority === 'hot' ? 'bg-rose-600 text-white shadow-2xs' : 'text-slate-600 hover:text-rose-700'
                    ]"
                  >
                    🔥 Hot
                  </button>
                  <button
                    type="button"
                    @click="form.lead_priority = 'warm'"
                    :class="[
                      'py-1.5 rounded-lg text-xs font-bold transition-all',
                      form.lead_priority === 'warm' ? 'bg-amber-500 text-white shadow-2xs' : 'text-slate-600 hover:text-amber-700'
                    ]"
                  >
                    ☀️ Warm
                  </button>
                  <button
                    type="button"
                    @click="form.lead_priority = 'cold'"
                    :class="[
                      'py-1.5 rounded-lg text-xs font-bold transition-all',
                      form.lead_priority === 'cold' ? 'bg-slate-700 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900'
                    ]"
                  >
                    ❄️ Cold
                  </button>
                </div>
              </div>

              <UiSelect
                v-model="form.source_id"
                label="Lead Source Channel"
                required
                :error="form.errors.source_id"
              >
                <option v-for="s in sources" :key="s.id" :value="s.id">{{ s.name }}</option>
              </UiSelect>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
              <UiSelect
                v-model="form.status_id"
                label="Initial Pipeline Stage"
                required
                :error="form.errors.status_id"
              >
                <option v-for="col in columns" :key="col.id" :value="col.id">{{ col.name }}</option>
              </UiSelect>

              <div class="pt-5">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                  <input
                    v-model="form.is_existing_customer"
                    type="checkbox"
                    class="rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 w-4 h-4"
                  />
                  <span class="text-xs font-semibold text-slate-700">Existing Unique World Client</span>
                </label>
                <p class="text-[10px] text-slate-400 mt-0.5 ml-6">Check if company has previous order history</p>
              </div>
            </div>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showCreateModal = false">
            Cancel
          </UiButton>
          <UiButton
            variant="primary"
            size="sm"
            :loading="form.processing"
            @click="submitCreateLead"
          >
            Create Lead & Start SLA
          </UiButton>
        </template>
      </UiModal>

      <ImportLeadsModal
        :show="showImportModal"
        :sources="sources"
        :columns="columns"
        @close="showImportModal = false"
        @imported="onLeadsImported"
      />
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useForm, Link, router } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';
import {
  LayoutGrid,
  List,
  Plus,
  Search,
  ArrowRight,
  ExternalLink,
  MessageSquare,
  Upload,
  Download,
} from 'lucide-vue-next';

const { can } = usePermissions();
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';
import ImportLeadsModal from '@/Components/Leads/ImportLeadsModal.vue';

const props = defineProps({
  leads: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
  sources: { type: Array, default: () => [] },
  industries: { type: Array, default: () => [] },
  productCategories: { type: Array, default: () => [] },
  owners: { type: Array, default: () => [] },
});

const viewMode = ref('kanban');
const searchQuery = ref('');
const priorityFilter = ref('');
const sourceFilter = ref('');
const ownerFilter = ref('');
const industryFilter = ref('');
const cityFilter = ref('');
const showMoreFilters = ref(false);
const showCreateModal = ref(false);
const showImportModal = ref(false);
const showOptionalAddress = ref(false);

const exportLeadsUrl = computed(() => {
  const params = new URLSearchParams();
  if (sourceFilter.value) params.set('source_id', String(sourceFilter.value));
  if (ownerFilter.value) params.set('owner_id', String(ownerFilter.value));
  if (priorityFilter.value) params.set('priority', priorityFilter.value);
  if (industryFilter.value) params.set('industry', industryFilter.value);
  if (cityFilter.value) params.set('city', cityFilter.value);
  const qs = params.toString();
  return qs ? `/leads/export?${qs}` : '/leads/export';
});

const clearAllFilters = () => {
  searchQuery.value = '';
  priorityFilter.value = '';
  sourceFilter.value = '';
  ownerFilter.value = '';
  industryFilter.value = '';
  cityFilter.value = '';
};

const onLeadsImported = () => {
  router.reload({ only: ['leads'] });
};

const quickChangeStage = (leadId, statusId) => {
  router.post(`/leads/${leadId}/status`, { status_id: Number(statusId) }, { preserveScroll: true });
};

const form = useForm({
  contact_name: '',
  designation: '',
  company_name: '',
  phone: '',
  alternate_phone: '',
  whatsapp_number: '',
  email: '',
  gst_number: '',
  address: '',
  city: 'Pune',
  state_code: '27',
  pincode: '',
  industry: 'Corporate Office',
  product_category_inquiry: 'Corporate T-Shirts',
  moq: 50,
  requirement_description: '',
  estimated_value: '',
  lead_priority: 'warm',
  source_id: props.sources[0]?.id || 1,
  status_id: props.columns[0]?.id || 1,
  is_existing_customer: false,
  items: [
    { item_name: 'Corporate Polo T-Shirts', quantity: 50, target_budget: null, specifications: '' },
  ],
});

const addItemRow = () => {
  form.items.push({ item_name: '', quantity: 50, target_budget: null, specifications: '' });
};

const removeItemRow = (idx) => {
  if (form.items.length > 1) {
    form.items.splice(idx, 1);
  }
};

const onPhoneInput = (val) => {
  if (!form.whatsapp_number) {
    form.whatsapp_number = form.phone;
  }
};

const copyPhoneToWhatsApp = () => {
  form.whatsapp_number = form.phone;
};

const getWhatsAppLink = (lead) => {
  const num = (lead.whatsapp_number || lead.phone || '').replace(/[^0-9]/g, '');
  const cleanNum = num.length === 10 ? `91${num}` : num;
  const msg = encodeURIComponent(`Hello ${lead.contact_name}, greetings from Unique World! Regarding your corporate merchandise inquiry...`);
  return `https://wa.me/${cleanNum}?text=${msg}`;
};

const getLeadsByStatus = (statusId) => {
  return filteredLeads.value.filter((lead) => lead.status_id === statusId);
};

const filteredLeads = computed(() => {
  let list = props.leads;

  if (priorityFilter.value) {
    list = list.filter((l) => l.lead_priority === priorityFilter.value);
  }
  if (sourceFilter.value) {
    list = list.filter((l) => Number(l.source_id) === Number(sourceFilter.value));
  }
  if (ownerFilter.value) {
    list = list.filter((l) => Number(l.owner_id) === Number(ownerFilter.value));
  }
  if (industryFilter.value) {
    list = list.filter((l) => l.industry === industryFilter.value);
  }
  if (cityFilter.value) {
    const c = cityFilter.value.toLowerCase();
    list = list.filter((l) => l.city && l.city.toLowerCase().includes(c));
  }

  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase();
    list = list.filter(
      (l) =>
        l.lead_code.toLowerCase().includes(q) ||
        (l.company_name && l.company_name.toLowerCase().includes(q)) ||
        l.contact_name.toLowerCase().includes(q) ||
        (l.product_category_inquiry && l.product_category_inquiry.toLowerCase().includes(q)) ||
        (l.industry && l.industry.toLowerCase().includes(q))
    );
  }

  return list;
});

const submitCreateLead = () => {
  form.post('/leads', {
    onSuccess: () => {
      showCreateModal.value = false;
      form.reset();
    },
  });
};
</script>
