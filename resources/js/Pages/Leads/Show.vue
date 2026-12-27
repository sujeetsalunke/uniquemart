<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-6xl mx-auto">
      <!-- Top Action Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <Link href="/leads" class="text-xs text-slate-500 hover:text-slate-900 font-bold inline-flex items-center gap-1.5 transition-colors">
          <ArrowLeft class="w-4 h-4" />
          <span>Back to Leads Pipeline</span>
        </Link>

        <!-- Action Buttons Group -->
        <div class="flex flex-wrap items-center gap-2">
          <EmailCenterHistoryLink type="lead" :id="lead.id" />
          <!-- WhatsApp Quick Chat (Pillar 8 Dynamic Template) -->
          <div class="inline-flex items-center rounded-xl border border-emerald-300 bg-emerald-50 shadow-2xs overflow-hidden">
            <a
              :href="whatsappUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition-all"
            >
              <MessageSquare class="w-3.5 h-3.5 text-emerald-600" />
              <span>Chat on WhatsApp</span>
            </a>
            <select
              v-if="whatsappTemplates && whatsappTemplates.length > 1"
              v-model="selectedTemplateCode"
              class="border-l border-emerald-200 bg-emerald-100/60 px-2 py-1.5 text-[11px] font-semibold text-emerald-900 focus:outline-none"
              title="Select WhatsApp Template"
            >
              <option v-for="t in whatsappTemplates" :key="t.id" :value="t.code">
                {{ t.title }}
              </option>
            </select>
          </div>

          <!-- Send Email Trigger -->
          <button
            v-if="can('email', 'create')"
            type="button"
            @click="showEmailModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs shadow-sm transition-all"
          >
            <span>✉️ Send Email</span>
          </button>

          <!-- Generate Quotation Bridge (Primary CTA) -->
          <Link
            v-if="can('quotations', 'create')"
            :href="`/quotations/create?lead_id=${lead.id}`"
            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-600/20 transition-all font-heading"
          >
            <FilePlus2 class="w-3.5 h-3.5" />
            <span>Generate Quotation ➔</span>
          </Link>

          <!-- Edit Lead Details Modal Trigger -->
          <UiButton
            v-if="can('leads', 'update')"
            variant="outline"
            size="sm"
            @click="openEditModal"
          >
            <template #prefix><Pencil class="w-3.5 h-3.5 text-slate-500" /></template>
            <span>Edit Lead</span>
          </UiButton>

          <!-- Transfer / Assign Executive -->
          <UiButton
            v-if="can('leads', 'update')"
            variant="outline"
            size="sm"
            @click="openTransferModal"
          >
            <span>Transfer</span>
          </UiButton>

          <UiButton
            v-if="!lead.customer_id && can('leads', 'update')"
            variant="secondary"
            size="sm"
            @click="convertToCustomer"
          >
            <template #prefix><Building2 class="w-4 h-4" /></template>
            <span>Convert to Customer</span>
          </UiButton>

          <UiButton
            v-if="can('leads', 'update')"
            variant="outline"
            size="sm"
            @click="showFollowupModal = true"
          >
            <template #prefix><CalendarPlus class="w-4 h-4" /></template>
            <span>Schedule Follow-up</span>
          </UiButton>

          <UiButton
            v-if="can('leads', 'update')"
            variant="dark"
            size="sm"
            @click="showNoteModal = true"
          >
            <template #prefix><FileText class="w-4 h-4" /></template>
            <span>Log Call Note</span>
          </UiButton>

          <UiButton
            v-if="can('leads', 'update')"
            variant="ghost"
            size="sm"
            @click="showMergeModal = true"
            title="Merge duplicate leads"
          >
            <GitMerge class="w-4 h-4 text-slate-500" />
          </UiButton>

          <UiButton
            v-if="can('leads', 'delete')"
            variant="ghost"
            size="sm"
            @click="deleteLead"
            title="Archive / Delete Lead"
          >
            <Trash2 class="w-4 h-4 text-rose-500" />
          </UiButton>
        </div>
      </div>

      <!-- Lead Details Banner Card -->
      <UiCard :padding="false">
        <div class="p-6 border-b border-slate-100">
          <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
              <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-emerald-800 font-extrabold text-xs bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                  {{ lead.lead_code }}
                </span>

                <!-- Priority Badge -->
                <span
                  v-if="lead.lead_priority"
                  :class="[
                    'px-2.5 py-1 rounded-lg text-xs font-bold border font-heading inline-flex items-center gap-1',
                    lead.lead_priority === 'hot' ? 'bg-rose-50 text-rose-700 border-rose-200' :
                    lead.lead_priority === 'warm' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                    'bg-slate-50 text-slate-600 border-slate-200'
                  ]"
                >
                  {{ lead.lead_priority === 'hot' ? '🔥 Hot Lead (High Urgency)' : lead.lead_priority === 'warm' ? '☀️ Warm Lead (Active Interest)' : '❄️ Cold Lead (Follow-up)' }}
                </span>

                <!-- Industry Badge -->
                <span v-if="lead.industry" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                  🏢 {{ lead.industry }}
                </span>

                <span v-if="lead.is_sample_request" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                  Sample Requested
                </span>

                <span v-if="lead.utm_source" class="px-2.5 py-1 rounded-lg text-[11px] font-mono bg-sky-50 text-sky-700 border border-sky-200">
                  UTM: {{ lead.utm_source }}{{ lead.utm_campaign ? ` / ${lead.utm_campaign}` : '' }}
                </span>

                <UiBadge v-if="lead.customer_id" variant="purple" size="sm" dot>
                  Converted Customer
                </UiBadge>
                <span v-else-if="lead.is_existing_customer" class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                  Repeat Client
                </span>
              </div>

              <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight font-heading mt-2">
                {{ lead.company_name || lead.contact_name }}
              </h1>

              <p class="text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-1.5">
                <span>Contact Person:</span>
                <span class="font-bold text-slate-900">{{ lead.contact_name }}</span>
                <span v-if="lead.designation" class="text-slate-500 font-medium">({{ lead.designation }})</span>
                <span>•</span>
                <a :href="`tel:${lead.phone}`" class="text-emerald-700 font-semibold hover:underline">
                  {{ lead.phone }}
                </a>
                <button
                  type="button"
                  @click="copyToClipboard(lead.phone, 'phone')"
                  class="p-1 text-slate-400 hover:text-slate-700 text-[10px] inline-flex items-center"
                  title="Copy Phone"
                >
                  <Copy class="w-3 h-3" />
                  <span v-if="copiedField === 'phone'" class="text-emerald-600 font-bold ml-0.5">Copied!</span>
                </button>
              </p>
            </div>

            <!-- Estimated Value & Stage Switcher -->
            <div class="flex items-center gap-4 self-end md:self-auto">
              <div class="text-right">
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider font-heading">Estimated Budget</p>
                <p class="text-xl sm:text-2xl font-extrabold text-slate-900 font-heading">
                  ₹{{ Number(lead.estimated_value || 0).toLocaleString('en-IN') }}
                </p>
              </div>

              <!-- Stage Status Dropdown -->
              <div class="relative">
                <select
                  :value="lead.status_id"
                  aria-label="Lead Pipeline Stage"
                  @change="onStatusChange($event.target.value)"
                  class="px-3.5 py-2.5 bg-emerald-50/80 text-emerald-900 font-bold text-xs rounded-xl border border-emerald-300 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none cursor-pointer shadow-2xs"
                >
                  <option v-for="st in statuses" :key="st.id" :value="st.id">
                    Stage: {{ st.name }}
                  </option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- SLA Breach Alert (if active) -->
        <div v-if="lead.sla_breached_at" class="p-4 bg-rose-50 border-b border-rose-200/80 flex items-center justify-between text-xs">
          <div class="flex items-center gap-2.5 text-rose-900 font-bold">
            <span class="w-2.5 h-2.5 rounded-full bg-rose-600 animate-ping"></span>
            <span>Response SLA Breached (&gt; 2 business hours untouched since intake).</span>
          </div>
          <span class="text-[11px] text-rose-700 font-mono">Breached at {{ lead.sla_breached_at }}</span>
        </div>

        <!-- Metadata Attributes Grid (8 Key Business Attributes) -->
        <div class="p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs bg-slate-50/40">
          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Primary & WhatsApp</p>
            <p class="font-bold text-slate-800 mt-0.5 flex items-center gap-1">
              <span>{{ lead.phone }}</span>
            </p>
            <p v-if="lead.whatsapp_number" class="text-[11px] text-emerald-700 font-semibold mt-0.5 flex items-center gap-1">
              <MessageSquare class="w-3 h-3 text-emerald-600" />
              <span>WA: {{ lead.whatsapp_number }}</span>
            </p>
            <p v-if="lead.alternate_phone" class="text-[10px] text-slate-500 mt-0.5">
              Alt: {{ lead.alternate_phone }}
            </p>
          </div>

          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Email Address</p>
            <p class="font-bold text-slate-800 mt-0.5 truncate">
              <a v-if="lead.email" :href="`mailto:${lead.email}`" class="text-slate-800 hover:text-emerald-700 hover:underline">
                {{ lead.email }}
              </a>
              <span v-else class="text-slate-400 italic">Not provided</span>
            </p>
            <div v-if="lead.gst_number" class="mt-1">
              <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">GSTIN</span>
              <span class="font-mono font-bold text-slate-700 text-[11px] inline-flex items-center gap-1">
                {{ lead.gst_number }}
                <button
                  type="button"
                  @click="copyToClipboard(lead.gst_number, 'gst')"
                  class="p-0.5 text-slate-400 hover:text-slate-700"
                  title="Copy GSTIN"
                >
                  <Copy class="w-3 h-3" />
                  <span v-if="copiedField === 'gst'" class="text-emerald-600 font-bold text-[9px]">Copied!</span>
                </button>
              </span>
            </div>
          </div>

          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Inbound Source & City</p>
            <p class="font-bold text-slate-800 mt-0.5">{{ lead.source?.name || 'Direct Inquiry' }}</p>
            <p class="text-[11px] text-slate-600 mt-0.5">
              {{ lead.city || 'Pune' }}<span v-if="lead.pincode"> - {{ lead.pincode }}</span>
            </p>
            <p v-if="lead.state_code" class="text-[10px] text-slate-400 mt-0.5">
              State Code: {{ lead.state_code }} ({{ lead.state_code === '27' ? 'Maharashtra' : 'Inter-State' }})
            </p>
          </div>

          <div>
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider font-heading">Assigned Sales Owner</p>
            <p class="font-bold text-slate-800 mt-0.5">{{ lead.owner?.name || 'Unassigned' }}</p>
            <p class="text-[10px] text-slate-400 mt-0.5">
              Created: {{ new Date(lead.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }}
            </p>
          </div>
        </div>
      </UiCard>

      <!-- Grid 2 Columns: Merchandise Specifications & Quotations History -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left (6 cols): Merchandise Specifications & Address -->
        <div class="lg:col-span-6 space-y-6">
          <UiCard title="Merchandise Inquired & Requirements" subtitle="Client specs for apparel, gifting, or uniform orders">
            <div class="space-y-4 text-xs">
              <div class="grid grid-cols-2 gap-3 p-3.5 bg-slate-50 border border-slate-200/80 rounded-2xl">
                <div>
                  <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">Product Category</span>
                  <span class="font-bold text-slate-900 text-sm mt-0.5 block">
                    📦 {{ lead.product_category_inquiry || 'Corporate Gifting / Apparel' }}
                  </span>
                </div>
                <div>
                  <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">Quantity (MOQ)</span>
                  <span class="font-bold text-slate-900 text-sm mt-0.5 block font-mono">
                    {{ lead.moq ? `${lead.moq} pcs` : 'Not specified' }}
                  </span>
                </div>
              </div>

              <!-- Inquired Products Breakdown (if multi-item inquiry) -->
              <div v-if="lead.items && lead.items.length > 0" class="space-y-2">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">
                  Inquired Package Line Items ({{ lead.items.length }})
                </span>
                <div class="border border-slate-200/90 rounded-2xl overflow-hidden divide-y divide-slate-100 shadow-2xs">
                  <div
                    v-for="(it, idx) in lead.items"
                    :key="it.id || idx"
                    class="p-3 bg-white hover:bg-slate-50 transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                  >
                    <div>
                      <div class="font-bold text-slate-900 text-xs font-heading">
                        {{ it.item_name }}
                      </div>
                      <div v-if="it.specifications" class="text-[11px] text-slate-500 mt-0.5">
                        {{ it.specifications }}
                      </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                      <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 font-bold font-mono text-[11px] border border-emerald-200">
                        {{ it.quantity }} pcs
                      </span>
                      <span v-if="it.target_budget" class="text-xs font-bold text-slate-800 font-heading">
                        @ ₹{{ Number(it.target_budget).toLocaleString('en-IN') }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Requirement Notes -->
              <div>
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading mb-1">
                  Customization Specifications & Remarks
                </span>
                <div class="p-3.5 bg-emerald-50/40 border border-emerald-100 rounded-2xl text-slate-700 leading-relaxed whitespace-pre-line text-xs font-medium">
                  {{ lead.requirement_description || 'No customization notes recorded yet.' }}
                </div>
              </div>

              <!-- Delivery Address if present -->
              <div v-if="lead.address" class="pt-2 border-t border-slate-100">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading mb-1">
                  Office / Delivery Location
                </span>
                <p class="text-slate-700">
                  {{ lead.address }}
                  <span v-if="lead.city">, {{ lead.city }}</span>
                  <span v-if="lead.pincode"> - {{ lead.pincode }}</span>
                </p>
              </div>
            </div>
          </UiCard>

          <!-- Follow-ups & Call Notes Card -->
          <UiCard title="Follow-up Schedule & Call Notes" :subtitle="`${(lead.followups?.length || 0) + (lead.notes?.length || 0)} interaction logs`">
            <div class="space-y-4 text-xs">
              <!-- Pending Follow-ups -->
              <div v-if="lead.followups && lead.followups.length > 0" class="space-y-2">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">Scheduled Follow-ups</span>
                <div
                  v-for="f in lead.followups"
                  :key="f.id"
                  class="p-3 bg-amber-50/60 border border-amber-200/80 rounded-xl flex items-center justify-between"
                >
                  <div>
                    <div class="font-bold text-slate-900">{{ f.notes || 'Follow-up Call' }}</div>
                    <div class="text-[11px] text-amber-800 font-mono mt-0.5">
                      📅 {{ new Date(f.scheduled_at).toLocaleString('en-IN') }}
                    </div>
                  </div>
                  <span :class="['px-2 py-0.5 rounded text-[10px] font-bold', (f.outcome !== 'pending' || f.completed_at) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800']">
                    {{ (f.outcome !== 'pending' || f.completed_at) ? 'Completed' : 'Pending' }}
                  </span>
                </div>
              </div>

              <!-- Call Notes -->
              <div v-if="lead.notes && lead.notes.length > 0" class="space-y-2 pt-2 border-t border-slate-100">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block font-heading">Call & Meeting Notes</span>
                <div
                  v-for="n in lead.notes"
                  :key="n.id"
                  class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl space-y-1"
                >
                  <p class="text-slate-800 whitespace-pre-line">{{ n.note }}</p>
                  <p class="text-[10px] text-slate-400 font-mono text-right">
                    Logged by {{ n.user?.name || 'Staff' }} • {{ new Date(n.created_at).toLocaleDateString('en-IN') }}
                  </p>
                </div>
              </div>

              <div v-if="(!lead.followups || !lead.followups.length) && (!lead.notes || !lead.notes.length)" class="text-slate-400 italic text-center py-4">
                No follow-ups or call notes logged yet.
              </div>
            </div>
          </UiCard>
        </div>

        <!-- Right (6 cols): Quotations Generated & Activity Stream -->
        <div class="lg:col-span-6 space-y-6">
          <!-- Quotations Card -->
          <UiCard title="Quotations & Commercial Proposals" :subtitle="`${lead.quotations?.length || 0} quotation(s) linked to this lead`">
            <template #actions>
              <Link :href="`/quotations/create?lead_id=${lead.id}`">
                <UiButton variant="primary" size="xs">
                  <template #prefix><Plus class="w-3.5 h-3.5" /></template>
                  <span>New Quote</span>
                </UiButton>
              </Link>
            </template>

            <div class="space-y-3 text-xs">
              <div
                v-for="q in lead.quotations"
                :key="q.id"
                class="p-4 bg-slate-50 hover:bg-slate-100/70 border border-slate-200/90 rounded-2xl transition-all flex items-center justify-between"
              >
                <div>
                  <div class="flex items-center gap-2">
                    <span class="font-mono font-bold text-emerald-800 text-[11px] bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                      {{ q.quotation_number }}
                    </span>
                    <span :class="['px-2 py-0.5 rounded text-[10px] font-bold uppercase', q.customer_acceptance === 'accepted' ? 'bg-emerald-100 text-emerald-800' : q.customer_acceptance === 'sent' ? 'bg-blue-100 text-blue-800' : 'bg-slate-200 text-slate-700']">
                      {{ q.customer_acceptance }}
                    </span>
                  </div>
                  <div class="text-[11px] text-slate-500 mt-1">
                    Valid until: {{ formatDate(q.valid_until) }}
                  </div>
                </div>

                <div class="text-right">
                  <div class="font-black text-slate-900 font-heading text-sm">
                    ₹{{ Number(q.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 }) }}
                  </div>
                  <Link :href="`/quotations/${q.id}`" class="text-emerald-600 hover:underline font-bold text-[11px] inline-flex items-center gap-0.5 mt-0.5">
                    <span>View Quote</span>
                    <ArrowRight class="w-3 h-3" />
                  </Link>
                </div>
              </div>

              <!-- Empty Quotations State with CTA -->
              <div v-if="!lead.quotations || lead.quotations.length === 0" class="text-center py-6 bg-emerald-50/30 border border-dashed border-emerald-200 rounded-2xl p-4 space-y-2">
                <FileText class="w-8 h-8 text-emerald-600 mx-auto opacity-70" />
                <p class="font-bold text-slate-800 text-xs font-heading">No Quotations Created Yet</p>
                <p class="text-slate-500 text-[11px]">Ready to prepare a commercial pricing proposal for this client?</p>
                <Link
                  :href="`/quotations/create?lead_id=${lead.id}`"
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-xs transition-all mt-1"
                >
                  <Plus class="w-3.5 h-3.5" />
                  <span>Generate Quotation for this Lead ➔</span>
                </Link>
              </div>
            </div>
          </UiCard>

          <!-- Lead Attachments Card -->
          <UiCard title="Lead Attachments & Reference Files" :subtitle="`${lead.attachments?.length || 0} file(s) attached`">
            <template #actions>
              <UiButton variant="outline" size="xs" @click="showAttachmentModal = true">
                <template #prefix><Plus class="w-3.5 h-3.5" /></template>
                <span>Upload File</span>
              </UiButton>
            </template>

            <div class="space-y-2.5 text-xs">
              <div
                v-for="att in lead.attachments"
                :key="att.id"
                class="p-3 bg-slate-50 border border-slate-200/80 rounded-xl flex items-center justify-between gap-3"
              >
                <div class="min-w-0">
                  <p class="font-bold text-slate-900 truncate">{{ att.title }}</p>
                  <p class="text-[11px] text-slate-500 truncate">
                    {{ att.file_name }} • Uploaded by {{ att.uploaded_by?.name || 'Team' }}
                  </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <a
                    :href="`/storage/${att.file_path}`"
                    target="_blank"
                    class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-sky-700 font-semibold hover:bg-sky-50"
                  >
                    View
                  </a>
                  <button
                    type="button"
                    @click="deleteAttachment(att.id)"
                    class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"
                    title="Delete Attachment"
                  >
                    <Trash2 class="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              <div v-if="!lead.attachments || lead.attachments.length === 0" class="text-center py-5 text-slate-400 italic text-xs">
                No visiting cards, requirement PDFs, or reference images uploaded yet.
              </div>
            </div>
          </UiCard>

          <!-- 2-Way WhatsApp Conversation Panel -->
          <WhatsappChatPanel
            :phone="lead.whatsapp_number || lead.phone || ''"
            :messages="lead.whatsapp_messages || []"
            :templates="whatsappTemplates"
            :waConfigured="waConfigured"
            :leadId="lead.id"
            :customerId="lead.customer_id"
            :mergeVars="{
              contact_name: lead.contact_name,
              company_name: lead.company_name,
            }"
          />

          <!-- Email History Card -->
          <UiCard v-if="lead.email_logs?.length" title="Email History" :subtitle="`${lead.email_logs.length} email(s) sent`">
            <div class="divide-y divide-slate-100 text-xs">
              <div v-for="log in lead.email_logs" :key="log.id" class="py-2.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="font-bold text-slate-900 truncate">{{ log.subject }}</p>
                  <p class="text-[11px] text-slate-500">To: {{ log.to_email }} • By {{ log.sender?.name || 'System' }}</p>
                </div>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shrink-0', log.status === 'sent' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700']">
                  {{ log.status }}
                </span>
              </div>
            </div>
          </UiCard>

          <!-- Lead Score Breakdown & Drip Nurturing Card -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <UiCard title="Automated Lead Score" :subtitle="`${lead.lead_score ?? 0} / 100 (${(lead.lead_grade || 'cold').toUpperCase()})`">
              <template #actions>
                <button type="button" @click="recalculateLeadScore" class="text-[11px] font-bold text-sky-600 hover:underline">
                  Recalculate
                </button>
              </template>
              <div class="space-y-2 text-xs">
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                  <div
                    :class="['h-full rounded-full transition-all', (lead.lead_score || 0) >= 70 ? 'bg-rose-500' : ((lead.lead_score || 0) >= 40 ? 'bg-amber-500' : 'bg-slate-400')]"
                    :style="{ width: `${Math.min(100, lead.lead_score || 0)}%` }"
                  ></div>
                </div>
                <div v-if="lead.score_breakdown" class="grid grid-cols-2 gap-2 pt-1 text-[11px]">
                  <div class="p-2 rounded-lg bg-slate-50">MOQ: <strong>{{ lead.score_breakdown.moq?.score || 0 }}/25</strong></div>
                  <div class="p-2 rounded-lg bg-slate-50">Budget: <strong>{{ lead.score_breakdown.budget?.score || 0 }}/25</strong></div>
                  <div class="p-2 rounded-lg bg-slate-50">Industry: <strong>{{ lead.score_breakdown.industry_fit?.score || 0 }}/20</strong></div>
                  <div class="p-2 rounded-lg bg-slate-50">Engagement: <strong>{{ lead.score_breakdown.engagement?.score || 0 }}/30</strong></div>
                </div>
              </div>
            </UiCard>

            <UiCard title="Drip Nurturing Sequence" subtitle="Automated multi-step follow-up">
              <div class="space-y-2.5 text-xs">
                <div class="flex items-center gap-2">
                  <select v-model="selectedDripSequenceId" class="flex-1 px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <option value="">-- Enroll in Sequence --</option>
                    <option v-for="seq in dripSequences" :key="seq.id" :value="seq.id">{{ seq.name }}</option>
                  </select>
                  <button
                    type="button"
                    @click="enrollInDrip"
                    :disabled="!selectedDripSequenceId"
                    class="px-3 py-1.5 rounded-xl bg-slate-900 text-white font-bold text-[11px] disabled:opacity-40"
                  >
                    Enroll
                  </button>
                </div>
                <div v-for="enr in lead.drip_enrollments" :key="enr.id" class="p-2 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                  <div>
                    <p class="font-bold text-slate-800">{{ enr.sequence?.name || 'Sequence' }}</p>
                    <p class="text-[10px] text-slate-500">Step {{ enr.current_step_order }} • {{ enr.status }}</p>
                  </div>
                  <button
                    v-if="enr.status === 'active'"
                    type="button"
                    @click="stopDripEnrollment(enr.id)"
                    class="text-[10px] font-bold text-rose-600 hover:underline"
                  >
                    Pause
                  </button>
                </div>
              </div>
            </UiCard>
          </div>

          <!-- 360° Interaction & Activity Timeline Feed -->
          <UiCard title="360° Activity Audit Timeline" :subtitle="`${lead.activities?.length || 0} event(s) recorded`">
            <div class="relative space-y-5 before:absolute before:inset-0 before:left-3.5 before:w-0.5 before:bg-slate-200">
              <div
                v-for="act in lead.activities"
                :key="act.id"
                class="relative flex items-start gap-3 pl-8 group text-xs"
              >
                <!-- Timeline Event Icon Node -->
                <div
                  :class="[
                    'absolute left-1 top-0.5 w-5 h-5 rounded-full flex items-center justify-center ring-4 ring-white shadow-2xs shrink-0',
                    getEventColorClass(act.activity_type),
                  ]"
                >
                  <component :is="getEventIcon(act.activity_type)" class="w-3 h-3" />
                </div>

                <!-- Activity Card Content -->
                <div class="bg-slate-50/80 border border-slate-200/80 rounded-xl p-3 flex-1 shadow-2xs hover:border-slate-300 transition-all">
                  <div class="flex items-center justify-between gap-2 mb-1">
                    <span class="font-bold text-[11px] text-slate-900 tracking-tight font-heading">
                      {{ formatEventType(act.activity_type) }}
                    </span>
                    <span class="text-[9px] text-slate-400 font-mono">{{ formatDateTime(act.created_at) }}</span>
                  </div>
                  <p class="text-[11px] text-slate-700 whitespace-pre-line leading-relaxed">{{ act.description }}</p>
                  <div class="mt-2 pt-1.5 border-t border-slate-200/60 flex items-center justify-between text-[9px] text-slate-400">
                    <span>Action by: <span class="text-slate-700 font-semibold">{{ act.action_by_name }}</span></span>
                  </div>
                </div>
              </div>

              <div v-if="!lead.activities || lead.activities.length === 0" class="pl-8 text-xs text-slate-400 italic py-4">
                No activities recorded yet for this lead journey.
              </div>
            </div>
          </UiCard>
        </div>
      </div>

      <!-- MODALS -->

      <!-- 1. Log Call Note Modal -->
      <UiModal
        v-model="showNoteModal"
        title="Log Call / Interaction Note"
        subtitle="Record notes from phone conversations, meetings, or requirement updates."
        maxWidth="md"
      >
        <form @submit.prevent="submitNote" class="space-y-4">
          <div v-if="Object.keys(noteForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in noteForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Call Summary & Client Remarks *</label>
            <textarea
              v-model="noteForm.note"
              rows="4"
              required
              placeholder="e.g. Discussed budget for 500 custom cotton polo t-shirts. Client requested physical fabric samples by Thursday..."
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
            ></textarea>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showNoteModal = false" :disabled="noteForm.processing">Cancel</UiButton>
          <UiButton variant="primary" size="sm" :loading="noteForm.processing" :disabled="noteForm.processing" @click="submitNote">Save Note & Log Activity</UiButton>
        </template>
      </UiModal>

      <!-- 2. Schedule Follow-up Modal -->
      <UiModal
        v-model="showFollowupModal"
        title="Schedule Next Follow-up Call"
        subtitle="Queue an upcoming telecaller interaction on the work desk."
        maxWidth="md"
      >
        <form @submit.prevent="submitFollowup" class="space-y-4">
          <div v-if="Object.keys(followupForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in followupForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <UiInput
            v-model="followupForm.scheduled_at"
            type="datetime-local"
            label="Follow-up Date & Time"
            required
          />

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Follow-up Objective / Agenda</label>
            <textarea
              v-model="followupForm.notes"
              rows="3"
              placeholder="e.g. Call client to verify logo vector artwork and sizing specs..."
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-3 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600"
            ></textarea>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showFollowupModal = false" :disabled="followupForm.processing">Cancel</UiButton>
          <UiButton variant="primary" size="sm" :loading="followupForm.processing" :disabled="followupForm.processing" @click="submitFollowup">Schedule Call</UiButton>
        </template>
      </UiModal>

      <!-- 3. Merge Duplicate Lead Modal -->
      <UiModal
        v-model="showMergeModal"
        title="Merge Duplicate Lead"
        :subtitle="`Merge duplicate inquiries into primary lead ${lead.lead_code}`"
        maxWidth="md"
      >
        <form @submit.prevent="submitMerge" class="space-y-4">
          <div v-if="Object.keys(mergeForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in mergeForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <UiAlert variant="info" :dismissible="false">
            All activities, follow-ups, call notes, and quotations from the duplicate lead will be safely reassigned to <strong>{{ lead.lead_code }}</strong>.
          </UiAlert>

          <div v-if="!otherLeads.length" class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-500 italic">
            No other leads available to merge into this lead.
          </div>
          <UiSelect
            v-else
            v-model="mergeForm.secondary_lead_id"
            label="Select Duplicate Lead to Merge"
            required
          >
            <option value="" disabled>-- Select Duplicate Lead --</option>
            <option v-for="ol in otherLeads" :key="ol.id" :value="ol.id">
              {{ ol.lead_code }} — {{ ol.company_name || ol.contact_name }}
            </option>
          </UiSelect>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showMergeModal = false" :disabled="mergeForm.processing">Cancel</UiButton>
          <UiButton variant="danger" size="sm" :loading="mergeForm.processing" :disabled="mergeForm.processing || !mergeForm.secondary_lead_id" @click="submitMerge">Confirm & Merge Duplicate</UiButton>
        </template>
      </UiModal>

      <!-- Transfer Lead Modal -->
      <UiModal
        v-model="showTransferModal"
        title="Assign / Transfer Lead"
        :subtitle="`Reassign ${lead.lead_code} to another team executive.`"
        maxWidth="md"
      >
        <form @submit.prevent="submitTransfer" class="space-y-4">
          <div v-if="Object.keys(transferForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in transferForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <UiSelect v-model="transferForm.new_owner_id" label="Assign To Executive *" required>
            <option value="" disabled>-- Choose Team Member --</option>
            <option v-for="u in teamUsers" :key="u.id" :value="u.id">{{ u.name }}</option>
          </UiSelect>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Transfer Reason *</label>
            <input
              v-model="transferForm.transfer_reason"
              type="text"
              required
              placeholder="e.g. Regional handover / Senior follow-up needed"
              class="w-full text-xs rounded-xl border border-slate-200 bg-slate-50 p-2.5 focus:bg-white focus:border-emerald-600"
            />
          </div>
        </form>
        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showTransferModal = false" :disabled="transferForm.processing">Cancel</UiButton>
          <UiButton variant="primary" size="sm" :loading="transferForm.processing" :disabled="transferForm.processing" @click="submitTransfer">Confirm Transfer</UiButton>
        </template>
      </UiModal>

      <!-- Upload Attachment Modal -->
      <UiModal
        v-model="showAttachmentModal"
        title="Upload Lead Attachment"
        :subtitle="`Attach visiting card, specification sheet, or reference image to ${lead.lead_code}.`"
        maxWidth="md"
      >
        <form @submit.prevent="submitAttachment" class="space-y-4">
          <div v-if="Object.keys(attachmentForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in attachmentForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <UiInput v-model="attachmentForm.title" label="Document Title *" required placeholder="e.g. Client Visiting Card / RFQ Sheet" />
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Select File (PDF, Image, Excel, Word — max 10 MB) *</label>
            <input
              type="file"
              accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.csv"
              @input="attachmentForm.file = $event.target.files[0]"
              class="w-full text-xs text-slate-600"
            />
          </div>
        </form>
        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showAttachmentModal = false" :disabled="attachmentForm.processing">Cancel</UiButton>
          <UiButton variant="primary" size="sm" :loading="attachmentForm.processing" :disabled="attachmentForm.processing || !attachmentForm.file" @click="submitAttachment">Upload</UiButton>
        </template>
      </UiModal>

      <!-- Lost Reason Prompt Modal -->
      <UiModal
        v-model="showLostReasonModal"
        title="Select Lost Reason"
        :subtitle="`Please specify why ${lead.lead_code} was marked as Lost.`"
        maxWidth="md"
      >
        <div class="space-y-4">
          <UiSelect v-model="selectedLostReasonId" label="Lost Reason *">
            <option value="" disabled>-- Choose Lost Reason --</option>
            <option v-for="lr in lostReasons" :key="lr.id" :value="lr.id">
              {{ lr.reason }}
            </option>
          </UiSelect>
        </div>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showLostReasonModal = false">Cancel</UiButton>
          <UiButton variant="danger" size="sm" :disabled="lostReasons.length > 0 && !selectedLostReasonId" @click="confirmLostStatus">
            Confirm Lost Stage
          </UiButton>
        </template>
      </UiModal>

      <!-- 4. Edit Lead Details Modal -->
      <UiModal
        v-model="showEditModal"
        title="Edit Corporate Lead Profile"
        :subtitle="`Update business inquiry details for ${lead.lead_code} (${lead.contact_name})`"
        maxWidth="3xl"
      >
        <form @submit.prevent="submitEdit" class="space-y-6">
          <div v-if="Object.keys(editForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in editForm.errors" :key="field">• {{ msg }}</p>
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
                v-model="editForm.company_name"
                label="Corporate / Company Trade Name"
                placeholder="e.g. Cummins India Ltd."
              />

              <UiSelect
                v-model="editForm.industry"
                label="Industry Sector"
              >
                <option value="">-- Select Industry --</option>
                <option v-for="ind in industries" :key="ind" :value="ind">{{ ind }}</option>
              </UiSelect>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <UiInput
                v-model="editForm.contact_name"
                label="Contact Person Name"
                required
              />

              <UiInput
                v-model="editForm.designation"
                label="Designation / Department"
                placeholder="e.g. Purchase Manager / HR Head"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <UiInput
                v-model="editForm.phone"
                label="Mobile Phone Number"
                required
              />

              <UiInput
                v-model="editForm.whatsapp_number"
                label="WhatsApp Number"
              />

              <UiInput
                v-model="editForm.alternate_phone"
                label="Alternate Phone / Landline"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <UiInput
                v-model="editForm.email"
                type="email"
                label="Corporate Email Address"
              />

              <UiInput
                v-model="editForm.gst_number"
                label="GSTIN (15 Digits)"
                maxlength="15"
                class="uppercase"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="sm:col-span-2">
                <UiInput
                  v-model="editForm.address"
                  label="Office / Delivery Address"
                />
              </div>

              <UiInput
                v-model="editForm.pincode"
                label="Pincode"
              />
            </div>
          </div>

          <!-- Section 2: Merchandise Items Repeater -->
          <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-200/70 pb-2.5">
              <div class="flex items-center gap-2">
                <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                  2
                </div>
                <h3 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                  Inquired Merchandise Products / Line Items
                </h3>
              </div>
              <button
                type="button"
                @click="addEditItemRow"
                class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-lg text-xs font-bold font-heading transition-all"
              >
                <Plus class="w-3.5 h-3.5" />
                <span>Add Product</span>
              </button>
            </div>

            <div class="space-y-3">
              <div
                v-for="(it, idx) in editForm.items"
                :key="idx"
                class="p-3 bg-white border border-slate-200 rounded-xl space-y-2.5 shadow-2xs"
              >
                <div class="flex items-center justify-between">
                  <span class="text-[11px] font-bold text-slate-700 font-heading">
                    Item #{{ idx + 1 }}
                  </span>
                  <button
                    v-if="editForm.items.length > 1"
                    type="button"
                    @click="removeEditItemRow(idx)"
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
                Customization & Material Requirements
              </label>
              <textarea
                v-model="editForm.requirement_description"
                rows="2"
                class="w-full text-xs rounded-xl border border-slate-200 bg-white p-2.5 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 transition-all placeholder:text-slate-400"
              ></textarea>
            </div>
          </div>

          <!-- Section 3: Commercials & Priority -->
          <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex items-center gap-2 border-b border-slate-200/70 pb-2.5">
              <div class="w-6 h-6 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-xs">
                3
              </div>
              <h3 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">
                Commercial Budget & Urgency
              </h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <UiInput
                v-model.number="editForm.estimated_value"
                type="number"
                min="0"
                label="Estimated Order Budget (₹)"
              />

              <UiSelect
                v-model="editForm.lead_priority"
                label="Lead Temperature / Priority"
              >
                <option value="hot">🔥 Hot Lead (High Urgency & Budget)</option>
                <option value="warm">☀️ Warm Lead (Active Inquiry)</option>
                <option value="cold">❄️ Cold Lead (Future Follow-up)</option>
              </UiSelect>
            </div>
          </div>
        </form>

        <template #footer>
          <UiButton variant="ghost" size="sm" @click="showEditModal = false">Cancel</UiButton>
          <UiButton variant="primary" size="sm" :loading="editForm.processing" @click="submitEdit">Save Changes</UiButton>
        </template>
      </UiModal>

      <SendEmailModal
        :show="showEmailModal"
        @close="showEmailModal = false"
        :templates="emailTemplates"
        :defaultTo="lead.email || ''"
        defaultCategory="lead_welcome"
        :leadId="lead.id"
        :customerId="lead.customer_id"
        :mergeVars="{
          customer_name: lead.contact_name || lead.company_name,
          lead_code: lead.lead_code,
          company_name: $page.props.auth?.user?.company?.name || 'Unique World',
        }"
      />
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { usePermissions } from '@/composables/usePermissions';
import EmailCenterHistoryLink from '@/Components/EmailCenterHistoryLink.vue';
import {
  ArrowLeft,
  Building2,
  GitMerge,
  CalendarPlus,
  FileText,
  FilePlus2,
  PlusCircle,
  Calendar,
  RefreshCw,
  Award,
  AlertCircle,
  MessageSquare,
  Copy,
  Plus,
  Pencil,
  Trash2,
  ArrowRight,
} from 'lucide-vue-next';

