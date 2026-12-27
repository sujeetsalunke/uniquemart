<template>
  <AuthenticatedLayout>
    <div class="space-y-5">
      <header>
        <h1 class="text-2xl font-bold text-slate-900">Email Center</h1>
        <p class="mt-1 text-sm text-slate-600">Preview email types and manage company email settings.</p>
      </header>

      <nav aria-label="Email Center sections" class="flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-2">
        <button v-for="tab in tabs" :key="tab.key" type="button" :aria-pressed="activeTab === tab.key"
          :class="['rounded-lg px-3 py-2 text-sm font-semibold', activeTab === tab.key ? 'bg-sky-700 text-white' : 'text-slate-700 hover:bg-slate-100']"
          @click="activeTab = tab.key">{{ tab.label }}</button>
      </nav>

      <section v-if="activeTab === 'templates'" class="grid gap-4 xl:grid-cols-[280px_minmax(0,1fr)]">
        <div class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
          <label for="template-search" class="block text-sm font-semibold">Find a template</label>
          <input id="template-search" v-model="search" type="search" placeholder="Search name or category" class="field" />
          <div class="max-h-[32rem] space-y-1 overflow-y-auto">
            <button v-for="item in filteredTemplates" :key="item.key" type="button"
              :disabled="versionBusy"
              :aria-pressed="selectedKey === item.key"
              :class="['block w-full rounded-lg px-3 py-2 text-left', selectedKey === item.key ? 'bg-sky-50 text-sky-900' : 'hover:bg-slate-50']"
              @click="selectedKey = item.key">
              <span class="block text-sm font-semibold">{{ item.name }}</span>
              <span class="text-xs text-slate-500">{{ item.category }}</span>
            </button>
            <p v-if="!filteredTemplates.length" class="text-sm text-slate-500">No matching templates.</p>
          </div>
        </div>
        <div v-if="selected" class="min-w-0 space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
          <div>
            <h2 class="text-lg font-bold">{{ selected.name }}</h2>
            <p class="text-sm text-slate-600">Preview uses sample data. Save a draft, then publish it explicitly.</p>
            <p class="text-xs text-slate-500">Published templates are available to their connected forms or enabled rules. Check Automation for supported events.</p>
            <p v-if="selected.existing" class="mt-1 text-xs text-slate-500">
              Existing CRM template: {{ selected.existing.name }} ({{ selected.existing.active ? 'active' : 'inactive' }}).
            </p>
            <Link v-if="canEditMasters" href="/masters?table=email_templates" class="mt-2 inline-block text-sm font-semibold text-sky-700 underline">
              Open existing CRM templates
            </Link>
          </div>
          <form class="space-y-3" @submit.prevent="renderPreview">
            <div>
              <label for="preview-subject" class="label">Subject</label>
              <input id="preview-subject" v-model="previewForm.subject" class="field" maxlength="255" required />
            </div>
            <div>
              <label for="preview-body" class="label">HTML body</label>
              <textarea id="preview-body" v-model="previewForm.body" class="field font-mono" rows="7" maxlength="20000" required />
              <p class="mt-1 text-xs text-slate-500">Variables: {{ Object.keys(selected.variables).map(formatVariable).join(', ') || 'None' }}</p>
            </div>
            <p v-if="previewError" role="alert" class="text-sm text-rose-700">{{ previewError }}</p>
            <button type="submit" class="primary" :disabled="previewLoading">{{ previewLoading ? 'Rendering…' : 'Update preview' }}</button>
            <button v-if="canManage && selected.mode !== 'system'" type="button" class="secondary ml-2"
              :disabled="versionBusy || versionsLoading" @click="saveDraft">Save new draft</button>
          </form>
          <div v-if="versions.length" class="space-y-2 border-t border-slate-200 pt-4">
            <label for="template-version" class="label">Saved versions</label>
            <select id="template-version" v-model="selectedVersionId" class="field" @change="loadVersion">
              <option v-for="version in versions" :key="version.id" :value="version.id">
                Version {{ version.version_number }} · {{ version.state }}
              </option>
            </select>
            <div v-if="canPublish && currentVersion" class="flex flex-wrap gap-2">
              <button v-if="currentVersion.state === 'draft'" type="button" class="primary" :disabled="versionBusy" @click="versionAction('publish')">Publish version</button>
              <button v-else type="button" class="secondary" :disabled="versionBusy" @click="versionAction('restore')">Copy to new draft</button>
            </div>
          </div>
          <p v-if="actionError" role="alert" class="text-sm text-rose-700">{{ actionError }}</p>
          <p v-if="actionMessage" role="status" class="text-sm text-emerald-700">{{ actionMessage }}</p>
          <form v-if="canTest" class="space-y-2 border-t border-slate-200 pt-4" @submit.prevent="sendPreviewTest">
            <label for="preview-test-email" class="label">Send sample preview to test email</label>
            <input id="preview-test-email" v-model="previewTestEmail" class="field" type="email" required maxlength="191" />
            <button type="submit" class="secondary" :disabled="versionBusy">Send test</button>
          </form>
          <div v-if="previewHtml" class="space-y-2 border-t border-slate-200 pt-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="font-semibold">Preview: {{ previewSubject }}</h3>
              <button type="button" class="secondary" :aria-pressed="mobilePreview" @click="mobilePreview = !mobilePreview">
                {{ mobilePreview ? 'Desktop width' : 'Mobile width' }}
              </button>
            </div>
            <iframe title="Email preview" sandbox="" tabindex="-1" :srcdoc="previewHtml"
              :class="['pointer-events-none mx-auto block h-[440px] w-full rounded-lg border border-slate-200', mobilePreview ? 'max-w-[360px]' : '']" />
          </div>
        </div>
      </section>

      <section v-if="activeTab === 'branding'" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold">Email branding</h2>
        <p class="text-sm text-slate-600">Saved branding applies to newly rendered company emails.</p>
        <form class="space-y-3" @submit.prevent="saveBrand">
          <div><label for="brand-color" class="label">Header color</label>
            <input id="brand-color" v-model="brandForm.primary_color" class="field" pattern="#[0-9a-fA-F]{6}" required :disabled="!canManage" /></div>
          <div><label for="brand-logo" class="label">Logo URL (optional)</label>
            <input id="brand-logo" v-model="brandForm.logo_url" class="field" type="url" :disabled="!canManage" />
            <p class="mt-1 text-xs text-slate-500">HTTPS image on the application domain under /images/ or /storage/.</p></div>
          <div><label for="brand-signature" class="label">Signature</label>
            <textarea id="brand-signature" v-model="brandForm.signature" class="field" rows="3" maxlength="500" :disabled="!canManage" /></div>
          <div><label for="brand-footer" class="label">Footer</label>
            <textarea id="brand-footer" v-model="brandForm.footer" class="field" rows="3" maxlength="500" :disabled="!canManage" /></div>
          <p v-for="(error, key) in brandForm.errors" :key="key" role="alert" class="text-sm text-rose-700">{{ error }}</p>
          <button v-if="canManage" type="submit" class="primary" :disabled="brandForm.processing">Save branding</button>
        </form>
      </section>

      <section v-if="activeTab === 'automation'" class="space-y-3 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold">Existing automation settings</h2>
        <p class="text-sm text-slate-600">Legacy CRM switches. Once an Email Center rule is saved, it controls that email flow. Other legacy channels keep their own settings.</p>
        <div v-for="rule in automation" :key="rule.name" class="flex items-center justify-between border-b border-slate-100 py-2 text-sm">
          <span>{{ rule.name }}</span><span :class="rule.enabled ? 'text-emerald-700' : 'text-slate-500'">{{ rule.enabled ? 'On' : 'Off' }}</span>
        </div>
        <Link href="/settings/company" class="inline-block text-sm font-semibold text-sky-700 underline">Open company settings</Link>
        <form v-if="canAutomate" class="mt-4 max-w-xl space-y-3 border-t border-slate-200 pt-4" @submit.prevent="saveRule">
          <h3 class="font-semibold">Email Center rule settings</h3>
          <p class="text-sm text-slate-600">Automatic sending requires a published template, an eligible dry run and confirmation. New rules start off.</p>
          <div><label for="rule-key" class="label">Email type</label>
            <select id="rule-key" v-model="ruleKey" class="field">
              <option v-for="t in editableTemplates" :key="t.key" :value="t.key">{{ t.name }}</option>
            </select></div>
          <p class="text-sm text-slate-600">Audience: {{ templates.find(t => t.key === ruleKey)?.audience || 'unknown' }}</p>
          <div><label for="rule-mode" class="label">Mode</label>
            <select id="rule-mode" v-model="ruleForm.mode" class="field"><option value="off">Off</option><option v-if="manualEvents.includes(ruleKey)" value="manual">Manual</option>
              <option v-if="supportedEvents.includes(ruleKey)" value="automatic">Automatic</option></select></div>
          <div><label for="rule-delay" class="label">Delay in minutes</label>
            <input id="rule-delay" v-model.number="ruleForm.delay_minutes" type="number" min="0" max="10080" required class="field" /></div>
          <div><label for="rule-timezone" class="label">Timezone</label>
            <input id="rule-timezone" v-model="ruleForm.timezone" required class="field" placeholder="Asia/Kolkata" /></div>
          <div class="grid grid-cols-2 gap-2">
            <div><label for="quiet-start" class="label">Quiet start</label><input id="quiet-start" v-model="ruleForm.quiet_start" type="time" class="field" /></div>
            <div><label for="quiet-end" class="label">Quiet end</label><input id="quiet-end" v-model="ruleForm.quiet_end" type="time" class="field" /></div>
          </div>
          <div><label for="rule-limit" class="label">Daily limit (optional)</label>
            <input id="rule-limit" v-model.number="ruleForm.daily_limit" type="number" min="1" max="10000" :required="ruleForm.mode === 'automatic'" class="field" /></div>
          <div v-if="ruleForm.mode === 'automatic'" class="space-y-2 rounded-lg border border-slate-200 p-3">
            <label for="dry-entity" class="label">Example record ID for dry run</label>
            <input id="dry-entity" v-model.number="dryEntity" type="number" min="1" class="field" required />
            <label for="dry-context" class="label">Milestone or context (if required)</label>
            <input id="dry-context" v-model="dryContext" class="field" placeholder="e.g. 3d, rejected, expiring" />
            <button type="button" class="secondary" :disabled="versionBusy" @click="runDry">Run dry run</button>
            <p v-if="dryToken" class="text-sm text-emerald-700">Eligible. Saving requires confirmation.</p>
          </div>
          <button class="primary" :disabled="versionBusy">Save rule</button>
        </form>
        <form v-if="canAutomate" class="mt-4 max-w-xl space-y-3 border-t border-slate-200 pt-4" @submit.prevent="savePreference">
          <h3 class="font-semibold">Recipient preference</h3>
          <p class="text-sm text-slate-600">A transactional suppression blocks Email Center quotation dispatch. Existing email flows are unaffected.</p>
          <div><label for="pref-email" class="label">Email address</label><input id="pref-email" v-model="preferenceForm.email" type="email" required class="field" /></div>
          <div><label for="pref-purpose" class="label">Purpose</label>
            <select id="pref-purpose" v-model="preferenceForm.purpose" class="field"><option value="transactional">Transactional</option><option value="marketing">Marketing</option></select></div>
          <button type="button" class="secondary" :disabled="versionBusy || !preferenceForm.email" @click="lookupPreference">Check current preference</button>
          <p v-if="preferenceStatus" class="text-sm text-slate-600">Current: {{ preferenceStatus.state }} · {{ preferenceStatus.source || 'No evidence' }} <span v-if="preferenceStatus.recorded_at">· {{ preferenceStatus.recorded_at }}</span></p>
          <div><label for="pref-state" class="label">State</label>
            <select id="pref-state" v-model="preferenceForm.state" class="field"><option value="suppressed">Suppressed</option><option value="unknown">Unknown</option><option v-if="preferenceForm.purpose === 'transactional'" value="consented">Consented</option></select></div>
          <div><label for="pref-source" class="label">Evidence reference</label><input id="pref-source" v-model="preferenceForm.source" required maxlength="128" class="field" /></div>
          <button class="primary" :disabled="versionBusy">Save preference</button>
        </form>
        <p v-if="actionError" role="alert" class="text-sm text-rose-700">{{ actionError }}</p>
        <p v-if="actionMessage" role="status" class="text-sm text-emerald-700">{{ actionMessage }}</p>
      </section>

      <section v-if="activeTab === 'history'" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <h2 class="text-lg font-bold">Email history</h2>
        <p class="text-sm text-slate-600">Sent records do not confirm inbox delivery. Recipients are masked here.</p>
        <div class="space-y-2 border-b border-slate-200 pb-4">
          <h3 class="font-semibold">Email Center dispatches</h3>
          <p class="text-xs text-slate-600">Accepted means SMTP accepted the message. Ambiguous or stuck sending records require review before any resend.</p>
          <p v-if="dispatchFilter.entity_id" class="text-sm text-slate-600">Record: {{ dispatchFilter.entity_type }} #{{ dispatchFilter.entity_id }}
            <Link href="/email-center?tab=history" class="text-sky-700 underline">Clear record filter</Link></p>
          <form class="flex flex-wrap items-end gap-2" @submit.prevent="filterDispatches">
            <div><label for="dispatch-state" class="label">State</label><select id="dispatch-state" v-model="dispatchFilter.state" class="field"><option value="">All</option><option v-for="state in ['queued', 'sending', 'accepted', 'suppressed', 'failed', 'ambiguous']" :key="state" :value="state">{{ state }}</option></select></div>
            <div><label for="dispatch-event" class="label">Email type</label><select id="dispatch-event" v-model="dispatchFilter.event" class="field"><option value="">All</option><option v-for="t in templates" :key="t.key" :value="t.key">{{ t.name }}</option></select></div>
            <div><label for="dispatch-from" class="label">From</label><input id="dispatch-from" v-model="dispatchFilter.from" type="date" class="field" /></div>
            <div><label for="dispatch-to" class="label">To</label><input id="dispatch-to" v-model="dispatchFilter.to" type="date" class="field" /></div>
            <button class="secondary">Filter</button>
          </form>
          <div v-for="dispatch in dispatchPage.data" :key="dispatch.id" class="flex flex-wrap items-center gap-2 border-b border-slate-100 py-2 text-sm">
            <span>#{{ dispatch.id }} · {{ dispatch.event_key }} · {{ dispatch.recipient }}</span>
            <Link v-if="dispatch.entity_url" :href="dispatch.entity_url" class="text-sky-700 underline">Open record</Link>
            <span>{{ dispatch.state }} ({{ dispatch.attempts }} attempts)</span>
            <span v-if="dispatch.error_code" class="text-rose-700">{{ dispatch.error_code }}</span>
            <button v-if="canRetry && ['queued', 'failed'].includes(dispatch.state) && dispatch.attempts < 3"
              type="button" class="secondary" :disabled="versionBusy" @click="retryDispatch(dispatch.id)">Requeue</button>
          </div>
          <p v-if="!dispatchPage.data.length" class="text-sm text-slate-500">No matching dispatches.</p>
          <div class="flex flex-wrap gap-2"><template v-for="link in dispatchPage.links" :key="link.label"><Link v-if="link.url" :href="link.url" class="secondary" :aria-label="link.label">{{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}</Link></template></div>
          <p v-if="actionError" role="alert" class="text-sm text-rose-700">{{ actionError }}</p>
          <p v-if="actionMessage" role="status" class="text-sm text-emerald-700">{{ actionMessage }}</p>
        </div>
        <form class="flex flex-wrap items-end gap-2" @submit.prevent="filterHistory">
          <div><label for="history-status" class="label">Status</label>
            <select id="history-status" v-model="historyStatus" class="field">
              <option value="">All</option><option value="queued">Queued</option><option value="sent">Sent</option><option value="failed">Failed</option>
            </select></div>
          <button type="submit" class="secondary">Filter</button>
        </form>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="border-b text-slate-600"><tr><th class="p-2">Date</th><th class="p-2">Recipient</th><th class="p-2">Subject</th><th class="p-2">Status</th></tr></thead>
            <tbody><tr v-for="log in logs.data" :key="log.id" class="border-b border-slate-100">
              <td class="whitespace-nowrap p-2">{{ log.created_at }}</td><td class="p-2">{{ log.recipient }}</td>
              <td class="p-2">{{ log.subject }}<p v-if="log.error" class="text-xs text-rose-700">{{ log.error }}</p></td>
              <td class="p-2">{{ log.status }}</td>
            </tr></tbody>
          </table>
          <p v-if="!logs.data.length" class="p-3 text-sm text-slate-500">No emails match this filter.</p>
        </div>
        <div class="flex flex-wrap gap-2">
          <template v-for="link in logs.links" :key="link.label">
            <Link v-if="link.url" :href="link.url" class="secondary" :aria-label="link.label">{{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}</Link>
          </template>
        </div>
      </section>

      <section v-if="activeTab === 'smtp'" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold">SMTP settings</h2>
        <p class="text-sm text-slate-600">Company SMTP: {{ smtp.enabled ? 'Enabled' : 'Disabled' }} ·
          {{ smtp.configured ? 'Host configured' : 'Host not configured' }} · {{ smtp.encryption || 'Default TLS' }}
          <span v-if="smtp.port"> · Port {{ smtp.port }}</span>
        </p>
        <p class="text-sm text-slate-600">Password: {{ smtp.has_password ? 'Saved (hidden)' : 'Not saved' }}</p>
        <Link href="/settings/company?tab=channels" class="inline-block text-sm font-semibold text-sky-700 underline">Edit SMTP in company settings</Link>
        <div v-if="canTest" class="space-y-3 border-t border-slate-200 pt-4">
          <button type="button" class="secondary" :disabled="checking" @click="checkSmtp">{{ checking ? 'Checking…' : 'Check connection' }}</button>
          <p class="text-xs text-slate-500">Connection check does not send an email.</p>
          <form class="space-y-2" @submit.prevent="sendTest">
            <label for="test-email" class="label">Test recipient</label>
            <input id="test-email" v-model="testForm.test_email" class="field" type="email" required maxlength="191" />
            <p v-if="testForm.errors.test_email" role="alert" class="text-sm text-rose-700">{{ testForm.errors.test_email }}</p>
            <button type="submit" class="primary" :disabled="testForm.processing">Send test email</button>
          </form>
        </div>
      </section>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
  templates: { type: Array, required: true }, initialTab: { type: String, default: 'templates' },
  statusFilter: { type: String, default: '' }, logs: { type: Object, required: true },
  brand: { type: Object, required: true }, smtp: { type: Object, required: true },
  automation: { type: Array, required: true }, canManage: Boolean, canEditMasters: Boolean,
  canPublish: Boolean, canAutomate: Boolean, canRetry: Boolean, canTest: Boolean,
  dispatchPage: { type: Object, default: () => ({ data: [], links: [] }) }, dispatchFilters: { type: Object, default: () => ({}) },
  storedRules: { type: [Object, Array], default: () => ({}) },
  supportedEvents: { type: Array, default: () => [] },
  manualEvents: { type: Array, default: () => [] },
});
const tabs = [
  { key: 'templates', label: 'Templates' }, { key: 'branding', label: 'Branding' },
  { key: 'automation', label: 'Automation' }, { key: 'history', label: 'Email History' }, { key: 'smtp', label: 'SMTP Settings' },
];
const activeTab = ref(props.initialTab);
const search = ref('');
const selectedKey = ref('quotation_pdf');
const selected = computed(() => props.templates.find(t => t.key === selectedKey.value));
const filteredTemplates = computed(() => props.templates.filter(t => (t.name + ' ' + t.category).toLowerCase().includes(search.value.toLowerCase())));
const formatVariable = (name) => String.fromCharCode(123, 123) + name + String.fromCharCode(125, 125);
const previewForm = useForm({ subject: '', body: '' });
const previewHtml = ref('');
const previewSubject = ref('');
const previewError = ref('');
const previewLoading = ref(false);
const mobilePreview = ref(false);
let previewRequest = 0;
let versionsRequest = 0;
const versions = ref([]);
const selectedVersionId = ref(null);
const currentVersion = computed(() => versions.value.find(v => v.id === selectedVersionId.value));
const versionsLoading = ref(false);
const versionBusy = ref(false);
const actionError = ref('');
const actionMessage = ref('');
const previewTestEmail = ref('');

