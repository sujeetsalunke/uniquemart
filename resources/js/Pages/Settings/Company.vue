<template>
  <AuthenticatedLayout>
    <div class="space-y-6 max-w-5xl mx-auto">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">System & Company Settings</h1>
          <p class="text-sm text-slate-500 mt-1">Configure corporate identity, GST tax codes, quotation bank details, and telecaller SLAs.</p>
        </div>

        <div class="flex items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-full border border-emerald-200">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Multi-Tenant Isolated (Company ID: #{{ company?.id || 1 }})
          </span>
        </div>
      </div>

      <!-- Settings Tabs Navigation -->
      <div class="bg-white border border-slate-200 rounded-2xl p-1.5 shadow-sm flex flex-wrap gap-1">
        <button
          type="button"
          @click="activeTab = 'profile'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'profile'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>🏢</span>
          <span>Corporate & GST Profile</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'bank'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'bank'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>🏦</span>
          <span>Bank & PDF Invoicing Details</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'commercial'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'commercial'
              ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>📑</span>
          <span>Quotation & Commercial Defaults</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'sla'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'sla'
              ? 'bg-slate-900 text-white shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>⏱️</span>
          <span>SLA & Automation Rules</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'channels'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2',
            activeTab === 'channels'
              ? 'bg-slate-900 text-white shadow-sm'
              : 'text-slate-600 hover:text-slate-900 hover:bg-slate-50'
          ]"
        >
          <span>📡</span>
          <span>Channels (SMTP & WhatsApp)</span>
        </button>

        <button
          type="button"
          @click="activeTab = 'theme'"
          :class="[
            'px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center gap-2 border',
            activeTab === 'theme'
              ? 'bg-sky-600 text-white border-sky-600 shadow-sm'
              : 'text-slate-700 hover:text-slate-900 hover:bg-slate-50 border-slate-200 bg-slate-50'
          ]"
        >
          <span>🎨</span>
          <span>Brand Theme & Colors</span>
        </button>
      </div>

      <!-- Settings Content Box -->
      <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm">
        <form @submit.prevent="submitSettings" novalidate class="space-y-6 text-xs">
          <div v-if="Object.keys(form.errors).length" class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-1">
            <p class="font-bold">Please fix the following validation errors:</p>
            <p v-for="(msg, field) in form.errors" :key="field">• {{ msg }}</p>
          </div>
          <!-- TAB 1: Corporate & GST Profile -->
          <div v-show="activeTab === 'profile'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>🏢</span> Legal Entity & Registered Trade Information
              </h3>
              <p class="text-slate-500 mt-1">This official entity data appears on commercial contracts, delivery challans, and GST e-invoices.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Company Trade Name *</label>
                <input v-model="form.name" type="text" required placeholder="e.g. Unique Mart & Merchandise" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Registered Legal Entity Name</label>
                <input v-model="form.trade_name" type="text" placeholder="e.g. Unique Enterprise Pvt Ltd" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Corporate Email Address *</label>
                <input v-model="form.email" type="email" required placeholder="billing@uniquemart.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Corporate Telephone / Helpline *</label>
                <input v-model="form.phone" type="text" required placeholder="+91 22 2847 0000" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Official Website URL</label>
                <input v-model="form.website" type="url" placeholder="https://uniquemart.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Authorized Signatory Name</label>
                <input v-model="form.authorized_signatory_name" type="text" placeholder="e.g. Sujeet Salunke" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>
            </div>

            <div class="pt-4 border-t border-slate-100">
              <h4 class="text-xs font-bold text-slate-800 mb-3 uppercase tracking-wider">GST & Taxation Identification</h4>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                  <label class="block font-semibold text-slate-700 mb-1">GSTIN Number (15 Digits) *</label>
                  <input v-model="form.gstin" type="text" maxlength="15" required placeholder="27AAACR1234F1Z5" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800 uppercase" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">PAN Number (10 Digits)</label>
                  <input v-model="form.pan_number" type="text" maxlength="10" placeholder="AAACR1234F" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800 uppercase" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">GST State Code *</label>
                  <input v-model="form.state_code" type="text" maxlength="2" required placeholder="27 (Maharashtra)" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800" />
                </div>

                <div class="sm:col-span-3">
                  <label class="block font-semibold text-slate-700 mb-1">Registered Billing Address</label>
                  <textarea v-model="form.address" rows="2" placeholder="Suite 401, Corporate Hub, Western Express Highway..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800"></textarea>
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">City</label>
                  <input v-model="form.city" type="text" placeholder="Mumbai" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">Pincode</label>
                  <input v-model="form.pincode" type="text" maxlength="6" placeholder="400069" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800" />
                </div>

                <div>
                  <label class="block font-semibold text-slate-700 mb-1">MSME Registration No</label>
                  <input v-model="form.msme_registration_no" type="text" placeholder="UDYAM-MH-01-0001234" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800 font-mono" />
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 2: Bank & PDF Invoicing Details -->
          <div v-show="activeTab === 'bank'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>🏦</span> Primary Banking Coordinates for Client Payment Wire Transfers
              </h3>
              <p class="text-slate-500 mt-1">These details are rendered directly on official PDF Quotations and Proforma Invoices so clients can release advance payments via NEFT/RTGS/UPI.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Bank Name *</label>
                <input v-model="form.bank_name" type="text" placeholder="e.g. HDFC Bank Ltd" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Bank Branch Location</label>
                <input v-model="form.bank_branch" type="text" placeholder="Andheri East Branch, Mumbai" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Current Account Number *</label>
                <input v-model="form.bank_account_no" type="text" placeholder="50200012345678" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800" />
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">IFSC Code (11 Digits) *</label>
                <input v-model="form.bank_ifsc" type="text" maxlength="11" placeholder="HDFC0000123" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-mono text-slate-800 uppercase" />
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Corporate UPI ID / VPA</label>
                <input v-model="form.upi_id" type="text" placeholder="uniquemart@okhdfcbank" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800 font-mono" />
              </div>
            </div>

            <!-- Preview Card -->
            <div class="p-4 bg-emerald-50/50 border border-emerald-200 rounded-2xl flex items-start gap-3">
              <span class="text-xl">💡</span>
              <div class="text-xs text-emerald-900 leading-relaxed">
                <span class="font-bold">PDF Invoicing Integration Note:</span> Whenever a sales executive downloads or generates an official quotation PDF, the banking box will display:
                <br>
                <span class="font-semibold text-emerald-800">Bank: {{ form.bank_name || 'HDFC Bank' }} | A/C: {{ form.bank_account_no || 'Pending Setup' }} | IFSC: {{ form.bank_ifsc || 'HDFC0000123' }}</span>
              </div>
            </div>
          </div>

          <!-- TAB 3: Quotation & Commercial Defaults -->
          <div v-show="activeTab === 'commercial'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>📑</span> Default Quotation Terms & Financial Precision
              </h3>
              <p class="text-slate-500 mt-1">Configure standard quote lifespan, default advance payment terms, and legal delivery stipulations.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Default Quotation Validity (Days)</label>
                <input v-model.number="form.quote_validity_days" type="number" min="1" max="90" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-bold text-slate-800" />
                <span class="text-[10px] text-slate-400 mt-0.5 block">Standard commercial proposals expire after this many days.</span>
              </div>

              <div>
                <label class="block font-semibold text-slate-700 mb-1">Standard Payment Terms</label>
                <input v-model="form.default_payment_terms" type="text" placeholder="50% Advance with PO, 50% Before Dispatch" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800" />
                <span class="text-[10px] text-slate-400 mt-0.5 block">Pre-populated on new quotation drafts.</span>
              </div>

              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Standard Terms & Conditions Clause</label>
                <textarea v-model="form.default_terms_and_conditions" rows="4" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 text-slate-800 font-mono text-[11px]" placeholder="1. Delivery within 10-12 business days post artwork approval.&#10;2. Freight and logistics charges additional as actuals.&#10;3. Goods once delivered cannot be returned."></textarea>
              </div>

              <div class="sm:col-span-2 pt-2">
                <div class="flex items-center gap-3 p-3.5 bg-slate-50 border border-slate-200 rounded-xl">
                  <input v-model="form.round_off_totals" type="checkbox" id="round_off_toggle" class="w-4 h-4 text-emerald-600 rounded" />
                  <div>
                    <label for="round_off_toggle" class="font-bold text-slate-800 cursor-pointer">Automatic Rupee Round-Off on Grand Totals</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Rounds final invoice paise to nearest whole rupee (+/- ₹0.50) to simplify NEFT wire receipts.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 4: Telecaller SLA & Workspaces -->
          <div v-show="activeTab === 'sla'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>⏱️</span> Telecaller Response Clock & Shared Workspace Controls
              </h3>
              <p class="text-slate-500 mt-1">Configure SLA breach detection clocks and peer collaboration permissions.</p>
            </div>

            <div class="space-y-4">
              <div>
                <label class="block font-semibold text-slate-700 mb-1">Inbound Lead Response Target Clock (SLA Hours) *</label>
                <div class="flex items-center gap-3">
                  <input v-model.number="form.lead_sla_hours" type="number" min="1" max="72" required class="w-32 px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-emerald-500 font-bold text-slate-800" />
                  <span class="text-slate-600 font-medium">Hours</span>
                </div>
                <span class="text-[10px] text-slate-400 mt-1 block">New inbound inquiries not contacted within this time will trigger critical red SLA breach badges across the dashboard.</span>
              </div>

              <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                <div class="flex items-start gap-3">
                  <input v-model="form.telecaller_shared_leads_visibility" type="checkbox" id="shared_toggle_main" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="shared_toggle_main" class="font-bold text-slate-800 cursor-pointer">Enable Telecaller Shared Leads Visibility Mode</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">When enabled, telecallers can view teammates' pipeline leads during sick leave or emergency coverage. Every logged call and followup maintains name-tagged audit attribution.</p>
                  </div>
                </div>
              </div>

              <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                <div class="flex items-start gap-3">
                  <input v-model="form.auto_assign_leads_round_robin" type="checkbox" id="round_robin_toggle" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="round_robin_toggle" class="font-bold text-slate-800 cursor-pointer">Automatic Round-Robin Lead Assignment</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Distribute incoming leads equally across active sales executives and telecallers.</p>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-start gap-3">
                  <input v-model="form.auto_send_lead_welcome" type="checkbox" id="auto_welcome_toggle" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="auto_welcome_toggle" class="font-bold text-slate-800 cursor-pointer">Auto-Welcome New Leads</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Automatically send Welcome Email (and WhatsApp if enabled) when a new lead is created.</p>
                  </div>
                </div>

                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-start gap-3">
                  <input v-model="form.auto_followup_escalations" type="checkbox" id="auto_escalations_toggle" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="auto_escalations_toggle" class="font-bold text-slate-800 cursor-pointer">Follow-up Escalation Scheduler (1d / 3d / 7d / 15d)</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Notify owners and escalate untouched leads at 1, 3, 7, and 15 days.</p>
                  </div>
                </div>

                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-start gap-3">
                  <input v-model="form.auto_quotation_followups" type="checkbox" id="auto_quote_toggle" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="auto_quote_toggle" class="font-bold text-slate-800 cursor-pointer">Quotation Follow-up Reminders (3d / 7d / 15d)</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Send polite reminder notifications/emails for pending quotations after 3, 7, and 15 days.</p>
                  </div>
                </div>

                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl flex items-start gap-3">
                  <input v-model="form.auto_90d_reorder_reminders" type="checkbox" id="auto_reorder_toggle" class="w-4 h-4 mt-1 text-emerald-600 rounded" />
                  <div>
                    <label for="auto_reorder_toggle" class="font-bold text-slate-800 cursor-pointer">90-Day Customer Reorder Loop</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">Remind delivered customers after 90 days of inactivity for repeat corporate orders.</p>
                  </div>
                </div>

                <div class="p-4 bg-sky-50/70 border border-sky-200 rounded-2xl flex items-start gap-3">
                  <input v-model="form.show_website_prices" type="checkbox" id="show_website_prices_toggle" class="w-4 h-4 mt-1 text-sky-600 rounded" />
                  <div>
                    <label for="show_website_prices_toggle" class="font-bold text-slate-800 cursor-pointer">Show Product Prices on Website</label>
                    <p class="text-[11px] text-slate-500 mt-0.5">When unchecked, uniqueworldmart.com hides prices and displays &ldquo;Price on Request&rdquo;.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 4B: Channels (SMTP & WhatsApp Cloud API) -->
          <div v-show="activeTab === 'channels'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>📡</span> Email SMTP & WhatsApp Cloud API Channels
              </h3>
              <p class="text-slate-500 mt-1">Configure your company's outgoing email server and 2-way Meta WhatsApp Cloud API credentials.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <!-- SMTP Card -->
              <div v-if="canEditSmtp" class="p-5 bg-slate-50/70 border border-slate-200 rounded-2xl space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <h4 class="font-bold text-slate-900 text-xs">Email SMTP Server</h4>
                    <p class="text-[11px] text-slate-500">Used for sending Quotation PDFs, Catalogs & Auto-Reminders.</p>
                  </div>
                  <label class="flex items-center gap-2 cursor-pointer">
                    <input v-model="form.smtp_enabled" type="checkbox" class="w-4 h-4 text-sky-600 rounded" />
                    <span class="font-bold text-slate-800">Enable</span>
                  </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">SMTP Host</label>
                    <input v-model="form.smtp_host" type="text" placeholder="smtp.gmail.com" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                  <div class="grid grid-cols-2 gap-2">
                    <div>
                      <label class="block font-semibold text-slate-700 mb-1">Port</label>
                      <input v-model.number="form.smtp_port" type="number" placeholder="587" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                    </div>
                    <div>
                      <label class="block font-semibold text-slate-700 mb-1">Encryption</label>
                      <select v-model="form.smtp_encryption" class="w-full px-2.5 py-2 bg-white border border-slate-200 rounded-xl">
                        <option value="tls">TLS</option>
                        <option value="ssl">SSL</option>
                        <option value="none">None</option>
                      </select>
                    </div>
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">SMTP Username</label>
                    <input v-model="form.smtp_username" type="text" placeholder="sales@company.com" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">
                      SMTP Password
                      <span v-if="settings.has_smtp_password" class="text-[10px] text-emerald-600 font-bold">(Saved)</span>
                    </label>
                    <input v-model="form.smtp_password" type="password" placeholder="Leave blank to keep existing" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">From Email</label>
                    <input v-model="form.smtp_from_address" type="email" placeholder="sales@company.com" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">From Name</label>
                    <input v-model="form.smtp_from_name" type="text" placeholder="Unique World Sales" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                </div>

                <!-- Test Email Strip -->
                <div class="pt-3 border-t border-slate-200 flex items-center gap-2">
                  <input v-model="testEmailAddress" type="email" placeholder="Test recipient email..." class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs" />
                  <button
                    type="button"
                    @click="sendTestEmail"
                    :disabled="sendingTestEmail"
                    class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs whitespace-nowrap disabled:opacity-50"
                  >
                    {{ sendingTestEmail ? 'Sending...' : 'Send Test Email' }}
                  </button>
                </div>
              </div>

              <!-- WhatsApp Cloud API Card -->
              <div class="p-5 bg-emerald-50/40 border border-emerald-200/80 rounded-2xl space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <h4 class="font-bold text-slate-900 text-xs">Meta WhatsApp Cloud API (2-Way)</h4>
                    <p class="text-[11px] text-slate-500">Leave disabled to use 1-click wa.me fallback mode.</p>
                  </div>
                  <label class="flex items-center gap-2 cursor-pointer">
                    <input v-model="form.wa_enabled" type="checkbox" class="w-4 h-4 text-emerald-600 rounded" />
                    <span class="font-bold text-slate-800">Enable</span>
                  </label>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">Phone Number ID</label>
                    <input v-model="form.wa_phone_number_id" type="text" placeholder="123456789012345" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">Business Account (WABA) ID</label>
                    <input v-model="form.wa_business_account_id" type="text" placeholder="987654321098765" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono" />
                  </div>
                  <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">
                      Permanent Access Token
                      <span v-if="settings.has_wa_access_token" class="text-[10px] text-emerald-600 font-bold">(Saved Encrypted)</span>
                    </label>
                    <input v-model="form.wa_access_token" type="password" placeholder="EAA... (Leave blank to keep existing)" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">Webhook Verify Token</label>
                    <input v-model="form.wa_webhook_verify_token" type="text" placeholder="unique-world-verify-token" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">
                      Meta App Secret
                      <span v-if="settings.has_wa_app_secret" class="text-[10px] text-emerald-600 font-bold">(Saved)</span>
                    </label>
                    <input v-model="form.wa_app_secret" type="password" placeholder="Required for signed webhooks" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono" />
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">Quotation document template name</label>
                    <input v-model="form.wa_quote_template_name" type="text" placeholder="quotation_document" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                    <p class="text-[10px] text-slate-500 mt-1">Approved Meta template with a document header and one body parameter: quotation number. Use no URL buttons or links in the text.</p>
                  </div>
                  <div>
                    <label class="block font-semibold text-slate-700 mb-1">Template language code</label>
                    <input v-model="form.wa_quote_template_language" type="text" placeholder="en_US" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl" />
                  </div>
                </div>

                <div class="p-3 bg-white border border-emerald-200 rounded-xl">
                  <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Webhook Callback URL (Paste in Meta Developer Console)</p>
                  <p class="text-xs font-mono text-emerald-700 font-bold mt-1 break-all">{{ webhookUrl }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- TAB 5: Brand Theme & Colors -->
          <div v-show="activeTab === 'theme'" class="space-y-6">
            <div>
              <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <span>🎨</span> Brand Theme, Color Customization & Dynamic Palette
              </h3>
              <p class="text-slate-500 mt-1">
                Customize the visual identity across the entire CRM and Website. Select an executive preset or define your custom HEX brand codes.
              </p>
            </div>

            <!-- Professional Presets Selection Grid -->
            <div>
              <label class="block font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">
                1. Select Curated Professional Preset
              </label>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div
                  v-for="preset in themePresets"
                  :key="preset.id"
                  @click="selectThemePreset(preset)"
                  :class="[
                    'p-4 rounded-2xl border-2 transition-all cursor-pointer relative flex flex-col justify-between',
                    form.theme_preset === preset.id
                      ? 'border-sky-500 bg-sky-50/40 shadow-sm ring-2 ring-sky-500/20'
                      : 'border-slate-200 hover:border-slate-300 bg-white'
                  ]"
                >
                  <div class="flex items-center justify-between mb-3">
                    <span class="font-bold text-slate-900 text-xs">{{ preset.name }}</span>
                    <span v-if="preset.isOfficial" class="px-2 py-0.5 bg-sky-100 text-sky-800 text-[10px] font-black rounded-md uppercase tracking-wider">Official</span>
                  </div>

                  <p class="text-[11px] text-slate-500 mb-3">{{ preset.description }}</p>

                  <!-- 4-Color Swatch Preview -->
                  <div class="flex items-center gap-1.5 pt-2 border-t border-slate-100">
                    <div class="w-6 h-6 rounded-lg shadow-2xs border border-white" :style="{ backgroundColor: preset.primary }" title="Primary"></div>
                    <div class="w-6 h-6 rounded-lg shadow-2xs border border-white" :style="{ backgroundColor: preset.accent }" title="Accent"></div>
                    <div class="w-6 h-6 rounded-lg shadow-2xs border border-white" :style="{ backgroundColor: preset.success }" title="Success"></div>
                    <div class="w-6 h-6 rounded-lg shadow-2xs border border-white" :style="{ backgroundColor: preset.warning }" title="Warning"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Custom Color Pickers Section -->
            <div class="pt-4 border-t border-slate-100">
              <label class="block font-bold text-slate-800 text-xs uppercase tracking-wider mb-3">
                2. Fine-tune Brand Color Codes (Custom Hex Codes)
              </label>
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Primary Color -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl">
                  <span class="block font-semibold text-slate-700 text-xs mb-1.5">Primary Brand Color</span>
                  <div class="flex items-center gap-2">
                    <input
                      type="color"
                      v-model="form.theme_primary_color"
                      @input="onColorChange"
                      class="w-10 h-10 rounded-xl cursor-pointer border-0 bg-transparent p-0"
                    />
                    <input
                      type="text"
                      v-model="form.theme_primary_color"
                      @input="onColorChange"
                      class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono text-xs text-slate-800 uppercase"
                    />
                  </div>
                  <span class="text-[10px] text-slate-400 mt-1 block">Default: #0284C7 (Royal Blue)</span>
                </div>

                <!-- Accent Color -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl">
                  <span class="block font-semibold text-slate-700 text-xs mb-1.5">Accent Action Color</span>
                  <div class="flex items-center gap-2">
                    <input
                      type="color"
                      v-model="form.theme_accent_color"
                      @input="onColorChange"
                      class="w-10 h-10 rounded-xl cursor-pointer border-0 bg-transparent p-0"
                    />
                    <input
                      type="text"
                      v-model="form.theme_accent_color"
                      @input="onColorChange"
                      class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono text-xs text-slate-800 uppercase"
                    />
                  </div>
                  <span class="text-[10px] text-slate-400 mt-1 block">Default: #DC2626 (Crimson Red)</span>
                </div>

                <!-- Success Color -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl">
                  <span class="block font-semibold text-slate-700 text-xs mb-1.5">Success & Won Color</span>
                  <div class="flex items-center gap-2">
                    <input
                      type="color"
                      v-model="form.theme_success_color"
                      @input="onColorChange"
                      class="w-10 h-10 rounded-xl cursor-pointer border-0 bg-transparent p-0"
                    />
                    <input
                      type="text"
                      v-model="form.theme_success_color"
                      @input="onColorChange"
                      class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono text-xs text-slate-800 uppercase"
                    />
                  </div>
                  <span class="text-[10px] text-slate-400 mt-1 block">Default: #16A34A (Emerald Green)</span>
                </div>

                <!-- Warning Color -->
                <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl">
                  <span class="block font-semibold text-slate-700 text-xs mb-1.5">Attention & Followup Color</span>
                  <div class="flex items-center gap-2">
                    <input
                      type="color"
                      v-model="form.theme_warning_color"
                      @input="onColorChange"
                      class="w-10 h-10 rounded-xl cursor-pointer border-0 bg-transparent p-0"
                    />
                    <input
                      type="text"
                      v-model="form.theme_warning_color"
                      @input="onColorChange"
                      class="flex-1 px-3 py-2 bg-white border border-slate-200 rounded-xl font-mono text-xs text-slate-800 uppercase"
                    />
                  </div>
                  <span class="text-[10px] text-slate-400 mt-1 block">Default: #F59E0B (Amber Gold)</span>
                </div>
              </div>
            </div>

            <!-- Live Theme Preview Box -->
            <div class="p-5 bg-slate-50/70 border border-slate-200 rounded-3xl">
              <div class="flex items-center justify-between mb-3">
                <span class="font-bold text-slate-800 text-xs uppercase tracking-wider flex items-center gap-1.5">
                  <span>👁️</span> Real-time Live UI Preview
                </span>
                <span class="text-[11px] text-slate-500">How your software elements look right now:</span>
              </div>

              <!-- Preview Canvas Card -->
              <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white font-black text-sm shadow-sm" :style="{ backgroundColor: form.theme_primary_color }">
                      UW
                    </div>
                    <div>
                      <div class="font-black text-slate-900 text-sm tracking-tight">UNIQUE WORLD CRM</div>
                      <div class="text-[10px] text-slate-500">Live Dynamic Branding Engine</div>
                    </div>
                  </div>

                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      class="px-4 py-2 rounded-xl text-white font-bold text-xs shadow-sm transition-all"
                      :style="{ backgroundColor: form.theme_primary_color }"
                    >
                      Primary Action Button ➔
                    </button>
                    <button
                      type="button"
                      class="px-3 py-2 rounded-xl text-white font-bold text-xs shadow-sm"
                      :style="{ backgroundColor: form.theme_accent_color }"
                    >
                      Urgent Accent
                    </button>
                  </div>
                </div>

                <!-- 4-Color Signature Bar Live Preview -->
                <div>
                  <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Signature 4-Color Stripe Preview:</div>
                  <div class="flex h-1.5 w-full rounded-full overflow-hidden shadow-2xs">
                    <div class="w-1/4" :style="{ backgroundColor: form.theme_primary_color }"></div>
                    <div class="w-1/4" :style="{ backgroundColor: form.theme_accent_color }"></div>
                    <div class="w-1/4" :style="{ backgroundColor: form.theme_success_color }"></div>
                    <div class="w-1/4" :style="{ backgroundColor: form.theme_warning_color }"></div>
                  </div>
                </div>

                <!-- Status Badges Live Preview -->
                <div class="flex flex-wrap items-center gap-2 pt-1">
                  <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white" :style="{ backgroundColor: form.theme_success_color }">
                    ✓ Deal Won (₹1,50,000)
                  </span>
                  <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white" :style="{ backgroundColor: form.theme_warning_color }">
                    ⏱️ Followup Scheduled Today
                  </span>
                  <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-white" :style="{ backgroundColor: form.theme_accent_color }">
                    🔥 Hot Lead
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Bottom Sticky Action Bar -->
          <div class="pt-6 border-t border-slate-100 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">Settings changes take effect immediately across all active sessions.</span>
            
            <button
              type="submit"
              :disabled="form.processing"
              class="px-6 py-2.5 text-white font-bold rounded-xl shadow-md transition-all flex items-center gap-2 border-b-2"
              :style="{ backgroundColor: form.theme_primary_color, borderColor: form.theme_accent_color }"
            >
              <span v-if="form.processing" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <span>{{ form.processing ? 'Saving Changes...' : 'Save Settings ➔' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  company: { type: Object, default: () => ({}) },
  settings: { type: Object, default: () => ({}) },
  webhookUrl: { type: String, default: '' },
  canEditSmtp: Boolean,
});

