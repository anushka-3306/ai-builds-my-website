
<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '../layouts/AppLayout.vue'
import {
  ArrowLeft, Building2, MapPin, FileText, Globe, UploadCloud,
  CheckCircle2, XCircle, Clock3, ShieldCheck, AlertCircle,
  LoaderCircle, RefreshCw, Plus, Sparkles
} from 'lucide-vue-next'
import api from '../services/api'

const route = useRoute()
const router = useRouter()
const businessId = route.params.id

const business = ref(null)
const sources = ref([])
const facts = ref([])
const summary = ref({ total: 0, pending: 0, verified: 0, rejected: 0 })
const missingInformation = ref([])
const extractingFactsId = ref(null)
const loading = ref(true)
const error = ref('')
const actionError = ref('')
const success = ref('')
const savingFactId = ref(null)
const savingSource = ref(false)
const extractingId = ref(null)
const selectedFile = ref(null)
const fileInput = ref(null)
const urlInput = ref('')
const activeTab = ref('sources')

// Website generation
const generatingWebsite = ref(false)
const generation = ref(null)
const generationError = ref('')
const previewHtml = ref('')
const loadingPreview = ref(false)
const generations = ref([])
const loadingHistory = ref(false)

const pendingFacts = computed(() =>
  facts.value.filter(fact => fact.verification_status === 'pending')
)
const verifiedFacts = computed(() =>
  facts.value.filter(fact => fact.verification_status === 'verified')
)
const rejectedFacts = computed(() =>
  facts.value.filter(fact => fact.verification_status === 'rejected')
)

async function loadWorkspace() {
  loading.value = true
  error.value = ''

  try {
    const [businessResponse, sourceResponse, factsResponse] = await Promise.all([
      api.get(`/businesses/${businessId}`),
      api.get(`/businesses/${businessId}/sources`),
      api.get(`/businesses/${businessId}/facts`)
    ])

    business.value = businessResponse.data.business
    sources.value = sourceResponse.data.sources || []
    facts.value = factsResponse.data.facts || []
    summary.value = factsResponse.data.summary || summary.value
  } catch (err) {
    error.value =
      err.response?.data?.message ||
      'Could not load this business workspace.'
  } finally {
    loading.value = false
  }
}
async function loadGenerationHistory() {
  loadingHistory.value = true

  try {
    const { data } = await api.get(
      `/businesses/${businessId}/generations`
    )

    generations.value = data.generations || []

    // Show the latest saved version when opening the workspace.
    if (!generation.value && generations.value.length) {
      await selectGeneration(generations.value[0])
    }
  } catch (err) {
    console.error('Could not load generation history:', err)
  } finally {
    loadingHistory.value = false
  }
}

async function selectGeneration(item) {
  generationError.value = ''
  previewHtml.value = ''

  generation.value = {
    ...item,
    preview_available: item.preview_available,
  }

  if (item.preview_available) {
    await loadWebsitePreview(item.id)
  }
}


function chooseFile(event) {
  actionError.value = ''
  success.value = ''

  const file = event.target.files?.[0]
  if (!file) return

  const allowed = ['pdf', 'txt', 'doc', 'docx']
  const extension = file.name.split('.').pop().toLowerCase()

  if (!allowed.includes(extension)) {
    actionError.value = 'Please select a PDF, TXT, DOC or DOCX file.'
    event.target.value = ''
    return
  }

  if (file.size > 10 * 1024 * 1024) {
    actionError.value = 'The file must be smaller than 10 MB.'
    event.target.value = ''
    return
  }

  selectedFile.value = file
}

async function uploadFile() {
  if (!selectedFile.value) return

  savingSource.value = true
  actionError.value = ''
  success.value = ''

  try {
    const body = new FormData()
    body.append('file', selectedFile.value)

    const { data } = await api.post(
      `/businesses/${businessId}/sources/file`,
      body
    )

    const uploaded = data.source
    selectedFile.value = null
    if (fileInput.value) fileInput.value.value = ''

    success.value = 'Document uploaded successfully.'

    if (uploaded.mime_type === 'application/pdf') {
      await extractPdf(uploaded.id)
    }

    await loadWorkspace()
  } catch (err) {
    actionError.value =
      err.response?.data?.message || 'Document upload failed.'
  } finally {
    savingSource.value = false
  }
}

async function addUrl() {
  if (!urlInput.value.trim()) return

  savingSource.value = true
  actionError.value = ''
  success.value = ''

  try {
    await api.post(`/businesses/${businessId}/sources/url`, {
      url: urlInput.value.trim()
    })

    urlInput.value = ''
    success.value = 'Website link saved as a pending source.'
    await loadWorkspace()
  } catch (err) {
    actionError.value =
      err.response?.data?.message || 'Could not add this website link.'
  } finally {
    savingSource.value = false
  }
}

async function extractPdf(sourceId) {
  extractingId.value = sourceId
  actionError.value = ''

  try {
    await api.post(
      `/businesses/${businessId}/sources/${sourceId}/extract`
    )
    success.value = 'PDF text extracted successfully.'
  } catch (err) {
    actionError.value =
      err.response?.data?.message || 'PDF extraction failed.'
  } finally {
    extractingId.value = null
  }
}