function sendPreviewTest() {
  if (!window.confirm('Send a real TEST email with sample data to ' + previewTestEmail.value + '?')) return;
  performAction(async () => {
    await axios.post('/email-center/test', {
      key: selectedKey.value, recipient: previewTestEmail.value, confirmed: true,
      subject: previewForm.subject, body: previewForm.body,
    });
  }, 'Test email accepted by the mail transport.');
}

function errorText(error) {
  const errors = error.response?.data?.errors;
  return errors ? Object.values(errors).flat()[0] : 'The request could not be completed. Please try again.';
}

async function loadVersions(key, preferredId = null) {
  const request = ++versionsRequest;
  versionsLoading.value = true;
  try {
    const { data } = await axios.get('/email-center/templates/' + key);
    if (request !== versionsRequest || selectedKey.value !== key) return;
    versions.value = data.versions;
    selectedVersionId.value = versions.value.find(v => v.id === preferredId)?.id
      ?? versions.value.find(v => v.state === 'draft')?.id
      ?? versions.value.find(v => v.state === 'published')?.id ?? null;
    if (selectedVersionId.value) loadVersion();
    else renderPreview();
  } catch (error) {
    if (request === versionsRequest) {
      actionError.value = errorText(error);
      renderPreview();
    }
  } finally {
    if (request === versionsRequest) versionsLoading.value = false;
  }
}