const requestedTab = new URLSearchParams((usePage().url || '').split('?')[1] || '').get('tab');
const activeTab = ref(requestedTab === 'channels' ? 'channels' : 'profile');
const testEmailAddress = ref(props.company?.email || '');
const sendingTestEmail = ref(false);

const sendTestEmail = () => {
  if (!testEmailAddress.value) return;
  sendingTestEmail.value = true;
  router.post('/settings/company/test-email', { test_email: testEmailAddress.value }, {
    preserveScroll: true,
    onFinish: () => { sendingTestEmail.value = false; },
  });
};

const themePresets = [
  {
    id: 'unique_royal_blue',
    name: 'Unique World Official (Royal Blue)',
    isOfficial: true,
    primary: '#0284C7',
    accent: '#DC2626',
    success: '#16A34A',
    warning: '#F59E0B',
    description: 'Official Unique World brand palette: Royal Blue, Crimson Red, Emerald Green, and Amber Gold.'
  },
  {
    id: 'executive_navy',
    name: 'Executive Corporate Navy',
    isOfficial: false,
    primary: '#1E3A8A',
    accent: '#2563EB',
    success: '#10B981',
    warning: '#F59E0B',
    description: 'Classic corporate navy blue with clean modern blue accents.'
  },
  {
    id: 'crimson_world',
    name: 'Crimson Merchandise Red',
    isOfficial: false,
    primary: '#DC2626',
    accent: '#991B1B',
    success: '#16A34A',
    warning: '#F59E0B',
    description: 'Bold, energetic crimson red designed for merchandise manufacturing.'
  },
  {
    id: 'emerald_craft',
    name: 'Emerald Premium Green',
    isOfficial: false,
    primary: '#16A34A',
    accent: '#047857',
    success: '#10B981',
    warning: '#F59E0B',
    description: 'Fresh and premium emerald green for eco-conscious merchandise.'
  },
  {
    id: 'slate_luxury',
    name: 'Slate Minimalist (Luxury)',
    isOfficial: false,
    primary: '#0F172A',
    accent: '#334155',
    success: '#16A34A',
    warning: '#F59E0B',
    description: 'Sleek dark graphite and slate for luxury corporate gifts.'
  }
];