async function extractFacts(source) {
  extractingFactsId.value = source.id
  actionError.value = ''
  success.value = ''

  try {
    const { data } = await api.post(
      `/businesses/${businessId}/sources/${source.id}/extract-facts`
    )

    missingInformation.value = data.missing_information || []

    success.value = `${data.facts_saved} business facts extracted successfully.`

    await loadWorkspace()
  } catch (err) {
    const message = err.response?.data?.message

    actionError.value =
      message || 'AI fact extraction failed. Please try again later.'
  } finally {
    extractingFactsId.value = null
  }
}

async function reviewFact(fact, status) {
  savingFactId.value = fact.id
  actionError.value = ''
  success.value = ''

  try {
    const { data } = await api.patch(
      `/businesses/${businessId}/facts/${fact.id}`,
      { verification_status: status }
    )

    const index = facts.value.findIndex(item => item.id === fact.id)
    if (index !== -1) {
      facts.value[index] = data.fact
    }

    updateSummary()
    success.value = status === 'verified'
      ? 'Fact verified successfully.'
      : 'Fact rejected.'
  } catch (err) {
    actionError.value =
      err.response?.data?.message || 'Could not update this fact.'
  } finally {
    savingFactId.value = null
  }
}

function updateSummary() {
  summary.value = {
    total: facts.value.length,
    pending: pendingFacts.value.length,
    verified: verifiedFacts.value.length,
    rejected: rejectedFacts.value.length
  }
}

function classificationLabel(classification) {
  const labels = {
    source_supported: 'Source-supported',
    illustrative: 'Illustrative',
    needs_confirmation: 'Needs confirmation'
  }

  return labels[classification] || classification || 'Unclassified'
}

function classificationClass(classification) {
  return {
    source_supported: 'fact-supported',
    illustrative: 'fact-illustrative',
    needs_confirmation: 'fact-confirmation'
  }[classification] || 'fact-unknown'
}

function statusLabel(status) {
  return {
    completed: 'Processed',
    pending: 'Pending',
    processing: 'Processing',
    failed: 'Failed'
  }[status] || status || 'Unknown'
}

function formatDate(date) {
  if (!date) return ''
  return new Date(date).toLocaleDateString()
}
function claimStatusLabel(status) {
  return {
    supported: 'Verified',
    non_factual: 'Non-factual',
    needs_review: 'Needs review',
    unsupported: 'Unsupported',
    uncertain: 'Uncertain',
  }[status] || 'Needs review'
}

function claimStatusClass(status) {
  return {
    supported: 'claim-supported',
    non_factual: 'claim-non-factual',
    needs_review: 'claim-review',
    unsupported: 'claim-review',
    uncertain: 'claim-review',
  }[status] || 'claim-review'
}

function claimReason(claim) {
  return claim.semantic_verification?.reason
    || claim.reason
    || (
      claim.status === 'supported'
        ? 'This claim matches verified business information.'
        : 'This claim requires additional factual verification.'
    )
}

function sectionClaimCount(section) {
  return section.validation_data?.claims?.length || 0
}

async function generateWebsite() {
  generatingWebsite.value = true
  generationError.value = ''
  success.value = ''
  previewHtml.value = ''
  generation.value = null

  try {
    const { data } = await api.post(
      `/businesses/${businessId}/generate`
    )

    generation.value = data.generation

    if (data.generation.preview_available) {
      await loadWebsitePreview(data.generation.id)
      success.value = 'Your website has been generated successfully.'
    } else {
      success.value =
        'Website generated, but some content requires factual review.'
    }
  } catch (err) {
    generationError.value =
      err.response?.data?.message ||
      'Website generation failed. Please try again.'
  } finally {
    generatingWebsite.value = false
  }
}

async function loadWebsitePreview(generationId) {
  loadingPreview.value = true
  generationError.value = ''

  try {
    const { data } = await api.get(
      `/businesses/${businessId}/generations/${generationId}/preview`,
      { responseType: 'text' }
    )

    previewHtml.value = data
  } catch (err) {
    generationError.value =
      err.response?.data?.message ||
      'Could not load the website preview.'
  } finally {
    loadingPreview.value = false
  }
}

onMounted(async () => {
  await loadWorkspace()
  await loadGenerationHistory()
})
</script>

