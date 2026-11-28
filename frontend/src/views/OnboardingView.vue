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
      <button class="back-link" @click="router.push('/')"><ArrowLeft :size="16" /> Back to overview</button>

      <div class="onboarding-heading">
        <div class="eyebrow"><Sparkles :size="14" /> LET'S BUILD SOMETHING GREAT</div>
        <h1>Bring your business online<span>.</span></h1>
        <p>First, tell us about your business. Then share the information you'd like us to use.</p>
      </div>

      <div class="onboarding-card">
        <div class="wizard-header">
          <div class="wizard-steps">
            <div class="wizard-step" :class="{ current: step === 1, done: step > 1 }">
              <div class="wizard-number"><Check v-if="step > 1" :size="15" /><span v-else>1</span></div>
              <div><strong>Business details</strong><small>Tell us about your business</small></div>
            </div>
            <div class="wizard-connector" :class="{ complete: step > 1 }"></div>
            <div class="wizard-step" :class="{ current: step === 2 }">
              <div class="wizard-number">2</div>
              <div><strong>Source materials</strong><small>Share your information</small></div>
            </div>
          </div>
          <span class="wizard-progress-label">{{ progress }}% complete</span>
        </div>

        <div class="progress-track"><div class="progress-value" :style="{ width: `${progress}%` }"></div></div>

        <div v-if="error" class="notice notice-error"><X :size="17" />{{ error }}</div>
        <div v-if="success" class="notice notice-success"><CheckCircle2 :size="17" />{{ success }}</div>

        <form v-if="step === 1" class="business-form" @submit.prevent="createBusiness">
          <div class="form-section-heading">
            <div class="form-section-icon"><Building2 :size="20" /></div>
            <div><h2>Let's get to know your business.</h2><p>These details help us create the right starting point for your website.</p></div>
          </div>

          <div class="form-grid">
            <label class="field full">
              Business name <span class="required">*</span>
              <input v-model="form.name" required maxlength="255" placeholder="e.g. Bloom & Brew" />
            </label>

            <label class="field">
              Business category
              <select v-model="form.business_type">
                <option value="">Choose a category</option>
                <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
              </select>
            </label>

            <label class="field">
              City / location <span class="required">*</span>
              <input v-model="form.city" required maxlength="255" placeholder="e.g. Mumbai, Maharashtra" />
            </label>

            <label class="field full">
              Short business description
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
            <button class="primary-button" type="submit" :disabled="savingBusiness">
              <LoaderCircle v-if="savingBusiness" class="spin" :size="17" />
              {{ savingBusiness ? 'Creating profile...' : 'Continue to sources' }}
              <ArrowRight v-if="!savingBusiness" :size="17" />
            </button>
          </div>
        </form>

        <div v-else class="source-form">
          <div class="form-section-heading">
            <div class="form-section-icon blue"><FileText :size="20" /></div>
            <div><h2>Let's gather your business information.</h2><p>Add your website, documents or other material. You can add more sources later.</p></div>
          </div>

          <div class="business-summary">
            <div class="summary-avatar">{{ business?.name?.charAt(0)?.toUpperCase() }}</div>
            <div><strong>{{ business?.name }}</strong><span>{{ business?.business_type || 'Business' }} · {{ business?.city }}</span></div>
            <span class="summary-status"><CheckCircle2 :size="14" /> Saved</span>
          </div>

          <section class="source-section">
            <div class="source-title"><div class="source-icon"><Globe :size="18" /></div><div><h3>Add your website</h3><p>Provide a link to your business website or an existing profile.</p></div></div>
            <form class="url-entry" @submit.prevent="addUrl">
              <div class="url-input"><Link2 :size="17" /><input v-model="urlInput" type="url" placeholder="https://yourbusiness.com" /></div>
              <button class="secondary-action" type="submit" :disabled="savingSource || !urlInput.trim()">
                <LoaderCircle v-if="savingSource" class="spin" :size="16" /><Plus v-else :size="16" /> Add link
              </button>
            </form>
          </section>

          <section class="source-section">
            <div class="source-title"><div class="source-icon purple"><UploadCloud :size="18" /></div><div><h3>Upload documents</h3><p>Business profiles, brochures, menus, service lists or other documents.</p></div></div>

            <input ref="fileInput" type="file" accept=".pdf,.txt,.doc,.docx" hidden @change="chooseFile" />
            <button class="upload-zone" type="button" @click="fileInput?.click()">
              <div class="upload-symbol"><UploadCloud :size="23" /></div>
              <strong>{{ selectedFile ? selectedFile.name : 'Click to choose a document' }}</strong>
              <span>{{ selectedFile ? 'Ready to upload' : 'PDF, TXT, DOC or DOCX · Maximum 10 MB' }}</span>
            </button>
            <button v-if="selectedFile" class="upload-submit" :disabled="savingSource" @click="uploadFile">
              <LoaderCircle v-if="savingSource" class="spin" :size="16" /> Upload document <ArrowRight :size="16" />
            </button>
            <div class="format-note"><ShieldCheck :size="15" /> PDF text extraction is currently supported. Other formats can be uploaded but need further processing support.</div>
          </section>

          <section v-if="sources.length" class="source-section">
            <div class="source-title"><div class="source-icon green"><CheckCircle2 :size="18" /></div><div><h3>Added sources ({{ sources.length }})</h3><p>Your submitted business materials.</p></div></div>
            <div class="source-list">
              <div v-for="source in sources" :key="source.id" class="source-item">
                <div class="source-item-icon"><Globe v-if="source.kind === 'url'" :size="17" /><FileText v-else :size="17" /></div>
                <div class="source-item-info"><strong>{{ source.source_name }}</strong><span>{{ sourceStatus(source) }}</span></div>
                <LoaderCircle v-if="extractingId === source.id" class="spin muted-icon" :size="17" />
                <CheckCircle2 v-else-if="source.extracted" color="#269b70" :size="18" />
                <CheckCircle2 v-else color="#9b92b9" :size="18" />
              </div>
            </div>
          </section>

          <div class="wizard-actions">
            <button class="back-button" @click="step = 1"><ArrowLeft :size="16" /> Back</button>
            <button class="primary-button" @click="finishOnboarding">Finish for now <ArrowRight :size="17" /></button>
          </div>
        </div>
      </div>

      <div class="onboarding-footer"><ShieldCheck :size="14" /> Your business information is only used to build and manage your website.</div>
    </div>
  </AppLayout>
</template>
