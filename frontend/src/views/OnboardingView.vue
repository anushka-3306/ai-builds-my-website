<script setup>
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppLayout from '../layouts/AppLayout.vue'
import {
  ArrowLeft, ArrowRight, Building2, Check, CheckCircle2,
  FileText, Globe, Link2, LoaderCircle, Plus, ShieldCheck,
  Sparkles, Trash2, UploadCloud, X
} from 'lucide-vue-next'
import api from '../services/api'

const router = useRouter()

const step = ref(1)
const savingBusiness = ref(false)
const savingSource = ref(false)
const extractingId = ref(null)
const error = ref('')
const success = ref('')
const business = ref(null)
const sources = ref([])
const urlInput = ref('')
const selectedFile = ref(null)
const fileInput = ref(null)

const form = ref({
  name: '',
  business_type: '',
  city: '',
  description: '',
})

const categories = [
  'Cafe', 'Restaurant', 'Retail', 'Fashion & Apparel',
  'Healthcare', 'Education', 'Technology', 'Professional Services',
  'Law Firm', 'Real Estate', 'Beauty & Wellness', 'Other',
]

const progress = computed(() => step.value === 1 ? 50 : 100)

function clearMessages() {
  error.value = ''
  success.value = ''
}

async function createBusiness() {
  clearMessages()

  if (!form.value.name.trim() || !form.value.city.trim()) {
    error.value = 'Business name and city are required.'
    return
  }

  savingBusiness.value = true

  try {
    const { data } = await api.post('/businesses', {
      name: form.value.name.trim(),
      city: form.value.city.trim(),
      business_type: form.value.business_type || null,
      description: form.value.description.trim() || null,
    })

    business.value = data.business
    step.value = 2
    success.value = 'Your business profile has been created.'
  } catch (err) {
    error.value = err.response?.data?.message || 'Could not create your business profile.'
  } finally {
    savingBusiness.value = false
  }
}

async function addUrl() {
  clearMessages()
  if (!urlInput.value.trim()) return

  savingSource.value = true
  try {
    const { data } = await api.post(`/businesses/${business.value.id}/sources/url`, {
      url: urlInput.value.trim(),
    })
    sources.value.push({ ...data.source, kind: 'url' })
    urlInput.value = ''
    success.value = 'Website link added. It is saved as a pending source.'
  } catch (err) {
    error.value = err.response?.data?.message || 'Could not add this website link.'
  } finally {
    savingSource.value = false
  }
}

function chooseFile(event) {
  clearMessages()
  const file = event.target.files?.[0]
  if (!file) return

  const allowed = ['pdf', 'txt', 'doc', 'docx']
  const extension = file.name.split('.').pop().toLowerCase()

  if (!allowed.includes(extension)) {
    error.value = 'Please choose a PDF, TXT, DOC or DOCX file.'
    event.target.value = ''
    return
  }

  if (file.size > 10 * 1024 * 1024) {
    error.value = 'The file must be smaller than 10 MB.'
    event.target.value = ''
    return
  }

  selectedFile.value = file
}

async function uploadFile() {
  if (!selectedFile.value) return
  clearMessages()
  savingSource.value = true

  try {
    const body = new FormData()
    body.append('file', selectedFile.value)

    const { data } = await api.post(
      `/businesses/${business.value.id}/sources/file`,
      body,
      { headers: { 'Content-Type': 'multipart/form-data' } },
    )

    const uploaded = { ...data.source, kind: 'file' }
    sources.value.push(uploaded)
    const file = selectedFile.value
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''

    success.value = 'Your document has been uploaded.'

    if (uploaded.mime_type === 'application/pdf') {
      await extractPdf(uploaded)
    }
  } catch (err) {
    error.value = err.response?.data?.message || 'Document upload failed.'
  } finally {
    savingSource.value = false
  }
}

async function extractPdf(source) {
  extractingId.value = source.id
  clearMessages()

  try {
    const { data } = await api.post(
      `/businesses/${business.value.id}/sources/${source.id}/extract`,
    )
    const index = sources.value.findIndex(item => item.id === source.id)
    if (index !== -1) {
      sources.value[index] = { ...sources.value[index], ...data.source, extracted: true }
    }
    success.value = 'PDF uploaded and its text extracted successfully.'
  } catch (err) {
    error.value = err.response?.data?.message || 'PDF extraction failed. You can continue and retry later.'
  } finally {
    extractingId.value = null
  }
}

