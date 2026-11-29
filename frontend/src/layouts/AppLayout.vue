<script setup>
import {
  Sparkles, LayoutDashboard, Globe2, FolderOpen,
  Settings, HelpCircle, ChevronDown, Plus, Menu, X,
  Check, Bell, Keyboard, BookOpen, LifeBuoy, ShieldCheck, LogOut
} from 'lucide-vue-next'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../services/api'

const route = useRoute()
const router = useRouter()
const mobileMenuOpen = ref(false)
const loggingOut = ref(false)

// Frontend-only UI state (no backend needed)
const openMenu = ref(null)   // 'workspace' | 'profile' | null
const openModal = ref(null)  // 'settings' | 'help' | null
const settings = ref({ emailUpdates: true, aiTips: true, compactMode: false })

const navigation = [
  { label: 'Overview', icon: LayoutDashboard, path: '/' },
  { label: 'My websites', icon: Globe2, path: '/websites' },
  { label: 'Business profiles', icon: FolderOpen, path: '/businesses' },
]

function isActive(path) {
  if (path === '/') return route.path === '/'
  return route.path === path || route.path.startsWith(`${path}/`)
}

const currentSection = computed(() => {
  if (route.path.startsWith('/businesses/')) return { parent: 'Business profiles', page: 'Workspace' }
  const match = navigation.find(item => isActive(item.path))
  return { parent: 'Workspace', page: match?.label || 'Overview' }
})

function navigate(path) {
  openMenu.value = null
  router.push(path)
  mobileMenuOpen.value = false
}

function toggleMenu(name) {
  openMenu.value = openMenu.value === name ? null : name
}

async function logout() {
  if (loggingOut.value) return

  loggingOut.value = true
  openMenu.value = null
  mobileMenuOpen.value = false

  try {
    await api.post('/logout')
  } catch (error) {
    // Clear the local session even if the server session has already expired.
    console.warn('Logout request could not be completed:', error)
  } finally {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    await router.replace('/welcome')
    loggingOut.value = false
  }
}

function showModal(name) {
  openMenu.value = null
  mobileMenuOpen.value = false
  openModal.value = name
}

function closeAll() {
  openMenu.value = null
  openModal.value = null
  mobileMenuOpen.value = false
}

function onKeydown(event) {
  if (event.key === 'Escape') closeAll()
}

function onDocumentClick(event) {
  if (!event.target.closest?.('[data-menu]')) openMenu.value = null
}

watch(() => route.path, () => {
  openMenu.value = null
  mobileMenuOpen.value = false
})

watch([mobileMenuOpen, openModal], ([menu, modal]) => {
  document.body.style.overflow = menu || modal ? 'hidden' : ''
})

onMounted(() => {
  document.addEventListener('keydown', onKeydown)
  document.addEventListener('click', onDocumentClick)
})
onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  document.removeEventListener('click', onDocumentClick)
  document.body.style.overflow = ''
})
</script>