function loadVersion() {
  if (!currentVersion.value) return;
  previewForm.subject = currentVersion.value.subject;
  previewForm.body = currentVersion.value.body_html;
  renderPreview();
}

async function performAction(action, message) {
  if (versionBusy.value) return;
  versionBusy.value = true;
  actionError.value = '';
  actionMessage.value = '';
  try {
    await action();
    actionMessage.value = message;
  } catch (error) {
    actionError.value = errorText(error);
  } finally {
    versionBusy.value = false;
  }
}

function saveDraft() {
  const key = selectedKey.value;
  performAction(async () => {
    const { data } = await axios.post('/email-center/templates/' + key + '/draft', {
      subject: previewForm.subject, body: previewForm.body,
    });
    await loadVersions(key, data.version_id);
  }, 'Draft saved. Publish it when ready.');
}

function versionAction(action) {
  const key = selectedKey.value;
  const id = selectedVersionId.value;
  const prompt = action === 'publish' ? 'Publish this saved version for the company?' : 'Copy this version to a new draft?';
  if (!id || !window.confirm(prompt)) return;
  performAction(async () => {
    const { data } = await axios.post('/email-center/templates/' + key + '/' + action, { version_id: id });
    await loadVersions(key, data.version_id);
  }, action === 'publish' ? 'Version published.' : 'New draft created.');
}
async function renderPreview() {
  const request = ++previewRequest;
  previewLoading.value = true;
  previewError.value = '';
  try {
    const { data } = await axios.post('/email-center/preview', { key: selectedKey.value, subject: previewForm.subject, body: previewForm.body });
    if (request !== previewRequest) return;
    previewSubject.value = data.subject;
    previewHtml.value = data.html.replace('<head>', '<head><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src https:;">');
  } catch (error) {
    if (request !== previewRequest) return;
    previewError.value = error.response?.data?.errors?.body?.[0] || 'Could not render the preview.';
    previewHtml.value = '';
  } finally {
    if (request === previewRequest) previewLoading.value = false;
  }
}
function selectTemplate() {
  if (!selected.value) return;
  ++previewRequest;
  previewLoading.value = false;
  versions.value = [];
  selectedVersionId.value = null;
  actionError.value = '';
  actionMessage.value = '';
  previewForm.subject = selected.value.subject;
  previewForm.body = selected.value.body;
  previewHtml.value = '';
  loadVersions(selectedKey.value);
}
watch(selectedKey, selectTemplate);
onMounted(selectTemplate);

