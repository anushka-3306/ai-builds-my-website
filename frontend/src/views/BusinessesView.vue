<script setup>
import { onMounted, ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import AppLayout from '../layouts/AppLayout.vue'
import {
  Building2,
  MapPin,
  Plus,
  RefreshCw,
  ArrowUpRight,
  FileText,
  AlertCircle,
  LoaderCircle,
  Sparkles
} from 'lucide-vue-next'
import api from '../services/api'

const router = useRouter()

const businesses = ref([])
const loading = ref(true)
const error = ref('')

const totalBusinesses = computed(() => businesses.value.length)

async function fetchBusinesses() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get('/businesses')
    businesses.value = data.businesses || []
  } catch (err) {
    error.value =
      err.response?.data?.message ||
      'Could not load your businesses. Please try again.'
  } finally {
    loading.value = false
  }
}

function createBusiness() {
  router.push('/onboarding')
}

function sourceCount(business) {
  return business.sources_count ?? 0
}

function statusLabel(status) {
  const labels = {
    draft: 'Draft',
    processing: 'Processing',
    completed: 'Ready',
    published: 'Published'
  }

  return labels[status] || status || 'Draft'
}

onMounted(fetchBusinesses)
</script>

<template>
  <AppLayout>
    <div class="businesses-page">
      <header class="businesses-header rise" style="--i:0">
        <div>
          <div class="ai-pill"><Sparkles :size="12" /> Your workspace</div>
          <h1>My businesses</h1>
          <p>Manage your business profiles and the websites you're building.</p>
        </div>

        <button type="button" class="btn btn-primary btn-lg" @click="createBusiness">
          <Plus :size="18" />
          Create new website
        </button>
      </header>

      <section class="businesses-summary rise" style="--i:1">
        <div class="summary-icon">
          <Building2 :size="20" />
        </div>
        <div class="summary-text">
          <strong>{{ totalBusinesses }}</strong>
          <span>{{ totalBusinesses === 1 ? 'Business profile' : 'Business profiles' }}</span>
        </div>

        <button
          type="button"
          class="btn btn-ghost refresh-button"
          :disabled="loading"
          title="Refresh businesses"
          @click="fetchBusinesses"
        >
          <RefreshCw :size="15" :class="{ spin: loading }" />
          Refresh
        </button>
      </section>

      <div v-if="error" class="businesses-error rise" role="alert">
        <AlertCircle :size="18" />
        <span>{{ error }}</span>
        <button type="button" @click="fetchBusinesses">Try again</button>
      </div>

      <div v-else-if="loading" class="businesses-grid" aria-busy="true">
        <div v-for="n in 3" :key="n" class="business-card skeleton-card" aria-hidden="true">
          <div class="sk-row">
            <div class="sk sk-avatar"></div>
            <div class="sk sk-pill"></div>
          </div>
          <div class="sk sk-title"></div>
          <div class="sk sk-line"></div>
          <div class="sk sk-line short"></div>
          <div class="sk sk-block"></div>
        </div>
        <div class="loading-label" role="status">
          <LoaderCircle class="spin" :size="16" />
          <span>Loading your businesses...</span>
        </div>
      </div>

      <div v-else-if="businesses.length === 0" class="businesses-empty rise" style="--i:2">
        <div class="empty-icon">
          <Building2 :size="28" />
        </div>
        <h2>Your workspace starts here.</h2>
        <p>You haven't added a business yet. Create your first profile to start building a website with AI.</p>
        <button type="button" class="btn btn-primary btn-lg" @click="createBusiness">
          <Plus :size="18" />
          Create your first website
        </button>
      </div>

      <div v-else class="businesses-grid">
        <article
          v-for="(business, index) in businesses"
          :key="business.id"
          class="business-card clickable-card rise"
          :style="`--i:${Math.min(index, 8) + 2}`"
          role="button"
          tabindex="0"
          @click="router.push(`/businesses/${business.id}`)"
          @keydown.enter="router.push(`/businesses/${business.id}`)"
        >
          <div class="business-card-top">
            <div class="business-avatar">
              {{ business.name?.charAt(0)?.toUpperCase() || 'B' }}
            </div>

            <span class="business-status" :class="`status-${business.status || 'draft'}`">
              <i class="status-dot"></i>
              {{ statusLabel(business.status) }}
            </span>
          </div>

          <h2>
            {{ business.name }}
            <ArrowUpRight :size="16" class="open-arrow" />
          </h2>

          <div class="business-meta">
            <span>
              <Building2 :size="15" />
              {{ business.business_type || 'Business' }}
            </span>
            <span>
              <MapPin :size="15" />
              {{ business.city || 'Location not provided' }}
            </span>
          </div>

          <p class="business-description">
            {{ business.description || 'No business description added yet.' }}
          </p>

          <div class="business-card-footer">
            <span class="source-count">
              <FileText :size="15" />
              {{
                sourceCount(business) === null
                  ? 'Sources'
                  : `${sourceCount(business)} sources`
              }}
            </span>

            <span class="business-id">ID #{{ business.id }}</span>
          </div>
        </article>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.businesses-page {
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
  --shadow-md: 0 12px 28px -12px rgba(23, 63, 53, .22), 0 2px 6px rgba(24, 37, 31, .04);
  --ease: cubic-bezier(.22, .8, .3, 1);

  max-width: 1240px;
  margin: 0 auto;
  padding: 4px 4px 40px;
  color: var(--text);
  font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
  font-size: 14px;
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
}
.businesses-page *, .businesses-page *::before, .businesses-page *::after { box-sizing: border-box; }
.businesses-page button { font-family: inherit; }
.businesses-page h1, .businesses-page h2, .businesses-page p { margin: 0; }
.businesses-page :focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }

/* Motion */
.rise { animation: rise .55s var(--ease) both; animation-delay: calc(var(--i, 0) * 70ms); }
@keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
.spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Buttons */
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  padding: 10px 15px; border: 1px solid transparent; border-radius: 10px;
  font-size: 13px; font-weight: 650; line-height: 1; white-space: nowrap; cursor: pointer;
  transition: background .2s, color .2s, border-color .2s, box-shadow .2s, transform .15s var(--ease);
}
.btn:active:not(:disabled) { transform: scale(.97); }
.btn:disabled { opacity: .55; cursor: wait; }
.btn-lg { padding: 13px 20px; font-size: 14px; border-radius: 12px; }
.btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(23, 63, 53, .3), inset 0 1px 0 rgba(255, 255, 255, .1); }
.btn-primary:hover:not(:disabled) { background: var(--primary-hover); box-shadow: 0 10px 20px -8px rgba(23, 63, 53, .55); transform: translateY(-1px); }
.btn-ghost { background: #fff; color: var(--muted); border-color: var(--border); }
.btn-ghost:hover:not(:disabled) { color: var(--primary); background: var(--accent-tint); border-color: #cfe8dd; }

/* Header */
.businesses-header { display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; flex-wrap: wrap; margin-bottom: 24px; }
.ai-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; margin-bottom: 12px; border-radius: 20px; background: var(--accent-tint); color: var(--primary); font-size: 11.5px; font-weight: 700; }
.ai-pill svg { color: var(--accent); }
.businesses-header h1 { font-size: clamp(26px, 3vw, 30px); line-height: 1.15; font-weight: 800; letter-spacing: -.025em; }
.businesses-header p { margin-top: 7px; color: var(--muted); font-size: 14px; }

/* Summary */
.businesses-summary { display: flex; align-items: center; gap: 14px; padding: 16px 18px; margin-bottom: 22px; background: var(--surface); border: 1px solid var(--border); border-radius: 14px; box-shadow: var(--shadow-sm); }
.summary-icon { width: 42px; height: 42px; flex-shrink: 0; display: grid; place-items: center; border-radius: 12px; background: var(--accent-tint); color: var(--primary); }
.summary-text strong { display: block; font-size: 22px; line-height: 1; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
.summary-text span { display: block; margin-top: 5px; color: var(--muted); font-size: 12px; font-weight: 550; }
.refresh-button { margin-left: auto; padding: 9px 13px; font-size: 12.5px; }

/* Grid + cards */
.businesses-grid { position: relative; display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 18px; }
.business-card {
  position: relative; display: flex; flex-direction: column; padding: 22px; background: var(--surface);
  border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow-sm);
  transition: border-color .25s, box-shadow .3s, transform .3s var(--ease);
}
.clickable-card { cursor: pointer; }
.clickable-card:hover { border-color: #cfe3d8; box-shadow: var(--shadow-md); transform: translateY(-4px); }
.clickable-card:active { transform: translateY(-1px); }
.business-card-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
.business-avatar {
  width: 46px; height: 46px; display: grid; place-items: center; border-radius: 13px; font-size: 18px; font-weight: 800;
  background: linear-gradient(145deg, var(--primary), var(--primary-hover)); color: #fff;
  box-shadow: 0 8px 16px -8px rgba(23, 63, 53, .55); transition: transform .3s var(--ease);
}
.clickable-card:hover .business-avatar { transform: rotate(-5deg) scale(1.06); }

.business-status { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 20px; background: var(--neutral-tint); color: #52605a; font-size: 11.5px; font-weight: 650; }
.status-dot { display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.status-completed { background: var(--accent-tint); color: var(--primary); }
.status-completed .status-dot { background: var(--accent); }
.status-published { background: var(--success-tint); color: var(--success); }
.status-published .status-dot { position: relative; background: var(--success); }
.status-published .status-dot::after { content: ''; position: absolute; inset: -3px; border-radius: 50%; border: 2px solid var(--success); opacity: 0; animation: pulse 2s ease-out infinite; }
@keyframes pulse { 0% { transform: scale(.6); opacity: .7; } 100% { transform: scale(1.7); opacity: 0; } }
.status-processing { background: var(--warning-tint); color: #a8721f; }
.status-processing .status-dot { background: var(--warning); animation: blink 1.4s ease-in-out infinite; }
@keyframes blink { 50% { opacity: .35; } }

.business-card h2 { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; font-size: 17px; font-weight: 750; letter-spacing: -.015em; overflow-wrap: anywhere; }
.open-arrow { flex-shrink: 0; color: #b6c0b9; opacity: 0; transform: translate(-4px, 4px); transition: opacity .25s, transform .3s var(--ease), color .25s; }
.clickable-card:hover .open-arrow, .clickable-card:focus-visible .open-arrow { opacity: 1; transform: none; color: var(--accent); }

.business-meta { display: flex; flex-direction: column; gap: 8px; }
.business-meta span { display: flex; align-items: center; gap: 8px; color: #5c6a63; font-size: 12.5px; font-weight: 550; }
.business-meta svg { flex-shrink: 0; color: var(--accent); }

.business-description {
  min-height: 42px; margin: 16px 0; color: var(--muted); font-size: 12.5px; line-height: 1.65;
  display: -webkit-box; -webkit-line-clamp: 3; line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
}

.business-card-footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: auto; padding-top: 14px; border-top: 1px solid var(--border); }
.source-count { display: inline-flex; align-items: center; gap: 7px; padding: 4px 9px; border-radius: 8px; background: var(--neutral-tint); color: #52605a; font-size: 12px; font-weight: 600; }
.source-count svg { color: var(--accent); }
.business-id { color: #a7b2ab; font-size: 11.5px; font-variant-numeric: tabular-nums; }

/* Loading skeleton */
.skeleton-card { pointer-events: none; gap: 14px; }
.sk-row { display: flex; justify-content: space-between; align-items: center; }
.sk { border-radius: 9px; background: linear-gradient(90deg, #eff2ee 25%, #f7f9f6 40%, #eff2ee 60%); background-size: 200% 100%; animation: shine 1.5s linear infinite; }
@keyframes shine { to { background-position: -200% 0; } }
.sk-avatar { width: 46px; height: 46px; border-radius: 13px; }
.sk-pill { width: 70px; height: 22px; border-radius: 20px; }
.sk-title { width: 65%; height: 20px; }
.sk-line { height: 12px; }
.sk-line.short { width: 55%; }
.sk-block { height: 40px; margin-top: 6px; }
.loading-label { grid-column: 1 / -1; display: flex; align-items: center; justify-content: center; gap: 9px; color: var(--muted); font-size: 12.5px; font-weight: 600; }
.loading-label svg { color: var(--accent); }

/* Empty */
.businesses-empty {
  min-height: 320px; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 10px; padding: 40px 24px; text-align: center;
  border: 1px dashed #cdd8d0; border-radius: 18px; color: var(--muted);
  background: radial-gradient(circle at 1px 1px, rgba(23, 63, 53, .07) 1px, transparent 0) 0 0 / 18px 18px, var(--surface);
}
.empty-icon { width: 60px; height: 60px; display: grid; place-items: center; margin-bottom: 6px; border-radius: 18px; background: var(--accent-tint); color: var(--primary); box-shadow: 0 0 0 7px rgba(54, 167, 131, .08); animation: breathe 4s ease-in-out infinite; }
@keyframes breathe { 0%, 100% { box-shadow: 0 0 0 7px rgba(54, 167, 131, .08); } 50% { box-shadow: 0 0 0 13px rgba(54, 167, 131, .04); } }
.businesses-empty h2 { color: var(--text); font-size: 19px; font-weight: 750; letter-spacing: -.015em; }
.businesses-empty p { max-width: 42ch; margin-bottom: 10px; font-size: 13.5px; line-height: 1.65; }

/* Error */
.businesses-error { display: flex; align-items: center; gap: 10px; padding: 14px 16px; border: 1px solid #efd5d5; border-radius: 12px; background: var(--error-tint); color: var(--error); font-size: 13px; font-weight: 550; }
.businesses-error svg { flex-shrink: 0; }
.businesses-error button { margin-left: auto; padding: 7px 12px; border: 1px solid #efd5d5; border-radius: 8px; background: #fff; color: var(--error); font-size: 12px; font-weight: 700; cursor: pointer; transition: background .2s; }
.businesses-error button:hover { background: #fdf3f3; }

@media (max-width: 650px) {
  .businesses-header { align-items: flex-start; flex-direction: column; }
  .businesses-header .btn { width: 100%; }
  .businesses-grid { grid-template-columns: 1fr; }
  .open-arrow { opacity: 1; transform: none; }
}

@media (prefers-reduced-motion: reduce) {
  .businesses-page *, .businesses-page *::before, .businesses-page *::after {
    animation-duration: .001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .001ms !important;
  }
}
</style>