<template>
  <div class="app-shell" :class="{ compact: settings.compactMode }">
    <Transition name="fade">
      <div v-if="mobileMenuOpen" class="mobile-overlay" @click="mobileMenuOpen = false"></div>
    </Transition>

    <aside class="sidebar" :class="{ 'sidebar-open': mobileMenuOpen }" aria-label="Sidebar">
      <div class="sidebar-brand">
        <button type="button" class="brand-link" aria-label="Go to overview" @click="navigate('/')">
          <span class="brand-mark"><Sparkles :size="19" /></span>
          <span class="brand-name">sitecraft<span>ai</span></span>
        </button>
        <button type="button" class="icon-btn mobile-close" aria-label="Close menu" @click="mobileMenuOpen = false">
          <X :size="18" />
        </button>
      </div>

      <div class="menu-anchor" data-menu>
        <button
          type="button"
          class="workspace-switcher"
          :aria-expanded="openMenu === 'workspace'"
          aria-haspopup="menu"
          @click="toggleMenu('workspace')"
        >
          <span class="workspace-avatar">A</span>
          <span class="workspace-info">
            <strong>My workspace</strong>
            <span>Free plan</span>
          </span>
          <ChevronDown :size="16" class="muted-icon chev" :class="{ flipped: openMenu === 'workspace' }" />
        </button>

        <Transition name="pop">
          <div v-if="openMenu === 'workspace'" class="popover" role="menu">
            <button type="button" class="pop-item current" role="menuitem" @click="openMenu = null">
              <span class="workspace-avatar sm">A</span>
              <span>My workspace</span>
              <Check :size="15" class="pop-check" />
            </button>
            <div class="pop-sep"></div>
            <button type="button" class="pop-item" role="menuitem" @click="navigate('/businesses')">
              <Plus :size="15" /> <span>Add a business</span>
            </button>
          </div>
        </Transition>
      </div>

      <div class="sidebar-label">Workspace</div>
      <nav class="sidebar-nav">
        <button
          v-for="item in navigation"
          :key="item.path"
          type="button"
          class="nav-item"
          :class="{ active: isActive(item.path) }"
          :aria-current="isActive(item.path) ? 'page' : undefined"
          @click="navigate(item.path)"
        >
          <component :is="item.icon" :size="18" />
          <span>{{ item.label }}</span>
        </button>
      </nav>

      <div class="sidebar-create">
        <div class="create-glow" aria-hidden="true"></div>
        <div class="create-icon"><Sparkles :size="17" /></div>
        <strong>Have an idea?</strong>
        <p>Turn your business information into a beautiful website.</p>
        <button type="button" class="create-button" @click="navigate('/businesses')">
          <Plus :size="16" /> Create a website
        </button>
      </div>

      <div class="sidebar-bottom">
        <button type="button" class="nav-item" @click="showModal('settings')">
          <Settings :size="18" /> <span>Settings</span>
        </button>
        <button type="button" class="nav-item" @click="showModal('help')">
          <HelpCircle :size="18" /> <span>Help &amp; support</span>
        </button>

        <div class="menu-anchor" data-menu>
          <button
            type="button"
            class="profile-row"
            :aria-expanded="openMenu === 'profile'"
            aria-haspopup="menu"
            @click="toggleMenu('profile')"
          >
            <span class="profile-avatar">AS</span>
            <span class="profile-info">
              <strong>My account</strong>
              <span>Welcome back!</span>
            </span>
            <ChevronDown :size="16" class="muted-icon chev" :class="{ flipped: openMenu === 'profile' }" />
          </button>

          <Transition name="pop">
            <div v-if="openMenu === 'profile'" class="popover popover-up" role="menu">
              <button type="button" class="pop-item" role="menuitem" @click="navigate('/businesses')">
                <FolderOpen :size="15" /> <span>Business profiles</span>
              </button>
              <button type="button" class="pop-item" role="menuitem" @click="showModal('settings')">
                <Settings :size="15" /> <span>Settings</span>
              </button>
              <button type="button" class="pop-item" role="menuitem" @click="showModal('help')">
                <HelpCircle :size="15" /> <span>Help &amp; support</span>
              </button>
              <div class="pop-sep"></div>
              <button
                type="button"
                class="pop-item logout-item"
                role="menuitem"
                :disabled="loggingOut"
                @click="logout"
              >
                <LogOut :size="15" />
                <span>{{ loggingOut ? 'Logging out...' : 'Log out' }}</span>
              </button>
            </div>
          </Transition>
        </div>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <button type="button" class="icon-btn mobile-menu" aria-label="Open menu" @click="mobileMenuOpen = true">
          <Menu :size="20" />
        </button>
        <div class="breadcrumb">
          {{ currentSection.parent }} <span>/</span> <strong>{{ currentSection.page }}</strong>
        </div>
        <div class="topbar-right">
          <span class="topbar-status">
            <i class="status-dot"></i> All systems operational
          </span>
          <button type="button" class="topbar-avatar" aria-label="Open account menu" @click.stop="toggleMenu('profile')">AS</button>
        </div>
      </header>

      <div class="page-content">
        <slot />
      </div>
    </main>

    <!-- Settings & help dialogs (frontend-only) -->
    <Transition name="fade">
      <div v-if="openModal" class="modal-backdrop" @click.self="openModal = null">
        <Transition name="modal" appear>
          <section
            v-if="openModal === 'settings'"
            class="modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="settings-title"
          >
            <header class="modal-head">
              <span class="modal-icon"><Settings :size="18" /></span>
              <div>
                <h2 id="settings-title">Settings</h2>
                <p>Preferences are saved for this session only.</p>
              </div>
              <button type="button" class="icon-btn" aria-label="Close settings" @click="openModal = null"><X :size="18" /></button>
            </header>

            <div class="setting-list">
              <label class="setting">
                <span class="setting-icon"><Bell :size="16" /></span>
                <span class="setting-text">
                  <strong>Email updates</strong>
                  <small>Get notified when a website is ready to review.</small>
                </span>
                <input v-model="settings.emailUpdates" type="checkbox" class="switch" />
              </label>
              <label class="setting">
                <span class="setting-icon"><Sparkles :size="16" /></span>
                <span class="setting-text">
                  <strong>AI suggestions</strong>
                  <small>Show tips while you build and verify your content.</small>
                </span>
                <input v-model="settings.aiTips" type="checkbox" class="switch" />
              </label>
              <label class="setting">
                <span class="setting-icon"><LayoutDashboard :size="16" /></span>
                <span class="setting-text">
                  <strong>Compact layout</strong>
                  <small>Reduce spacing around the page content.</small>
                </span>
                <input v-model="settings.compactMode" type="checkbox" class="switch" />
              </label>
            </div>

            <footer class="modal-foot">
              <button type="button" class="btn btn-primary" @click="openModal = null">Done</button>
            </footer>
          </section>

          <section
            v-else-if="openModal === 'help'"
            class="modal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="help-title"
          >
            <header class="modal-head">
              <span class="modal-icon"><LifeBuoy :size="18" /></span>
              <div>
                <h2 id="help-title">Help &amp; support</h2>
                <p>A quick guide to getting your website live.</p>
              </div>
              <button type="button" class="icon-btn" aria-label="Close help" @click="openModal = null"><X :size="18" /></button>
            </header>

            <ol class="help-steps">
              <li><BookOpen :size="16" /><span><strong>Add your sources.</strong> Upload a PDF or add a website link in your business profile.</span></li>
              <li><ShieldCheck :size="16" /><span><strong>Verify the facts.</strong> Approve source-supported facts so the AI only uses what is true.</span></li>
              <li><Sparkles :size="16" /><span><strong>Generate and refine.</strong> Create a website, edit sections, or ask the AI for a new version.</span></li>
              <li><Globe2 :size="16" /><span><strong>Publish.</strong> Share a public link once every section is approved.</span></li>
            </ol>

            <div class="shortcut"><Keyboard :size="15" /> Press <kbd>Esc</kbd> to close menus and dialogs.</div>

            <footer class="modal-foot">
              <button type="button" class="btn btn-soft" @click="navigate('/businesses'); openModal = null">Go to business profiles</button>
              <button type="button" class="btn btn-primary" @click="openModal = null">Got it</button>
            </footer>
          </section>
        </Transition>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.app-shell {
  --primary: #173f35;
  --primary-hover: #245b4b;
  --accent: #36a783;
  --bg: #f6f7f4;
  --surface: #ffffff;
  --text: #18251f;
  --muted: #78847d;
  --border: #e7ebe6;
  --success: #23865b;
  --accent-tint: #e9f6f0;
  --neutral-tint: #eff2ee;
  --shadow-sm: 0 1px 2px rgba(24, 37, 31, .04);
  --shadow-lg: 0 24px 48px -16px rgba(24, 37, 31, .28), 0 4px 12px rgba(24, 37, 31, .06);
  --ease: cubic-bezier(.22, .8, .3, 1);
  --sidebar-w: 268px;

  min-height: 100vh;
  display: flex;
  background: var(--bg);
  color: var(--text);
  font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
  font-size: 14px;
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
}
.app-shell *, .app-shell *::before, .app-shell *::after { box-sizing: border-box; }
.app-shell button, .app-shell input { font-family: inherit; }
.app-shell h2, .app-shell p { margin: 0; }
.app-shell :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