const editableTemplates = computed(() => props.templates.filter(t => t.mode !== 'system'));
const ruleKey = ref('quotation_followup');
const ruleCache = reactive({ ...props.storedRules });
const ruleForm = reactive({ mode: 'off', delay_minutes: 0, timezone: 'Asia/Kolkata', quiet_start: '', quiet_end: '', daily_limit: '' });
const dryEntity = ref(null);
const dryContext = ref('');
const dryToken = ref('');
watch([ruleKey, dryEntity, dryContext, () => ruleForm.mode], () => { dryToken.value = ''; });
function loadRule() {
  const rule = ruleCache[ruleKey.value] || {};
  Object.assign(ruleForm, {
    mode: rule.mode || 'off', delay_minutes: rule.delay_minutes ?? 0,
    timezone: rule.timezone || 'Asia/Kolkata', quiet_start: (rule.quiet_start || '').slice(0, 5),
    quiet_end: (rule.quiet_end || '').slice(0, 5), daily_limit: rule.daily_limit ?? '',
  });
}
watch(ruleKey, loadRule, { immediate: true });
function saveRule() {
  const key = ruleKey.value;
  if (ruleForm.mode === 'automatic' && (!dryToken.value || !window.confirm('Enable automatic emails for this company and rule?'))) return;
  performAction(async () => {
    const { data } = await axios.post('/email-center/rules/' + key, {
      ...ruleForm, quiet_start: ruleForm.quiet_start || null, quiet_end: ruleForm.quiet_end || null,
      daily_limit: ruleForm.daily_limit || null,
      ...(ruleForm.mode === 'automatic' ? { dry_run_token: dryToken.value, activation_confirmed: true } : {}),
    });
    ruleCache[key] = data.rule;
    dryToken.value = '';
  }, 'Rule settings saved.');
}
function runDry() {
  performAction(async () => {
    const { data } = await axios.post('/email-center/rules/' + ruleKey.value + '/dry-run', {
      entity_id: dryEntity.value, context: dryContext.value || null,
    });
    dryToken.value = data.dry_run_token || '';
    if (!data.eligible) throw new Error('ineligible');
  }, 'Dry run passed. No email was sent.');
}
const preferenceForm = reactive({ email: '', purpose: 'transactional', state: 'suppressed', source: '' });
const preferenceStatus = ref(null);
watch([() => preferenceForm.email, () => preferenceForm.purpose], () => { preferenceStatus.value = null; });
watch(() => preferenceForm.purpose, purpose => { if (purpose === 'marketing' && preferenceForm.state === 'consented') preferenceForm.state = 'unknown'; });
function lookupPreference() {
  performAction(async () => {
    const { data } = await axios.post('/email-center/preferences/lookup', { email: preferenceForm.email, purpose: preferenceForm.purpose });
    preferenceStatus.value = data;
  }, 'Preference checked.');
}
function savePreference() {
  if (preferenceForm.state === 'suppressed' && !window.confirm('Save this recipient suppression?')) return;
  performAction(async () => {
    await axios.post('/email-center/preferences', { ...preferenceForm });
    preferenceForm.email = '';
    preferenceForm.source = '';
  }, 'Recipient preference saved.');
}
function retryDispatch(id) {
  if (!window.confirm('Requeue this dispatch?')) return;
  performAction(async () => {
    await axios.post('/email-center/dispatches/' + id + '/retry');
    router.reload({ only: ['dispatchPage'] });
  }, 'Dispatch requeued.');
}