function finishOnboarding() {
  router.push('/')
}

function sourceStatus(source) {
  if (extractingId.value === source.id) return 'Extracting text...'
  if (source.extracted) return 'PDF text extracted'
  if (source.kind === 'url') return 'Pending processing'
  if (source.mime_type === 'application/pdf') return source.processing_status === 'completed' ? 'Processed' : 'Uploaded'
  return 'Uploaded · extraction not yet supported'
}
</script>

<template>
  <AppLayout>
    <div class="onboarding-page">
      <button type="button" class="back-link rise" style="--i:0" @click="router.push('/')">
        <ArrowLeft :size="15" /> Back to overview
      </button>

      <header class="onboarding-heading rise" style="--i:1">
        <div class="ai-pill"><Sparkles :size="12" /> Let's build something great</div>
        <h1>Bring your business online</h1>
        <p>First, tell us about your business. Then share the information you'd like us to use.</p>
      </header>

      <div class="onboarding-card rise" style="--i:2">
        <div class="wizard-header">
          <div class="wizard-steps">
            <div class="wizard-step" :class="{ current: step === 1, done: step > 1 }">
              <div class="wizard-number"><Check v-if="step > 1" :size="15" /><span v-else>1</span></div>
              <div class="wizard-text"><strong>Business details</strong><small>Tell us about your business</small></div>
            </div>
            <div class="wizard-connector" :class="{ complete: step > 1 }"><i></i></div>
            <div class="wizard-step" :class="{ current: step === 2 }">
              <div class="wizard-number">2</div>
              <div class="wizard-text"><strong>Source materials</strong><small>Share your information</small></div>
            </div>
          </div>
          <span class="wizard-progress-label">{{ progress }}% complete</span>
        </div>

        <div class="progress-track" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100">
          <div class="progress-value" :style="{ width: `${progress}%` }"></div>
        </div>

        <Transition name="notice">
          <div v-if="error" class="notice notice-error" role="alert"><X :size="17" /><span>{{ error }}</span></div>
        </Transition>
        <Transition name="notice">
          <div v-if="success" class="notice notice-success" role="status"><CheckCircle2 :size="17" /><span>{{ success }}</span></div>
        </Transition>

        <Transition name="step" mode="out-in">
          <form v-if="step === 1" key="step1" class="business-form" @submit.prevent="createBusiness">
            <div class="form-section-heading">
              <div class="form-section-icon"><Building2 :size="20" /></div>
              <div><h2>Let's get to know your business.</h2><p>These details help us create the right starting point for your website.</p></div>
            </div>

            <div class="form-grid">
              <label class="field full">
                <span class="field-label">Business name <span class="required">*</span></span>
                <input v-model="form.name" required maxlength="255" placeholder="e.g. Bloom & Brew" />
              </label>

              <label class="field">
                <span class="field-label">Business category</span>
                <select v-model="form.business_type">
                  <option value="">Choose a category</option>
                  <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                </select>
              </label>

              <label class="field">
                <span class="field-label">City / location <span class="required">*</span></span>
                <input v-model="form.city" required maxlength="255" placeholder="e.g. Mumbai, Maharashtra" />
              </label>

              <label class="field full">
                <span class="field-label">Short business description</span>
                <textarea v-model="form.description" rows="4" placeholder="Tell us what your business does, what you offer and who you serve..." />
                <small>Keep it simple. You can provide more details in the next step.</small>
              </label>
            </div>

            <div class="privacy-note">
              <ShieldCheck :size="19" />
              <div><strong>Your information matters.</strong><p>We'll distinguish information you provide from AI-generated suggestions. Unverified details won't be treated as confirmed facts.</p></div>
            </div>

            <div class="wizard-actions">
              <span class="required-note">* Required fields</span>
              <button class="btn btn-primary btn-lg" type="submit" :disabled="savingBusiness">
                <LoaderCircle v-if="savingBusiness" class="spin" :size="17" />
                {{ savingBusiness ? 'Creating profile...' : 'Continue to sources' }}
                <ArrowRight v-if="!savingBusiness" :size="17" class="arrow" />
              </button>
            </div>
          </form>

          <div v-else key="step2" class="source-form">
            <div class="form-section-heading">
              <div class="form-section-icon teal"><FileText :size="20" /></div>
              <div><h2>Let's gather your business information.</h2><p>Add your website, documents or other material. You can add more sources later.</p></div>
            </div>

            <div class="business-summary">
              <div class="summary-avatar">{{ business?.name?.charAt(0)?.toUpperCase() }}</div>
              <div class="summary-text"><strong>{{ business?.name }}</strong><span>{{ business?.business_type || 'Business' }} · {{ business?.city }}</span></div>
              <span class="summary-status"><CheckCircle2 :size="14" /> Saved</span>
            </div>

            <section class="source-section">
              <div class="source-title"><div class="source-icon"><Globe :size="18" /></div><div><h3>Add your website</h3><p>Provide a link to your business website or an existing profile.</p></div></div>
              <form class="url-entry" @submit.prevent="addUrl">
                <div class="url-input"><Link2 :size="17" /><input v-model="urlInput" type="url" placeholder="https://yourbusiness.com" aria-label="Website URL" /></div>
                <button class="btn btn-primary" type="submit" :disabled="savingSource || !urlInput.trim()">
                  <LoaderCircle v-if="savingSource" class="spin" :size="16" /><Plus v-else :size="16" /> Add link
                </button>
              </form>
            </section>

            <section class="source-section">
              <div class="source-title"><div class="source-icon amber"><UploadCloud :size="18" /></div><div><h3>Upload documents</h3><p>Business profiles, brochures, menus, service lists or other documents.</p></div></div>

              <input ref="fileInput" type="file" accept=".pdf,.txt,.doc,.docx" hidden @change="chooseFile" />
              <button class="upload-zone" :class="{ filled: selectedFile }" type="button" @click="fileInput?.click()">
                <div class="upload-symbol"><FileText v-if="selectedFile" :size="23" /><UploadCloud v-else :size="23" /></div>
                <strong>{{ selectedFile ? selectedFile.name : 'Click to choose a document' }}</strong>
                <span>{{ selectedFile ? 'Ready to upload' : 'PDF, TXT, DOC or DOCX · Maximum 10 MB' }}</span>
              </button>
              <div v-if="savingSource" class="shimmer-bar" aria-hidden="true"></div>
              <button v-if="selectedFile" class="btn btn-primary upload-submit" type="button" :disabled="savingSource" @click="uploadFile">
                <LoaderCircle v-if="savingSource" class="spin" :size="16" /> Upload document <ArrowRight v-if="!savingSource" :size="16" class="arrow" />
              </button>
              <div class="format-note"><ShieldCheck :size="15" /> PDF text extraction is currently supported. Other formats can be uploaded but need further processing support.</div>
            </section>

            <section v-if="sources.length" class="source-section">
              <div class="source-title"><div class="source-icon green"><CheckCircle2 :size="18" /></div><div><h3>Added sources ({{ sources.length }})</h3><p>Your submitted business materials.</p></div></div>
              <TransitionGroup name="list" tag="div" class="source-list">
                <div v-for="source in sources" :key="source.id" class="source-item">
                  <div class="source-item-icon"><Globe v-if="source.kind === 'url'" :size="17" /><FileText v-else :size="17" /></div>
                  <div class="source-item-info"><strong>{{ source.source_name }}</strong><span>{{ sourceStatus(source) }}</span></div>
                  <LoaderCircle v-if="extractingId === source.id" class="spin muted-icon" :size="17" />
                  <CheckCircle2 v-else-if="source.extracted" class="state-ok" :size="18" />
                  <CheckCircle2 v-else class="state-pending" :size="18" />
                </div>
              </TransitionGroup>
            </section>

            <div class="wizard-actions">
              <button class="btn btn-ghost" type="button" @click="step = 1"><ArrowLeft :size="16" /> Back</button>
              <button class="btn btn-primary btn-lg" type="button" @click="finishOnboarding">Finish for now <ArrowRight :size="17" class="arrow" /></button>
            </div>
          </div>
        </Transition>
      </div>

      <div class="onboarding-footer rise" style="--i:3"><ShieldCheck :size="14" /> Your business information is only used to build and manage your website.</div>
    </div>
  </AppLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.onboarding-page {
  --primary: #173f35;
  --primary-hover: #245b4b;
  --accent: #36a783;
  --bg: #f6f7f4;
  --surface: #ffffff;
  --text: #18251f;
  --muted: #78847d;
  --border: #e7ebe6;
  --success: #23865b;
  --warning: #c48a36;
  --error: #c45454;
  --accent-tint: #e9f6f0;
  --success-tint: #e8f5ee;
  --warning-tint: #fbf3e4;
  --error-tint: #f9ecec;
  --neutral-tint: #eff2ee;
  --shadow-sm: 0 1px 2px rgba(24, 37, 31, .04), 0 1px 1px rgba(24, 37, 31, .03);
  --ease: cubic-bezier(.22, .8, .3, 1);

  max-width: 860px; margin: 0 auto; padding: 4px 4px 40px;
  color: var(--text);
  font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
  font-size: 14px; line-height: 1.5; -webkit-font-smoothing: antialiased;
}
.onboarding-page *, .onboarding-page *::before, .onboarding-page *::after { box-sizing: border-box; }
.onboarding-page button, .onboarding-page input, .onboarding-page select, .onboarding-page textarea { font-family: inherit; }
.onboarding-page h1, .onboarding-page h2, .onboarding-page h3, .onboarding-page p { margin: 0; }
.onboarding-page :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

