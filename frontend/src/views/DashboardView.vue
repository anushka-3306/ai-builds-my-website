<script setup>
import AppLayout from '../layouts/AppLayout.vue'
import {
  Sparkles, ArrowUpRight, Plus, Globe2, FileText,
  Clock3, ArrowRight, WandSparkles, ShieldCheck,
  LayoutTemplate, MoreHorizontal
} from 'lucide-vue-next'

const quickActions = [
  {
    icon: Globe2,
    title: 'Create a website',
    description: 'Build a website for your business with AI.',
    color: 'emerald',
    action: 'Get started',
  },
  {
    icon: FileText,
    title: 'Add business information',
    description: 'Upload documents, links or business details.',
    color: 'teal',
    action: 'Add information',
  },
  {
    icon: LayoutTemplate,
    title: 'Explore your websites',
    description: 'View, edit and manage your websites.',
    color: 'amber',
    action: 'Explore',
  },
]

const steps = [
  { number: '01', title: 'Tell us about your business', detail: 'Add your business details and source materials.' },
  { number: '02', title: 'Let AI do the groundwork', detail: 'AI researches and organizes verified information.' },
  { number: '03', title: 'Create and publish', detail: 'Generate, customize and publish your website.' },
]
</script>

<template>
  <AppLayout>
    <div class="dash">
      <section class="welcome-section rise" style="--i:0">
        <div>
          <div class="ai-pill"><Sparkles :size="12" /> Your AI website workspace</div>
          <h1>Good to see you again</h1>
          <p class="welcome-subtitle">Everything you need to bring your business online, in one place.</p>
        </div>
        <button type="button" class="btn btn-primary btn-lg" @click="$router.push('/businesses')">
          <Plus :size="18" /> Create new website
        </button>
      </section>

      <section class="hero-banner rise" style="--i:1">
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="hero-content">
          <div class="hero-pill"><WandSparkles :size="14" /> Your website, reimagined</div>
          <h2>From business information<br />to a website that works.</h2>
          <p>Share what you know about your business. Our AI helps turn it into a beautiful, ready-to-publish website.</p>
          <button type="button" class="hero-button" @click="$router.push('/businesses')">
            Build my website <ArrowUpRight :size="17" />
          </button>
        </div>
        <div class="hero-visual" aria-hidden="true">
          <div class="visual-orbit orbit-one"></div>
          <div class="visual-orbit orbit-two"></div>
          <div class="visual-card">
            <div class="visual-card-top">
              <div class="mini-logo"><Sparkles :size="15" /></div>
              <div class="mini-lines"><i></i><i></i></div>
              <div class="mini-menu"></div>
            </div>
            <div class="visual-card-body">
              <div class="mini-tag">Made for your business</div>
              <div class="mini-heading">Your story.<br />Your website.</div>
              <div class="mini-copy"></div>
              <div class="mini-copy short"></div>
              <div class="mini-cta"></div>
              <div class="mini-image"></div>
            </div>
          </div>
          <div class="floating-chip chip-top"><ShieldCheck :size="16" /> Fact-aware AI</div>
          <div class="floating-chip chip-bottom"><Sparkles :size="16" /> Made for you</div>
        </div>
      </section>

      <section class="section-heading rise" style="--i:2">
        <div>
          <h2>Get started</h2>
          <p>Choose where you'd like to begin.</p>
        </div>
        <span class="section-caption">Your next steps</span>
      </section>

      <section class="quick-grid">
        <article
          v-for="(item, index) in quickActions"
          :key="item.title"
          class="quick-card rise"
          :style="`--i:${index + 3}`"
        >
          <div class="quick-card-top">
            <div class="quick-icon" :class="item.color"><component :is="item.icon" :size="20" /></div>
            <span class="card-index">0{{ index + 1 }}</span>
          </div>
          <h3>{{ item.title }}</h3>
          <p>{{ item.description }}</p>
          <button type="button" class="text-action" @click="$router.push('/businesses')">
            {{ item.action }} <ArrowRight :size="16" />
          </button>
        </article>
      </section>

      <section class="bottom-grid">
        <article class="panel getting-started rise" style="--i:6">
          <div class="panel-heading">
            <div><h2>How it works</h2><p>Three simple steps to get online.</p></div>
            <div class="panel-icon"><Sparkles :size="18" /></div>
          </div>
          <div class="steps-list">
            <div v-for="step in steps" :key="step.number" class="step-row">
              <div class="step-number">{{ step.number }}</div>
              <div><strong>{{ step.title }}</strong><p>{{ step.detail }}</p></div>
            </div>
          </div>
        </article>

        <article class="panel activity-panel rise" style="--i:7">
          <div class="panel-heading">
            <div><h2>Your workspace</h2><p>A quick look at your progress.</p></div>
            <MoreHorizontal :size="20" class="muted-icon" />
          </div>
          <div class="empty-state">
            <div class="empty-illustration"><Globe2 :size="25" /></div>
            <strong>Your next big thing starts here.</strong>
            <p>You haven't created a website yet. Let's change that.</p>
            <button type="button" class="btn btn-soft" @click="$router.push('/businesses')">
              Create your first website <ArrowRight :size="15" />
            </button>
          </div>
        </article>
      </section>

      <footer class="dashboard-footer">
        <span>© 2026 SiteCraft AI</span>
        <span><Clock3 :size="13" /> Built to make your business shine.</span>
      </footer>
    </div>
  </AppLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.dash {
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
  --accent-tint: #e9f6f0;
  --warning-tint: #fbf3e4;
  --neutral-tint: #eff2ee;
  --shadow-sm: 0 1px 2px rgba(24, 37, 31, .04), 0 1px 1px rgba(24, 37, 31, .03);
  --shadow-md: 0 8px 24px -10px rgba(23, 63, 53, .18), 0 2px 6px rgba(24, 37, 31, .04);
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
.dash *, .dash *::before, .dash *::after { box-sizing: border-box; }
.dash button { font-family: inherit; }
.dash h1, .dash h2, .dash h3, .dash p { margin: 0; }
.dash :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

/* Motion */
.rise { animation: rise .6s var(--ease) both; animation-delay: calc(var(--i, 0) * 80ms); }
@keyframes rise { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

/* Buttons */
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  padding: 10px 15px; border: 1px solid transparent; border-radius: 10px;
  font-size: 13px; font-weight: 650; line-height: 1; white-space: nowrap; cursor: pointer;
  transition: background .2s, border-color .2s, box-shadow .2s, transform .15s var(--ease);
}
.btn:active { transform: scale(.97); }
.btn-lg { padding: 13px 20px; font-size: 14px; border-radius: 12px; }
.btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(23, 63, 53, .3), inset 0 1px 0 rgba(255, 255, 255, .1); }
.btn-primary:hover { background: var(--primary-hover); box-shadow: 0 10px 20px -8px rgba(23, 63, 53, .55); transform: translateY(-1px); }
.btn-soft { background: #fff; color: var(--primary); border-color: var(--border); }
.btn-soft:hover { background: var(--accent-tint); border-color: #cfe8dd; transform: translateY(-1px); }

/* Welcome */
.welcome-section { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; margin-bottom: 22px; }
.ai-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; margin-bottom: 12px; border-radius: 20px; background: var(--accent-tint); color: var(--primary); font-size: 11.5px; font-weight: 700; }
.ai-pill svg { color: var(--accent); }
.welcome-section h1 { font-size: 30px; line-height: 1.15; font-weight: 800; letter-spacing: -.025em; }
.welcome-subtitle { margin-top: 7px; color: var(--muted); font-size: 14px; }

/* Hero banner */
.hero-banner {
  position: relative; overflow: hidden; display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); align-items: center; gap: 30px;
  padding: 44px 48px; margin-bottom: 34px; border-radius: 22px; color: #fff;
  background: linear-gradient(140deg, var(--primary) 0%, #1d4c40 100%);
  box-shadow: 0 24px 48px -28px rgba(23, 63, 53, .6);
}
.hero-grid {
  position: absolute; inset: 0; pointer-events: none;
  background-image: linear-gradient(to right, rgba(255, 255, 255, .06) 1px, transparent 1px), linear-gradient(to bottom, rgba(255, 255, 255, .06) 1px, transparent 1px);
  background-size: 36px 36px;
  mask-image: radial-gradient(ellipse 80% 100% at 90% 10%, #000, transparent 75%);
  -webkit-mask-image: radial-gradient(ellipse 80% 100% at 90% 10%, #000, transparent 75%);
}
.hero-banner::after { content: ''; position: absolute; right: -80px; top: -90px; width: 340px; height: 340px; border-radius: 50%; background: radial-gradient(circle, rgba(54, 167, 131, .4), transparent 68%); pointer-events: none; }
.hero-content { position: relative; z-index: 1; }
.hero-pill { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 20px; background: rgba(255, 255, 255, .1); color: #bfeedd; font-size: 12px; font-weight: 650; }
.hero-content h2 { margin-top: 18px; font-size: 38px; line-height: 1.15; font-weight: 800; letter-spacing: -.03em; }
.hero-content p { max-width: 46ch; margin-top: 16px; color: rgba(255, 255, 255, .74); font-size: 15px; line-height: 1.65; }
.hero-button {
  display: inline-flex; align-items: center; gap: 8px; margin-top: 26px; padding: 13px 20px; border: 0; border-radius: 12px;
  background: #fff; color: var(--primary); font-size: 14px; font-weight: 700; cursor: pointer;
  transition: transform .2s var(--ease), background .2s, box-shadow .2s;
}
.hero-button:hover { background: var(--accent-tint); transform: translateY(-2px); box-shadow: 0 14px 24px -12px rgba(0, 0, 0, .4); }
.hero-button svg { transition: transform .2s var(--ease); }
.hero-button:hover svg { transform: translate(2px, -2px); }

/* Hero visual */
.hero-visual { position: relative; z-index: 1; min-height: 300px; display: grid; place-items: center; }
.visual-orbit { position: absolute; border: 1px dashed rgba(255, 255, 255, .18); border-radius: 50%; }
.orbit-one { width: 300px; height: 300px; animation: orbit 60s linear infinite; }
.orbit-two { width: 220px; height: 220px; animation: orbit 45s linear infinite reverse; }
@keyframes orbit { to { transform: rotate(360deg); } }
.visual-card { position: relative; width: 270px; border-radius: 16px; overflow: hidden; background: #fff; color: var(--text); box-shadow: 0 30px 50px -24px rgba(0, 0, 0, .5); animation: float 7s ease-in-out infinite; }
@keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
.visual-card-top { display: flex; align-items: center; gap: 10px; padding: 11px 14px; background: #f1f4f0; border-bottom: 1px solid var(--border); }
.mini-logo { width: 24px; height: 24px; display: grid; place-items: center; border-radius: 7px; background: var(--primary); color: #fff; }
.mini-lines { display: flex; gap: 6px; flex: 1; }
.mini-lines i { display: block; width: 26px; height: 5px; border-radius: 3px; background: #d4dcd6; }
.mini-menu { width: 18px; height: 5px; border-radius: 3px; background: var(--accent); }
.visual-card-body { display: flex; flex-direction: column; gap: 8px; padding: 18px 16px 16px; }
.mini-tag { align-self: flex-start; padding: 3px 8px; border-radius: 20px; background: var(--accent-tint); color: var(--primary); font-size: 8.5px; font-weight: 700; }
.mini-heading { font-size: 19px; line-height: 1.2; font-weight: 800; letter-spacing: -.02em; }
.mini-copy { height: 6px; border-radius: 3px; background: #e3e9e4; }
.mini-copy.short { width: 62%; }
.mini-cta { width: 76px; height: 22px; margin-top: 4px; border-radius: 7px; background: var(--primary); }
.mini-image { height: 66px; margin-top: 6px; border-radius: 10px; background: linear-gradient(135deg, #cfe8dd, #e9f6f0 55%, #d9ece3); position: relative; overflow: hidden; }
.mini-image::after { content: ''; position: absolute; inset: 0; background: linear-gradient(100deg, transparent 30%, rgba(255, 255, 255, .6) 50%, transparent 70%); background-size: 220% 100%; animation: sweep 3.5s ease-in-out infinite; }
@keyframes sweep { from { transform: translateX(-100%); } to { transform: translateX(100%); } }
.floating-chip { position: absolute; display: inline-flex; align-items: center; gap: 7px; padding: 8px 13px; border-radius: 11px; background: #fff; color: var(--primary); font-size: 12px; font-weight: 700; box-shadow: 0 14px 26px -12px rgba(0, 0, 0, .4); }
.floating-chip svg { color: var(--accent); }
.chip-top { top: 18px; right: 6px; animation: float 6s ease-in-out infinite; animation-delay: -2s; }
.chip-bottom { bottom: 22px; left: 2px; animation: float 8s ease-in-out infinite; animation-delay: -4s; }

/* Section heading */
.section-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 16px; }
.section-heading h2 { font-size: 20px; font-weight: 750; letter-spacing: -.015em; }
.section-heading p { margin-top: 4px; color: var(--muted); font-size: 13px; }
.section-caption { padding: 4px 10px; border-radius: 20px; background: var(--neutral-tint); color: #5c6a63; font-size: 11.5px; font-weight: 650; }

/* Quick cards */
.quick-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-bottom: 34px; }
.quick-card {
  display: flex; flex-direction: column; gap: 8px; padding: 22px; background: var(--surface); border: 1px solid var(--border); border-radius: 16px; box-shadow: var(--shadow-sm);
  transition: transform .28s var(--ease), box-shadow .28s, border-color .28s;
}
.quick-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); border-color: #d3e2d9; }
.quick-card-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.quick-icon { width: 46px; height: 46px; display: grid; place-items: center; border-radius: 13px; transition: transform .3s var(--ease); }
.quick-card:hover .quick-icon { transform: scale(1.08) rotate(-4deg); }
.quick-icon.emerald { background: var(--accent-tint); color: var(--success); }
.quick-icon.teal { background: #e6f1f0; color: #2b6d6a; }
.quick-icon.amber { background: var(--warning-tint); color: var(--warning); }
.card-index { color: #b6c0b9; font-size: 12px; font-weight: 700; font-variant-numeric: tabular-nums; }
.quick-card h3 { font-size: 16px; font-weight: 700; letter-spacing: -.01em; }
.quick-card p { color: var(--muted); font-size: 13px; line-height: 1.6; }
.text-action { align-self: flex-start; display: inline-flex; align-items: center; gap: 7px; margin-top: 10px; padding: 0; border: 0; background: none; color: var(--primary); font-size: 13px; font-weight: 700; cursor: pointer; }
.text-action svg { transition: transform .25s var(--ease); }
.text-action:hover { color: var(--accent); }
.text-action:hover svg, .quick-card:hover .text-action svg { transform: translateX(4px); }

/* Panels */
.bottom-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 16px; }
.panel { padding: 24px; background: var(--surface); border: 1px solid var(--border); border-radius: 18px; box-shadow: var(--shadow-sm); transition: box-shadow .3s, border-color .3s; }
.panel:hover { box-shadow: var(--shadow-md); }
.panel-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
.panel-heading h2 { font-size: 17px; font-weight: 750; letter-spacing: -.01em; }
.panel-heading p { margin-top: 4px; color: var(--muted); font-size: 12.5px; }
.panel-icon { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 11px; background: var(--accent-tint); color: var(--primary); }
.muted-icon { color: #b6c0b9; }

/* Steps */
.steps-list { position: relative; display: flex; flex-direction: column; gap: 6px; }
.step-row { position: relative; display: flex; align-items: flex-start; gap: 16px; padding: 14px; border-radius: 12px; transition: background .25s; }
.step-row:hover { background: var(--bg); }
.step-row:not(:last-child)::after { content: ''; position: absolute; left: 33px; top: 54px; bottom: -14px; width: 2px; background: var(--border); }
.step-number { position: relative; z-index: 1; width: 38px; height: 38px; flex-shrink: 0; display: grid; place-items: center; border-radius: 11px; background: var(--primary); color: #fff; font-size: 12.5px; font-weight: 700; font-variant-numeric: tabular-nums; transition: background .25s, transform .25s var(--ease); }
.step-row:hover .step-number { background: var(--accent); transform: scale(1.06); }
.step-row strong { display: block; font-size: 14px; font-weight: 700; }
.step-row p { margin-top: 3px; color: var(--muted); font-size: 12.5px; line-height: 1.55; }

/* Empty state */
.empty-state {
  display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 34px 20px; border: 1px dashed #cdd8d0; border-radius: 14px; text-align: center;
  background: radial-gradient(circle at 1px 1px, rgba(23, 63, 53, .07) 1px, transparent 0) 0 0 / 18px 18px, var(--surface);
}
.empty-illustration { width: 56px; height: 56px; display: grid; place-items: center; margin-bottom: 6px; border-radius: 17px; background: var(--accent-tint); color: var(--primary); box-shadow: 0 0 0 7px rgba(54, 167, 131, .08); animation: breathe 4s ease-in-out infinite; }
@keyframes breathe { 0%, 100% { box-shadow: 0 0 0 7px rgba(54, 167, 131, .08); } 50% { box-shadow: 0 0 0 12px rgba(54, 167, 131, .04); } }
.empty-state strong { font-size: 15px; font-weight: 700; }
.empty-state p { max-width: 32ch; margin-bottom: 8px; color: var(--muted); font-size: 13px; line-height: 1.55; }

/* Footer */
.dashboard-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 34px; padding-top: 18px; border-top: 1px solid var(--border); color: var(--muted); font-size: 12px; }
.dashboard-footer span { display: inline-flex; align-items: center; gap: 6px; }

/* Responsive */
@media (max-width: 1100px) {
  .hero-banner { grid-template-columns: 1fr; padding: 36px 32px; }
  .hero-visual { min-height: 320px; }
  .quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .bottom-grid { grid-template-columns: 1fr; }
}
@media (max-width: 700px) {
  .welcome-section h1 { font-size: 24px; }
  .welcome-section .btn { width: 100%; }
  .hero-banner { padding: 28px 22px; border-radius: 18px; }
  .hero-content h2 { font-size: 28px; }
  .hero-visual { display: none; }
  .quick-grid { grid-template-columns: 1fr; }
  .panel { padding: 18px; }
  .section-heading { align-items: flex-start; flex-direction: column; }
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
  .dash *, .dash *::before, .dash *::after {
    animation-duration: .001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .001ms !important;
  }
}
</style>