const form = useForm({
  // Company Profile
  name: props.company?.name || 'Unique World',
  trade_name: props.company?.trade_name || 'Unique World Merchandise & Corporate Gifting',
  email: props.company?.email || 'sales@uniqueworld.com',
  phone: props.company?.phone || '+91 9876543210',
  website: props.company?.website || 'https://uniqueworld.com',
  authorized_signatory_name: props.company?.authorized_signatory_name || 'Authorized Signatory',
  gstin: props.company?.gstin || '27AAACR1234F1Z5',
  pan_number: props.company?.pan_number || 'AAACR1234F',
  state_code: props.company?.state_code || '27',
  address: props.company?.address || '101, Business Galleria, S.V. Road',
  city: props.company?.city || 'Mumbai',
  pincode: props.company?.pincode || '400053',
  msme_registration_no: props.company?.msme_registration_no || '',

  // Bank Account Coordinates
  bank_name: props.company?.bank_name || 'HDFC Bank Ltd',
  bank_branch: props.company?.bank_branch || 'Andheri East Branch',
  bank_account_no: props.company?.bank_account_no || '50200012345678',
  bank_ifsc: props.company?.bank_ifsc || 'HDFC0000123',
  upi_id: props.company?.upi_id || 'uniqueworld@okhdfcbank',

  // Quotation Defaults
  quote_validity_days: Number(props.settings?.quote_validity_days || 15),
  default_payment_terms: props.settings?.default_payment_terms || '50% Advance with PO, 50% Before Dispatch',
  default_terms_and_conditions: props.settings?.default_terms_and_conditions || '1. Delivery within 10-12 business days post artwork approval.\n2. Taxes applicable as per prevailing GST slabs.\n3. Custom branded merchandise cannot be returned once approved.',
  round_off_totals: props.settings?.round_off_totals === '1',

  // SLA & Controls
  lead_sla_hours: Number(props.settings?.lead_sla_hours || 2),
  telecaller_shared_leads_visibility: props.settings?.telecaller_shared_leads_visibility === '1',
  auto_assign_leads_round_robin: props.settings?.auto_assign_leads_round_robin === '1',
  auto_send_lead_welcome: props.settings?.auto_send_lead_welcome === '1',
  show_website_prices: props.settings?.show_website_prices !== '0',
  auto_followup_escalations: props.settings?.auto_followup_escalations === '1',
  auto_quotation_followups: props.settings?.auto_quotation_followups === '1',
  auto_90d_reorder_reminders: props.settings?.auto_90d_reorder_reminders === '1',

  // Email SMTP Channel
  smtp_enabled: props.settings?.smtp_enabled === '1',
  smtp_host: props.settings?.smtp_host || '',
  smtp_port: Number(props.settings?.smtp_port || 587),
  smtp_encryption: props.settings?.smtp_encryption || 'tls',
  smtp_username: props.settings?.smtp_username || '',
  smtp_password: '',
  smtp_from_address: props.settings?.smtp_from_address || props.company?.email || '',
  smtp_from_name: props.settings?.smtp_from_name || props.company?.name || '',

  // WhatsApp Cloud API Channel
  wa_enabled: props.settings?.wa_enabled === '1',
  wa_phone_number_id: props.settings?.wa_phone_number_id || '',
  wa_business_account_id: props.settings?.wa_business_account_id || '',
  wa_access_token: '',
  wa_webhook_verify_token: props.settings?.wa_webhook_verify_token || 'unique-world-crm-verify',
  wa_app_secret: '',
  wa_quote_template_name: props.settings?.wa_quote_template_name || '',
  wa_quote_template_language: props.settings?.wa_quote_template_language || '',

  // Dynamic Theme & Brand Colors
  theme_preset: props.settings?.theme_preset || 'unique_royal_blue',
  theme_primary_color: props.settings?.theme_primary_color || '#0284C7',
  theme_secondary_color: props.settings?.theme_secondary_color || '#0F172A',
  theme_accent_color: props.settings?.theme_accent_color || '#DC2626',
  theme_success_color: props.settings?.theme_success_color || '#16A34A',
  theme_warning_color: props.settings?.theme_warning_color || '#F59E0B',
});

