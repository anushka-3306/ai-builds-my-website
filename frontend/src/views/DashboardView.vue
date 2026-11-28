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
    color: 'violet',
    action: 'Get started',
  },
  {
    icon: FileText,
    title: 'Add business information',
    description: 'Upload documents, links or business details.',
    color: 'blue',
    action: 'Add information',
  },
  {
    icon: LayoutTemplate,
    title: 'Explore your websites',
    description: 'View, edit and manage your websites.',
    color: 'orange',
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
    <section class="welcome-section">
      <div>
        <div class="eyebrow"><Sparkles :size="14" /> YOUR AI WEBSITE WORKSPACE</div>
        <h1>Good to see you again<span>.</span></h1>
        <p class="welcome-subtitle">Everything you need to bring your business online, in one place.</p>
      </div>
      <button class="primary-button" @click="$router.push('/businesses')">
        <Plus :size="18" /> Create new website
      </button>
    </section>

    <section class="hero-banner">
      <div class="hero-content">
        <div class="hero-pill"><WandSparkles :size="14" /> YOUR WEBSITE, REIMAGINED</div>
        <h2>From business information<br />to a website that <em>works.</em></h2>
        <p>Share what you know about your business. Our AI helps turn it into a beautiful, ready-to-publish website.</p>
        <button class="hero-button" @click="$router.push('/businesses')">
          Build my website <ArrowUpRight :size="17" />
        </button>
      </div>
      <div class="hero-visual">
        <div class="visual-orbit orbit-one"></div>
        <div class="visual-orbit orbit-two"></div>
        <div class="visual-card">
          <div class="visual-card-top">
            <div class="mini-logo"><Sparkles :size="15" /></div>
            <div class="mini-lines"><i></i><i></i></div>
            <div class="mini-menu"></div>
          </div>
          <div class="visual-card-body">
            <div class="mini-tag">MADE FOR YOUR BUSINESS</div>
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

    <section class="section-heading">
      <div>
        <h2>Get started</h2>
        <p>Choose where you'd like to begin.</p>
      </div>
      <span class="section-caption">YOUR NEXT STEPS</span>
    </section>

    <section class="quick-grid">
      <article v-for="(item, index) in quickActions" :key="item.title" class="quick-card">
        <div class="quick-card-top">
          <div class="quick-icon" :class="item.color"><component :is="item.icon" :size="20" /></div>
          <span class="card-index">0{{ index + 1 }}</span>
        </div>
        <h3>{{ item.title }}</h3>
        <p>{{ item.description }}</p>
        <button class="text-action" @click="$router.push('/businesses')">
          {{ item.action }} <ArrowRight :size="16" />
        </button>
      </article>
    </section>

    <section class="bottom-grid">
      <article class="panel getting-started">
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

      <article class="panel activity-panel">
        <div class="panel-heading">
          <div><h2>Your workspace</h2><p>A quick look at your progress.</p></div>
          <MoreHorizontal :size="20" class="muted-icon" />
        </div>
        <div class="empty-state">
          <div class="empty-illustration"><Globe2 :size="25" /></div>
          <strong>Your next big thing starts here.</strong>
          <p>You haven't created a website yet. Let's change that.</p>
          <button class="secondary-button" @click="$router.push('/businesses')">
            Create your first website <ArrowRight :size="15" />
          </button>
        </div>
      </article>
    </section>

    <footer class="dashboard-footer">
      <span>© 2026 SiteCraft AI</span>
      <span><Clock3 :size="13" /> Built to make your business shine.</span>
    </footer>
  </AppLayout>
</template>
