<template>
  <UiModal
    :modelValue="show"
    title="Import Leads from CSV"
    subtitle="Upload Excel-exported CSV, IndiaMART, or exhibition lead sheets with automatic duplicate protection."
    maxWidth="3xl"
    @update:modelValue="(val) => { if (!val) handleClose(); }"
  >

    <div class="space-y-5">
      <!-- Step Indicator -->
      <div class="flex items-center gap-2 text-xs font-semibold">
        <span
          :class="[
            'px-2.5 py-1 rounded-full',
            step === 1 ? 'bg-indigo-600 text-white' : 'bg-emerald-50 text-emerald-700',
          ]"
        >
          1. Upload &amp; Defaults
        </span>
        <span class="text-slate-300">/</span>
        <span
          :class="[
            'px-2.5 py-1 rounded-full',
            step === 2
              ? 'bg-indigo-600 text-white'
              : step > 2
              ? 'bg-emerald-50 text-emerald-700'
              : 'bg-slate-100 text-slate-500',
          ]"
        >
          2. Dry-Run Preview
        </span>
        <span class="text-slate-300">/</span>
        <span
          :class="[
            'px-2.5 py-1 rounded-full',
            step === 3 ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500',
          ]"
        >
          3. Import Summary
        </span>
      </div>

      <!-- Error Alert -->
      <div
        v-if="errorMessage"
        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 font-medium flex items-start gap-2"
      >
        <XCircle class="w-4 h-4 shrink-0 mt-0.5 text-rose-500" />
        <span>{{ errorMessage }}</span>
      </div>

      <!-- STEP 1: Upload & Defaults -->
      <div v-if="step === 1" class="space-y-4">
        <!-- Sample Template Banner -->
        <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <p class="text-xs font-bold text-indigo-950">Need the exact CSV format?</p>
            <p class="text-[11px] text-indigo-700 mt-0.5">
              Download our sample template (opens in Excel). Required columns: <strong>contact_name</strong> and <strong>phone</strong>.
            </p>
          </div>
          <a
            href="/leads/import/template"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-indigo-200 text-xs font-bold text-indigo-700 hover:bg-indigo-50 shadow-2xs whitespace-nowrap shrink-0"
          >
            <Download class="w-3.5 h-3.5" />
            <span>Download Sample CSV</span>
          </a>
        </div>

        <!-- File Picker -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">Select CSV File (.csv, max 5 MB)</label>
          <label
            class="flex flex-col items-center justify-center w-full border-2 border-dashed rounded-xl px-4 py-6 cursor-pointer transition-colors"
            :class="selectedFile ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-300 hover:border-indigo-400 bg-slate-50/60'"
          >
            <Upload class="w-6 h-6 mb-2" :class="selectedFile ? 'text-emerald-600' : 'text-slate-400'" />
            <span class="text-xs font-bold text-slate-800">
              {{ selectedFile ? selectedFile.name : 'Click to choose a .csv file' }}
            </span>
            <span class="text-[11px] text-slate-500 mt-1">
              {{ selectedFile ? formatFileSize(selectedFile.size) : 'Supports UTF-8 CSV exported from Excel or Google Sheets (up to 1,000 rows)' }}
            </span>
            <input
              ref="fileInputRef"
              type="file"
              accept=".csv,text/csv"
              class="hidden"
              @change="onFileChange"
            />
          </label>
        </div>

        <!-- Import Defaults -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <UiSelect v-model="sourceId" label="Default Lead Source" required>
            <option v-for="s in sources" :key="s.id" :value="s.id">{{ s.name }}</option>
          </UiSelect>

          <UiSelect v-model="statusId" label="Initial Pipeline Stage" required>
            <option v-for="st in columns" :key="st.id" :value="st.id">{{ st.name }}</option>
          </UiSelect>

          <UiSelect v-model="duplicateAction" label="If Duplicate Phone / Email">
            <option value="skip">Skip Duplicate (Recommended)</option>
            <option value="update">Update Existing Lead</option>
            <option value="create_anyway">Create New Anyway</option>
          </UiSelect>
        </div>
      </div>

      <!-- STEP 2: Dry-Run Preview -->
      <div v-if="step === 2 && previewData" class="space-y-4">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-slate-500">Total Rows</p>
            <p class="text-lg font-extrabold text-slate-900 tabular-nums">{{ previewData.summary.total }}</p>
          </div>
          <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-emerald-700">Ready to Import</p>
            <p class="text-lg font-extrabold text-emerald-700 tabular-nums">{{ previewData.summary.ready }}</p>
          </div>
          <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-amber-700">Duplicates Found</p>
            <p class="text-lg font-extrabold text-amber-700 tabular-nums">{{ previewData.summary.duplicates }}</p>
          </div>
          <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-rose-700">Row Errors</p>
            <p class="text-lg font-extrabold text-rose-700 tabular-nums">{{ previewData.summary.errors }}</p>
          </div>
        </div>

        <div class="max-h-72 overflow-y-auto rounded-xl border border-slate-200">
          <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 sticky top-0">
              <tr>
                <th class="px-3 py-2 text-left font-bold text-slate-600">Row</th>
                <th class="px-3 py-2 text-left font-bold text-slate-600">Status</th>
                <th class="px-3 py-2 text-left font-bold text-slate-600">Contact</th>
                <th class="px-3 py-2 text-left font-bold text-slate-600">Phone</th>
                <th class="px-3 py-2 text-left font-bold text-slate-600">Company</th>
                <th class="px-3 py-2 text-left font-bold text-slate-600">Details</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <tr v-for="row in previewData.rows" :key="row.row_number">
                <td class="px-3 py-2 font-mono text-slate-500">#{{ row.row_number }}</td>
                <td class="px-3 py-2">
                  <UiBadge
                    :variant="row.status === 'ready' ? 'success' : row.status === 'duplicate' ? 'warning' : 'danger'"
                    size="sm"
                  >
                    {{ row.status === 'ready' ? 'Ready' : row.status === 'duplicate' ? 'Duplicate' : 'Error' }}
                  </UiBadge>
                </td>
                <td class="px-3 py-2 font-semibold text-slate-800">{{ row.contact_name || '—' }}</td>
                <td class="px-3 py-2 font-mono text-slate-600">{{ row.phone || '—' }}</td>
                <td class="px-3 py-2 text-slate-600">{{ row.company_name || '—' }}</td>
                <td class="px-3 py-2 text-slate-500">{{ row.message }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- STEP 3: Completion Summary -->
      <div v-if="step === 3 && importResult" class="space-y-4">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 flex items-start gap-3">
          <CheckCircle2 class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
          <div>
            <h4 class="text-sm font-bold text-emerald-950">Lead Import Completed</h4>
            <p class="text-xs text-emerald-800 mt-0.5">{{ importResultMessage }}</p>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-emerald-700">Imported</p>
            <p class="text-lg font-extrabold text-emerald-700 tabular-nums">{{ importResult.imported }}</p>
          </div>
          <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-indigo-700">Updated</p>
            <p class="text-lg font-extrabold text-indigo-700 tabular-nums">{{ importResult.updated }}</p>
          </div>
          <div class="rounded-xl border border-amber-200 bg-amber-50/50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-amber-700">Skipped</p>
            <p class="text-lg font-extrabold text-amber-700 tabular-nums">{{ importResult.skipped }}</p>
          </div>
          <div class="rounded-xl border border-rose-200 bg-rose-50/50 px-3 py-2.5">
            <p class="text-[11px] font-semibold text-rose-700">Failed</p>
            <p class="text-lg font-extrabold text-rose-700 tabular-nums">{{ importResult.failed }}</p>
          </div>
        </div>
      </div>
    </div>

    <template #footer>
      <div class="flex items-center justify-between w-full">
        <div>
          <UiButton v-if="step === 2" variant="ghost" size="sm" @click="step = 1" :disabled="loading">
            Back
          </UiButton>
        </div>

        <div class="flex items-center gap-2">
          <UiButton v-if="step < 3" variant="secondary" size="sm" @click="handleClose" :disabled="loading">
            Cancel
          </UiButton>

          <UiButton
            v-if="step === 1"
            variant="primary"
            size="sm"
            :disabled="!selectedFile || !sourceId || !statusId || loading"
            :loading="loading"
            @click="runPreview"
          >
            Preview &amp; Validate CSV
          </UiButton>

          <UiButton
            v-if="step === 2"
            variant="primary"
            size="sm"
            :disabled="loading || !canConfirmImport"
            :loading="loading"
            @click="runImport"
          >
            Confirm Import
          </UiButton>

          <UiButton v-if="step === 3" variant="primary" size="sm" @click="finishAndRefresh">
            Done &amp; View Leads
          </UiButton>
        </div>
      </div>
    </template>
  </UiModal>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import axios from 'axios';
import {
  Upload,
  Download,
  CheckCircle2,
  XCircle,
} from 'lucide-vue-next';
import UiModal from '@/Components/Ui/UiModal.vue';
import UiButton from '@/Components/Ui/UiButton.vue';
import UiBadge from '@/Components/Ui/UiBadge.vue';
import UiSelect from '@/Components/Ui/UiSelect.vue';

const props = defineProps({
  show: { type: Boolean, default: false },
  sources: { type: Array, default: () => [] },
  columns: { type: Array, default: () => [] },
});

const emit = defineEmits(['close', 'imported']);

const step = ref(1);
const loading = ref(false);
const errorMessage = ref('');
const selectedFile = ref(null);
const fileInputRef = ref(null);

const sourceId = ref('');
const statusId = ref('');
const duplicateAction = ref('skip');

const previewData = ref(null);
const importResult = ref(null);
const importResultMessage = ref('');

watch(
  () => props.show,
  (isOpen) => {
    if (isOpen) {
      resetState();
    }
  }
);

const resetState = () => {
  step.value = 1;
  loading.value = false;
  errorMessage.value = '';
  selectedFile.value = null;
  previewData.value = null;
  importResult.value = null;
  importResultMessage.value = '';
  duplicateAction.value = 'skip';
  sourceId.value = props.sources[0]?.id ?? '';
  statusId.value = props.columns[0]?.id ?? '';
  if (fileInputRef.value) {
    fileInputRef.value.value = '';
  }
};

const canConfirmImport = computed(() => {
  if (!previewData.value) return false;
  const s = previewData.value.summary;
  if (s.ready > 0) return true;
  if (s.duplicates > 0 && duplicateAction.value !== 'skip') return true;
  return false;
});

const onFileChange = (event) => {
  errorMessage.value = '';
  const file = event.target.files?.[0] ?? null;
  selectedFile.value = file;
};

const formatFileSize = (bytes) => {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
};

const runPreview = async () => {
  if (!selectedFile.value) return;
  loading.value = true;
  errorMessage.value = '';

  try {
    const formData = new FormData();
    formData.append('file', selectedFile.value);

    const { data } = await axios.post('/leads/import/preview', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    previewData.value = data;
    step.value = 2;
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Unable to parse CSV file. Please check the template format.';
  } finally {
    loading.value = false;
  }
};

const runImport = async () => {
  if (!selectedFile.value) return;
  loading.value = true;
  errorMessage.value = '';

  try {
    const formData = new FormData();
    formData.append('file', selectedFile.value);
    formData.append('source_id', String(sourceId.value));
    formData.append('status_id', String(statusId.value));
    formData.append('duplicate_action', duplicateAction.value);

    const { data } = await axios.post('/leads/import', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    importResult.value = data.summary;
    importResultMessage.value = data.message;
    step.value = 3;
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to import leads. Please try again.';
  } finally {
    loading.value = false;
  }
};

const handleClose = () => {
  if (step.value === 3) {
    emit('imported');
  }
  emit('close');
};

const finishAndRefresh = () => {
  emit('imported');
  emit('close');
};
</script>