const { can } = usePermissions();
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiCard from '@/Components/Ui/UiCard.vue';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiInput from '@/Components/Ui/UiInput.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';
import UiAlert from '@/Components/Ui/UiAlert.vue';
import SendEmailModal from '@/Components/SendEmailModal.vue';
import WhatsappChatPanel from '@/Components/WhatsappChatPanel.vue';

const props = defineProps({
  lead: { type: Object, required: true },
  statuses: { type: Array, default: () => [] },
  lostReasons: { type: Array, default: () => [] },
  otherLeads: { type: Array, default: () => [] },
  whatsappTemplates: { type: Array, default: () => [] },
  emailTemplates: { type: Array, default: () => [] },
  waConfigured: { type: Boolean, default: false },
  dripSequences: { type: Array, default: () => [] },
  industries: { type: Array, default: () => [] },
  productCategories: { type: Array, default: () => [] },
  teamUsers: { type: Array, default: () => [] },
});

const showEmailModal = ref(false);
const selectedDripSequenceId = ref('');

const recalculateLeadScore = () => {
  router.post(`/leads/${props.lead.id}/recalculate-score`, {}, { preserveScroll: true });
};

const enrollInDrip = () => {
  if (!selectedDripSequenceId.value) return;
  router.post('/marketing/sequences/enroll', {
    sequence_id: selectedDripSequenceId.value,
    lead_id: props.lead.id,
  }, {
    preserveScroll: true,
    onSuccess: () => { selectedDripSequenceId.value = ''; },
  });
};

