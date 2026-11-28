<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Sparkles, ArrowRight, Eye, EyeOff, ShieldCheck, Globe2 } from 'lucide-vue-next'
import api from '../services/api'

const route = useRoute()
const router = useRouter()

const isRegister = computed(() => route.path === '/register')
const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const showPassword = ref(false)
const loading = ref(false)
const error = ref('')
const fieldErrors = ref({})

async function submit() {
  error.value = ''
  fieldErrors.value = {}

  if (isRegister.value && password.value !== passwordConfirmation.value) {
    error.value = 'Your passwords do not match.'
    return
  }

  loading.value = true

  try {
    const endpoint = isRegister.value ? '/register' : '/login'
    const payload = isRegister.value
      ? {
          name: name.value,
          email: email.value,
          password: password.value,
          password_confirmation: passwordConfirmation.value,
        }
      : { email: email.value, password: password.value }

    const { data } = await api.post(endpoint, payload)

    localStorage.setItem('auth_token', data.token)
    localStorage.setItem('auth_user', JSON.stringify(data.user))

    router.push('/')
  } catch (err) {
    const response = err.response?.data
    fieldErrors.value = response?.errors || {}
    error.value = response?.message || 'Something went wrong. Please try again.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="auth-page">
    <div class="auth-brand">
      <div class="brand-mark"><Sparkles :size="21" /></div>
      <span class="brand-name">sitecraft<span>ai</span></span>
    </div>

    <div class="auth-layout">
      <section class="auth-story">
        <div class="story-label"><Sparkles :size="14" /> YOUR BUSINESS, ONLINE</div>
        <h1>A website that starts with <em>your story.</em></h1>
        <p>Bring your business information together. Let AI help you turn it into a beautiful website, while keeping your facts in your control.</p>

        <div class="story-preview">
          <div class="story-preview-top">
            <div class="mini-logo"><Sparkles :size="15" /></div>
            <span>YOUR NEXT WEBSITE</span>
            <Globe2 :size="15" />
          </div>
          <div class="story-preview-body">
            <div class="story-preview-kicker">MADE FOR YOUR BUSINESS</div>
            <strong>Your story.<br />Your website.</strong>
            <div class="story-preview-lines"><i></i><i></i><i></i></div>
            <div class="story-preview-button"></div>
          </div>
        </div>

        <div class="story-trust"><ShieldCheck :size="16" /> Built around source-backed business information</div>
      </section>

      <section class="auth-card">
        <div class="auth-card-heading">
          <div class="auth-icon"><Sparkles :size="21" /></div>
          <div class="auth-eyebrow">{{ isRegister ? 'GET STARTED' : 'WELCOME BACK' }}</div>
          <h2>{{ isRegister ? 'Create your account' : 'Sign in to SiteCraft' }}</h2>
          <p>{{ isRegister ? 'Start building your business presence online.' : 'Your workspace is waiting for you.' }}</p>
        </div>

        <form class="auth-form" @submit.prevent="submit">
          <label v-if="isRegister">
            Full name
            <input v-model="name" required placeholder="Your name" autocomplete="name" />
            <small v-if="fieldErrors.name" class="field-error">{{ fieldErrors.name[0] }}</small>
          </label>

          <label>
            Email address
            <input v-model="email" type="email" required placeholder="you@example.com" autocomplete="email" />
            <small v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email[0] }}</small>
          </label>

          <label>
            Password
            <div class="password-input">
              <input v-model="password" :type="showPassword ? 'text' : 'password'" required minlength="8" placeholder="At least 8 characters" autocomplete="current-password" />
              <button type="button" @click="showPassword = !showPassword">
                <EyeOff v-if="showPassword" :size="17" /><Eye v-else :size="17" />
              </button>
            </div>
            <small v-if="fieldErrors.password" class="field-error">{{ fieldErrors.password[0] }}</small>
          </label>

          <label v-if="isRegister">
            Confirm password
            <input v-model="passwordConfirmation" type="password" required placeholder="Enter your password again" autocomplete="new-password" />
          </label>

          <div v-if="error" class="form-error">{{ error }}</div>

          <button class="auth-submit" type="submit" :disabled="loading">
            {{ loading ? 'Please wait...' : isRegister ? 'Create account' : 'Sign in' }}
            <ArrowRight :size="17" />
          </button>
        </form>

        <div class="auth-switch">
          {{ isRegister ? 'Already have an account?' : "Don't have an account?" }}
          <RouterLink :to="isRegister ? '/login' : '/register'">
            {{ isRegister ? 'Sign in' : 'Create account' }}
          </RouterLink>
        </div>

        <div class="auth-security"><ShieldCheck :size="14" /> Your account and business data are protected.</div>
      </section>
    </div>
    <footer class="auth-footer">© 2026 SiteCraft AI <span>•</span> Make your business shine.</footer>
  </div>
</template>