const brandForm = useForm({ ...props.brand });
function saveBrand() {
  brandForm.post('/email-center/branding', { preserveScroll: true, onSuccess: () => { if (selected.value) renderPreview(); } });
}
const historyStatus = ref(props.statusFilter);
const dispatchFilter = reactive({ ...props.dispatchFilters });
function filterDispatches() {
  router.get('/email-center', { tab: 'history', dispatch_state: dispatchFilter.state, dispatch_event: dispatchFilter.event,
    dispatch_from: dispatchFilter.from, dispatch_to: dispatchFilter.to, dispatch_entity_type: dispatchFilter.entity_type,
    dispatch_entity_id: dispatchFilter.entity_id }, { preserveState: true, preserveScroll: true });
}
function filterHistory() {
  router.get('/email-center', { tab: 'history', ...(historyStatus.value ? { status: historyStatus.value } : {}) }, { preserveState: true, preserveScroll: true });
}
const checking = ref(false);
function checkSmtp() {
  router.post('/settings/company/check-email', {}, { preserveScroll: true, onStart: () => checking.value = true, onFinish: () => checking.value = false });
}
const testForm = useForm({ test_email: '' });
function sendTest() {
  if (!window.confirm('Send a real test email to ' + testForm.test_email + '?')) return;
  testForm.post('/settings/company/test-email', { preserveScroll: true });
}
</script>

<style scoped>
@reference "../../../css/app.css";
.field { @apply block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900; }
.label { @apply mb-1 block text-sm font-semibold text-slate-700; }
.primary { @apply rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50; }
.secondary { @apply inline-block rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50; }
</style>