<template>
  <AppLayout>
    <div class="detail-page">
      <button class="back-link" @click="router.push('/businesses')">
        <ArrowLeft :size="16" /> Back to my businesses
      </button>

      <div v-if="loading" class="loading-state">
        <LoaderCircle class="spin" :size="28" />
        Loading business workspace...
      </div>

      <div v-else-if="error" class="error-panel">
        <AlertCircle :size="22" />
        <p>{{ error }}</p>
        <button class="secondary-button" @click="loadWorkspace">
          <RefreshCw :size="15" /> Try again
        </button>
      </div>

      <template v-else-if="business">
        <div class="detail-heading">
  <div class="detail-heading-main">
    <div class="eyebrow">
      <Sparkles :size="14" /> BUSINESS WORKSPACE
    </div>
    <h1>{{ business.name }}<span>.</span></h1>
    <p>Manage your business information, source materials and verified facts.</p>
  </div>

  <div class="heading-actions">
    <div class="detail-status">
      {{ business.status || 'Draft' }}
    </div>

    <button
      class="generate-button"
      :disabled="generatingWebsite || summary.verified === 0"
      @click="generateWebsite"
    >
      <LoaderCircle
        v-if="generatingWebsite"
        class="spin"
        :size="16"
      />
      <Sparkles v-else :size="16" />
      {{ generatingWebsite ? 'Generating...' : 'Generate website' }}
    </button>
  </div>
</div>
        <section class="business-overview">
          <div class="overview-icon"><Building2 :size="23" /></div>
          <div class="overview-content">
            <strong>{{ business.business_type || 'Business' }}</strong>
            <span><MapPin :size="14" /> {{ business.city }}</span>
            <p>{{ business.description || 'No description provided.' }}</p>
          </div>
        </section>

        <div v-if="success" class="notice notice-success">
          <CheckCircle2 :size="17" /> {{ success }}
        </div>
        <div v-if="actionError" class="notice notice-error">
          <AlertCircle :size="17" /> {{ actionError }}
        </div>

        <!-- Website version history -->
<section class="history-panel">
  <div class="history-heading">
    <div>
      <div class="eyebrow">YOUR WORKSPACE HISTORY</div>
      <h2>Website versions</h2>
      <p>Explore previous generations and their validation results.</p>
    </div>

    <button
      class="refresh-button"
      :disabled="loadingHistory"
      @click="loadGenerationHistory"
    >
      <RefreshCw :size="14" />
      Refresh history
    </button>
  </div>

  <div v-if="loadingHistory" class="history-loading">
    <LoaderCircle class="spin" :size="18" />
    Loading versions...
  </div>

  <div
    v-else-if="generations.length"
    class="history-list"
  >
    <button
      v-for="item in generations"
      :key="item.id"
      class="history-item"
      :class="{ selected: generation?.id === item.id }"
      @click="selectGeneration(item)"
    >
      <div class="history-item-main">
        <div class="history-version">
          <strong>Version {{ item.version }}</strong>
          <span v-if="item.version === generations[0]?.version">
            Latest
          </span>
          <span v-if="generation?.id === item.id">
            Selected
          </span>
        </div>

        <small>
          {{ formatDate(item.created_at) }}
          · {{ item.sections?.length || 0 }} sections
        </small>
      </div>

      <div class="history-item-status">
        <span
          class="history-status"
          :class="item.status"
        >
          {{ item.status === 'completed' ? 'Completed' : 'Needs review' }}
        </span>

        <span class="history-preview-label">
          {{ item.preview_available ? 'Preview available' : 'No preview' }}
        </span>
      </div>
    </button>
  </div>

  <div v-else class="history-empty">
    No website versions generated yet.
  </div>
</section>
<!-- Website generation result -->
<section v-if="generation" class="generation-panel">
  <div class="generation-heading">
    <div>
      <div class="eyebrow">YOUR GENERATED WEBSITE</div>
      <h2>Website version {{ generation.version }}</h2>
      <p>Review the generated sections and preview your website.</p>
    </div>

    <span
      class="generation-status"
      :class="generation.status"
    >
      {{ generation.status === 'completed'
        ? 'Ready to preview'
        : 'Needs factual review' }}
    </span>
  </div>

  <div class="generated-sections">
  <article
    v-for="section in generation.sections"
    :key="section.id"
    class="generated-section"
  >
    <div class="generated-section-top">
      <div>
        <strong>{{ section.section_name }}</strong>
        <small>{{ section.section_key }}</small>
      </div>

      <span
        class="section-status"
        :class="section.status"
      >
        {{ section.status === 'rendered' ? 'Rendered' : 'Needs review' }}
      </span>
    </div>

    <div class="section-review-summary">
      {{ sectionClaimCount(section) }} claims analysed
    </div>

    <details
      v-if="section.validation_data?.claims?.length"
      class="claim-details"
    >
      <summary>
        <ShieldCheck :size="14" />
        Review factual claims
      </summary>

      <div class="claim-list">
        <article
          v-for="(claim, index) in section.validation_data.claims"
          :key="index"
          class="claim-card"
        >
          <div class="claim-topline">
            <p>{{ claim.claim }}</p>

            <span
              class="claim-badge"
              :class="claimStatusClass(claim.status)"
            >
              {{ claimStatusLabel(claim.status) }}
            </span>
          </div>

          <p class="claim-reason">
            {{ claimReason(claim) }}
          </p>

          <div
            v-if="claim.matched_facts?.length"
            class="claim-evidence"
          >
            <strong>
              <CheckCircle2 :size="13" />
              Supporting verified facts
            </strong>

            <div
              v-for="(fact, factIndex) in claim.matched_facts"
              :key="factIndex"
              class="evidence-item"
            >
              <span>{{ fact.fact_key?.replaceAll('_', ' ') }}</span>
              <p>{{ fact.fact_value }}</p>
              <small v-if="fact.source_name">
                Source: {{ fact.source_name }}
              </small>
            </div>
          </div>

          <div
            v-if="claim.semantic_verification?.unsupported_details?.length"
            class="unsupported-details"
          >
            <strong>Details requiring verification</strong>
            <ul>
              <li
                v-for="(detail, detailIndex) in claim.semantic_verification.unsupported_details"
                :key="detailIndex"
              >
                {{ detail }}
              </li>
            </ul>
          </div>
        </article>
      </div>
    </details>

    <div
      v-else
      class="no-claims"
    >
      Claim-level validation details are unavailable.
    </div>
  </article>
