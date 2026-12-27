<template>
  <AuthenticatedLayout>
    <div class="max-w-6xl mx-auto space-y-6 font-sans">
      <!-- Hero Banner -->
      <div class="bg-white border border-slate-200/90 rounded-3xl p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 font-heading">{{ order.order_number }}</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-sky-50 text-sky-700 border border-sky-200">
              {{ formatStatus(order.status) }}
            </span>
            <span class="px-2.5 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-slate-700">
              {{ order.order_type }}
            </span>
            <span v-if="order.artwork_approved_at" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-50 text-emerald-700 border border-emerald-200">
              Artwork Approved
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">
            {{ order.customer?.company_name }} • PO: {{ order.po_number || 'Direct Order' }} • Target Dispatch: {{ order.target_dispatch_date ? String(order.target_dispatch_date).slice(0, 10) : 'TBD' }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <EmailCenterHistoryLink type="order" :id="order.id" />
          <button
            v-if="order.status === 'confirmed'"
            @click="transitionTo('in_production')"
            class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-white font-bold rounded-xl text-xs shadow-sm transition-all"
          >
            Start Production →
          </button>
          <button
            v-if="order.status === 'confirmed' || order.status === 'in_production'"
            @click="transitionTo('ready_for_dispatch')"
            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs shadow-sm transition-all"
          >
            Mark Ready for Dispatch ✓
          </button>
          <button
            type="button"
            @click="showEmailModal = true"
            class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs shadow-sm transition-all"
          >
            ✉️ Email Order Confirmation
          </button>
          <Link href="/orders" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs">
            ← All Orders
          </Link>
        </div>
      </div>

      <!-- Visual Stepper -->
      <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
          <div
            v-for="(step, idx) in steps"
            :key="step.key"
            :class="[
              'p-3 rounded-xl border text-center transition-all',
              currentStepIndex >= idx ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-slate-50 border-slate-200 text-slate-400'
            ]"
          >
            <p class="text-[10px] font-bold uppercase tracking-wider">Step {{ idx + 1 }}</p>
            <p class="text-xs font-bold mt-0.5">{{ step.label }}</p>
          </div>
        </div>
      </div>

      <!-- Tab Navigation -->
      <div class="bg-white border border-slate-200/90 rounded-2xl p-2 flex flex-wrap gap-2 shadow-2xs">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          @click="activeTab = tab.id"
          :class="[
            'px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5',
            activeTab === tab.id ? 'bg-sky-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100'
          ]"
        >
          <span>{{ tab.label }}</span>
          <span v-if="tab.badge !== undefined" class="px-1.5 py-0.2 rounded-full text-[10px] bg-white/20">
            {{ tab.badge }}
          </span>
        </button>
      </div>

      <!-- TAB 1: Items & Commercials -->
      <div v-if="activeTab === 'items'" class="bg-white border border-slate-200/90 rounded-2xl overflow-hidden shadow-2xs">
        <div class="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
          <h3 class="font-bold text-sm text-slate-900">Order Line Items & Commercial Summary</h3>
          <div class="text-xs font-mono font-bold text-slate-700">
            Total: ₹{{ formatCurrency(order.total_amount) }} | Balance:
            <span :class="Number(order.balance_amount) > 0 ? 'text-rose-600' : 'text-emerald-600'">
              ₹{{ formatCurrency(order.balance_amount) }}
            </span>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase font-semibold text-[10px] border-b border-slate-200">
              <tr>
                <th class="px-5 py-3">Item & Placement</th>
                <th class="px-5 py-3 text-center">Qty & UOM</th>
                <th class="px-5 py-3 text-right">Rate</th>
                <th class="px-5 py-3 text-right">GST</th>
                <th class="px-5 py-3 text-right">Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in order.items" :key="item.id">
                <td class="px-5 py-3.5">
                  <p class="font-bold text-slate-900">{{ item.product_name_snapshot }}</p>
                  <p class="text-[11px] text-slate-400 font-mono">SKU: {{ item.sku_snapshot }} • HSN: {{ item.hsn_code }}</p>
                  <span v-if="item.print_position_name" class="inline-block mt-1 px-2 py-0.5 bg-sky-50 text-sky-700 rounded text-[10px] font-semibold">
                    Placement: {{ item.print_position_name }}
                  </span>
                </td>
                <td class="px-5 py-3.5 text-center font-bold text-slate-800">{{ item.quantity }} {{ item.uom || 'PCS' }}</td>
                <td class="px-5 py-3.5 text-right font-mono">₹{{ formatCurrency(item.unit_price) }}</td>
                <td class="px-5 py-3.5 text-right font-mono">{{ item.gst_rate }}%</td>
                <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900">₹{{ formatCurrency(item.total_amount) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 2: Artwork & Designs (Optional) -->
      <div v-if="activeTab === 'artwork'" class="space-y-4">
        <div class="bg-sky-50/70 border border-sky-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <p class="text-xs font-bold text-sky-900">Optional Artwork & Design Files</p>
            <p class="text-[11px] text-sky-700">Save final print files or record client sign-off for future reference. Production is never blocked.</p>
          </div>
          <button
            @click="showArtworkForm = !showArtworkForm"
            class="px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs shadow-xs"
          >
            + Add Artwork Proof
          </button>
        </div>

        <!-- Upload Artwork Form -->
        <form v-if="showArtworkForm" @submit.prevent="submitArtwork" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3 shadow-2xs">
          <div v-if="Object.keys(artworkForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in artworkForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Artwork Title *</label>
              <input v-model="artworkForm.title" type="text" placeholder="e.g. Left Chest Logo Mockup" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" required />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Mockup File (Optional Image/PDF)</label>
              <input type="file" @input="artworkForm.proof_file = $event.target.files[0]" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs text-slate-600" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Placement / Pantone / Print Notes</label>
            <textarea v-model="artworkForm.notes" rows="2" placeholder="Dimensions, thread color, print position notes..." class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl"></textarea>
          </div>
          <div class="flex justify-end gap-2">
            <button type="button" @click="showArtworkForm = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">Cancel</button>
            <button type="submit" :disabled="artworkForm.processing" class="px-4 py-2 bg-sky-600 text-white text-xs font-bold rounded-xl disabled:opacity-50">
              {{ artworkForm.processing ? 'Saving...' : 'Save Artwork' }}
            </button>
          </div>
        </form>

        <!-- Artwork List -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="proof in order.artwork_proofs" :key="proof.id" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs space-y-3">
            <div class="flex items-start justify-between gap-2">
              <div>
                <span class="px-2 py-0.5 bg-slate-100 text-slate-800 font-mono font-bold text-[10px] rounded">v{{ proof.version_number }}</span>
                <h4 class="font-bold text-sm text-slate-900 mt-1">{{ proof.title }}</h4>
              </div>
              <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase', proof.status === 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200']">
                {{ proof.status }}
              </span>
            </div>
            <p v-if="proof.notes" class="text-xs text-slate-600">{{ proof.notes }}</p>
            <div v-if="proof.file_path" class="text-xs">
              <a :href="`/storage/${proof.file_path}`" target="_blank" class="text-sky-600 font-semibold hover:underline">
                View Uploaded File ({{ proof.file_name }})
              </a>
            </div>
            <div v-if="proof.status === 'approved'" class="p-3 bg-emerald-50/70 border border-emerald-200 rounded-xl text-[11px] text-emerald-800">
              Approved by <strong>{{ proof.client_approved_by }}</strong> via {{ proof.approval_channel }}
            </div>
            <div v-else-if="proof.status === 'rejected'" class="p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
              Revision requested: {{ proof.rejection_reason }}
            </div>
            <div v-else class="pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2">
              <input
                v-model="approvalNames[proof.id]"
                type="text"
                placeholder="Approved by (e.g. Client Name)"
                class="flex-1 px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg"
              />
              <button
                @click="approveProof(proof.id)"
                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-lg"
              >
                Mark Approved
              </button>
              <button type="button" @click="rejectProof(proof.id)" class="px-3 py-1.5 bg-amber-100 text-amber-800 text-xs font-bold rounded-lg">Request revision</button>
            </div>
          </div>
          <div v-if="!order.artwork_proofs?.length" class="md:col-span-2 bg-white border border-dashed border-slate-200 rounded-2xl p-8 text-center text-xs text-slate-400">
            No artwork proofs uploaded yet (optional). Click "+ Add Artwork Proof" if you want to store design files.
          </div>
        </div>
      </div>

      <!-- TAB 3: Production & Job-Work Vendors -->
      <div v-if="activeTab === 'production'" class="space-y-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Production Stages & Job-Work Vendor Assignment</h3>
            <p class="text-xs text-slate-500">Assign internal stages or external job-work vendors (printers, embroiderers) and track completion.</p>
          </div>
          <button
            @click="showStageForm = !showStageForm"
            class="px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs"
          >
            + Add Stage
          </button>
        </div>

        <form v-if="showStageForm" @submit.prevent="submitNewStage" class="bg-white border border-slate-200 rounded-2xl p-5 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end shadow-2xs">
          <div v-if="Object.keys(newStageForm.errors).length" class="sm:col-span-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in newStageForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Stage Master</label>
            <select v-model="newStageForm.production_stage_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
              <option value="">-- Custom Stage --</option>
              <option v-for="st in productionStagesMaster" :key="st.id" :value="st.id">{{ st.name }}</option>
            </select>
          </div>
          <div v-if="!newStageForm.production_stage_id">
            <label class="block text-xs font-bold text-slate-700 mb-1">Custom Stage Name *</label>
            <input v-model="newStageForm.stage_name" type="text" placeholder="e.g. Heat Transfer" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" required />
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Assign Vendor (Optional)</label>
            <select v-model="newStageForm.vendor_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
              <option value="">In-House / None</option>
              <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
            </select>
          </div>
          <div>
            <button type="submit" :disabled="newStageForm.processing" class="w-full px-4 py-2 bg-sky-600 text-white text-xs font-bold rounded-xl disabled:opacity-50">
              {{ newStageForm.processing ? 'Adding...' : 'Add Production Stage' }}
            </button>
          </div>
        </form>

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-2xs">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase font-semibold text-[10px] border-b border-slate-200">
              <tr>
                <th class="px-5 py-3">Stage</th>
                <th class="px-5 py-3">Assigned Vendor</th>
                <th class="px-5 py-3">Target Date</th>
                <th class="px-5 py-3">Stage Status</th>
                <th class="px-5 py-3 text-right">Update</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="stage in order.production_stages" :key="stage.id">
                <td class="px-5 py-3.5 font-bold text-slate-900">{{ stage.stage_name }}</td>
                <td class="px-5 py-3.5">
                  <select
                    :value="stage.vendor_id || ''"
                    @change="updateStage(stage.id, { vendor_id: $event.target.value || null })"
                    class="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg"
                  >
                    <option value="">In-House</option>
                    <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }}</option>
                  </select>
                </td>
                <td class="px-5 py-3.5">
                  <input
                    type="date"
                    :value="stage.target_date ? String(stage.target_date).slice(0, 10) : ''"
                    @change="updateStage(stage.id, { target_date: $event.target.value || null })"
                    class="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg"
                  />
                </td>
                <td class="px-5 py-3.5">
                  <select
                    :value="stage.status"
                    @change="updateStage(stage.id, { status: $event.target.value })"
                    class="px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg font-semibold"
                  >
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                    <option value="skipped">Skipped</option>
                  </select>
                </td>
                <td class="px-5 py-3.5 text-right">
                  <span :class="['px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase', stage.status === 'completed' ? 'bg-emerald-50 text-emerald-700' : stage.status === 'in_progress' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600']">
                    {{ formatStatus(stage.status) }}
                  </span>
                </td>
              </tr>
              <tr v-if="!order.production_stages?.length">
                <td colspan="5" class="text-center py-8 text-slate-400 italic text-xs">
                  No production stages initialized for this order. Click "+ Add Stage" to track stages.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 4: Dispatch & Delivery Challans -->
      <div v-if="activeTab === 'dispatch'" class="space-y-4">
        <div v-if="Number(order.balance_amount) > 0" class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div>
            <p class="text-xs font-bold text-amber-900">Pre-Dispatch Payment Notice</p>
            <p class="text-[11px] text-amber-800">
              Outstanding balance of <strong>₹{{ formatCurrency(order.balance_amount) }}</strong> remains on this order. Confirm clearance or proceed with authorized dispatch.
            </p>
          </div>
          <button @click="activeTab = 'payments'" class="px-3 py-1.5 bg-amber-600 text-white text-xs font-bold rounded-lg">
            View Payments →
          </button>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex items-center justify-between">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Delivery Challans & Courier Tracking</h3>
            <p class="text-xs text-slate-500">Generate partial or final delivery challans with branded DomPDF and tracking numbers.</p>
          </div>
          <button @click="showDispatchForm = !showDispatchForm" class="px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-bold rounded-xl text-xs">
            + Generate Challan
          </button>
        </div>

        <form v-if="showDispatchForm" @submit.prevent="submitDispatch" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-2xs">
          <div v-if="Object.keys(dispatchForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in dispatchForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Dispatch Type</label>
              <select v-model="dispatchForm.dispatch_type" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="final">Final Dispatch</option>
                <option value="partial">Partial Batch Dispatch</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Dispatch Date *</label>
              <input v-model="dispatchForm.dispatch_date" type="date" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" required />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Courier / Transport Name *</label>
              <input v-model="dispatchForm.courier_name" type="text" placeholder="e.g. Blue Dart Express" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" required />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Dispatch Method</label>
              <select v-model="dispatchForm.dispatch_method_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="">-- Select --</option>
                <option v-for="dm in dispatchMethods" :key="dm.id" :value="dm.id">{{ dm.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Packaging Type</label>
              <select v-model="dispatchForm.packaging_type_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="">-- Standard --</option>
                <option v-for="pk in packagingTypes" :key="pk.id" :value="pk.id">{{ pk.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Warehouse</label>
              <select v-model="dispatchForm.warehouse_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="">-- Main --</option>
                <option v-for="wh in warehouses" :key="wh.id" :value="wh.id">{{ wh.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Tracking / AWB No</label>
              <input v-model="dispatchForm.tracking_number" type="text" placeholder="AWB / LR Number" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Boxes Count</label>
              <input v-model.number="dispatchForm.boxes_count" type="number" min="1" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Total Weight (kg)</label>
              <input v-model.number="dispatchForm.total_weight_kg" type="number" step="0.1" min="0" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
              <input v-model="dispatchForm.notes" type="text" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
          </div>

          <div class="flex items-center justify-between gap-3 pt-1">
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
              <input v-model="dispatchForm.is_self_pickup" type="checkbox" class="w-4 h-4 text-sky-600 rounded" />
              <span>Self-Pickup / Ex-Works (No Delivery Address Required)</span>
            </label>
            <div class="flex justify-end gap-2">
              <button type="button" @click="showDispatchForm = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">Cancel</button>
              <button type="submit" :disabled="dispatchForm.processing" class="px-4 py-2 bg-sky-600 text-white text-xs font-bold rounded-xl">
                {{ dispatchForm.processing ? 'Generating...' : 'Generate Delivery Challan' }}
              </button>
            </div>
          </div>
        </form>

        <div class="space-y-3">
          <div v-for="dc in order.dispatches" :key="dc.id" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="font-mono font-bold text-sm text-sky-700">{{ dc.challan_number }}</span>
                <span class="px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] font-bold uppercase">{{ dc.dispatch_type }}</span>
                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold uppercase', dc.status === 'delivered' ? 'bg-emerald-50 text-emerald-700' : 'bg-purple-50 text-purple-700']">
                  {{ dc.status }}
                </span>
              </div>
              <p class="text-xs text-slate-600 mt-1">
                Courier: <strong>{{ dc.courier_name }}</strong> • Tracking: {{ dc.tracking_number || 'N/A' }} • Boxes: {{ dc.boxes_count }}
              </p>
            </div>
            <div class="flex items-center gap-2">
              <a :href="`/orders/${order.id}/dispatches/${dc.id}/pdf`" target="_blank" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold">
                Download Challan PDF
              </a>
              <button
                v-if="dc.status !== 'delivered'"
                @click="markDelivered(dc.id)"
                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold"
              >
                Mark Delivered ✓
              </button>
            </div>
          </div>
          <div v-if="!order.dispatches?.length" class="bg-white border border-dashed border-slate-200 rounded-2xl p-8 text-center text-xs text-slate-400">
            No delivery challans generated yet. Click "+ Generate Challan" when ready to ship.
          </div>
        </div>
      </div>

      <!-- TAB 5: Payments Schedule & Ledger -->
      <div v-if="activeTab === 'payments'" class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-[11px] font-bold text-slate-400 uppercase">Order Total</p>
            <p class="text-xl font-black text-slate-900 font-mono mt-1">₹{{ formatCurrency(order.total_amount) }}</p>
          </div>
          <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-[11px] font-bold text-emerald-600 uppercase">Total Received</p>
            <p class="text-xl font-black text-emerald-700 font-mono mt-1">₹{{ formatCurrency(order.paid_amount) }}</p>
          </div>
          <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
            <p class="text-[11px] font-bold text-rose-600 uppercase">Outstanding Balance</p>
            <p class="text-xl font-black text-rose-700 font-mono mt-1">₹{{ formatCurrency(order.balance_amount) }}</p>
          </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-2xs flex items-center justify-between">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Payment Receipts Ledger</h3>
            <p class="text-xs text-slate-500">Log advance, balance, or full payments with UTR reference.</p>
          </div>
          <button @click="showPaymentForm = !showPaymentForm" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl text-xs">
            + Log Payment Receipt
          </button>
        </div>

        <form v-if="showPaymentForm" @submit.prevent="submitPayment" class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4 shadow-2xs">
          <div v-if="Object.keys(paymentForm.errors).length" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs space-y-0.5">
            <p v-for="(msg, field) in paymentForm.errors" :key="field">• {{ msg }}</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Payment Type</label>
              <select v-model="paymentForm.payment_type" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="advance">Advance Payment</option>
                <option value="balance">Balance Payment</option>
                <option value="full">Full Settlement</option>
                <option value="ad_hoc">Partial / Ad-hoc</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Amount (₹) *</label>
              <input v-model.number="paymentForm.amount" type="number" step="0.01" min="1" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" required />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Payment Date *</label>
              <input v-model="paymentForm.payment_date" type="date" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" required />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Payment Mode</label>
              <select v-model="paymentForm.payment_mode_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="">NEFT / RTGS / UPI</option>
                <option v-for="pm in paymentModes" :key="pm.id" :value="pm.id">{{ pm.name }}</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Deposit Bank Account</label>
              <select v-model="paymentForm.bank_account_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                <option value="">-- Primary Bank --</option>
                <option v-for="ba in bankAccounts" :key="ba.id" :value="ba.id">{{ ba.account_title }} ({{ ba.bank_name }})</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">UTR / Transaction Reference</label>
              <input v-model="paymentForm.transaction_reference" type="text" placeholder="UTR / Cheque No" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
              <input v-model="paymentForm.notes" type="text" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl" />
            </div>
          </div>

          <div class="flex justify-end gap-2">
            <button type="button" @click="showPaymentForm = false" class="px-3 py-1.5 text-xs font-semibold text-slate-600">Cancel</button>
            <button type="submit" :disabled="paymentForm.processing" class="px-4 py-2 bg-emerald-600 text-white text-xs font-bold rounded-xl">
              {{ paymentForm.processing ? 'Recording...' : 'Save Payment Receipt' }}
            </button>
          </div>
        </form>

        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-2xs">
          <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase font-semibold text-[10px] border-b border-slate-200">
              <tr>
                <th class="px-5 py-3">Receipt #</th>
                <th class="px-5 py-3">Date & Type</th>
                <th class="px-5 py-3">Mode & UTR</th>
                <th class="px-5 py-3 text-right">Amount</th>
                <th class="px-5 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="pay in order.payments" :key="pay.id">
                <td class="px-5 py-3.5 font-mono font-bold text-emerald-700">{{ pay.receipt_number }}</td>
                <td class="px-5 py-3.5">
                  <span class="font-semibold text-slate-800">{{ String(pay.payment_date).slice(0, 10) }}</span>
                  <span class="ml-2 px-2 py-0.5 bg-slate-100 text-slate-700 rounded text-[10px] uppercase font-bold">{{ pay.payment_type }}</span>
                </td>
                <td class="px-5 py-3.5 text-slate-600">{{ pay.payment_mode?.name || pay.payment_mode }} • {{ pay.transaction_reference || 'N/A' }}</td>
                <td class="px-5 py-3.5 text-right font-mono font-bold text-slate-900">₹{{ formatCurrency(pay.amount) }}</td>
                <td class="px-5 py-3.5 text-right">
                  <button @click="voidPayment(pay.id)" class="text-rose-600 hover:underline text-[11px] font-semibold">
                    Remove
                  </button>
                </td>
              </tr>
              <tr v-if="!order.payments?.length">
                <td colspan="5" class="text-center py-8 text-slate-400 italic text-xs">
                  No payment receipts recorded yet.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <SendEmailModal
      :show="showEmailModal"
      @close="showEmailModal = false"
      :templates="emailTemplates"
      :defaultTo="order.customer?.email || ''"
      defaultCategory="order_confirmation"
      :orderId="order.id"
      :customerId="order.customer_id"
      :leadId="order.lead_id"
      :mergeVars="{
        customer_name: order.customer?.contact_person || order.customer?.company_name || 'Valued Client',
        order_number: order.order_number,
        grand_total: Number(order.grand_total || 0).toLocaleString('en-IN'),
        company_name: $page.props.auth?.user?.company?.name || 'Unique World',
      }"
    />
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import EmailCenterHistoryLink from '@/Components/EmailCenterHistoryLink.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import SendEmailModal from '@/Components/SendEmailModal.vue';

const props = defineProps({
  order: { type: Object, required: true },
  productionStagesMaster: { type: Array, default: () => [] },
  vendors: { type: Array, default: () => [] },
  dispatchMethods: { type: Array, default: () => [] },
  packagingTypes: { type: Array, default: () => [] },
  warehouses: { type: Array, default: () => [] },
  paymentModes: { type: Array, default: () => [] },
  bankAccounts: { type: Array, default: () => [] },
  emailTemplates: { type: Array, default: () => [] },
});

const showEmailModal = ref(false);

const validTabs = ['items', 'artwork', 'production', 'dispatch', 'payments'];
const initialTab = typeof window !== 'undefined'
  ? new URLSearchParams(window.location.search).get('tab')
  : null;
const activeTab = ref(validTabs.includes(initialTab) ? initialTab : 'items');
const showArtworkForm = ref(false);
const showStageForm = ref(false);
const showDispatchForm = ref(false);
const showPaymentForm = ref(false);
const approvalNames = reactive({});

const tabs = computed(() => [
  { id: 'items', label: 'Items & Commercials', badge: props.order.items?.length || 0 },
  { id: 'artwork', label: 'Artwork & Designs (Optional)', badge: props.order.artwork_proofs?.length || 0 },
  { id: 'production', label: 'Production & Vendors', badge: props.order.production_stages?.length || 0 },
  { id: 'dispatch', label: 'Dispatch & Challans', badge: props.order.dispatches?.length || 0 },
  { id: 'payments', label: 'Payments Ledger', badge: props.order.payments?.length || 0 },
]);

const steps = [
  { key: 'confirmed', label: 'Confirmed' },
  { key: 'in_production', label: 'In Production' },
  { key: 'ready_for_dispatch', label: 'Ready to Dispatch' },
  { key: 'dispatched', label: 'Dispatched' },
  { key: 'delivered', label: 'Delivered' },
];

const currentStepIndex = computed(() => {
  const map = {
    confirmed: 0,
    in_production: 1,
    ready_for_dispatch: 2,
    partially_dispatched: 2,
    dispatched: 3,
    delivered: 4,
  };
  return map[props.order.status] ?? 0;
});

const artworkForm = useForm({
  title: '',
  proof_file: null,
  notes: '',
});

const newStageForm = useForm({
  production_stage_id: '',
  stage_name: '',
  vendor_id: '',
});

const dispatchForm = useForm({
  dispatch_type: 'final',
  dispatch_date: new Date().toISOString().slice(0, 10),
  dispatch_method_id: '',
  packaging_type_id: '',
  warehouse_id: '',
  courier_name: '',
  tracking_number: '',
  boxes_count: 1,
  total_weight_kg: '',
  notes: '',
  is_self_pickup: false,
});

const paymentForm = useForm({
  payment_type: 'advance',
  amount: Math.round((Number(props.order.balance_amount || 0) / 2) * 100) / 100 || 0,
  payment_date: new Date().toISOString().slice(0, 10),
  payment_mode_id: '',
  bank_account_id: '',
  transaction_reference: '',
  notes: '',
});

const transitionTo = (status) => {
  router.post(`/orders/${props.order.id}/status`, { status });
};

const submitArtwork = () => {
  artworkForm.post(`/orders/${props.order.id}/artworks`, {
    forceFormData: true,
    onSuccess: () => {
      artworkForm.reset();
      showArtworkForm.value = false;
    },
  });
};

const approveProof = (proofId) => {
  router.post(`/orders/${props.order.id}/artworks/${proofId}/approve`, {
    client_approved_by: approvalNames[proofId] || 'Client Approved',
    approval_channel: 'whatsapp',
  });
};

const rejectProof = (proofId) => {
  const reason = window.prompt('Enter the reason for requesting a revision:');
  if (!reason?.trim()) return;
  router.post(`/orders/${props.order.id}/artworks/${proofId}/reject`, { reason: reason.trim() }, { preserveScroll: true });
};

const submitNewStage = () => {
  newStageForm.post(`/orders/${props.order.id}/production-stages`, {
    onSuccess: () => {
      newStageForm.reset();
      showStageForm.value = false;
    },
  });
};

const updateStage = (stageId, payload) => {
  router.put(`/orders/${props.order.id}/production-stages/${stageId}`, payload, {
    preserveScroll: true,
  });
};

const submitDispatch = () => {
  dispatchForm.post(`/orders/${props.order.id}/dispatches`, {
    onSuccess: () => {
      dispatchForm.reset();
      showDispatchForm.value = false;
    },
  });
};

const markDelivered = (dispatchId) => {
  router.post(`/orders/${props.order.id}/dispatches/${dispatchId}/delivered`, {}, {
    preserveScroll: true,
  });
};

const submitPayment = () => {
  paymentForm.post(`/orders/${props.order.id}/payments`, {
    onSuccess: () => {
      paymentForm.reset();
      paymentForm.amount = Math.round(Number(props.order.balance_amount || 0) * 100) / 100 || 0;
      showPaymentForm.value = false;
    },
  });
};

const voidPayment = (paymentId) => {
  if (confirm('Remove this payment receipt and recalculate balance?')) {
    router.delete(`/orders/${props.order.id}/payments/${paymentId}`, {
      preserveScroll: true,
    });
  }
};

const formatCurrency = (val) => Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatStatus = (s) => (s || '').replace(/_/g, ' ');
</script>