const selectThemePreset = (preset) => {
  form.theme_preset = preset.id;
  form.theme_primary_color = preset.primary;
  form.theme_accent_color = preset.accent;
  form.theme_success_color = preset.success;
  form.theme_warning_color = preset.warning;

  // Immediate live application to DOM
  if (typeof document !== 'undefined') {
    const root = document.documentElement;
    root.style.setProperty('--color-brand-primary', preset.primary);
    root.style.setProperty('--color-primary', preset.primary);
    root.style.setProperty('--theme-500', preset.primary);
    root.style.setProperty('--theme-600', preset.primary);
    root.style.setProperty('--theme-700', preset.primary);
    root.style.setProperty('--color-emerald-500', preset.primary);
    root.style.setProperty('--color-emerald-600', preset.primary);
    root.style.setProperty('--color-emerald-700', preset.primary);
    root.style.setProperty('--color-teal-500', preset.primary);
    root.style.setProperty('--color-teal-600', preset.primary);
    root.style.setProperty('--color-accent', preset.accent);
    root.style.setProperty('--color-success', preset.success);
    root.style.setProperty('--color-warning', preset.warning);
  }
};

const onColorChange = () => {
  form.theme_preset = 'custom';
  if (typeof document !== 'undefined') {
    const root = document.documentElement;
    root.style.setProperty('--color-brand-primary', form.theme_primary_color);
    root.style.setProperty('--color-primary', form.theme_primary_color);
    root.style.setProperty('--theme-500', form.theme_primary_color);
    root.style.setProperty('--theme-600', form.theme_primary_color);
    root.style.setProperty('--theme-700', form.theme_primary_color);
    root.style.setProperty('--color-emerald-500', form.theme_primary_color);
    root.style.setProperty('--color-emerald-600', form.theme_primary_color);
    root.style.setProperty('--color-emerald-700', form.theme_primary_color);
    root.style.setProperty('--color-teal-500', form.theme_primary_color);
    root.style.setProperty('--color-teal-600', form.theme_primary_color);
    root.style.setProperty('--color-accent', form.theme_accent_color);
    root.style.setProperty('--color-success', form.theme_success_color);
    root.style.setProperty('--color-warning', form.theme_warning_color);
  }
};

const submitSettings = () => {
  form.transform(data => props.canEditSmtp ? data : Object.fromEntries(Object.entries(data).filter(([key]) => !key.startsWith('smtp_'))));
  form.post('/settings/company');
};
</script>
