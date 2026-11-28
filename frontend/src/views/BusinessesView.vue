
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
      <div class="businesses-header">
        <div>
          <div class="eyebrow">
            <Sparkles :size="14" />
            YOUR WORKSPACE
          </div>

          <h1>My businesses<span>.</span></h1>
          <p>Manage your business profiles and the websites you're building.</p>
        </div>

        <button class="primary-button" @click="createBusiness">
          <Plus :size="18" />
          Create new website
        </button>
      </div>

      <div class="businesses-summary">
        <div class="summary-icon">
          <Building2 :size="21" />
        </div>
        <div>
          <strong>{{ totalBusinesses }}</strong>
          <span>{{ totalBusinesses === 1 ? 'Business profile' : 'Business profiles' }}</span>
        </div>

        <button
          class="refresh-button"
          :disabled="loading"
          @click="fetchBusinesses"
          title="Refresh businesses"
        >
          <RefreshCw :size="16" :class="{ spin: loading }" />
          Refresh
        </button>
      </div>

      <div v-if="error" class="businesses-error">
        <AlertCircle :size="18" />
        {{ error }}
        <button @click="fetchBusinesses">Try again</button>
      </div>

      <div v-else-if="loading" class="businesses-loading">
        <LoaderCircle class="spin" :size="28" />
        <span>Loading your businesses...</span>
      </div>

      <div v-else-if="businesses.length === 0" class="businesses-empty">
        <div class="empty-icon">
          <Building2 :size="30" />
        </div>
        <h2>Your workspace starts here.</h2>
        <p>You haven't added a business yet. Create your first profile to start building a website with AI.</p>
        <button class="primary-button" @click="createBusiness">
          <Plus :size="18" />
          Create your first website
        </button>
      </div>

      <div v-else class="businesses-grid">
        <article
  v-for="business in businesses"
  :key="business.id"
  class="business-card clickable-card"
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
              {{ statusLabel(business.status) }}
            </span>
          </div>

          <h2>{{ business.name }}</h2>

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
.businesses-page {
  max-width: 1180px;
  margin: 0 auto;
  padding-bottom: 40px;
}

.businesses-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 24px;
  margin-bottom: 30px;
}

.eyebrow {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #7955e8;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.1px;
  margin-bottom: 12px;
}

.businesses-header h1 {
  color: #211d32;
  font-size: clamp(27px, 3vw, 35px);
  font-weight: 750;
  letter-spacing: -1.2px;
  margin: 0 0 8px;
}

.businesses-header h1 span {
  color: #8058ec;
}

.businesses-header p {
  color: #888398;
  font-size: 13px;
  margin: 0;
}
.clickable-card {
  cursor: pointer;
}

.clickable-card:focus-visible {
  outline: 2px solid #7955e8;
  outline-offset: 3px;
}
.primary-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 9px;
  padding: 12px 17px;
  border: 0;
  border-radius: 9px;
  background: #7955e8;
  color: white;
  font-size: 12px;
  font-weight: 650;
  cursor: pointer;
  transition: background 0.2s, transform 0.2s;
  white-space: nowrap;
}

.primary-button:hover {
  background: #6844d5;
  transform: translateY(-1px);
}

.businesses-summary {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 18px 20px;
  background: white;
  border: 1px solid #eeeaf5;
  border-radius: 12px;
  margin-bottom: 25px;
}

.summary-icon {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border-radius: 11px;
  background: #f0ebff;
  color: #7955e8;
}

.businesses-summary strong,
.businesses-summary span {
  display: block;
}

.businesses-summary strong {
  color: #29243a;
  font-size: 19px;
  line-height: 1.2;
}

.businesses-summary span {
  color: #918ba0;
  font-size: 11px;
  margin-top: 3px;
}

.refresh-button {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-left: auto;
  padding: 9px 12px;
  border: 1px solid #eeeaf5;
  border-radius: 8px;
  background: white;
  color: #756b8b;
  font-size: 11px;
  cursor: pointer;
}

.refresh-button:disabled {
  opacity: 0.6;
  cursor: wait;
}

.businesses-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
  gap: 18px;
}

.business-card {
  padding: 21px;
  background: white;
  border: 1px solid #eeeaf5;
  border-radius: 13px;
  transition: border-color 0.2s, box-shadow 0.2s, transform 0.2s;
}

.business-card:hover {
  border-color: #d9cdfb;
  box-shadow: 0 9px 28px rgba(54, 36, 99, 0.06);
  transform: translateY(-2px);
}

.business-card-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 18px;
}

.business-avatar {
  width: 43px;
  height: 43px;
  display: grid;
  place-items: center;
  border-radius: 12px;
  background: #f0ebff;
  color: #7955e8;
  font-size: 17px;
  font-weight: 750;
}

.business-status {
  padding: 5px 9px;
  border-radius: 20px;
  background: #f2eff8;
  color: #776b8c;
  font-size: 10px;
  font-weight: 650;
}

.status-completed,
.status-published {
  background: #eaf8f1;
  color: #159765;
}

.status-processing {
  background: #fff6e8;
  color: #b77a18;
}

.business-card h2 {
  color: #282339;
  font-size: 16px;
  font-weight: 700;
  margin: 0 0 12px;
}

.business-meta {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.business-meta span {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #898398;
  font-size: 11px;
}

.business-meta svg {
  color: #9b8abf;
}

.business-description {
  min-height: 38px;
  color: #8b8598;
  font-size: 11px;
  line-height: 1.6;
  margin: 17px 0;
}

.business-card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-top: 14px;
  border-top: 1px solid #f1eef6;
}

.source-count {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #756b8b;
  font-size: 10px;
}

.source-count svg {
  color: #9578e5;
}

.business-id {
  color: #aaa4b5;
  font-size: 10px;
}

.businesses-loading,
.businesses-empty {
  min-height: 260px;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  gap: 13px;
  padding: 35px;
  background: white;
  border: 1px solid #eeeaf5;
  border-radius: 13px;
  color: #8c829f;
  font-size: 12px;
  text-align: center;
}

.businesses-loading svg {
  color: #7955e8;
}

.empty-icon {
  width: 58px;
  height: 58px;
  display: grid;
  place-items: center;
  border-radius: 17px;
  background: #f0ebff;
  color: #7955e8;
}

.businesses-empty h2 {
  color: #29243a;
  font-size: 17px;
  margin: 3px 0 0;
}

.businesses-empty p {
  max-width: 390px;
  color: #898398;
  line-height: 1.7;
  margin: 0 0 8px;
}

.businesses-error {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 15px;
  border: 1px solid #f4d6d6;
  border-radius: 9px;
  background: #fff5f5;
  color: #b44c4c;
  font-size: 12px;
}

.businesses-error button {
  margin-left: auto;
  border: 0;
  background: transparent;
  color: #8d3838;
  font-weight: 700;
  cursor: pointer;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@media (max-width: 650px) {
  .businesses-header {
    align-items: flex-start;
    flex-direction: column;
  }

  .businesses-header .primary-button {
    width: 100%;
  }
}
</style>
