<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '../layouts/AppLayout.vue'
import {
  ArrowLeft, Building2, MapPin, FileText, Globe, UploadCloud,
  CheckCircle2, XCircle, Clock3, ShieldCheck, AlertCircle,
  LoaderCircle, RefreshCw, Plus, Sparkles, Pencil, Save, X, Trash2,
  ChevronRight, ChevronDown, ExternalLink, Copy, Layers, History,
  ListChecks, Link2, Eye, Hourglass, FileSearch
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
// AI business web research
const researchingBusiness = ref(false)
const researchResults = ref([])
const researchSources = ref([])
const researchQueries = ref([])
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

// Public publishing
const publishedWebsite = ref(null)
const loadingPublication = ref(false)
const publishingWebsite = ref(false)
const unpublishingWebsite = ref(false)

// AI regeneration
const showRegenerationForm = ref(false)
const regeneratingWebsite = ref(false)
const regenerationPrompt = ref('')
const regenerationSectionKey = ref('')
// Manual section editor
const editingSectionId = ref(null)
const editingContent = ref({})
const savingSection = ref(false)
const extractingImagesId = ref(null)
const pendingFacts = computed(() =>
  facts.value.filter(fact => fact.verification_status === 'pending')
)
const verifiedFacts = computed(() =>
  facts.value.filter(fact => fact.verification_status === 'verified')
)
const rejectedFacts = computed(() =>
  facts.value.filter(fact => fact.verification_status === 'rejected')
)

// Frontend-only presentation helpers
const statCards = computed(() => [
  { key: 'total', label: 'Total facts', value: summary.value.total, icon: Layers, tone: 'neutral' },
  { key: 'pending', label: 'Pending review', value: summary.value.pending, icon: Hourglass, tone: 'warning' },
  { key: 'verified', label: 'Verified', value: summary.value.verified, icon: ShieldCheck, tone: 'success' },
  { key: 'rejected', label: 'Rejected', value: summary.value.rejected, icon: XCircle, tone: 'error' }
])
const localPublishedUrl = computed(() =>
  publishedWebsite.value?.public_url || ''
)

const publicPublishedUrl = computed(() => {
  const baseUrl = import.meta.env.VITE_PUBLIC_SITE_BASE_URL
  const slug = publishedWebsite.value?.slug

  if (!baseUrl || !slug) return ''

  return `${baseUrl.replace(/\/$/, '')}/sites/${slug}`
})
const isCurrentGenerationPublished = computed(() =>
  publishedWebsite.value?.status === 'published' &&
  Number(publishedWebsite.value?.website_generation_id) ===
    Number(generation.value?.id)
)

const hasAnotherVersionPublished = computed(() =>
  publishedWebsite.value?.status === 'published' &&
  !isCurrentGenerationPublished.value
)
const previewAddress = computed(() => {
  const live = publishedWebsite.value?.public_url
  if (live) return live.replace(/^https?:\/\//, '')
  const slug = (business.value?.name || 'your-business')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
  return `${slug || 'your-business'}.preview`
})

function confidencePercent(score) {
  const value = Number(score)
  if (score === null || score === undefined || Number.isNaN(value)) return null
  const percent = value <= 1 ? value * 100 : value
  return Math.max(0, Math.min(100, Math.round(percent)))
}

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

    await extractDocument(uploaded.id)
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


async function extractDocument(sourceId) {
  extractingId.value = sourceId
  actionError.value = ''

  try {
    const { data } = await api.post(
      `/businesses/${businessId}/sources/${sourceId}/extract`
    )

    success.value = data.message || 'Document text extracted successfully.'
  } catch (err) {
    actionError.value =
      err.response?.data?.message || 'Document text extraction failed.'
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

async function extractBusinessImages(source) {
  if (!source?.id) return

  extractingImagesId.value = source.id
  actionError.value = ''
  success.value = ''

  try {
    const { data } = await api.post(
      `/businesses/${businessId}/sources/${source.id}/extract-images`
    )

    success.value = data.message || 'Business images extracted successfully.'

    await loadWorkspace()
  } catch (error) {
    actionError.value =
      error.response?.data?.message ||
      'Could not extract business images. Please try again.'
  } finally {
    extractingImagesId.value = null
  }
}

async function researchBusiness() {
  researchingBusiness.value = true
  actionError.value = ''
  success.value = ''
  researchResults.value = []
  researchSources.value = []
  researchQueries.value = []

  try {
    const { data } = await api.post(
      `/businesses/${businessId}/research`
    )

    researchResults.value = data.facts || []
    researchSources.value = data.sources || []
    researchQueries.value = data.search_queries || []

    success.value = data.message ||
      'Business web research completed successfully.'

    await loadWorkspace()
  } catch (err) {
    actionError.value =
      err.response?.data?.message ||
      'Business web research failed. Please try again.'
  } finally {
    researchingBusiness.value = false
  }
}

function isSafeExternalUrl(value) {
  try {
    const url = new URL(value)
    return ['http:', 'https:'].includes(url.protocol)
  } catch {
    return false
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
    unsupported: 'claim-unsupported',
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
function sectionValidationStatus(section) {
  return section.validation_data?.status
    || (section.status === 'rendered' ? 'supported' : 'needs_review')
}

function sectionValidationLabel(section) {
  return sectionValidationStatus(section) === 'supported'
    ? 'Supported'
    : 'Needs review'
}
function startEditingSection(section) {
  editingSectionId.value = section.id

  const content = JSON.parse(
    JSON.stringify(section.content_data || {})
  )

  editingContent.value = {
    headline: content.headline || '',
    description: content.description || '',
    cta_text: content.cta_text || '',
    items: Array.isArray(content.items)
      ? content.items.map(item => ({
          title: item.title || item.name || '',
          description: item.description || ''
        }))
      : []
  }

  actionError.value = ''
  success.value = ''
}

function cancelEditingSection() {
  editingSectionId.value = null
  editingContent.value = {}
}

function addEditorItem() {
  editingContent.value.items.push({
    title: '',
    description: ''
  })
}

function removeEditorItem(index) {
  editingContent.value.items.splice(index, 1)
}

async function saveSectionChanges(section) {
  savingSection.value = true
  actionError.value = ''
  success.value = ''
  generationError.value = ''

  try {
    const contentData = {
      headline: editingContent.value.headline,
      description: editingContent.value.description,
      cta_text: editingContent.value.cta_text || null,
      items: editingContent.value.items
        .filter(item => item.title.trim() || item.description.trim())
        .map(item => ({
          title: item.title.trim(),
          description: item.description.trim()
        }))
    }

    const { data } = await api.patch(
      `/businesses/${businessId}/generations/${generation.value.id}/sections/${section.id}`,
      { content_data: contentData }
    )

    const updated = data.generation

    editingSectionId.value = null
    editingContent.value = {}

    // Refresh saved version history.
    const historyResponse = await api.get(
      `/businesses/${businessId}/generations`
    )

    generations.value = historyResponse.data.generations || []

    // Normalize section fields for the existing workspace template.
    generation.value = {
      ...updated,
      sections: (updated.sections || []).map(item => ({
        ...item,
        section_key: item.section_key || item.key,
        section_name: item.section_name || item.name
      }))
    }

    previewHtml.value = ''

    if (updated.preview_available) {
      await loadWebsitePreview(updated.id)
    }

    success.value = updated.status === 'completed'
      ? `Changes saved as website version ${updated.version}.`
      : `Changes saved as version ${updated.version}. Some claims need factual review.`
  } catch (err) {
    actionError.value =
      err.response?.data?.message ||
      'Could not save section changes. Please try again.'
  } finally {
    savingSection.value = false
  }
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


async function loadPublishedWebsite() {
  loadingPublication.value = true
  try {
    const { data } = await api.get(`/businesses/${businessId}/published`)
    publishedWebsite.value = data.published_website || null
  } catch (err) {
    if (err.response?.status !== 404) {
      console.error('Could not load publication status:', err)
    }
    publishedWebsite.value = null
  } finally {
    loadingPublication.value = false
  }
}

async function publishWebsite() {
  if (!generation.value?.id) return
  if (!window.confirm('Publish this approved website so anyone with the link can visit it?')) return

  publishingWebsite.value = true
  generationError.value = ''
  actionError.value = ''
  success.value = ''

  try {
    const { data } = await api.post(
      `/businesses/${businessId}/generations/${generation.value.id}/publish`
    )
    publishedWebsite.value = data.published_website
    success.value = 'Your website is now live!'
  } catch (err) {
    generationError.value =
      err.response?.data?.message ||
      err.response?.data?.errors?.generation?.[0] ||
      'Could not publish this website. Check that every section is approved.'
  } finally {
    publishingWebsite.value = false
  }
}

async function unpublishWebsite() {
  if (!window.confirm('Unpublish this website? Its public link will stop working.')) return

  unpublishingWebsite.value = true
  generationError.value = ''
  try {
    await api.delete(`/businesses/${businessId}/publish`)
    publishedWebsite.value = null
    success.value = 'Website unpublished successfully.'
  } catch (err) {
    generationError.value =
      err.response?.data?.message || 'Could not unpublish this website.'
  } finally {
    unpublishingWebsite.value = false
  }
}

async function copyUrl(url, type) {
  if (!url) return

  try {
    await navigator.clipboard.writeText(url)
    success.value = `${type} website link copied.`
  } catch {
    generationError.value = 'Could not copy the link. Please copy it manually.'
  }
}

async function regenerateWebsite() {
  if (!generation.value || !regenerationPrompt.value.trim()) return

  regeneratingWebsite.value = true
  generationError.value = ''
  actionError.value = ''
  success.value = ''

  try {
    const payload = {
      prompt: regenerationPrompt.value.trim(),
      ...(regenerationSectionKey.value
        ? { section_key: regenerationSectionKey.value }
        : {})
    }

    const { data } = await api.post(
      `/businesses/${businessId}/generations/${generation.value.id}/regenerate`,
      payload
    )

    const updated = data.generation

    // Refresh version history and select the newly created version.
    const historyResponse = await api.get(
      `/businesses/${businessId}/generations`
    )
    generations.value = historyResponse.data.generations || []

    generation.value = {
      ...updated,
      sections: (updated.sections || []).map(item => ({
        ...item,
        section_key: item.section_key || item.key,
        section_name: item.section_name || item.name
      }))
    }

    editingSectionId.value = null
    editingContent.value = {}
    previewHtml.value = ''
    showRegenerationForm.value = false
    regenerationPrompt.value = ''
    regenerationSectionKey.value = ''

    if (updated.preview_available) {
      await loadWebsitePreview(updated.id)
    }

    success.value = updated.status === 'completed'
      ? `AI regeneration saved as website version ${updated.version}.`
      : `Version ${updated.version} was created, but some claims need factual review.`
  } catch (err) {
    generationError.value =
      err.response?.data?.message ||
      'AI regeneration failed. Please try again.'
  } finally {
    regeneratingWebsite.value = false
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
  await loadPublishedWebsite()
})
</script>

<template>
  <AppLayout>
    <div class="ws">
      <nav class="crumbs" aria-label="Breadcrumb">
        <button type="button" class="crumb-back" @click="router.push('/businesses')">
          <ArrowLeft :size="15" /> Back to my businesses
        </button>
        <span class="crumb-trail">
          <button type="button" class="crumb-link" @click="router.push('/businesses')">Businesses</button>
          <ChevronRight :size="13" />
          <span aria-current="page">{{ business?.name || 'Workspace' }}</span>
        </span>
      </nav>

      <div v-if="loading" class="state-card" role="status">
        <LoaderCircle class="spin" :size="26" />
        <strong>Loading business workspace…</strong>
        <span>Gathering sources, facts and website versions.</span>
      </div>

      <div v-else-if="error" class="state-card state-error" role="alert">
        <AlertCircle :size="24" />
        <strong>{{ error }}</strong>
        <button type="button" class="btn btn-soft" @click="loadWorkspace">
          <RefreshCw :size="15" /> Try again
        </button>
      </div>

      <template v-else-if="business">
        <!-- Header -->
        <header class="hero rise" style="--i:0">
          <div class="hero-grid" aria-hidden="true"></div>
          <div class="hero-main">
            <div class="hero-identity">
              <div class="hero-mark" aria-hidden="true">
                <Building2 :size="24" />
              </div>
              <div class="hero-text">
                <div class="hero-meta">
                  <span class="ai-pill"><Sparkles :size="12" /> AI workspace</span>
                  <span class="status-chip">
                    <i class="status-dot"></i>{{ business.status || 'Draft' }}
                  </span>
                </div>
                <h1>{{ business.name }}</h1>
                <div class="hero-chips">
                  <span class="chip"><Building2 :size="13" /> {{ business.business_type || 'Business' }}</span>
                  <span class="chip"><MapPin :size="13" /> {{ business.city }}</span>
                </div>
              </div>
            </div>

            <div class="hero-cta">
              <button
                type="button"
                class="btn btn-primary btn-lg"
                :disabled="generatingWebsite || summary.verified === 0"
                :title="summary.verified === 0 ? 'Verify at least one fact to generate a website' : ''"
                @click="generateWebsite"
              >
                <LoaderCircle v-if="generatingWebsite" class="spin" :size="16" />
                <Sparkles v-else :size="16" />
                {{ generatingWebsite ? 'Generating…' : 'Generate website' }}
              </button>
              <small v-if="summary.verified === 0">Verify a fact to unlock generation</small>
              <small v-else>Built from {{ summary.verified }} verified {{ summary.verified === 1 ? 'fact' : 'facts' }}</small>
            </div>
          </div>

          <div class="hero-overview">
            <p>{{ business.description || 'No description provided.' }}</p>
          </div>
          <div v-if="generatingWebsite" class="hero-progress" aria-hidden="true"><span></span></div>
        </header>

        <Transition name="notice">
          <div v-if="success" class="notice notice-success" role="status">
            <CheckCircle2 :size="17" /> <span>{{ success }}</span>
          </div>
        </Transition>
        <Transition name="notice">
          <div v-if="actionError" class="notice notice-error" role="alert">
            <AlertCircle :size="17" /> <span>{{ actionError }}</span>
          </div>
        </Transition>

        <!-- Stats -->
        <section class="stats" aria-label="Fact statistics">
          <article
            v-for="(stat, i) in statCards"
            :key="stat.key"
            class="stat rise"
            :class="`tone-${stat.tone}`"
            :style="`--i:${i + 1}`"
          >
            <div class="stat-icon"><component :is="stat.icon" :size="18" /></div>
            <div class="stat-body">
              <strong>{{ stat.value }}</strong>
              <span>{{ stat.label }}</span>
            </div>
          </article>
        </section>

        <!-- Website version history -->
        <section class="panel rise" style="--i:5">
          <div class="panel-head">
            <div class="panel-title">
              <span class="panel-icon"><History :size="17" /></span>
              <div>
                <h2>Website versions</h2>
                <p>Explore previous generations and their validation results.</p>
              </div>
            </div>
            <button
              type="button"
              class="btn btn-ghost"
              :disabled="loadingHistory"
              @click="loadGenerationHistory"
            >
              <RefreshCw :size="14" :class="{ spin: loadingHistory }" /> Refresh history
            </button>
          </div>

          <div v-if="loadingHistory" class="inline-state">
            <LoaderCircle class="spin" :size="17" /> Loading versions…
          </div>

          <ol v-else-if="generations.length" class="timeline">
            <li v-for="item in generations" :key="item.id" class="timeline-row">
              <span
                class="timeline-node"
                :class="[item.status, { selected: generation?.id === item.id }]"
                aria-hidden="true"
              ></span>
              <button
                type="button"
                class="version"
                :class="{ selected: generation?.id === item.id }"
                :aria-pressed="generation?.id === item.id"
                @click="selectGeneration(item)"
              >
                <div class="version-main">
                  <div class="version-title">
                    <strong>Version {{ item.version }}</strong>
                    <span v-if="item.version === generations[0]?.version" class="tag tag-accent">Latest</span>
                    <span v-if="generation?.id === item.id" class="tag tag-dark">Selected</span>
                  </div>
                  <small>{{ formatDate(item.created_at) }} · {{ item.sections?.length || 0 }} sections</small>
                </div>
                <div class="version-side">
                  <span class="badge" :class="item.status === 'completed' ? 'badge-success' : 'badge-warning'">
                    {{ item.status === 'completed' ? 'Completed' : 'Needs review' }}
                  </span>
                  <span class="version-preview" :class="{ off: !item.preview_available }">
                    <Eye :size="12" />
                    {{ item.preview_available ? 'Preview available' : 'No preview' }}
                  </span>
                </div>
              </button>
            </li>
          </ol>

          <div v-else class="empty">
            <div class="empty-art" aria-hidden="true"><Sparkles :size="22" /></div>
            <strong>No website versions yet</strong>
            <span>Verify your business facts, then generate your first website.</span>
          </div>
        </section>

        <!-- Website generation result -->
        <section v-if="generation" class="panel panel-hero rise" style="--i:6">
          <div class="panel-head">
            <div class="panel-title">
              <span class="panel-icon panel-icon-solid"><Sparkles :size="17" /></span>
              <div>
                <h2>Website version {{ generation.version }}</h2>
                <p>Review the generated sections and preview your website.</p>
              </div>
            </div>
            <span
              class="badge badge-lg"
              :class="generation.status === 'completed' ? 'badge-success' : 'badge-warning'"
            >
              <i class="status-dot"></i>
              {{ generation.status === 'completed' ? 'Ready to preview' : 'Needs factual review' }}
            </span>
          </div>

          <div class="control-grid">
            <!-- Publishing -->
            <div class="publish-card" :class="{ live: isCurrentGenerationPublished }">
<div class="publish-head">
  <span class="publish-icon"><Globe :size="17" /></span>
  <div>
    <div class="publish-title">
      <strong>
        {{
          isCurrentGenerationPublished
            ? 'Your website is live'
            : hasAnotherVersionPublished
              ? 'Another version is currently live'
              : 'Publish your website'
        }}
      </strong>

      <span v-if="isCurrentGenerationPublished" class="live-pill">
        <i class="pulse"></i> Live
      </span>
    </div>

    <p v-if="isCurrentGenerationPublished">
      This version is publicly accessible.
    </p>

    <p v-else-if="hasAnotherVersionPublished">
      A different version is currently live. Publishing this approved version will update the same public link.
    </p>

    <p v-else>
      Make your approved website available to everyone with a shareable public link.
    </p>
  </div>
</div>

<div v-if="publishedWebsite?.public_url" class="published-links">
  <!-- Local website -->
  <div class="url-box">
    <div class="url-label">LOCAL WEBSITE</div>
    <Link2 :size="14" />
    <a :href="localPublishedUrl" target="_blank" rel="noopener noreferrer">
      {{ localPublishedUrl }}
    </a>
    <button
      type="button"
      class="url-copy"
      @click="copyUrl(localPublishedUrl, 'Local')"
    >
      <Copy :size="13" /> Copy
    </button>
  </div>

  <!-- Public website -->
  <div v-if="publicPublishedUrl" class="url-box">
    <div class="url-label">PUBLIC WEBSITE</div>
    <Globe :size="14" />
    <a :href="publicPublishedUrl" target="_blank" rel="noopener noreferrer">
      {{ publicPublishedUrl }}
    </a>
    <button
      type="button"
      class="url-copy"
      @click="copyUrl(publicPublishedUrl, 'Public')"
    >
      <Copy :size="13" /> Copy
    </button>
  </div>
</div>

              <div class="publish-actions">
                <button
                  v-if="isCurrentGenerationPublished"
                  type="button"
                  class="btn btn-danger-soft"
                  :disabled="unpublishingWebsite || loadingPublication"
                  @click="unpublishWebsite"
                >
                  <LoaderCircle v-if="unpublishingWebsite" class="spin" :size="14" />
                  <X v-else :size="14" />
                  Unpublish
                </button>
                <button
                  v-else
                  type="button"
                  class="btn btn-primary"
                  :disabled="publishingWebsite || loadingPublication || generation.status !== 'completed' || !generation.preview_available"
                  @click="publishWebsite"
                >
                  <LoaderCircle v-if="publishingWebsite" class="spin" :size="14" />
                  <Globe v-else :size="14" />
                  {{ publishingWebsite ? 'Publishing…' : 'Publish website' }}
                </button>
              </div>
            </div>

            <!-- AI toolbar -->
            <div class="ai-card" :class="{ open: showRegenerationForm }">
              <div class="ai-card-glow" aria-hidden="true"></div>
              <div class="ai-card-body">
                <span class="ai-badge"><Sparkles :size="13" /> AI editor</span>
                <strong>Want to change the design or content?</strong>
                <span>Describe the changes and let AI create a new version.</span>
              </div>
              <button
                type="button"
                class="btn btn-light"
                :disabled="regeneratingWebsite"
                :aria-expanded="showRegenerationForm"
                @click="showRegenerationForm = !showRegenerationForm"
              >
                <Sparkles :size="15" />
                {{ showRegenerationForm ? 'Close AI editor' : 'Regenerate with AI' }}
              </button>
            </div>
          </div>

          <!-- Regeneration form -->
          <Transition name="expand">
            <form
              v-if="showRegenerationForm"
              class="regen"
              @submit.prevent="regenerateWebsite"
            >
              <div class="regen-head">
                <span class="panel-icon"><Sparkles :size="16" /></span>
                <div>
                  <strong>Describe what you want to change</strong>
                  <span>AI will use your current website and verified business facts. Unsupported factual claims will be flagged for review.</span>
                </div>
              </div>

              <label class="field">
                <span class="field-label">Instructions for AI</span>
                <div class="prompt-wrap">
                  <textarea
                    v-model="regenerationPrompt"
                    rows="4"
                    maxlength="2000"
                    required
                    placeholder="Example: Make the website feel more premium and modern. Use a warm beige background, deep green accents, concise copy and clearer calls to action."
                  />
                  <small class="counter" :class="{ near: regenerationPrompt.length > 1800 }">
                    {{ regenerationPrompt.length }}/2000
                  </small>
                </div>
              </label>

              <label class="field">
                <span class="field-label">What should AI regenerate?</span>
                <select v-model="regenerationSectionKey">
                  <option value="">Entire website</option>
                  <option
                    v-for="section in generation.sections"
                    :key="section.section_key"
                    :value="section.section_key"
                  >
                    {{ section.section_name }}
                  </option>
                </select>
              </label>

              <div class="regen-foot">
                <span>Previous versions are preserved in version history.</span>
                <button
                  type="submit"
                  class="btn btn-primary"
                  :disabled="regeneratingWebsite || !regenerationPrompt.trim()"
                >
                  <LoaderCircle v-if="regeneratingWebsite" class="spin" :size="15" />
                  <Sparkles v-else :size="15" />
                  {{ regeneratingWebsite ? 'Regenerating…' : 'Create new version' }}
                </button>
              </div>
              <div v-if="regeneratingWebsite" class="shimmer-bar" aria-hidden="true"></div>
            </form>
          </Transition>

          <div v-if="generation.status === 'needs_review'" class="generation-warning" role="alert">
            <AlertCircle :size="17" />
            <span>
              Some generated claims could not be supported by verified facts.
              Review your source material and facts before generating again.
            </span>
          </div>

          <!-- Preview -->
          <div v-if="generation.preview_available" class="browser">
            <div class="browser-bar">
              <div class="browser-dots" aria-hidden="true"><i></i><i></i><i></i></div>
              <div class="browser-address" :title="previewAddress">
                <Globe :size="12" />
                <span>{{ previewAddress }}</span>
              </div>
              <button
                type="button"
                class="browser-refresh"
                :disabled="loadingPreview"
                aria-label="Refresh preview"
                @click="loadWebsitePreview(generation.id)"
              >
                <RefreshCw :size="14" :class="{ spin: loadingPreview }" />
                <span>Refresh preview</span>
              </button>
            </div>

            <div class="browser-viewport">
              <div v-if="loadingPreview" class="skeleton" role="status" aria-label="Loading website preview">
                <div class="sk sk-nav"></div>
                <div class="sk sk-hero"></div>
                <div class="sk-row">
                  <div class="sk sk-card"></div>
                  <div class="sk sk-card"></div>
                  <div class="sk sk-card"></div>
                </div>
                <div class="skeleton-label"><LoaderCircle class="spin" :size="16" /> Loading website preview…</div>
              </div>

              <iframe
                v-else-if="previewHtml"
                class="website-preview"
                :srcdoc="previewHtml"
                title="Generated business website preview"
                sandbox="allow-scripts allow-forms"
              />
            </div>
          </div>

          <!-- Generated sections -->
          <div class="sections-head">
            <h3>Generated sections</h3>
            <span>{{ generation.sections?.length || 0 }} sections</span>
          </div>

          <div class="generated-sections">
            <article
              v-for="section in generation.sections"
              :key="section.id"
              class="gsection"
              :class="{ 'is-editing': editingSectionId === section.id }"
            >
              <div class="gsection-top">
                <div class="gsection-name">
                  <strong>{{ section.section_name }}</strong>
                  <code>{{ section.section_key }}</code>
                </div>

                <div class="gsection-actions">
                  <span
                    class="badge"
                    :class="sectionValidationStatus(section) === 'supported' || sectionValidationStatus(section) === 'rendered' ? 'badge-success' : 'badge-warning'"
                  >
                    <CheckCircle2 v-if="sectionValidationStatus(section) === 'supported'" :size="12" />
                    <AlertCircle v-else :size="12" />
                    {{ sectionValidationLabel(section) }}
                  </span>

                  <button
                    v-if="editingSectionId !== section.id"
                    type="button"
                    class="btn btn-soft btn-sm"
                    :disabled="savingSection"
                    @click="startEditingSection(section)"
                  >
                    <Pencil :size="13" /> Edit
                  </button>
                </div>
              </div>

              <div class="claims-count">
                <ListChecks :size="13" /> {{ sectionClaimCount(section) }} claims analysed
              </div>

              <!-- Manual section editor -->
              <Transition name="expand">
                <div v-if="editingSectionId === section.id" class="editor">
                  <div class="editor-head">
                    <span class="panel-icon"><Pencil :size="15" /></span>
                    <div>
                      <strong>Edit {{ section.section_name }}</strong>
                      <span>Changes will be saved as a new website version.</span>
                    </div>
                  </div>

                  <label class="field">
                    <span class="field-label">Headline</span>
                    <input
                      v-model="editingContent.headline"
                      type="text"
                      maxlength="180"
                      placeholder="Enter section headline"
                    />
                  </label>

                  <label class="field">
                    <span class="field-label">Description</span>
                    <textarea
                      v-model="editingContent.description"
                      rows="4"
                      maxlength="2000"
                      placeholder="Describe your business..."
                    />
                  </label>

                  <div class="items">
                    <div class="items-head">
                      <strong>Items / offerings</strong>
                      <button type="button" class="btn btn-soft btn-sm" @click="addEditorItem">
                        <Plus :size="13" /> Add item
                      </button>
                    </div>

                    <div
                      v-for="(item, index) in editingContent.items"
                      :key="index"
                      class="item"
                    >
                      <div class="item-head">
                        <strong>Item {{ index + 1 }}</strong>
                        <button type="button" class="btn btn-danger-soft btn-sm" @click="removeEditorItem(index)">
                          <Trash2 :size="13" /> Remove
                        </button>
                      </div>

                      <label class="field">
                        <span class="field-label">Title</span>
                        <input v-model="item.title" type="text" maxlength="180" />
                      </label>

                      <label class="field">
                        <span class="field-label">Description</span>
                        <textarea v-model="item.description" rows="2" maxlength="1000" />
                      </label>
                    </div>

                    <div v-if="!editingContent.items?.length" class="items-empty">
                      No items yet. Add an item to list an offering or feature.
                    </div>
                  </div>

                  <label class="field">
                    <span class="field-label">Button text (optional)</span>
                    <input
                      v-model="editingContent.cta_text"
                      type="text"
                      maxlength="100"
                      placeholder="e.g. Contact us"
                    />
                  </label>

                  <p class="editor-note">
                    <ShieldCheck :size="14" />
                    <span>
                      Factual changes are checked against verified business information.
                      Unsupported claims will require review.
                    </span>
                  </p>

                  <div class="editor-actions">
                    <button
                      type="button"
                      class="btn btn-ghost"
                      :disabled="savingSection"
                      @click="cancelEditingSection"
                    >
                      <X :size="14" /> Cancel
                    </button>
                    <button
                      type="button"
                      class="btn btn-primary"
                      :disabled="savingSection"
                      @click="saveSectionChanges(section)"
                    >
                      <LoaderCircle v-if="savingSection" class="spin" :size="14" />
                      <Save v-else :size="14" />
                      {{ savingSection ? 'Saving…' : 'Save changes' }}
                    </button>
                  </div>
                </div>
              </Transition>

              <details
                v-if="section.validation_data?.claims?.length"
                class="claim-details"
              >
                <summary>
                  <ShieldCheck :size="14" />
                  Review factual claims
                  <ChevronDown :size="14" class="chev" />
                </summary>

                <div class="claim-list">
                  <article
                    v-for="(claim, index) in section.validation_data.claims"
                    :key="index"
                    class="claim"
                    :class="claimStatusClass(claim.status)"
                  >
                    <div class="claim-top">
                      <p>{{ claim.claim }}</p>
                      <span class="claim-badge" :class="claimStatusClass(claim.status)">
                        {{ claimStatusLabel(claim.status) }}
                      </span>
                    </div>

                    <p class="claim-reason">{{ claimReason(claim) }}</p>

                    <div v-if="claim.matched_facts?.length" class="evidence">
                      <strong><CheckCircle2 :size="13" /> Supporting verified facts</strong>
                      <div
                        v-for="(fact, factIndex) in claim.matched_facts"
                        :key="factIndex"
                        class="evidence-item"
                      >
                        <span>{{ fact.fact_key?.replaceAll('_', ' ') }}</span>
                        <p>{{ fact.fact_value }}</p>
                        <small v-if="fact.source_name">Source: {{ fact.source_name }}</small>
                      </div>
                    </div>

                    <div
                      v-if="claim.semantic_verification?.unsupported_details?.length"
                      class="unsupported"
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

              <div v-else class="no-claims">
                Claim-level validation details are unavailable.
              </div>
            </article>
          </div>
        </section>

        <Transition name="notice">
          <div v-if="generationError" class="notice notice-error" role="alert">
            <AlertCircle :size="17" /> <span>{{ generationError }}</span>
          </div>
        </Transition>

        <!-- Tabs -->
        <div class="tabs" role="tablist">
          <button
            type="button"
            role="tab"
            :aria-selected="activeTab === 'sources'"
            :class="{ active: activeTab === 'sources' }"
            @click="activeTab = 'sources'"
          >
            <FileText :size="16" /> Source materials
            <span class="tab-count">{{ sources.length }}</span>
          </button>
          <button
            type="button"
            role="tab"
            :aria-selected="activeTab === 'facts'"
            :class="{ active: activeTab === 'facts' }"
            @click="activeTab = 'facts'"
          >
            <ShieldCheck :size="16" /> Extracted facts
            <span class="tab-count">{{ facts.length }}</span>
          </button>
        </div>

        <Transition name="tab" mode="out-in">
          <section v-if="activeTab === 'sources'" key="sources" class="workspace-section">
            <div class="section-head">
              <div>
                <h2>Source materials</h2>
                <p>Information submitted for this business.</p>
              </div>
            </div>

            <div class="add-grid">
              <div class="add-card">
                <div class="add-card-head">
                  <span class="panel-icon"><Globe :size="17" /></span>
                  <div>
                    <strong>Add a website</strong>
                    <small>Save a business website or profile link.</small>
                  </div>
                </div>
                <form class="url-form" @submit.prevent="addUrl">
                  <div class="url-input">
                    <Link2 :size="15" />
                    <input
                      v-model="urlInput"
                      type="url"
                      placeholder="https://example.com"
                      aria-label="Website URL"
                      required
                    />
                  </div>
                  <button type="submit" class="btn btn-primary" :disabled="savingSource">
                    <Plus :size="15" /> Add website
                  </button>
                </form>
              </div>

              <div class="add-card">
                <div class="add-card-head">
                  <span class="panel-icon"><UploadCloud :size="17" /></span>
                  <div>
                    <strong>Upload a document</strong>
                    <small>Brochures, menus, profiles and price lists.</small>
                  </div>
                </div>
                <input
                  ref="fileInput"
                  type="file"
                  accept=".pdf,.txt,.doc,.docx"
                  hidden
                  @change="chooseFile"
                />
                <button
                  type="button"
                  class="dropzone"
                  :class="{ filled: selectedFile }"
                  @click="fileInput?.click()"
                >
                  <span class="dropzone-icon">
                    <FileText v-if="selectedFile" :size="20" />
                    <UploadCloud v-else :size="20" />
                  </span>
                  <span class="dropzone-text">
                    <strong>{{ selectedFile?.name || 'Choose a document' }}</strong>
                    <small>PDF, TXT, DOC or DOCX · Maximum 10 MB</small>
                  </span>
                </button>
                <div v-if="savingSource" class="shimmer-bar" aria-hidden="true"></div>
                <button
                  v-if="selectedFile"
                  type="button"
                  class="btn btn-primary upload-btn"
                  :disabled="savingSource"
                  @click="uploadFile"
                >
                  <LoaderCircle v-if="savingSource" class="spin" :size="15" />
                  <UploadCloud v-else :size="15" />
                  {{ savingSource ? 'Uploading…' : 'Upload document' }}
                </button>
              </div>
            </div>

<!-- AI Business Web Research -->
<div class="panel research-panel">
  <div class="section-head">
    <div>
      <h2>Discover your business online</h2>
      <p>
        Research publicly available information about your business
        using AI-powered web search.
      </p>
    </div>

    <button
      type="button"
      class="btn btn-primary"
      :disabled="researchingBusiness"
      @click="researchBusiness"
    >
      <LoaderCircle
        v-if="researchingBusiness"
        class="spin"
        :size="15"
      />
      <Sparkles v-else :size="15" />

      {{ researchingBusiness ? 'Researching…' : 'Research Business with AI' }}
    </button>
  </div>

  <div class="confirm-note">
    <ShieldCheck :size="16" />
    Web research findings are suggestions, not verified facts.
    Review and confirm them before using them on your website.
  </div>

  <div v-if="researchQueries.length" class="research-queries">
    <strong>Searches performed</strong>
    <span v-for="query in researchQueries" :key="query">
      {{ query }}
    </span>
  </div>

  <div v-if="researchResults.length" class="research-results">
    <div class="research-results-head">
      <strong>Research findings</strong>
      <span class="badge badge-warning">
        {{ researchResults.length }} awaiting review
      </span>
    </div>

    <article
      v-for="fact in researchResults"
      :key="fact.id"
      class="research-fact"
    >
      <div class="fact-top">
        <strong>{{ fact.fact_key.replaceAll('_', ' ') }}</strong>
        <span class="classification fact-confirmation">
          Needs confirmation
        </span>
      </div>

      <p class="fact-value">{{ fact.fact_value }}</p>

      <blockquote v-if="fact.evidence_excerpt">
        {{ fact.evidence_excerpt }}
      </blockquote>
    </article>
  </div>

  <div v-if="researchSources.length" class="research-sources">
    <strong>Web sources</strong>

    <a
      v-for="source in researchSources"
      :key="source.url"
      v-if="isSafeExternalUrl(source.url)"
      :href="source.url"
      target="_blank"
      rel="noopener noreferrer"
    >
      <ExternalLink :size="13" />
      {{ source.title || source.url }}
    </a>
  </div>
</div>

            <TransitionGroup v-if="sources.length" name="list" tag="div" class="source-list">
              <article v-for="source in sources" :key="source.id" class="source">
                <div class="source-icon">
                  <Globe v-if="source.source_type === 'url'" :size="18" />
                  <FileText v-else :size="18" />
                </div>
                <div class="source-content">
                  <strong>{{ source.source_name }}</strong>
                  <span v-if="source.source_url">{{ source.source_url }}</span>
                  <small>Added {{ formatDate(source.created_at) }}</small>
                  <small v-if="source.error_message" class="source-error">{{ source.error_message }}</small>
                </div>
                <span class="badge" :class="`source-${source.processing_status}`">
                  <CheckCircle2 v-if="source.processing_status === 'completed'" :size="12" />
                  <AlertCircle v-else-if="source.processing_status === 'failed'" :size="12" />
                  <Clock3 v-else :size="12" />
                  {{ statusLabel(source.processing_status) }}
                </span>


<button
  v-if="source.source_type === 'file' && source.processing_status !== 'completed'"
  type="button"
  class="btn btn-soft btn-sm"
  :disabled="extractingId === source.id || source.processing_status === 'processing'"
  @click="extractDocument(source.id)"
>
  <LoaderCircle v-if="extractingId === source.id" class="spin" :size="14" />
  <FileSearch v-else :size="14" />
  {{ extractingId === source.id ? 'Extracting…' : 'Extract text' }}
</button>

<button
  v-if="source.processing_status === 'completed'"
  type="button"
  class="btn btn-accent btn-sm"
  :disabled="extractingFactsId === source.id"
  @click="extractFacts(source)"
>
  <LoaderCircle v-if="extractingFactsId === source.id" class="spin" :size="14" />
  <Sparkles v-else :size="14" />
  {{ extractingFactsId === source.id ? 'Analysing…' : 'Extract facts' }}
</button>
<button
  v-if="source.source_type === 'url'"
  class="btn btn-secondary"
  :disabled="extractingImagesId === source.id"
  @click="extractBusinessImages(source)"
>
  {{ extractingImagesId === source.id ? 'Extracting images...' : 'Extract Images' }}
</button>
              </article>
            </TransitionGroup>

            <div v-else class="empty">
              <div class="empty-art" aria-hidden="true"><FileText :size="22" /></div>
              <strong>No source materials yet</strong>
              <span>Add a website link or upload a business document to get started.</span>
            </div>
          </section>

          <section v-else key="facts" class="workspace-section">
            <div class="section-head">
              <div>
                <h2>Extracted business facts</h2>
                <p>Review the information identified from your submitted sources.</p>
              </div>
              <button type="button" class="btn btn-ghost" @click="loadWorkspace">
                <RefreshCw :size="14" /> Refresh
              </button>
            </div>

            <div
              v-if="missingInformation.length && activeTab === 'facts'"
              class="missing"
            >
              <div class="missing-head">
                <span class="panel-icon"><ListChecks :size="16" /></span>
                <div>
                  <strong>Information still needed</strong>
                  <p>These details were not available in the submitted sources. Confirm them with the business owner before using them.</p>
                </div>
              </div>

              <ul>
                <li v-for="(item, index) in missingInformation" :key="index">
                  <span class="check-ring" aria-hidden="true"></span>
                  <div>
                    <strong>{{ item.field.replaceAll('_', ' ') }}</strong>
                    <span>{{ item.reason }}</span>
                  </div>
                </li>
              </ul>
            </div>

            <TransitionGroup v-if="facts.length" name="list" tag="div" class="fact-list">
              <article
                v-for="fact in facts"
                :key="fact.id"
                class="fact"
                :class="`fact-${fact.verification_status}`"
              >
                <div class="fact-top">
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
                  <span class="confidence">
                    Confidence: {{ fact.confidence_score ?? 'Not available' }}
                    <span v-if="confidencePercent(fact.confidence_score) !== null" class="meter">
                      <i :style="{ width: confidencePercent(fact.confidence_score) + '%' }"></i>
                    </span>
                  </span>
                  <span v-if="fact.source" class="source-ref"><FileText :size="12" /> Source: {{ fact.source.source_name }}</span>
                  <span class="fact-status" :class="`status-${fact.verification_status}`">{{ fact.verification_status }}</span>
                </div>

                <div v-if="fact.verification_status === 'pending'" class="fact-actions">
                  <template v-if="fact.classification === 'source_supported'">
                    <button
                      type="button"
                      class="btn btn-approve btn-sm"
                      :disabled="savingFactId === fact.id"
                      @click="reviewFact(fact, 'verified')"
                    >
                      <CheckCircle2 :size="15" /> Approve fact
                    </button>
                    <button
                      type="button"
                      class="btn btn-reject btn-sm"
                      :disabled="savingFactId === fact.id"
                      @click="reviewFact(fact, 'rejected')"
                    >
                      <XCircle :size="15" /> Reject
                    </button>
                  </template>
                  <span v-else class="confirm-note">
                    <ShieldCheck :size="15" />
                    This fact cannot be verified as source-supported. Confirm it with the business owner first.
                  </span>
                </div>
              </article>
            </TransitionGroup>

            <div v-else class="empty">
              <div class="empty-art" aria-hidden="true"><ShieldCheck :size="22" /></div>
              <strong>No extracted facts yet</strong>
              <span>Upload and process source material before reviewing facts.</span>
            </div>
          </section>
        </Transition>
      </template>
    </div>
  </AppLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

/* ---------- Design tokens ---------- */
.ws {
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
  --radius: 14px;
  --radius-sm: 9px;
  --shadow-sm: 0 1px 2px rgba(24, 37, 31, .04), 0 1px 1px rgba(24, 37, 31, .03);
  --shadow-md: 0 8px 24px -10px rgba(23, 63, 53, .18), 0 2px 6px rgba(24, 37, 31, .04);
  --ease: cubic-bezier(.22, .8, .3, 1);

  max-width: 1240px;
  margin: 0 auto;
  padding: 4px 4px 56px;
  color: var(--text);
  font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
  font-size: 14px;
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
}
.ws *, .ws *::before, .ws *::after { box-sizing: border-box; }
.ws button, .ws input, .ws select, .ws textarea { font-family: inherit; }
.ws h1, .ws h2, .ws h3, .ws p { margin: 0; }
.ws :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

/* ---------- Motion ---------- */
.rise { animation: rise .55s var(--ease) both; animation-delay: calc(var(--i, 0) * 70ms); }
@keyframes rise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
.spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.notice-enter-active, .notice-leave-active { transition: opacity .25s, transform .25s var(--ease); }
.notice-enter-from, .notice-leave-to { opacity: 0; transform: translateY(-6px); }
.tab-enter-active, .tab-leave-active { transition: opacity .18s ease, transform .18s ease; }
.tab-enter-from { opacity: 0; transform: translateY(8px); }
.tab-leave-to { opacity: 0; transform: translateY(-4px); }
.expand-enter-active, .expand-leave-active { transition: opacity .3s ease, transform .3s var(--ease); transform-origin: top; }
.expand-enter-from, .expand-leave-to { opacity: 0; transform: translateY(-8px) scale(.99); }
.list-enter-active { transition: opacity .35s ease, transform .35s var(--ease); }
.list-enter-from { opacity: 0; transform: translateY(10px); }
.list-move { transition: transform .35s var(--ease); }

/* ---------- Breadcrumb ---------- */
.crumbs { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
.crumb-back {
  display: inline-flex; align-items: center; gap: 7px; padding: 6px 10px 6px 6px; border: 0; border-radius: 8px;
  background: none; color: var(--muted); font-size: 12.5px; font-weight: 600; cursor: pointer;
  transition: color .2s, background .2s, transform .2s var(--ease);
}
.crumb-back:hover { color: var(--primary); background: var(--neutral-tint); transform: translateX(-2px); }
.crumb-trail { display: inline-flex; align-items: center; gap: 6px; color: var(--muted); font-size: 12.5px; min-width: 0; }
.crumb-trail [aria-current] { color: var(--text); font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 240px; }
.crumb-link { padding: 0; border: 0; background: none; color: var(--muted); font-size: 12.5px; cursor: pointer; }
.crumb-link:hover { color: var(--primary); text-decoration: underline; }

/* ---------- Buttons ---------- */
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 7px;
  padding: 10px 15px; border: 1px solid transparent; border-radius: 10px;
  font-size: 13px; font-weight: 650; line-height: 1; white-space: nowrap; cursor: pointer;
  transition: background .2s, color .2s, border-color .2s, box-shadow .2s, transform .15s var(--ease);
}
.btn:active:not(:disabled) { transform: scale(.97); }
.btn:disabled { opacity: .5; cursor: not-allowed; }
.btn-sm { padding: 8px 11px; font-size: 12px; border-radius: 8px; }
.btn-lg { padding: 13px 20px; font-size: 14px; border-radius: 12px; }
.btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(23, 63, 53, .3), inset 0 1px 0 rgba(255, 255, 255, .1); }
.btn-primary:hover:not(:disabled) { background: var(--primary-hover); box-shadow: 0 8px 18px -8px rgba(23, 63, 53, .55); transform: translateY(-1px); }
.btn-soft { background: var(--surface); color: var(--primary); border-color: var(--border); }
.btn-soft:hover:not(:disabled) { background: var(--accent-tint); border-color: #cfe8dd; }
.btn-ghost { background: transparent; color: var(--muted); border-color: var(--border); }
.btn-ghost:hover:not(:disabled) { color: var(--primary); background: var(--surface); box-shadow: var(--shadow-sm); }
.btn-accent { background: var(--accent-tint); color: var(--primary); border-color: #cfe8dd; }
.btn-accent:hover:not(:disabled) { background: var(--accent); color: #fff; border-color: var(--accent); }
.btn-light { background: #fff; color: var(--primary); }
.btn-light:hover:not(:disabled) { background: var(--accent-tint); transform: translateY(-1px); }
.btn-danger-soft { background: var(--error-tint); color: var(--error); border-color: #efd5d5; }
.btn-danger-soft:hover:not(:disabled) { background: #f5dede; }
.btn-approve { background: var(--success-tint); color: var(--success); border-color: #cde8da; }
.btn-approve:hover:not(:disabled) { background: var(--success); color: #fff; border-color: var(--success); }
.btn-reject { background: var(--surface); color: var(--error); border-color: #efd5d5; }
.btn-reject:hover:not(:disabled) { background: var(--error-tint); }

/* ---------- Header ---------- */
.hero {
  position: relative; overflow: hidden; padding: 26px; margin-bottom: 18px;
  background: var(--surface); border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-sm);
}
.hero-grid {
  position: absolute; inset: 0; pointer-events: none;
  background-image:
    linear-gradient(to right, rgba(23, 63, 53, .05) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(23, 63, 53, .05) 1px, transparent 1px);
  background-size: 34px 34px;
  mask-image: radial-gradient(ellipse 60% 120% at 100% 0%, #000 0%, transparent 70%);
  -webkit-mask-image: radial-gradient(ellipse 60% 120% at 100% 0%, #000 0%, transparent 70%);
}
.hero-main { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; }
.hero-identity { display: flex; align-items: center; gap: 18px; min-width: 0; }
.hero-mark {
  width: 56px; height: 56px; flex-shrink: 0; display: grid; place-items: center; border-radius: 16px;
  background: linear-gradient(145deg, var(--primary), var(--primary-hover)); color: #fff;
  box-shadow: 0 10px 20px -10px rgba(23, 63, 53, .6);
}
.hero-text { min-width: 0; }
.hero-meta { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 8px; }
.hero h1 { font-size: 28px; line-height: 1.15; letter-spacing: -.02em; font-weight: 800; overflow-wrap: anywhere; }
.hero-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
.chip { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 20px; background: var(--neutral-tint); color: #52605a; font-size: 12px; font-weight: 550; }
.ai-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 9px; border-radius: 20px; background: var(--accent-tint); color: var(--primary); font-size: 11.5px; font-weight: 700; }
.ai-pill svg { color: var(--accent); }
.status-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 20px; border: 1px solid var(--border); background: #fff; color: #52605a; font-size: 11.5px; font-weight: 600; text-transform: capitalize; }
.status-dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
.status-chip .status-dot { background: var(--accent); }
.hero-cta { display: flex; flex-direction: column; align-items: flex-end; gap: 7px; }
.hero-cta small { color: var(--muted); font-size: 11.5px; }
.hero-overview { position: relative; margin-top: 20px; padding-top: 18px; border-top: 1px dashed var(--border); }
.hero-overview p { max-width: 78ch; color: #52605a; font-size: 13.5px; line-height: 1.65; }
.hero-progress { position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: var(--neutral-tint); overflow: hidden; }
.hero-progress span { display: block; width: 35%; height: 100%; background: linear-gradient(90deg, transparent, var(--accent), transparent); animation: slide 1.3s ease-in-out infinite; }
@keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(300%); } }

/* ---------- Notices ---------- */
.notice { display: flex; align-items: center; gap: 10px; padding: 12px 15px; margin: 0 0 14px; border-radius: 11px; border: 1px solid transparent; font-size: 13px; font-weight: 550; }
.notice svg { flex-shrink: 0; }
.notice-success { background: var(--success-tint); color: var(--success); border-color: #cde8da; }
.notice-error { background: var(--error-tint); color: var(--error); border-color: #efd5d5; }

/* ---------- Stats ---------- */
.stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
.stat {
  display: flex; align-items: center; gap: 14px; padding: 18px; background: var(--surface);
  border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-sm);
  transition: transform .25s var(--ease), box-shadow .25s, border-color .25s;
}
.stat:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); border-color: #d9e2db; }
.stat-icon { width: 42px; height: 42px; flex-shrink: 0; display: grid; place-items: center; border-radius: 12px; }
.stat-body strong { display: block; font-size: 26px; line-height: 1; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
.stat-body span { display: block; margin-top: 6px; color: var(--muted); font-size: 12px; font-weight: 550; }
.tone-neutral .stat-icon { background: var(--neutral-tint); color: #52605a; }
.tone-warning .stat-icon { background: var(--warning-tint); color: var(--warning); }
.tone-success .stat-icon { background: var(--success-tint); color: var(--success); }
.tone-error .stat-icon { background: var(--error-tint); color: var(--error); }
.tone-success .stat-body strong { color: var(--success); }

/* ---------- Panels ---------- */
.panel { margin-bottom: 18px; padding: 22px; background: var(--surface); border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-sm); }
.panel-hero { box-shadow: var(--shadow-md); }
.panel-head, .section-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.panel-title { display: flex; align-items: center; gap: 13px; min-width: 0; }
.panel-title h2, .section-head h2 { font-size: 17px; font-weight: 750; letter-spacing: -.01em; }
.panel-title p, .section-head p { margin-top: 3px; color: var(--muted); font-size: 12.5px; }
.panel-icon { width: 36px; height: 36px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: var(--accent-tint); color: var(--primary); }
.panel-icon-solid { background: var(--primary); color: #fff; }

/* ---------- Badges / tags ---------- */
.badge { display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 650; white-space: nowrap; background: var(--neutral-tint); color: #52605a; }
.badge-lg { padding: 7px 12px; font-size: 12px; }
.badge-success, .source-completed { background: var(--success-tint); color: var(--success); }
.badge-warning, .source-pending, .source-processing { background: var(--warning-tint); color: #a8721f; }
.source-failed { background: var(--error-tint); color: var(--error); }
.tag { padding: 2px 8px; border-radius: 20px; font-size: 10.5px; font-weight: 700; }
.tag-accent { background: var(--accent-tint); color: var(--primary); }
.tag-dark { background: var(--primary); color: #fff; }
.inline-state { display: flex; align-items: center; justify-content: center; gap: 9px; padding: 28px; color: var(--muted); font-size: 13px; }

/* ---------- Timeline ---------- */
.timeline { position: relative; list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 10px; max-height: 420px; overflow-y: auto; padding-right: 4px; }
.timeline-row { position: relative; display: flex; align-items: stretch; gap: 14px; padding-left: 4px; }
.timeline-row::before { content: ''; position: absolute; left: 10px; top: 0; bottom: -10px; width: 2px; background: var(--border); }
.timeline-row:last-child::before { bottom: 50%; }
.timeline-node { position: relative; z-index: 1; flex-shrink: 0; align-self: center; width: 13px; height: 13px; margin-left: 0; border-radius: 50%; background: #fff; border: 2px solid #cbd4cd; transition: all .25s var(--ease); }
.timeline-node.completed { border-color: var(--accent); }
.timeline-node.needs_review { border-color: var(--warning); }
.timeline-node.selected { background: var(--primary); border-color: var(--primary); box-shadow: 0 0 0 4px rgba(54, 167, 131, .22); }
.version {
  flex: 1; min-width: 0; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;
  padding: 14px 16px; text-align: left; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; cursor: pointer;
  transition: border-color .2s, background .2s, transform .25s var(--ease), box-shadow .25s;
}
.version:hover { transform: translateX(3px); border-color: #cfe0d6; box-shadow: var(--shadow-sm); }
.version.selected { background: linear-gradient(100deg, var(--accent-tint), #fff 70%); border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .12); }
.version-main { display: flex; flex-direction: column; gap: 5px; }
.version-title { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
.version-title strong { font-size: 14px; font-weight: 700; }
.version-main small { color: var(--muted); font-size: 12px; }
.version-side { display: flex; flex-direction: column; align-items: flex-end; gap: 6px; }
.version-preview { display: inline-flex; align-items: center; gap: 5px; color: var(--success); font-size: 11.5px; font-weight: 550; }
.version-preview.off { color: var(--muted); }

/* ---------- Publishing + AI ---------- */
.control-grid { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 14px; margin-bottom: 14px; }
.publish-card { display: flex; flex-direction: column; gap: 14px; padding: 18px; border: 1px solid var(--border); border-radius: var(--radius); background: var(--bg); transition: border-color .3s, background .3s; }
.publish-card.live { border-color: #bfe3d2; background: linear-gradient(135deg, var(--success-tint), #fff 80%); }
.publish-head { display: flex; gap: 13px; }
.publish-icon { width: 36px; height: 36px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: #fff; color: var(--primary); border: 1px solid var(--border); }
.publish-card.live .publish-icon { background: var(--success); color: #fff; border-color: var(--success); }
.publish-title { display: flex; align-items: center; flex-wrap: wrap; gap: 9px; }
.publish-title strong { font-size: 14px; font-weight: 700; }
.publish-head p { margin-top: 4px; color: var(--muted); font-size: 12.5px; line-height: 1.55; }
.live-pill { display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; border-radius: 20px; background: var(--success); color: #fff; font-size: 10.5px; font-weight: 800; letter-spacing: .04em; }
.pulse { position: relative; width: 7px; height: 7px; border-radius: 50%; background: #fff; }
.pulse::after { content: ''; position: absolute; inset: -3px; border-radius: 50%; border: 2px solid #fff; opacity: 0; animation: pulse 1.8s ease-out infinite; }
@keyframes pulse { 0% { transform: scale(.6); opacity: .8; } 100% { transform: scale(1.7); opacity: 0; } }
.url-box { display: flex; align-items: center; gap: 9px; min-width: 0; padding: 8px 8px 8px 12px; background: #fff; border: 1px solid var(--border); border-radius: 10px; color: var(--muted); }
.url-box > a:first-of-type { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--primary); font-size: 12.5px; font-weight: 600; text-decoration: none; }
.url-box > a:first-of-type:hover { text-decoration: underline; }
.url-copy { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border: 0; border-radius: 7px; background: var(--accent-tint); color: var(--primary); font-size: 12px; font-weight: 700; cursor: pointer; transition: background .2s; }
.url-copy:hover { background: #d6efe4; }
.url-open { display: grid; place-items: center; width: 28px; height: 28px; border-radius: 7px; color: var(--muted); transition: background .2s, color .2s; }
.url-open:hover { background: var(--neutral-tint); color: var(--primary); }
.publish-actions { display: flex; }

.ai-card {
  position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; gap: 16px;
  padding: 18px; border-radius: var(--radius); color: #fff;
  background: linear-gradient(150deg, var(--primary) 0%, #1d4c40 100%);
}
.ai-card-glow { position: absolute; right: -60px; top: -60px; width: 180px; height: 180px; border-radius: 50%; background: radial-gradient(circle, rgba(54, 167, 131, .5), transparent 70%); pointer-events: none; }
.ai-card::after { content: ''; position: absolute; inset: 0; pointer-events: none; background-image: radial-gradient(rgba(255, 255, 255, .09) 1px, transparent 1px); background-size: 16px 16px; mask-image: linear-gradient(135deg, transparent 30%, #000); -webkit-mask-image: linear-gradient(135deg, transparent 30%, #000); }
.ai-card-body { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 6px; }
.ai-card-body strong { font-size: 15px; font-weight: 700; line-height: 1.35; }
.ai-card-body > span:last-child { color: rgba(255, 255, 255, .72); font-size: 12.5px; }
.ai-badge { align-self: flex-start; display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 20px; background: rgba(255, 255, 255, .12); color: #bfeedd; font-size: 11px; font-weight: 700; }
.ai-card .btn { position: relative; z-index: 1; align-self: flex-start; }

/* ---------- Regeneration form ---------- */
.regen { position: relative; overflow: hidden; display: flex; flex-direction: column; gap: 16px; margin-bottom: 18px; padding: 20px; border: 1px solid #cfe8dd; border-radius: var(--radius); background: linear-gradient(180deg, #f7fbf9, #fff); }
.regen-head, .editor-head, .missing-head { display: flex; align-items: flex-start; gap: 12px; }
.regen-head > div, .editor-head > div { display: flex; flex-direction: column; gap: 3px; }
.regen-head strong, .editor-head strong { font-size: 14px; font-weight: 700; }
.regen-head span:not(.panel-icon), .editor-head span:not(.panel-icon) { color: var(--muted); font-size: 12.5px; line-height: 1.5; }
.field { display: flex; flex-direction: column; gap: 7px; }
.field-label { color: #3f4d46; font-size: 12px; font-weight: 650; }
.field input, .field textarea, .field select {
  width: 100%; padding: 11px 13px; border: 1px solid var(--border); border-radius: 10px; background: #fff;
  color: var(--text); font-size: 13.5px; line-height: 1.55; transition: border-color .2s, box-shadow .2s;
}
.field textarea { resize: vertical; min-height: 60px; }
.field input:hover, .field textarea:hover, .field select:hover { border-color: #cdd7d0; }
.field input:focus, .field textarea:focus, .field select:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .18); }
.prompt-wrap { position: relative; }
.prompt-wrap textarea { padding-bottom: 28px; min-height: 110px; }
.counter { position: absolute; right: 12px; bottom: 9px; color: var(--muted); font-size: 11px; font-variant-numeric: tabular-nums; pointer-events: none; }
.counter.near { color: var(--warning); font-weight: 700; }
.regen-foot { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
.regen-foot > span { color: var(--muted); font-size: 12px; }
.shimmer-bar { height: 3px; margin-top: 4px; border-radius: 3px; background: var(--neutral-tint); position: relative; overflow: hidden; }
.shimmer-bar::after { content: ''; position: absolute; inset: 0; width: 40%; background: linear-gradient(90deg, transparent, var(--accent), transparent); animation: slide 1.2s ease-in-out infinite; }

.generation-warning { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 18px; padding: 13px 15px; border: 1px solid #f0e0bf; border-radius: 11px; background: var(--warning-tint); color: #8d6724; font-size: 12.5px; line-height: 1.6; }
.generation-warning svg { flex-shrink: 0; margin-top: 2px; }

/* ---------- Browser preview ---------- */
.browser { margin: 4px 0 26px; border: 1px solid var(--border); border-radius: 14px; overflow: hidden; background: #fff; box-shadow: 0 18px 40px -22px rgba(23, 63, 53, .35); }
.browser-bar { display: flex; align-items: center; gap: 14px; padding: 10px 14px; background: #eef1ed; border-bottom: 1px solid var(--border); }
.browser-dots { display: flex; gap: 6px; flex-shrink: 0; }
.browser-dots i { width: 11px; height: 11px; border-radius: 50%; background: #d5dbd5; }
.browser-dots i:nth-child(1) { background: #e3a6a1; }
.browser-dots i:nth-child(2) { background: #e6cf93; }
.browser-dots i:nth-child(3) { background: #a9d3bd; }
.browser-address { flex: 1; min-width: 0; display: flex; align-items: center; gap: 8px; max-width: 520px; margin: 0 auto; padding: 6px 12px; border-radius: 8px; background: #fff; border: 1px solid var(--border); color: var(--muted); font-size: 12px; }
.browser-address span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.browser-refresh { display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; padding: 6px 10px; border: 1px solid var(--border); border-radius: 8px; background: #fff; color: var(--muted); font-size: 11.5px; font-weight: 600; cursor: pointer; transition: color .2s, background .2s; }
.browser-refresh:hover:not(:disabled) { color: var(--primary); background: var(--accent-tint); }
.browser-refresh:disabled { opacity: .6; cursor: wait; }
.browser-viewport { position: relative; min-height: 420px; background: #fff; }
.website-preview { display: block; width: 100%; height: 660px; border: 0; background: #fff; animation: fade .5s ease both; }
@keyframes fade { from { opacity: 0; } to { opacity: 1; } }
.skeleton { display: flex; flex-direction: column; gap: 16px; padding: 24px; min-height: 420px; position: relative; }
.sk { border-radius: 10px; background: linear-gradient(90deg, #eff2ee 25%, #f7f9f6 40%, #eff2ee 60%); background-size: 200% 100%; animation: shine 1.5s linear infinite; }
@keyframes shine { to { background-position: -200% 0; } }
.sk-nav { height: 30px; width: 60%; }
.sk-hero { height: 170px; }
.sk-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
.sk-card { height: 100px; }
.skeleton-label { position: absolute; inset: auto 0 22px 0; display: flex; align-items: center; justify-content: center; gap: 8px; color: var(--muted); font-size: 12.5px; font-weight: 600; }

/* ---------- Generated sections ---------- */
.sections-head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.sections-head h3 { font-size: 15px; font-weight: 700; }
.sections-head span { color: var(--muted); font-size: 12px; }
.generated-sections { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 14px; align-items: start; }
.gsection { min-width: 0; display: flex; flex-direction: column; gap: 12px; padding: 16px; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); transition: border-color .2s, box-shadow .25s, transform .25s var(--ease); }
.gsection:hover { border-color: #d3ded6; box-shadow: var(--shadow-sm); }
.gsection.is-editing { grid-column: 1 / -1; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .1); }
.gsection-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.gsection-name { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
.gsection-name strong { font-size: 14px; font-weight: 700; overflow-wrap: anywhere; }
.gsection-name code { align-self: flex-start; padding: 2px 7px; border-radius: 6px; background: var(--neutral-tint); color: #5c6a63; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px; }
.gsection-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.claims-count { display: inline-flex; align-items: center; gap: 6px; color: var(--muted); font-size: 12px; }

/* Editor */
.editor { display: flex; flex-direction: column; gap: 16px; padding: 18px; border: 1px solid #d6eadf; border-radius: 12px; background: #f9fcfa; }
.items { display: flex; flex-direction: column; gap: 10px; }
.items-head, .item-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.items-head strong { font-size: 13px; font-weight: 700; }
.item { display: flex; flex-direction: column; gap: 10px; padding: 14px; border: 1px solid var(--border); border-radius: 11px; background: #fff; }
.item-head strong { color: #52605a; font-size: 12px; }
.items-empty { padding: 14px; border: 1px dashed #cfdad2; border-radius: 10px; color: var(--muted); font-size: 12.5px; text-align: center; }
.editor-note { display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; border-radius: 9px; background: var(--accent-tint); color: #2f5c4d; font-size: 12px; line-height: 1.55; }
.editor-note svg { flex-shrink: 0; margin-top: 2px; color: var(--accent); }
.editor-actions { display: flex; justify-content: flex-end; gap: 9px; }

/* Claims */
.claim-details { border-top: 1px solid var(--border); padding-top: 10px; }
.claim-details summary { display: flex; align-items: center; gap: 7px; padding: 4px 0; color: var(--primary); font-size: 12.5px; font-weight: 650; cursor: pointer; list-style: none; user-select: none; }
.claim-details summary::-webkit-details-marker { display: none; }
.claim-details summary:hover { color: var(--accent); }
.claim-details .chev { margin-left: auto; transition: transform .25s var(--ease); }
.claim-details[open] .chev { transform: rotate(180deg); }
.claim-details[open] .claim-list { animation: reveal .35s var(--ease) both; }
@keyframes reveal { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }
.claim-list { display: flex; flex-direction: column; gap: 10px; margin-top: 12px; }
.claim { padding: 13px 14px; border: 1px solid var(--border); border-left: 3px solid #cbd4cd; border-radius: 10px; background: #fcfdfb; }
.claim.claim-supported { border-left-color: var(--success); }
.claim.claim-non-factual { border-left-color: #9aa8a0; }
.claim.claim-review { border-left-color: var(--warning); }
.claim.claim-unsupported { border-left-color: var(--error); }
.claim-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
.claim-top p { color: var(--text); font-size: 12.5px; font-weight: 550; line-height: 1.55; overflow-wrap: anywhere; }
.claim-badge { flex-shrink: 0; display: inline-flex; padding: 3px 9px; border-radius: 20px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
.claim-badge.claim-supported { background: var(--success-tint); color: var(--success); }
.claim-badge.claim-non-factual { background: var(--neutral-tint); color: #5c6a63; }
.claim-badge.claim-review { background: var(--warning-tint); color: #a8721f; }
.claim-badge.claim-unsupported { background: var(--error-tint); color: var(--error); }
.claim-reason { margin-top: 8px; color: var(--muted); font-size: 12px; line-height: 1.6; }
.evidence { margin-top: 11px; padding: 11px 12px; border-radius: 9px; background: var(--success-tint); }
.evidence > strong { display: flex; align-items: center; gap: 6px; color: var(--success); font-size: 11.5px; font-weight: 700; }
.evidence-item { margin-top: 9px; padding-top: 9px; border-top: 1px solid #d3e9dc; }
.evidence-item span { color: #55776a; font-size: 11px; font-weight: 650; text-transform: capitalize; }
.evidence-item p { margin: 3px 0; color: var(--text); font-size: 12px; line-height: 1.55; }
.evidence-item small { color: #6f8f80; font-size: 11px; }
.unsupported { margin-top: 10px; padding: 10px 12px; border-radius: 9px; background: var(--error-tint); color: #a24444; font-size: 12px; }
.unsupported strong { font-size: 11.5px; font-weight: 700; }
.unsupported ul { margin: 6px 0 0; padding-left: 18px; line-height: 1.7; }
.no-claims { color: var(--muted); font-size: 12px; }

/* ---------- Tabs ---------- */
.tabs { display: flex; gap: 6px; margin: 26px 0 20px; padding: 4px; width: fit-content; max-width: 100%; background: #eceee9; border-radius: 12px; }
.tabs button { display: inline-flex; align-items: center; gap: 8px; padding: 9px 15px; border: 0; border-radius: 9px; background: transparent; color: var(--muted); font-size: 13px; font-weight: 600; cursor: pointer; transition: background .2s, color .2s, box-shadow .2s; }
.tabs button:hover:not(.active) { color: var(--primary); }
.tabs button.active { background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); }
.tab-count { min-width: 22px; padding: 1px 7px; border-radius: 20px; background: rgba(23, 63, 53, .08); font-size: 11px; font-weight: 700; text-align: center; }
.tabs button.active .tab-count { background: var(--primary); color: #fff; }

.workspace-section { padding-bottom: 8px; }
.section-head h2 { font-size: 18px; }

/* ---------- Add sources ---------- */
.add-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 20px; }
.add-card { display: flex; flex-direction: column; gap: 14px; padding: 18px; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-sm); }
.add-card-head { display: flex; align-items: center; gap: 12px; }
.add-card-head > div { display: flex; flex-direction: column; gap: 2px; }
.add-card-head strong { font-size: 14px; font-weight: 700; }
.add-card-head small { color: var(--muted); font-size: 12px; }
.url-form { display: flex; gap: 9px; flex-wrap: wrap; }
.url-input { flex: 1; min-width: 180px; display: flex; align-items: center; gap: 9px; padding: 0 12px; border: 1px solid var(--border); border-radius: 10px; background: #fff; color: var(--muted); transition: border-color .2s, box-shadow .2s; }
.url-input:focus-within { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .18); }
.url-input input { flex: 1; min-width: 0; padding: 11px 0; border: 0; outline: none; background: transparent; color: var(--text); font-size: 13.5px; }
.dropzone { display: flex; align-items: center; gap: 14px; width: 100%; padding: 16px; border: 1.5px dashed #c5d3ca; border-radius: 12px; background: #fafcfa; text-align: left; cursor: pointer; transition: border-color .2s, background .2s, transform .2s var(--ease); }
.dropzone:hover { border-color: var(--accent); background: var(--accent-tint); }
.dropzone.filled { border-style: solid; border-color: #bfe3d2; background: var(--accent-tint); }
.dropzone-icon { width: 42px; height: 42px; flex-shrink: 0; display: grid; place-items: center; border-radius: 12px; background: #fff; color: var(--primary); box-shadow: var(--shadow-sm); }
.dropzone-text { display: flex; flex-direction: column; gap: 3px; min-width: 0; }
.dropzone-text strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13.5px; font-weight: 650; color: var(--text); }
.dropzone-text small { color: var(--muted); font-size: 12px; }
.upload-btn { align-self: flex-start; }

/* ---------- Sources list ---------- */
.source-list, .fact-list { display: flex; flex-direction: column; gap: 10px; position: relative; }
.source { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 14px 16px; background: var(--surface); border: 1px solid var(--border); border-radius: 12px; transition: border-color .2s, box-shadow .25s, transform .25s var(--ease); }
.source:hover { border-color: #d3ded6; box-shadow: var(--shadow-sm); transform: translateY(-1px); }
.source-icon { width: 40px; height: 40px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: var(--accent-tint); color: var(--primary); }
.source-content { flex: 1; min-width: 180px; display: flex; flex-direction: column; gap: 3px; }
.source-content strong { overflow-wrap: anywhere; font-size: 13.5px; font-weight: 650; }
.source-content span, .source-content small { overflow-wrap: anywhere; color: var(--muted); font-size: 12px; }
.source-content span { color: #5f9c86; }
.source-error { color: var(--error) !important; }

/* ---------- Facts ---------- */
.missing { margin-bottom: 18px; padding: 18px; border: 1px solid #cfe8dd; border-radius: var(--radius); background: linear-gradient(135deg, #f4faf7, #fff 70%); }
.missing-head > div { display: flex; flex-direction: column; gap: 4px; }
.missing-head strong { font-size: 14px; font-weight: 700; }
.missing-head p { color: var(--muted); font-size: 12.5px; line-height: 1.6; max-width: 70ch; }
.missing ul { list-style: none; margin: 14px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 9px; }
.missing li { display: flex; align-items: flex-start; gap: 10px; padding: 11px 12px; border: 1px solid var(--border); border-radius: 10px; background: #fff; }
.missing li > div { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.missing li strong { font-size: 12.5px; font-weight: 650; text-transform: capitalize; }
.missing li span:not(.check-ring) { color: var(--muted); font-size: 12px; line-height: 1.5; }
.check-ring { flex-shrink: 0; width: 17px; height: 17px; margin-top: 1px; border: 2px solid #b9d9ca; border-radius: 50%; }

.fact { position: relative; padding: 18px 20px; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); transition: border-color .3s, box-shadow .25s, background .4s; }
.fact::before { content: ''; position: absolute; left: 0; top: 14px; bottom: 14px; width: 3px; border-radius: 0 3px 3px 0; background: transparent; transition: background .3s; }
.fact:hover { box-shadow: var(--shadow-sm); }
.fact-verified { animation: settle-ok .8s var(--ease); }
.fact-verified::before { background: var(--success); }
.fact-rejected { animation: settle-no .8s var(--ease); background: #fcfafa; }
.fact-rejected::before { background: var(--error); }
.fact-rejected .fact-value { color: var(--muted); }
.fact-pending::before { background: var(--warning); }
@keyframes settle-ok { 0% { box-shadow: 0 0 0 0 rgba(35, 134, 91, .4); background: var(--success-tint); } 100% { box-shadow: 0 0 0 14px rgba(35, 134, 91, 0); background: var(--surface); } }
@keyframes settle-no { 0% { box-shadow: 0 0 0 0 rgba(196, 84, 84, .3); background: var(--error-tint); } 100% { box-shadow: 0 0 0 14px rgba(196, 84, 84, 0); background: #fcfafa; } }
.fact-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.fact-top strong { font-size: 14px; font-weight: 700; text-transform: capitalize; }
.classification { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; white-space: nowrap; }
.fact-supported { background: var(--success-tint); color: var(--success); }
.fact-illustrative { background: var(--warning-tint); color: #a8721f; }
.fact-confirmation { background: #eaeff2; color: #4c6070; }
.fact-unknown { background: var(--neutral-tint); color: #5c6a63; }
.fact-value { margin: 12px 0; color: #2d3a34; font-size: 13.5px; line-height: 1.65; white-space: pre-wrap; overflow-wrap: anywhere; }
.fact blockquote { margin: 0 0 14px; padding: 10px 14px; border-left: 3px solid #b5d9c9; border-radius: 0 9px 9px 0; background: #f6faf8; color: #5f6e66; font-size: 12.5px; font-style: italic; line-height: 1.65; }
.fact-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 8px 18px; color: var(--muted); font-size: 12px; }
.confidence { display: inline-flex; align-items: center; gap: 8px; }
.meter { display: inline-block; width: 64px; height: 5px; border-radius: 5px; background: var(--neutral-tint); overflow: hidden; }
.meter i { display: block; height: 100%; border-radius: 5px; background: var(--accent); transition: width .6s var(--ease); }
.source-ref { display: inline-flex; align-items: center; gap: 5px; }
.fact-status { margin-left: auto; padding: 3px 10px; border-radius: 20px; background: var(--neutral-tint); color: #52605a; font-weight: 700; text-transform: capitalize; }
.fact-status.status-verified { background: var(--success-tint); color: var(--success); }
.fact-status.status-pending { background: var(--warning-tint); color: #a8721f; }
.fact-status.status-rejected { background: var(--error-tint); color: var(--error); }
.fact-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 9px; margin-top: 15px; padding-top: 14px; border-top: 1px solid var(--border); }
.confirm-note { display: flex; align-items: flex-start; gap: 8px; color: #8d6724; font-size: 12px; line-height: 1.55; }
.confirm-note svg { flex-shrink: 0; margin-top: 1px; }

/* ---------- Empty / state cards ---------- */
.empty, .state-card { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 40px 20px; border: 1px dashed #cdd8d0; border-radius: var(--radius); background:
  radial-gradient(circle at 1px 1px, rgba(23, 63, 53, .07) 1px, transparent 0) 0 0 / 18px 18px, var(--surface); color: var(--muted); font-size: 13px; text-align: center; }
.empty strong, .state-card strong { color: var(--text); font-size: 14px; font-weight: 700; }
.empty-art { width: 50px; height: 50px; display: grid; place-items: center; margin-bottom: 4px; border-radius: 15px; background: var(--accent-tint); color: var(--primary); box-shadow: 0 0 0 6px rgba(54, 167, 131, .08); }
.state-card { border-style: solid; padding: 60px 20px; }
.state-card > svg { color: var(--accent); }
.state-error { color: var(--error); }
.state-error > svg, .state-error strong { color: var(--error); }

/* ---------- Responsive ---------- */
@media (max-width: 1100px) {
  .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .control-grid { grid-template-columns: 1fr; }
}
@media (max-width: 760px) {
  .hero { padding: 20px; }
  .hero h1 { font-size: 23px; }
  .hero-main { align-items: flex-start; }
  .hero-cta { align-items: stretch; width: 100%; }
  .hero-cta .btn { width: 100%; }
  .hero-cta small { text-align: center; }
  .panel { padding: 16px; }
  .add-grid { grid-template-columns: 1fr; }
  .generated-sections { grid-template-columns: 1fr; }
  .browser-bar { gap: 8px; padding: 9px 10px; }
  .browser-refresh span { display: none; }
  .browser-address { margin: 0; }
  .website-preview { height: 480px; }
  .version-side { align-items: flex-start; flex-direction: row; flex-wrap: wrap; }
  .fact-status { margin-left: 0; }
  .publish-actions .btn, .regen-foot .btn { width: 100%; }
  .url-box { flex-wrap: wrap; }
  .tabs { width: 100%; }
  .tabs button { flex: 1; justify-content: center; padding: 9px 8px; }
  .editor { padding: 14px; }
  .editor-actions .btn { flex: 1; }
}
@media (max-width: 480px) {
  .stats { gap: 10px; }
  .stat { padding: 14px; gap: 10px; }
  .stat-body strong { font-size: 22px; }
  .source .btn { width: 100%; }
}

/* ---------- Reduced motion ---------- */
@media (prefers-reduced-motion: reduce) {
  .ws *, .ws *::before, .ws *::after {
    animation-duration: .001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .001ms !important;
    scroll-behavior: auto !important;
  }
  .spin { animation: none !important; }
}
/* ---------- AI business research ---------- */
.research-panel {
  margin-bottom: 20px;
}

.research-panel .section-head {
  align-items: center;
  flex-wrap: wrap;
}

.research-results {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 20px;
}

.research-results-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.research-fact {
  padding: 14px 16px;
  border: 1px solid var(--border);
  border-radius: 12px;
  background: var(--surface);
}

.research-fact blockquote {
  margin-top: 10px;
}

.research-queries,
.research-sources {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 16px;
  font-size: 12px;
  color: var(--muted);
}

.research-sources a {
  display: flex;
  align-items: center;
  gap: 7px;
  overflow-wrap: anywhere;
  color: var(--primary);
  text-decoration: none;
}

.research-sources a:hover {
  text-decoration: underline;
}
</style>