</div>

  <div
    v-if="generation.status === 'needs_review'"
    class="generation-warning"
  >
    <AlertCircle :size="17" />
    Some generated claims could not be supported by verified facts.
    Review your source material and facts before generating again.
  </div>

  <div v-if="generation.preview_available" class="preview-container">
    <div class="preview-heading">
      <div>
        <strong>Website preview</strong>
        <span>Rendered from your generated website.</span>
      </div>

      <button
        class="refresh-button"
        :disabled="loadingPreview"
        @click="loadWebsitePreview(generation.id)"
      >
        <RefreshCw :size="14" />
        Refresh preview
      </button>
    </div>

    <div v-if="loadingPreview" class="preview-loading">
      <LoaderCircle class="spin" :size="22" />
      Loading website preview...
    </div>

    <iframe
      v-else-if="previewHtml"
      class="website-preview"
      :srcdoc="previewHtml"
      title="Generated business website preview"
      sandbox="allow-scripts allow-forms"
    />
  </div>
</section>

<div v-if="generationError" class="notice notice-error">
  <AlertCircle :size="17" />
  {{ generationError }}
</div>
        <div class="review-summary">
          <div class="review-stat">
            <strong>{{ summary.total }}</strong>
            <span>Total facts</span>
          </div>
          <div class="review-stat">
            <strong>{{ summary.pending }}</strong>
            <span>Pending review</span>
          </div>
          <div class="review-stat">
            <strong>{{ summary.verified }}</strong>
            <span>Verified</span>
          </div>
          <div class="review-stat">
            <strong>{{ summary.rejected }}</strong>
            <span>Rejected</span>
          </div>
        </div>

        <div class="detail-tabs">
          <button
            :class="{ active: activeTab === 'sources' }"
            @click="activeTab = 'sources'"
          >
            <FileText :size="16" /> Source materials
            <span>{{ sources.length }}</span>
          </button>
          <button
            :class="{ active: activeTab === 'facts' }"
            @click="activeTab = 'facts'"
          >
            <ShieldCheck :size="16" /> Extracted facts
            <span>{{ facts.length }}</span>
          </button>
        </div>

        <section v-if="activeTab === 'sources'" class="workspace-section">
          <div class="section-heading">
            <div>
              <h2>Source materials</h2>
              <p>Information submitted for this business.</p>
            </div>
          </div>

          <div class="add-source-grid">
            <div class="add-source-card">
              <div class="source-card-heading">
                <Globe :size="19" />
                <div><strong>Add a website</strong><small>Save a business website or profile link.</small></div>
              </div>
              <form class="url-form" @submit.prevent="addUrl">
                <input v-model="urlInput" type="url" placeholder="https://example.com" required />
                <button class="secondary-button" :disabled="savingSource">
                  <Plus :size="15" /> Add link
                </button>
              </form>
            </div>

            <div class="add-source-card">
              <div class="source-card-heading">
                <UploadCloud :size="19" />
                <div><strong>Upload a document</strong><small>PDF, TXT, DOC or DOCX · Maximum 10 MB.</small></div>
              </div>
              <input
                ref="fileInput"
                type="file"
                accept=".pdf,.txt,.doc,.docx"
                hidden
                @change="chooseFile"
              />
              <button class="file-picker" @click="fileInput?.click()">
                <FileText :size="16" />
                {{ selectedFile?.name || 'Choose a document' }}
              </button>
              <button
                v-if="selectedFile"
                class="secondary-button upload-button"
                :disabled="savingSource"
                @click="uploadFile"
              >
                <LoaderCircle v-if="savingSource" class="spin" :size="15" />
                <UploadCloud v-else :size="15" />
                Upload document
              </button>
            </div>
          </div>

          <div v-if="sources.length" class="source-list">
            <article v-for="source in sources" :key="source.id" class="source-item">
              <div class="source-item-icon">
                <Globe v-if="source.source_type === 'url'" :size="19" />
                <FileText v-else :size="19" />
              </div>
              <div class="source-item-content">
                <strong>{{ source.source_name }}</strong>
                <span v-if="source.source_url">{{ source.source_url }}</span>
                <small>Added {{ formatDate(source.created_at) }}</small>
                <small v-if="source.error_message" class="source-error">{{ source.error_message }}</small>
              </div>
              <span class="source-status" :class="`source-${source.processing_status}`">
                <CheckCircle2 v-if="source.processing_status === 'completed'" :size="13" />
                <AlertCircle v-else-if="source.processing_status === 'failed'" :size="13" />
                <Clock3 v-else :size="13" />
                {{ statusLabel(source.processing_status) }}
              </span>
              
