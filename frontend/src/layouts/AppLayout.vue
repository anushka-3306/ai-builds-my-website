<script setup>
import {
  Sparkles, LayoutDashboard, Globe2, FolderOpen,
  Settings, HelpCircle, ChevronDown, Plus, Menu, X
} from 'lucide-vue-next'
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()
const mobileMenuOpen = ref(false)

const navigation = [
  { label: 'Overview', icon: LayoutDashboard, path: '/' },
  { label: 'My websites', icon: Globe2, path: '/websites' },
  { label: 'Business profiles', icon: FolderOpen, path: '/businesses' },
]

function navigate(path) {
  router.push(path)
  mobileMenuOpen.value = false
}
</script>

<template>
  <div class="app-shell">
    <div v-if="mobileMenuOpen" class="mobile-overlay" @click="mobileMenuOpen = false"></div>

    <aside class="sidebar" :class="{ 'sidebar-open': mobileMenuOpen }">
      <div class="sidebar-brand">
        <div class="brand-mark"><Sparkles :size="21" /></div>
        <span class="brand-name">sitecraft<span>ai</span></span>
        <button class="mobile-close" @click="mobileMenuOpen = false"><X /></button>
      </div>

      <div class="workspace-switcher">
        <div class="workspace-avatar">A</div>
        <div class="workspace-info">
          <strong>My workspace</strong>
          <span>Free plan</span>
        </div>
        <ChevronDown :size="16" class="muted-icon" />
      </div>

      <div class="sidebar-label">WORKSPACE</div>
      <nav class="sidebar-nav">
        <button
          v-for="item in navigation"
          :key="item.path"
          class="nav-item"
          :class="{ active: route.path === item.path }"
          @click="navigate(item.path)"
        >
          <component :is="item.icon" :size="18" />
          <span>{{ item.label }}</span>
        </button>
      </nav>

      <div class="sidebar-create">
        <div class="create-icon"><Sparkles :size="18" /></div>
        <strong>Have an idea?</strong>
        <p>Turn your business information into a beautiful website.</p>
        <button class="create-button" @click="navigate('/businesses')">
          <Plus :size="16" /> Create a website
        </button>
      </div>

      <div class="sidebar-bottom">
        <button class="nav-item"><Settings :size="18" /> Settings</button>
        <button class="nav-item"><HelpCircle :size="18" /> Help & support</button>
        <div class="profile-row">
          <div class="profile-avatar">AS</div>
          <div class="profile-info">
            <strong>My account</strong>
            <span>Welcome back!</span>
          </div>
          <ChevronDown :size="16" class="muted-icon" />
        </div>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <button class="mobile-menu" @click="mobileMenuOpen = true"><Menu /></button>
        <div class="breadcrumb">Workspace <span>/</span> <strong>Overview</strong></div>
        <div class="topbar-right">
          <div class="status-dot"></div>
          <span class="topbar-status">All systems operational</span>
          <div class="topbar-avatar">AS</div>
        </div>
      </header>

      <div class="page-content">
        <slot />
      </div>
    </main>
  </div>
</template>