/* ---------- Sidebar ---------- */
.sidebar {
  position: fixed; inset: 0 auto 0 0; z-index: 40; width: var(--sidebar-w);
  display: flex; flex-direction: column; gap: 4px; padding: 18px 14px 14px;
  background: var(--surface); border-right: 1px solid var(--border); overflow-y: auto;
  transition: transform .3s var(--ease);
}
.sidebar-brand { display: flex; align-items: center; justify-content: space-between; padding: 2px 6px 16px; }
.brand-link { display: inline-flex; align-items: center; gap: 10px; padding: 0; border: 0; background: none; cursor: pointer; }
.brand-mark { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 10px; color: #fff; background: linear-gradient(145deg, var(--primary), var(--primary-hover)); box-shadow: 0 8px 16px -8px rgba(23, 63, 53, .6); transition: transform .3s var(--ease); }
.brand-link:hover .brand-mark { transform: rotate(-8deg) scale(1.05); }
.brand-name { color: var(--text); font-size: 18px; font-weight: 800; letter-spacing: -.03em; }
.brand-name span { color: var(--accent); }
.icon-btn { width: 36px; height: 36px; display: grid; place-items: center; border: 0; border-radius: 9px; background: transparent; color: var(--muted); cursor: pointer; transition: background .2s, color .2s; }
.icon-btn:hover { background: var(--neutral-tint); color: var(--primary); }
.mobile-close, .mobile-menu { display: none; }

.menu-anchor { position: relative; }
.workspace-switcher, .profile-row {
  width: 100%; display: flex; align-items: center; gap: 11px; padding: 10px; text-align: left;
  border: 1px solid var(--border); border-radius: 12px; background: var(--bg); cursor: pointer;
  transition: border-color .2s, background .2s, box-shadow .2s;
}
.workspace-switcher:hover, .profile-row:hover { border-color: #d3ded6; background: #fff; box-shadow: var(--shadow-sm); }
.workspace-avatar, .profile-avatar { width: 34px; height: 34px; flex-shrink: 0; display: grid; place-items: center; border-radius: 10px; background: var(--primary); color: #fff; font-size: 12.5px; font-weight: 700; }
.profile-avatar { background: var(--accent-tint); color: var(--primary); }
.workspace-avatar.sm { width: 24px; height: 24px; border-radius: 7px; font-size: 11px; }
.workspace-info, .profile-info { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.workspace-info strong, .profile-info strong { font-size: 13px; font-weight: 700; }
.workspace-info span, .profile-info span { color: var(--muted); font-size: 11.5px; }
.muted-icon { color: #a7b2ab; }
.chev { transition: transform .25s var(--ease); }
.chev.flipped { transform: rotate(180deg); }

/* Popovers */
.popover { position: absolute; z-index: 60; left: 0; right: 0; top: calc(100% + 6px); padding: 6px; border: 1px solid var(--border); border-radius: 12px; background: #fff; box-shadow: var(--shadow-lg); transform-origin: top; }
.popover-up { top: auto; bottom: calc(100% + 6px); transform-origin: bottom; }
.pop-item { width: 100%; display: flex; align-items: center; gap: 10px; padding: 9px 10px; border: 0; border-radius: 8px; background: none; color: #3f4d46; font-size: 13px; font-weight: 600; text-align: left; cursor: pointer; transition: background .15s, color .15s; }
.pop-item:hover { background: var(--accent-tint); color: var(--primary); }
.pop-item:disabled { opacity: .6; cursor: wait; }
.pop-item.logout-item { color: #b54747; }
.pop-item.logout-item:hover { background: #fff1f1; color: #a83232; }
.pop-item.current { color: var(--text); }
.pop-check { margin-left: auto; color: var(--accent); }
.pop-sep { height: 1px; margin: 5px 4px; background: var(--border); }
.pop-enter-active, .pop-leave-active { transition: opacity .18s ease, transform .18s var(--ease); }
.pop-enter-from, .pop-leave-to { opacity: 0; transform: translateY(-6px) scale(.98); }
.popover-up.pop-enter-from, .popover-up.pop-leave-to { transform: translateY(6px) scale(.98); }

.sidebar-label { padding: 18px 10px 6px; color: #9aa59e; font-size: 11.5px; font-weight: 650; letter-spacing: .02em; }
.sidebar-nav, .sidebar-bottom { display: flex; flex-direction: column; gap: 3px; }
.nav-item {
  position: relative; width: 100%; display: flex; align-items: center; gap: 11px; padding: 10px 12px; border: 0; border-radius: 10px;
  background: transparent; color: #5c6a63; font-size: 13.5px; font-weight: 600; text-align: left; cursor: pointer;
  transition: background .2s, color .2s, transform .2s var(--ease);
}
.nav-item:hover { background: var(--neutral-tint); color: var(--primary); transform: translateX(2px); }
.nav-item.active { background: var(--accent-tint); color: var(--primary); font-weight: 700; }
.nav-item.active::before { content: ''; position: absolute; left: -14px; top: 9px; bottom: 9px; width: 3px; border-radius: 0 3px 3px 0; background: var(--accent); }
.nav-item.active svg { color: var(--accent); }

/* Create card */
.sidebar-create {
  position: relative; overflow: hidden; display: flex; flex-direction: column; gap: 6px; margin: 18px 0 14px; padding: 16px;
  border-radius: 14px; color: #fff; background: linear-gradient(150deg, var(--primary), #1d4c40);
}
.sidebar-create::after { content: ''; position: absolute; inset: 0; pointer-events: none; background-image: radial-gradient(rgba(255, 255, 255, .09) 1px, transparent 1px); background-size: 14px 14px; mask-image: linear-gradient(135deg, transparent 35%, #000); -webkit-mask-image: linear-gradient(135deg, transparent 35%, #000); }
.create-glow { position: absolute; right: -40px; top: -40px; width: 120px; height: 120px; border-radius: 50%; background: radial-gradient(circle, rgba(54, 167, 131, .55), transparent 70%); pointer-events: none; }
.create-icon { position: relative; z-index: 1; width: 32px; height: 32px; display: grid; place-items: center; margin-bottom: 4px; border-radius: 9px; background: rgba(255, 255, 255, .12); color: #bfeedd; }
.sidebar-create strong, .sidebar-create p, .create-button { position: relative; z-index: 1; }
.sidebar-create strong { font-size: 14px; font-weight: 700; }
.sidebar-create p { color: rgba(255, 255, 255, .72); font-size: 12px; line-height: 1.55; }
.create-button { display: inline-flex; align-items: center; justify-content: center; gap: 7px; margin-top: 8px; padding: 10px 12px; border: 0; border-radius: 10px; background: #fff; color: var(--primary); font-size: 12.5px; font-weight: 700; cursor: pointer; transition: background .2s, transform .15s var(--ease); }
.create-button:hover { background: var(--accent-tint); transform: translateY(-1px); }
.create-button:active { transform: scale(.97); }

.sidebar-bottom { margin-top: auto; padding-top: 12px; border-top: 1px solid var(--border); }
.sidebar-bottom .menu-anchor { margin-top: 8px; }

/* ---------- Main ---------- */
.main-area { flex: 1; min-width: 0; margin-left: var(--sidebar-w); display: flex; flex-direction: column; }
.topbar {
  position: sticky; top: 0; z-index: 30; display: flex; align-items: center; gap: 14px; height: 64px; padding: 0 32px;
  background: rgba(246, 247, 244, .82); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border-bottom: 1px solid var(--border);
}
.breadcrumb { color: var(--muted); font-size: 13px; }
.breadcrumb span { margin: 0 5px; color: #c2cbc5; }
.breadcrumb strong { color: var(--text); font-weight: 700; }
.topbar-right { margin-left: auto; display: flex; align-items: center; gap: 14px; }
.topbar-status { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border: 1px solid var(--border); border-radius: 20px; background: #fff; color: #52605a; font-size: 12px; font-weight: 600; }
.status-dot { position: relative; width: 7px; height: 7px; border-radius: 50%; background: var(--success); }
.status-dot::after { content: ''; position: absolute; inset: -3px; border-radius: 50%; border: 2px solid var(--success); opacity: 0; animation: pulse 2s ease-out infinite; }
@keyframes pulse { 0% { transform: scale(.6); opacity: .7; } 100% { transform: scale(1.6); opacity: 0; } }
.topbar-avatar { width: 36px; height: 36px; display: grid; place-items: center; border: 0; border-radius: 50%; background: var(--primary); color: #fff; font-size: 12px; font-weight: 700; cursor: pointer; transition: box-shadow .2s, transform .15s var(--ease); }
.topbar-avatar:hover { box-shadow: 0 0 0 4px rgba(54, 167, 131, .22); }
.topbar-avatar:active { transform: scale(.95); }

.page-content { flex: 1; padding: 28px 32px 24px; }
.compact .page-content { padding: 16px 24px; }

/* ---------- Mobile overlay ---------- */
.mobile-overlay { position: fixed; inset: 0; z-index: 35; background: rgba(24, 37, 31, .4); backdrop-filter: blur(2px); }
.fade-enter-active, .fade-leave-active { transition: opacity .25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

/* ---------- Modals ---------- */
.modal-backdrop { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 20px; background: rgba(24, 37, 31, .45); backdrop-filter: blur(3px); }
.modal { width: 100%; max-width: 480px; max-height: calc(100vh - 40px); overflow-y: auto; padding: 22px; border: 1px solid var(--border); border-radius: 18px; background: #fff; box-shadow: var(--shadow-lg); }
.modal-enter-active { transition: opacity .28s ease, transform .28s var(--ease); }
.modal-leave-active { transition: opacity .15s ease; }
.modal-enter-from { opacity: 0; transform: translateY(14px) scale(.97); }
.modal-leave-to { opacity: 0; }
.modal-head { display: flex; align-items: flex-start; gap: 13px; margin-bottom: 18px; }
.modal-head > div { flex: 1; min-width: 0; }
.modal-head h2 { font-size: 17px; font-weight: 750; letter-spacing: -.01em; }
.modal-head p { margin-top: 3px; color: var(--muted); font-size: 12.5px; }
.modal-icon { width: 38px; height: 38px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: var(--accent-tint); color: var(--primary); }
.modal-foot { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 9px; margin-top: 20px; }

.setting-list { display: flex; flex-direction: column; gap: 8px; }
.setting { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--border); border-radius: 12px; cursor: pointer; transition: border-color .2s, background .2s; }
.setting:hover { border-color: #cfe0d6; background: #fafcfa; }
.setting-icon { width: 32px; height: 32px; flex-shrink: 0; display: grid; place-items: center; border-radius: 9px; background: var(--neutral-tint); color: #52605a; }
.setting-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 1px; }
.setting-text strong { font-size: 13.5px; font-weight: 650; }
.setting-text small { color: var(--muted); font-size: 12px; line-height: 1.45; }
.switch { appearance: none; -webkit-appearance: none; position: relative; flex-shrink: 0; width: 38px; height: 22px; margin: 0; border-radius: 22px; background: #d4dcd6; cursor: pointer; transition: background .25s; }
.switch::after { content: ''; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .25); transition: transform .25s var(--ease); }
.switch:checked { background: var(--accent); }
.switch:checked::after { transform: translateX(16px); }

.help-steps { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.help-steps li { display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border: 1px solid var(--border); border-radius: 12px; color: #52605a; font-size: 13px; line-height: 1.55; }
.help-steps li > svg { flex-shrink: 0; margin-top: 2px; color: var(--accent); }
.help-steps strong { color: var(--text); font-weight: 700; }
.shortcut { display: flex; align-items: center; gap: 8px; margin-top: 14px; color: var(--muted); font-size: 12.5px; }
kbd { padding: 2px 7px; border: 1px solid var(--border); border-bottom-width: 2px; border-radius: 6px; background: var(--bg); color: #3f4d46; font-family: inherit; font-size: 11.5px; font-weight: 650; }

/* Shared buttons (modal) */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 10px 16px; border: 1px solid transparent; border-radius: 10px; font-size: 13px; font-weight: 650; line-height: 1; cursor: pointer; transition: background .2s, border-color .2s, transform .15s var(--ease), box-shadow .2s; }
.btn:active { transform: scale(.97); }
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { background: var(--primary-hover); box-shadow: 0 8px 16px -8px rgba(23, 63, 53, .55); }
.btn-soft { background: #fff; color: var(--primary); border-color: var(--border); }
.btn-soft:hover { background: var(--accent-tint); border-color: #cfe8dd; }

/* ---------- Responsive ---------- */
@media (max-width: 960px) {
  .sidebar { transform: translateX(-100%); box-shadow: none; }
  .sidebar.sidebar-open { transform: none; box-shadow: var(--shadow-lg); }
  .main-area { margin-left: 0; }
  .mobile-close, .mobile-menu { display: grid; }
  .topbar { padding: 0 16px; }
  .page-content { padding: 20px 16px; }
}
@media (max-width: 560px) {
  .topbar-status { display: none; }
  .modal { padding: 18px; border-radius: 16px; }
  .modal-foot .btn { flex: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .app-shell *, .app-shell *::before, .app-shell *::after {
    animation-duration: .001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .001ms !important;
  }
}
</style>