<button
  v-if="source.source_type === 'file' && source.mime_type === 'application/pdf' && source.processing_status !== 'completed'"
  class="extract-button"
  :disabled="extractingId === source.id"
  @click="extractPdf(source.id)"
>
  <LoaderCircle v-if="extractingId === source.id" class="spin" :size="14" />
  <RefreshCw v-else :size="14" />
  Extract text
</button>

<button
  v-if="source.source_type === 'file' && source.mime_type === 'application/pdf' && source.processing_status === 'completed'"
  class="extract-button"
  :disabled="extractingFactsId === source.id"
  @click="extractFacts(source)"
>
  <LoaderCircle
    v-if="extractingFactsId === source.id"
    class="spin"
    :size="14"
  />
  <Sparkles v-else :size="14" />
  {{ extractingFactsId === source.id ? 'Analysing...' : 'Extract facts' }}
</button>

            </article>
          </div>

          <div v-else class="empty-panel">
            <FileText :size="27" />
            <strong>No source materials yet</strong>
            <span>Add a website link or upload a business document to get started.</span>
          </div>
        </section>

        <section v-else class="workspace-section">
          <div class="section-heading">
            <div>
              <h2>Extracted business facts</h2>
              <p>Review the information identified from your submitted sources.</p>
            </div>
            <button class="refresh-button" @click="loadWorkspace">
              <RefreshCw :size="15" /> Refresh
            </button>
          </div>

<div
  v-if="missingInformation.length && activeTab === 'facts'"
  class="missing-info-panel"
>
  <div class="missing-info-heading">
    <AlertCircle :size="18" />
    <strong>Information still needed</strong>
  </div>

  <p>These details were not available in the submitted sources. Confirm them with the business owner before using them.</p>

  <ul>
    <li v-for="(item, index) in missingInformation" :key="index">
      <strong>{{ item.field.replaceAll('_', ' ') }}:</strong>
      {{ item.reason }}
    </li>
  </ul>
</div>

          <div v-if="facts.length" class="fact-list">
            <article v-for="fact in facts" :key="fact.id" class="fact-card">
              <div class="fact-topline">
                <strong>{{ fact.fact_key.replaceAll('_', ' ') }}</strong>
                <span class="classification" :class="classificationClass(fact.classification)">
                  {{ classificationLabel(fact.classification) }}
                </span>
              </div>

              <p class="fact-value">{{ fact.fact_value }}</p>

              <blockquote v-if="fact.evidence_excerpt">
                "{{ fact.evidence_excerpt }}"
              </blockquote>

              <div class="fact-meta">
                <span>Confidence: {{ fact.confidence_score ?? 'Not available' }}</span>
                <span v-if="fact.source">Source: {{ fact.source.source_name }}</span>
                <span class="fact-status">{{ fact.verification_status }}</span>
              </div>

              <div v-if="fact.verification_status === 'pending'" class="fact-actions">
                <template v-if="fact.classification === 'source_supported'">
                  <button
                    class="approve-button"
                    :disabled="savingFactId === fact.id"
                    @click="reviewFact(fact, 'verified')"
                  >
                    <CheckCircle2 :size="15" /> Approve fact
                  </button>
                  <button
                    class="reject-button"
                    :disabled="savingFactId === fact.id"
                    @click="reviewFact(fact, 'rejected')"
                  >
                    <XCircle :size="15" /> Reject
                  </button>
                </template>
                <span v-else class="confirmation-warning">
                  <ShieldCheck :size="15" />
                  This fact cannot be verified as source-supported. Confirm it with the business owner first.
                </span>
              </div>
            </article>
          </div>

          <div v-else class="empty-panel">
            <ShieldCheck :size="27" />
            <strong>No extracted facts yet</strong>
            <span>Upload and process source material before reviewing facts.</span>
          </div>
        </section>
      </template>
    </div>
  </AppLayout>
</template>