const stopDripEnrollment = (enrollmentId) => {
  router.post(`/marketing/enrollments/${enrollmentId}/stop`, {}, { preserveScroll: true });
};

const showNoteModal = ref(false);
const showFollowupModal = ref(false);
const showMergeModal = ref(false);
const showEditModal = ref(false);
const showTransferModal = ref(false);
const showAttachmentModal = ref(false);
const showLostReasonModal = ref(false);
const pendingLostStatusId = ref(null);
const selectedLostReasonId = ref('');
const copiedField = ref('');

const noteForm = useForm({ note: '' });
const followupForm = useForm({ scheduled_at: '', notes: '' });
const mergeForm = useForm({ secondary_lead_id: '' });
const transferForm = useForm({ new_owner_id: props.lead.owner_id || '', transfer_reason: '' });
const attachmentForm = useForm({ title: '', file: null });

const editForm = useForm({
  contact_name: '',
  company_name: '',
  designation: '',
  email: '',
  phone: '',
  whatsapp_number: '',
  address: '',
  pincode: '',
  gst_number: '',
  industry: '',
  product_category_inquiry: '',
  estimated_value: null,
  lead_priority: 'warm',
  requirement_description: '',
  items: [],
});

const openEditModal = () => {
  editForm.contact_name = props.lead.contact_name || '';
  editForm.company_name = props.lead.company_name || '';
  editForm.designation = props.lead.designation || '';
  editForm.email = props.lead.email || '';
  editForm.phone = props.lead.phone || '';
  editForm.whatsapp_number = props.lead.whatsapp_number || '';
  editForm.address = props.lead.address || '';
  editForm.pincode = props.lead.pincode || '';
  editForm.gst_number = props.lead.gst_number || '';
  editForm.industry = props.lead.industry || 'Others';
  editForm.product_category_inquiry = props.lead.product_category_inquiry || '';
  editForm.estimated_value = props.lead.estimated_value || null;
  editForm.lead_priority = props.lead.lead_priority || 'warm';
  editForm.requirement_description = props.lead.requirement_description || '';
  editForm.items = (props.lead.items && props.lead.items.length > 0)
    ? props.lead.items.map(it => ({
        id: it.id,
        item_name: it.item_name,
        category_id: it.category_id || '',
        quantity: it.quantity || 1,
        target_budget: it.target_budget || null,
        specifications: it.specifications || '',
      }))
    : [{ item_name: '', category_id: '', quantity: 1, target_budget: null, specifications: '' }];
  showEditModal.value = true;
};