/* Motion */
.rise { animation: rise .55s var(--ease) both; animation-delay: calc(var(--i, 0) * 80ms); }
@keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
.spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.notice-enter-active, .notice-leave-active { transition: opacity .25s, transform .25s var(--ease); }
.notice-enter-from, .notice-leave-to { opacity: 0; transform: translateY(-6px); }
.step-enter-active, .step-leave-active { transition: opacity .22s ease, transform .3s var(--ease); }
.step-enter-from { opacity: 0; transform: translateX(18px); }
.step-leave-to { opacity: 0; transform: translateX(-18px); }
.list-enter-active { transition: opacity .35s ease, transform .35s var(--ease); }
.list-enter-from { opacity: 0; transform: translateY(10px); }

/* Heading */
.back-link { display: inline-flex; align-items: center; gap: 7px; margin: 0 0 18px -6px; padding: 6px 10px 6px 6px; border: 0; border-radius: 8px; background: none; color: var(--muted); font-size: 12.5px; font-weight: 600; cursor: pointer; transition: color .2s, background .2s, transform .2s var(--ease); }
.back-link:hover { color: var(--primary); background: var(--neutral-tint); transform: translateX(-2px); }
.onboarding-heading { margin-bottom: 24px; }
.ai-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; margin-bottom: 12px; border-radius: 20px; background: var(--accent-tint); color: var(--primary); font-size: 11.5px; font-weight: 700; }
.ai-pill svg { color: var(--accent); }
.onboarding-heading h1 { font-size: clamp(26px, 3vw, 31px); line-height: 1.15; font-weight: 800; letter-spacing: -.025em; }
.onboarding-heading p { margin-top: 8px; color: var(--muted); font-size: 14px; }