<style scoped>
.detail-page { max-width: 1180px; margin: 0 auto; padding-bottom: 45px; }
.back-link { display:flex; align-items:center; gap:8px; padding:0; border:0; background:none; color:#827a91; font-size:12px; cursor:pointer; margin-bottom:25px; }
.detail-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:23px; }
.eyebrow { display:flex; align-items:center; gap:7px; color:#7955e8; font-size:11px; font-weight:700; letter-spacing:1px; margin-bottom:10px; }
.detail-heading h1 { margin:0 0 7px; color:#211d32; font-size:32px; letter-spacing:-1px; }
.detail-heading h1 span { color:#8058ec; }
.detail-heading p { margin:0; color:#888398; font-size:12px; }
.detail-status { padding:7px 12px; border-radius:20px; background:#f2eff8; color:#776b8c; font-size:11px; text-transform:capitalize; }
.business-overview { display:flex; align-items:flex-start; gap:15px; padding:20px; background:white; border:1px solid #eeeaf5; border-radius:12px; margin-bottom:18px; }
.overview-icon { width:44px; height:44px; flex-shrink:0; display:grid; place-items:center; border-radius:12px; background:#f0ebff; color:#7955e8; }
.overview-content { display:flex; flex-direction:column; gap:7px; }
.overview-content strong { color:#29243a; font-size:14px; }
.overview-content span { display:flex; align-items:center; gap:5px; color:#898398; font-size:11px; }
.overview-content p { margin:0; color:#898398; font-size:12px; }
.review-summary { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin:18px 0 25px; }
.review-stat { padding:16px; background:white; border:1px solid #eeeaf5; border-radius:10px; }
.review-stat strong,.review-stat span { display:block; }
.review-stat strong { color:#29243a; font-size:22px; }
.review-stat span { color:#898398; font-size:10px; margin-top:4px; }
.detail-tabs { display:flex; gap:8px; border-bottom:1px solid #eeeaf5; margin-bottom:20px; }
.detail-tabs button { display:flex; align-items:center; gap:8px; padding:12px 15px; border:0; border-bottom:2px solid transparent; background:none; color:#898398; font-size:12px; cursor:pointer; }
.detail-tabs button.active { color:#7955e8; border-bottom-color:#7955e8; font-weight:700; }
.detail-tabs button span { padding:2px 7px; border-radius:12px; background:#f1edfa; font-size:10px; }
.workspace-section { padding-bottom:25px; }
.section-heading { display:flex; align-items:center; justify-content:space-between; margin-bottom:17px; }
.section-heading h2 { margin:0 0 5px; color:#29243a; font-size:17px; }
.section-heading p { margin:0; color:#898398; font-size:11px; }
.add-source-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px; }
.add-source-card { padding:17px; background:white; border:1px solid #eeeaf5; border-radius:11px; }
.source-card-heading { display:flex; align-items:center; gap:10px; color:#7955e8; margin-bottom:14px; }
.source-card-heading div { display:flex; flex-direction:column; gap:4px; }
.source-card-heading strong { color:#302a41; font-size:12px; }
.source-card-heading small { color:#9690a3; font-size:10px; }
.url-form { display:flex; gap:8px; }
.url-form input { min-width:0; flex:1; padding:10px; border:1px solid #e9e5f0; border-radius:7px; outline:none; font-size:11px; }
.url-form input:focus { border-color:#a18ae9; }
.secondary-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; padding:9px 12px; border:1px solid #e5def5; border-radius:7px; background:#f8f6ff; color:#7050d0; font-size:11px; font-weight:650; cursor:pointer; white-space:nowrap; }
.secondary-button:disabled { opacity:.6; cursor:wait; }
.file-picker { display:flex; align-items:center; gap:8px; width:100%; padding:10px; border:1px dashed #dcd3f0; border-radius:7px; background:#fbfaff; color:#786b91; font-size:11px; cursor:pointer; overflow:hidden; }
.upload-button { margin-top:9px; }
.source-list,.fact-list { display:flex; flex-direction:column; gap:10px; }
.source-item { display:flex; align-items:center; gap:12px; padding:15px; background:white; border:1px solid #eeeaf5; border-radius:10px; }
.source-item-icon { width:38px; height:38px; flex-shrink:0; display:grid; place-items:center; border-radius:9px; background:#f0ebff; color:#7955e8; }
.source-item-content { flex:1; min-width:0; display:flex; flex-direction:column; gap:4px; }
.source-item-content strong { overflow-wrap:anywhere; color:#302a41; font-size:12px; }
.source-item-content span,.source-item-content small { overflow-wrap:anywhere; color:#918a9e; font-size:10px; }
.source-error { color:#c34e4e!important; }
.source-status { display:flex; align-items:center; gap:5px; font-size:10px; white-space:nowrap; }
.source-completed { color:#159765; }
.source-failed { color:#c34e4e; }
.source-pending,.source-processing { color:#a77925; }
.extract-button { display:flex; align-items:center; gap:5px; padding:7px 9px; border:1px solid #e5def5; border-radius:7px; background:#f8f6ff; color:#7050d0; font-size:10px; cursor:pointer; }
.empty-panel,.loading-state,.error-panel { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:11px; padding:38px 20px; background:white; border:1px solid #eeeaf5; border-radius:11px; color:#8a8299; font-size:12px; text-align:center; }
.empty-panel svg { color:#9578e5; }
.empty-panel strong { color:#302a41; font-size:13px; }
.empty-panel span { color:#918a9e; }
.error-panel { color:#bd4b4b; }
.notice { display:flex; align-items:center; gap:9px; padding:12px 14px; border-radius:8px; font-size:11px; margin:12px 0; }
.notice-success { background:#edf8f2; color:#17885c; }
.notice-error { background:#fff1f1; color:#b64b4b; }
.fact-card { padding:18px; background:white; border:1px solid #eeeaf5; border-radius:11px; }
.fact-topline { display:flex; justify-content:space-between; align-items:center; gap:12px; }
.fact-topline strong { color:#302a41; font-size:13px; text-transform:capitalize; }
.classification { padding:5px 8px; border-radius:20px; font-size:9px; font-weight:650; white-space:nowrap; }
.fact-supported { background:#eaf8f1; color:#16865d; }
.fact-illustrative { background:#fff4e5; color:#a66d17; }
.fact-confirmation { background:#f0edff; color:#7050d0; }
.fact-unknown { background:#f2eff8; color:#776b8c; }
.fact-value { color:#383247; font-size:13px; line-height:1.6; margin:13px 0; white-space:pre-wrap; overflow-wrap:anywhere; }
.fact-card blockquote { margin:0 0 13px; padding:10px 13px; border-left:3px solid #b9a6ed; background:#faf9fd; color:#777084; font-size:11px; line-height:1.6; }
.fact-meta { display:flex; flex-wrap:wrap; gap:12px; color:#938ca0; font-size:10px; }
.fact-status { text-transform:capitalize; }
.fact-actions { display:flex; align-items:center; flex-wrap:wrap; gap:9px; margin-top:15px; padding-top:13px; border-top:1px solid #f1eef6; }
.approve-button,.reject-button { display:flex; align-items:center; gap:6px; padding:8px 11px; border-radius:7px; font-size:10px; font-weight:650; cursor:pointer; }
.approve-button { border:1px solid #ccebdc; background:#eff9f3; color:#17885c; }
.reject-button { border:1px solid #f0d6d6; background:#fff4f4; color:#b64b4b; }
.approve-button:disabled,.reject-button:disabled { opacity:.5; cursor:wait; }
.confirmation-warning { display:flex; align-items:flex-start; gap:7px; color:#a37422; font-size:10px; line-height:1.5; }
.refresh-button { display:flex; align-items:center; gap:6px; padding:8px 10px; border:1px solid #eeeaf5; border-radius:7px; background:white; color:#786e8c; font-size:10px; cursor:pointer; }
.loading-state svg { color:#7955e8; }
.spin { animation:spin 1s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
@media(max-width:700px) {
  .detail-heading { align-items:flex-start; flex-direction:column; }
  .review-summary { grid-template-columns:repeat(2,1fr); }
  .add-source-grid { grid-template-columns:1fr; }
  .source-item { flex-wrap:wrap; }
  .source-status { margin-left:50px; }
}
.missing-info-panel {
  margin-bottom: 17px;
  padding: 16px;
  border: 1px solid #f0dfb9;
  border-radius: 10px;
  background: #fffaf0;
  color: #8d6724;
}

.missing-info-heading {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
}

.missing-info-panel p {
  font-size: 11px;
  line-height: 1.6;
}

.missing-info-panel ul {
  padding-left: 20px;
  font-size: 11px;
  line-height: 1.8;
}
.heading-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.generate-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 16px;
  border: 0;
  border-radius: 8px;
  background: #7955e8;
  color: white;
  font-size: 11px;
  font-weight: 700;
  cursor: pointer;
}

.generate-button:hover {
  background: #6843d5;
}

.generate-button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.generation-panel {
  margin: 20px 0 25px;
  padding: 20px;
  background: white;
  border: 1px solid #eeeaf5;
  border-radius: 12px;
}

.generation-heading,
.preview-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 15px;
}

.generation-heading h2 {
  margin: 5px 0;
  color: #29243a;
  font-size: 18px;
}

.generation-heading p,
.preview-heading span {
  color: #898398;
  font-size: 11px;
}

.generation-status {
  padding: 7px 11px;
  border-radius: 20px;
  font-size: 10px;
  white-space: nowrap;
}

.generation-status.completed {
  background: #eaf8f1;
  color: #16865d;
}

.generation-status.needs_review {
  background: #fff4e5;
  color: #a66d17;
}

.generated-sections {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin: 18px 0;
}

.generated-section {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 13px;
  border: 1px solid #eeeaf5;
  border-radius: 8px;
}

.generated-section strong,
.generated-section small {
  display: block;
}

.generated-section strong {
  color: #302a41;
  font-size: 12px;
}

.generated-section small,
.generated-section span {
  color: #898398;
  font-size: 10px;
}

.generation-warning {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 12px;
  background: #fffaf0;
  border-radius: 8px;
  color: #8d6724;
  font-size: 11px;
  line-height: 1.6;
}

.preview-container {
  margin-top: 20px;
  border-top: 1px solid #eeeaf5;
  padding-top: 18px;
}

.preview-heading strong {
  display: block;
  color: #302a41;
  font-size: 13px;
}

.preview-heading span {
  display: block;
  margin-top: 4px;
}

.preview-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  min-height: 250px;
  color: #898398;
  font-size: 12px;
}

.website-preview {
  display: block;
  width: 100%;
  height: 650px;
  margin-top: 15px;
  border: 1px solid #e9e5f0;
  border-radius: 9px;
  background: white;
}

@media (max-width: 700px) {
  .heading-actions {
    align-items: flex-start;
    flex-direction: column;
  }

  .generated-sections {
    grid-template-columns: 1fr;
  }

  .generation-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .website-preview {
    height: 480px;
  }
}
.generated-section {
  min-width: 0;
}

.generated-section-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
}

.section-status,
.claim-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 8px;
  border-radius: 20px;
  font-size: 9px;
  font-weight: 650;
  white-space: nowrap;
}

.section-status.rendered,
.claim-supported {
  background: #eaf8f1;
  color: #16865d;
}

.section-status.needs_review,
.claim-review {
  background: #fff4e5;
  color: #a66d17;
}

.claim-non-factual {
  background: #f0edff;
  color: #7050d0;
}

.section-review-summary {
  margin-top: 10px;
  color: #898398;
  font-size: 10px;
}

.claim-details {
  margin-top: 12px;
  padding-top: 10px;
  border-top: 1px solid #eeeaf5;
}

.claim-details summary {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #7050d0;
  font-size: 10px;
  font-weight: 650;
  cursor: pointer;
  list-style: none;
}

.claim-details summary::-webkit-details-marker {
  display: none;
}

.claim-list {
  display: flex;
  flex-direction: column;
  gap: 9px;
  margin-top: 12px;
}

.claim-card {
  padding: 12px;
  border: 1px solid #eeeaf5;
  border-radius: 8px;
  background: #fcfbfe;
}

.claim-topline {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 10px;
}

.claim-topline p {
  margin: 0;
  color: #302a41;
  font-size: 11px;
  line-height: 1.6;
  overflow-wrap: anywhere;
}

.claim-reason {
  margin: 9px 0 0;
  color: #898398;
  font-size: 10px;
  line-height: 1.6;
}

.claim-evidence {
  margin-top: 11px;
  padding: 10px;
  border-radius: 7px;
  background: #eff9f3;
}

.claim-evidence > strong {
  display: flex;
  align-items: center;
  gap: 6px;
  color: #16865d;
  font-size: 10px;
  text-transform: none;
}

.evidence-item {
  margin-top: 9px;
  padding-top: 8px;
  border-top: 1px solid #dcefe4;
}

.evidence-item span {
  color: #5e786a;
  font-size: 9px;
  text-transform: capitalize;
}

.evidence-item p {
  margin: 4px 0;
  color: #302a41;
  font-size: 10px;
  line-height: 1.5;
}

.evidence-item small {
  color: #7c9386;
  font-size: 9px;
}

.unsupported-details {
  margin-top: 10px;
  padding: 9px;
  border-radius: 7px;
  background: #fff4f4;
  color: #ad4848;
  font-size: 10px;
}

.unsupported-details ul {
  margin: 6px 0 0;
  padding-left: 18px;
  line-height: 1.7;
}

.no-claims {
  margin-top: 10px;
  color: #9991a5;
  font-size: 10px;
}
.history-panel {
  margin: 20px 0;
  padding: 20px;
  background: white;
  border: 1px solid #eeeaf5;
  border-radius: 12px;
}

.history-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  margin-bottom: 16px;
}

.history-heading h2 {
  margin: 5px 0;
  color: #29243a;
  font-size: 18px;
}

.history-heading p {
  margin: 0;
  color: #898398;
  font-size: 11px;
}

.history-list {
  display: flex;
  flex-direction: column;
  gap: 9px;
}

.history-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  width: 100%;
  padding: 14px;
  border: 1px solid #eeeaf5;
  border-radius: 9px;
  background: white;
  text-align: left;
  cursor: pointer;
  transition: border-color .15s, background .15s;
}

.history-item:hover,
.history-item.selected {
  border-color: #a991ed;
  background: #faf8ff;
}

.history-item-main {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.history-version {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}

.history-version strong {
  color: #302a41;
  font-size: 12px;
}

.history-version span {
  padding: 3px 7px;
  border-radius: 12px;
  background: #f0edff;
  color: #7050d0;
  font-size: 9px;
}

.history-item-main small {
  color: #898398;
  font-size: 10px;
}

.history-item-status {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 6px;
}

.history-status {
  padding: 5px 8px;
  border-radius: 15px;
  font-size: 9px;
  font-weight: 650;
}

.history-status.completed {
  background: #eaf8f1;
  color: #16865d;
}

.history-status.needs_review {
  background: #fff4e5;
  color: #a66d17;
}

.history-preview-label {
  color: #898398;
  font-size: 9px;
}

.history-loading,
.history-empty {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  padding: 25px;
  color: #898398;
  font-size: 11px;
}

@media (max-width: 600px) {
  .history-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .history-item {
    align-items: flex-start;
    flex-direction: column;
  }

  .history-item-status {
    align-items: flex-start;
  }
}
</style>