const addEditItemRow = () => {
  editForm.items.push({
    item_name: '',
    category_id: '',
    quantity: 1,
    target_budget: null,
    specifications: '',
  });
};

const removeEditItemRow = (idx) => {
  if (editForm.items.length > 1) {
    editForm.items.splice(idx, 1);
  }
};

const submitEdit = () => {
  editForm.put(`/leads/${props.lead.id}`, {
    preserveScroll: true,
    onSuccess: () => {
      showEditModal.value = false;
    },
  });
};

const preferredTemplate = props.whatsappTemplates.find(t => t.code === 'LEAD_WELCOME') || props.whatsappTemplates[0];
const selectedTemplateCode = ref(preferredTemplate?.code || 'LEAD_WELCOME');

const formatDate = (d) => {
  if (!d) return 'N/A';
  return new Date(d).toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatDateTime = (d) => {
  if (!d) return '';
  return new Date(d).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const deleteLead = () => {
  if (confirm(`Archive lead ${props.lead.lead_code}? You can restore it later from database if needed.`)) {
    router.delete(`/leads/${props.lead.id}`);
  }
};

const whatsappUrl = computed(() => {
  const num = (props.lead.whatsapp_number || props.lead.phone || '').replace(/[^0-9]/g, '');
  const cleanNum = num.length === 10 ? `91${num}` : num;
  const tmpl = props.whatsappTemplates.find(t => t.code === selectedTemplateCode.value) || props.whatsappTemplates[0];
  let msgText = '';
  if (tmpl) {
    msgText = tmpl.template_body
      .replace('{contact_name}', props.lead.contact_name)
      .replace('{inquiry}', props.lead.product_category_inquiry || 'corporate merchandise')
      .replace('{lead_code}', props.lead.lead_code || '');
  } else {
    msgText = `Hello ${props.lead.contact_name}, greetings from Unique World! Regarding your inquiry for ${props.lead.product_category_inquiry || 'corporate merchandise'}...`;
  }
  return `https://wa.me/${cleanNum}?text=${encodeURIComponent(msgText)}`;
});

const copyToClipboard = (text, fieldName) => {
  if (!text) return;
  navigator.clipboard.writeText(text);
  copiedField.value = fieldName;
  setTimeout(() => {
    if (copiedField.value === fieldName) {
      copiedField.value = '';
    }
  }, 2000);
};

const onStatusChange = (newStatusId) => {
  const target = props.statuses.find((s) => Number(s.id) === Number(newStatusId));
  if (target?.is_lost && props.lostReasons.length > 0) {
    pendingLostStatusId.value = Number(newStatusId);
    selectedLostReasonId.value = props.lostReasons[0]?.id || '';
    showLostReasonModal.value = true;
    return;
  }
  router.post(`/leads/${props.lead.id}/status`, {
    status_id: newStatusId,
  });
};

const confirmLostStatus = () => {
  if (!pendingLostStatusId.value) return;
  router.post(`/leads/${props.lead.id}/status`, {
    status_id: pendingLostStatusId.value,
    lost_reason_id: selectedLostReasonId.value || null,
  }, {
    onSuccess: () => {
      showLostReasonModal.value = false;
      pendingLostStatusId.value = null;
    },
  });
};

const submitNote = () => {
  noteForm.post(`/leads/${props.lead.id}/notes`, {
    preserveScroll: true,
    onSuccess: () => {
      showNoteModal.value = false;
      noteForm.reset();
    },
  });
};

const submitFollowup = () => {
  followupForm.post(`/leads/${props.lead.id}/followup`, {
    preserveScroll: true,
    onSuccess: () => {
      showFollowupModal.value = false;
      followupForm.reset();
    },
  });
};

const submitMerge = () => {
  mergeForm.post(`/leads/${props.lead.id}/merge`, {
    onSuccess: () => {
      showMergeModal.value = false;
      mergeForm.reset();
    },
  });
};

const openTransferModal = () => {
  transferForm.clearErrors();
  transferForm.new_owner_id = props.lead.owner_id || '';
  transferForm.transfer_reason = '';
  showTransferModal.value = true;
};

const submitTransfer = () => {
  transferForm.post(`/leads/${props.lead.id}/transfer`, {
    preserveScroll: true,
    onSuccess: () => {
      showTransferModal.value = false;
    },
  });
};

const submitAttachment = () => {
  attachmentForm.post(`/leads/${props.lead.id}/attachments`, {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      showAttachmentModal.value = false;
      attachmentForm.reset();
    },
  });
};

const deleteAttachment = (attachmentId) => {
  if (confirm('Remove this attachment?')) {
    router.delete(`/leads/${props.lead.id}/attachments/${attachmentId}`, { preserveScroll: true });
  }
};

const convertToCustomer = () => {
  if (confirm('Convert this lead to an active Customer account?')) {
    router.post(`/leads/${props.lead.id}/convert`);
  }
};

function formatEventType(type) {
  if (!type) return 'Activity Event';
  return type
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (l) => l.toUpperCase());
}

function getEventIcon(type) {
  switch (type) {
    case 'lead_created':
      return PlusCircle;
    case 'followup_scheduled':
      return Calendar;
    case 'status_changed':
      return RefreshCw;
    case 'converted_to_customer':
      return Award;
    case 'lead_merged':
      return GitMerge;
    default:
      return FileText;
  }
}

function getEventColorClass(type) {
  switch (type) {
    case 'lead_created':
      return 'bg-emerald-100 text-emerald-700';
    case 'converted_to_customer':
      return 'bg-purple-100 text-purple-700';
    case 'status_changed':
      return 'bg-sky-100 text-sky-700';
    case 'followup_scheduled':
      return 'bg-amber-100 text-amber-700';
    case 'lead_merged':
      return 'bg-indigo-100 text-indigo-700';
    default:
      return 'bg-slate-100 text-slate-700';
  }
}
</script>