/* Buttons */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 10px 16px; border: 1px solid transparent; border-radius: 10px; font-size: 13px; font-weight: 650; line-height: 1; white-space: nowrap; cursor: pointer; transition: background .2s, color .2s, border-color .2s, box-shadow .2s, transform .15s var(--ease); }
.btn:active:not(:disabled) { transform: scale(.97); }
.btn:disabled { opacity: .5; cursor: not-allowed; }
.btn-lg { padding: 13px 20px; font-size: 14px; border-radius: 12px; }
.btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(23, 63, 53, .3), inset 0 1px 0 rgba(255, 255, 255, .1); }
.btn-primary:hover:not(:disabled) { background: var(--primary-hover); box-shadow: 0 10px 20px -8px rgba(23, 63, 53, .55); transform: translateY(-1px); }
.btn-ghost { background: #fff; color: var(--muted); border-color: var(--border); }
.btn-ghost:hover:not(:disabled) { color: var(--primary); background: var(--accent-tint); border-color: #cfe8dd; }
.btn .arrow { transition: transform .25s var(--ease); }
.btn:hover:not(:disabled) .arrow { transform: translateX(4px); }

/* Card */
.onboarding-card { padding: 28px; background: var(--surface); border: 1px solid var(--border); border-radius: 20px; box-shadow: var(--shadow-sm), 0 24px 48px -34px rgba(23, 63, 53, .25); }

/* Stepper */
.wizard-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
.wizard-steps { display: flex; align-items: center; gap: 14px; flex: 1; min-width: 0; }
.wizard-step { display: flex; align-items: center; gap: 12px; min-width: 0; opacity: .55; transition: opacity .3s; }
.wizard-step.current, .wizard-step.done { opacity: 1; }
.wizard-number { width: 36px; height: 36px; flex-shrink: 0; display: grid; place-items: center; border: 1.5px solid var(--border); border-radius: 50%; background: #fff; color: var(--muted); font-size: 13px; font-weight: 700; transition: all .35s var(--ease); }
.wizard-step.current .wizard-number { border-color: var(--primary); background: var(--primary); color: #fff; box-shadow: 0 0 0 4px rgba(54, 167, 131, .2); }
.wizard-step.done .wizard-number { border-color: var(--accent); background: var(--accent); color: #fff; }
.wizard-text { display: flex; flex-direction: column; min-width: 0; }
.wizard-text strong { font-size: 13.5px; font-weight: 700; }
.wizard-text small { color: var(--muted); font-size: 12px; }
.wizard-connector { flex: 1; min-width: 24px; max-width: 120px; height: 2px; border-radius: 2px; background: var(--border); overflow: hidden; }
.wizard-connector i { display: block; width: 0; height: 100%; background: var(--accent); transition: width .5s var(--ease); }
.wizard-connector.complete i { width: 100%; }
.wizard-progress-label { padding: 4px 10px; border-radius: 20px; background: var(--neutral-tint); color: #52605a; font-size: 12px; font-weight: 650; }
.progress-track { height: 5px; margin-bottom: 22px; border-radius: 5px; background: var(--neutral-tint); overflow: hidden; }
.progress-value { height: 100%; border-radius: 5px; background: linear-gradient(90deg, var(--accent), var(--primary)); transition: width .6s var(--ease); }

/* Notices */
.notice { display: flex; align-items: center; gap: 10px; padding: 12px 15px; margin-bottom: 16px; border: 1px solid transparent; border-radius: 11px; font-size: 13px; font-weight: 550; }
.notice svg { flex-shrink: 0; }
.notice-success { background: var(--success-tint); color: var(--success); border-color: #cde8da; }
.notice-error { background: var(--error-tint); color: var(--error); border-color: #efd5d5; }

/* Form */
.form-section-heading { display: flex; align-items: flex-start; gap: 14px; margin-bottom: 22px; }
.form-section-heading h2 { font-size: 18px; font-weight: 750; letter-spacing: -.015em; }
.form-section-heading p { margin-top: 4px; color: var(--muted); font-size: 13px; }
.form-section-icon { width: 44px; height: 44px; flex-shrink: 0; display: grid; place-items: center; border-radius: 13px; background: var(--accent-tint); color: var(--primary); }
.form-section-icon.teal { background: #e6f1f0; color: #2b6d6a; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.field { display: flex; flex-direction: column; gap: 7px; }
.field.full { grid-column: 1 / -1; }
.field-label { color: #3f4d46; font-size: 12.5px; font-weight: 650; }
.required { color: var(--error); }
.field input, .field select, .field textarea { width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 11px; background: #fff; color: var(--text); font-size: 14px; line-height: 1.55; transition: border-color .2s, box-shadow .2s; }
.field textarea { resize: vertical; min-height: 100px; }
.field input::placeholder, .field textarea::placeholder { color: #a7b2ab; }
.field input:hover, .field select:hover, .field textarea:hover { border-color: #cdd7d0; }
.field input:focus, .field select:focus, .field textarea:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .18); }
.field small { color: var(--muted); font-size: 12px; }

.privacy-note { display: flex; align-items: flex-start; gap: 13px; margin-top: 22px; padding: 15px 16px; border: 1px solid #cfe8dd; border-radius: 13px; background: linear-gradient(135deg, #f4faf7, #fff 75%); }
.privacy-note > svg { flex-shrink: 0; margin-top: 1px; color: var(--accent); }
.privacy-note strong { font-size: 13.5px; font-weight: 700; }
.privacy-note p { margin-top: 3px; color: var(--muted); font-size: 12.5px; line-height: 1.6; }

.wizard-actions { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-top: 26px; padding-top: 20px; border-top: 1px solid var(--border); }
.required-note { color: var(--muted); font-size: 12px; }

/* Sources */
.business-summary { display: flex; align-items: center; gap: 13px; margin-bottom: 18px; padding: 14px 16px; border: 1px solid var(--border); border-radius: 13px; background: var(--bg); }
.summary-avatar { width: 42px; height: 42px; flex-shrink: 0; display: grid; place-items: center; border-radius: 12px; background: linear-gradient(145deg, var(--primary), var(--primary-hover)); color: #fff; font-size: 17px; font-weight: 800; }
.summary-text { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.summary-text strong { font-size: 14px; font-weight: 700; overflow-wrap: anywhere; }
.summary-text span { color: var(--muted); font-size: 12.5px; }
.summary-status { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; background: var(--success-tint); color: var(--success); font-size: 11.5px; font-weight: 700; }

.source-section { display: flex; flex-direction: column; gap: 14px; margin-bottom: 14px; padding: 18px; border: 1px solid var(--border); border-radius: 14px; background: #fff; transition: border-color .25s, box-shadow .25s; }
.source-section:hover { border-color: #d3e2d9; box-shadow: var(--shadow-sm); }
.source-title { display: flex; align-items: center; gap: 12px; }
.source-title h3 { font-size: 14.5px; font-weight: 700; }
.source-title p { margin-top: 2px; color: var(--muted); font-size: 12.5px; }
.source-icon { width: 38px; height: 38px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: var(--accent-tint); color: var(--primary); }
.source-icon.amber { background: var(--warning-tint); color: var(--warning); }
.source-icon.green { background: var(--success-tint); color: var(--success); }

.url-entry { display: flex; gap: 10px; flex-wrap: wrap; }
.url-input { flex: 1; min-width: 200px; display: flex; align-items: center; gap: 10px; padding: 0 13px; border: 1px solid var(--border); border-radius: 11px; background: #fff; color: var(--muted); transition: border-color .2s, box-shadow .2s; }
.url-input:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .18); }
.url-input input { flex: 1; min-width: 0; padding: 12px 0; border: 0; outline: none; background: transparent; color: var(--text); font-size: 14px; }

.upload-zone { display: flex; flex-direction: column; align-items: center; gap: 5px; width: 100%; padding: 26px 16px; border: 1.5px dashed #c5d3ca; border-radius: 13px; background: #fafcfa; text-align: center; cursor: pointer; transition: border-color .2s, background .2s, transform .2s var(--ease); }
.upload-zone:hover { border-color: var(--accent); background: var(--accent-tint); }
.upload-zone.filled { border-style: solid; border-color: #bfe3d2; background: var(--accent-tint); }
.upload-symbol { width: 48px; height: 48px; display: grid; place-items: center; margin-bottom: 4px; border-radius: 14px; background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); transition: transform .3s var(--ease); }
.upload-zone:hover .upload-symbol { transform: translateY(-3px); }
.upload-zone strong { max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 14px; font-weight: 650; }
.upload-zone span { color: var(--muted); font-size: 12.5px; }
.upload-submit { align-self: flex-start; }
.shimmer-bar { height: 3px; border-radius: 3px; background: var(--neutral-tint); position: relative; overflow: hidden; }
.shimmer-bar::after { content: ''; position: absolute; inset: 0; width: 40%; background: linear-gradient(90deg, transparent, var(--accent), transparent); animation: slide 1.2s ease-in-out infinite; }
@keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(300%); } }
.format-note { display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; border-radius: 9px; background: var(--neutral-tint); color: #52605a; font-size: 12px; line-height: 1.55; }
.format-note svg { flex-shrink: 0; margin-top: 2px; color: var(--accent); }

.source-list { display: flex; flex-direction: column; gap: 9px; }
.source-item { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--border); border-radius: 11px; background: #fff; transition: border-color .2s, transform .25s var(--ease); }
.source-item:hover { border-color: #d3e2d9; transform: translateX(2px); }
.source-item-icon { width: 36px; height: 36px; flex-shrink: 0; display: grid; place-items: center; border-radius: 10px; background: var(--accent-tint); color: var(--primary); }
.source-item-info { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.source-item-info strong { overflow-wrap: anywhere; font-size: 13px; font-weight: 650; }
.source-item-info span { color: var(--muted); font-size: 12px; }
.muted-icon { color: var(--muted); }
.state-ok { color: var(--success); }
.state-pending { color: #b6c0b9; }

.onboarding-footer { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 20px; color: var(--muted); font-size: 12px; text-align: center; }
.onboarding-footer svg { flex-shrink: 0; color: var(--accent); }

@media (max-width: 700px) {
  .onboarding-card { padding: 20px 16px; border-radius: 16px; }
  .form-grid { grid-template-columns: 1fr; }
  .wizard-text small { display: none; }
  .wizard-connector { min-width: 14px; }
  .wizard-actions .btn { flex: 1; }
  .required-note { width: 100%; }
  .source-section { padding: 14px; }
}

@media (prefers-reduced-motion: reduce) {
  .onboarding-page *, .onboarding-page *::before, .onboarding-page *::after {
    animation-duration: .001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .001ms !important;
  }
}
</style>