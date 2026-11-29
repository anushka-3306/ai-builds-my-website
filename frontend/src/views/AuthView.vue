<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Sparkles, ArrowRight, Eye, EyeOff, ShieldCheck, Globe2, LoaderCircle, AlertCircle } from 'lucide-vue-next'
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
    <header class="auth-brand rise" style="--i:0">
      <div class="brand-mark"><Sparkles :size="19" /></div>
      <span class="brand-name">sitecraft<span>ai</span></span>
    </header>

    <div class="auth-layout">
      <section class="auth-story rise" style="--i:1">
        <div class="story-grid" aria-hidden="true"></div>
        <div class="story-glow" aria-hidden="true"></div>

        <div class="story-content">
          <div class="story-label"><Sparkles :size="13" /> Your business, online</div>
          <h1>A website that starts with <em>your story.</em></h1>
          <p>Bring your business information together. Let AI help you turn it into a beautiful website, while keeping your facts in your control.</p>
        </div>

        <div class="story-preview" aria-hidden="true">
          <div class="story-preview-top">
            <div class="mini-logo"><Sparkles :size="14" /></div>
            <span>Your next website</span>
            <Globe2 :size="15" />
          </div>
          <div class="story-preview-body">
            <div class="story-preview-kicker">Made for your business</div>
            <strong>Your story.<br />Your website.</strong>
            <div class="story-preview-lines"><i></i><i></i><i></i></div>
            <div class="story-preview-button"></div>
          </div>
        </div>

        <div class="story-trust"><ShieldCheck :size="16" /> Built around source-backed business information</div>
      </section>

      <section class="auth-card rise" style="--i:2">
        <div class="auth-card-heading">
          <div class="auth-icon"><Sparkles :size="20" /></div>
          <div class="auth-eyebrow">{{ isRegister ? 'Get started' : 'Welcome back' }}</div>
          <h2>{{ isRegister ? 'Create your account' : 'Sign in to SiteCraft' }}</h2>
          <p>{{ isRegister ? 'Start building your business presence online.' : 'Your workspace is waiting for you.' }}</p>
        </div>

        <form class="auth-form" @submit.prevent="submit">
          <label v-if="isRegister" class="field">
            <span class="field-label">Full name</span>
            <input v-model="name" required placeholder="Your name" autocomplete="name" :class="{ invalid: fieldErrors.name }" />
            <small v-if="fieldErrors.name" class="field-error">{{ fieldErrors.name[0] }}</small>
          </label>

          <label class="field">
            <span class="field-label">Email address</span>
            <input v-model="email" type="email" required placeholder="you@example.com" autocomplete="email" :class="{ invalid: fieldErrors.email }" />
            <small v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email[0] }}</small>
          </label>

          <label class="field">
            <span class="field-label">Password</span>
            <div class="password-input">
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                minlength="8"
                placeholder="At least 8 characters"
                :autocomplete="isRegister ? 'new-password' : 'current-password'"
                :class="{ invalid: fieldErrors.password }"
              />
              <button
                type="button"
                class="toggle-password"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                @click="showPassword = !showPassword"
              >
                <EyeOff v-if="showPassword" :size="17" /><Eye v-else :size="17" />
              </button>
            </div>
            <small v-if="fieldErrors.password" class="field-error">{{ fieldErrors.password[0] }}</small>
          </label>

          <label v-if="isRegister" class="field">
            <span class="field-label">Confirm password</span>
            <input v-model="passwordConfirmation" type="password" required placeholder="Enter your password again" autocomplete="new-password" />
          </label>

          <Transition name="notice">
            <div v-if="error" class="form-error" role="alert">
              <AlertCircle :size="16" /> <span>{{ error }}</span>
            </div>
          </Transition>

          <button class="auth-submit" type="submit" :disabled="loading">
            <LoaderCircle v-if="loading" class="spin" :size="17" />
            {{ loading ? 'Please wait...' : isRegister ? 'Create account' : 'Sign in' }}
            <ArrowRight v-if="!loading" :size="17" class="arrow" />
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

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

.auth-page {
  --primary: #173f35;
  --primary-hover: #245b4b;
  --accent: #36a783;
  --bg: #f6f7f4;
  --surface: #ffffff;
  --text: #18251f;
  --muted: #78847d;
  --border: #e7ebe6;
  --error: #c45454;
  --accent-tint: #e9f6f0;
  --error-tint: #f9ecec;
  --neutral-tint: #eff2ee;
  --ease: cubic-bezier(.22, .8, .3, 1);

  min-height: 100vh; display: flex; flex-direction: column; gap: 24px; padding: 24px 32px;
  background:
    radial-gradient(circle at 1px 1px, rgba(23, 63, 53, .06) 1px, transparent 0) 0 0 / 22px 22px, var(--bg);
  color: var(--text);
  font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
  font-size: 14px; line-height: 1.5; -webkit-font-smoothing: antialiased;
}
.auth-page *, .auth-page *::before, .auth-page *::after { box-sizing: border-box; }
.auth-page button, .auth-page input { font-family: inherit; }
.auth-page h1, .auth-page h2, .auth-page p { margin: 0; }
.auth-page :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

/* Motion */
.rise { animation: rise .65s var(--ease) both; animation-delay: calc(var(--i, 0) * 100ms); }
@keyframes rise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
.spin { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.notice-enter-active, .notice-leave-active { transition: opacity .25s, transform .25s var(--ease); }
.notice-enter-from, .notice-leave-to { opacity: 0; transform: translateY(-6px); }

/* Brand */
.auth-brand { display: flex; align-items: center; gap: 10px; max-width: 1120px; width: 100%; margin: 0 auto; }
.brand-mark { width: 34px; height: 34px; display: grid; place-items: center; border-radius: 10px; color: #fff; background: linear-gradient(145deg, var(--primary), var(--primary-hover)); box-shadow: 0 8px 16px -8px rgba(23, 63, 53, .6); }
.brand-name { font-size: 18px; font-weight: 800; letter-spacing: -.03em; }
.brand-name span { color: var(--accent); }

/* Layout */
.auth-layout { flex: 1; display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 20px; align-items: stretch; max-width: 1120px; width: 100%; margin: 0 auto; }

/* Story panel */
.auth-story {
  position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; gap: 28px; padding: 40px;
  border-radius: 24px; color: #fff; background: linear-gradient(150deg, var(--primary) 0%, #1d4c40 100%);
  box-shadow: 0 28px 50px -30px rgba(23, 63, 53, .65);
}
.story-grid { position: absolute; inset: 0; pointer-events: none; background-image: linear-gradient(to right, rgba(255, 255, 255, .06) 1px, transparent 1px), linear-gradient(to bottom, rgba(255, 255, 255, .06) 1px, transparent 1px); background-size: 36px 36px; mask-image: radial-gradient(ellipse 90% 90% at 100% 0%, #000, transparent 75%); -webkit-mask-image: radial-gradient(ellipse 90% 90% at 100% 0%, #000, transparent 75%); }
.story-glow { position: absolute; right: -90px; top: -90px; width: 340px; height: 340px; border-radius: 50%; background: radial-gradient(circle, rgba(54, 167, 131, .45), transparent 68%); pointer-events: none; }
.story-content, .story-preview, .story-trust { position: relative; z-index: 1; }
.story-label { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 20px; background: rgba(255, 255, 255, .1); color: #bfeedd; font-size: 12px; font-weight: 650; }
.auth-story h1 { margin-top: 18px; font-size: clamp(28px, 3.2vw, 38px); line-height: 1.15; font-weight: 800; letter-spacing: -.03em; }
.auth-story h1 em { font-style: normal; color: #7fd6b6; }
.auth-story p { max-width: 46ch; margin-top: 16px; color: rgba(255, 255, 255, .74); font-size: 14.5px; line-height: 1.7; }

.story-preview { width: min(100%, 300px); align-self: flex-start; border-radius: 16px; overflow: hidden; background: #fff; color: var(--text); box-shadow: 0 30px 50px -24px rgba(0, 0, 0, .55); animation: float 7s ease-in-out infinite; }
@keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
.story-preview-top { display: flex; align-items: center; gap: 9px; padding: 11px 14px; background: #f1f4f0; border-bottom: 1px solid var(--border); color: var(--muted); font-size: 11px; font-weight: 650; }
.story-preview-top span { flex: 1; }
.mini-logo { width: 24px; height: 24px; display: grid; place-items: center; border-radius: 7px; background: var(--primary); color: #fff; }
.story-preview-body { display: flex; flex-direction: column; gap: 9px; padding: 18px 16px; }
.story-preview-kicker { align-self: flex-start; padding: 3px 8px; border-radius: 20px; background: var(--accent-tint); color: var(--primary); font-size: 9px; font-weight: 700; }
.story-preview-body strong { font-size: 20px; line-height: 1.2; font-weight: 800; letter-spacing: -.02em; }
.story-preview-lines { display: flex; flex-direction: column; gap: 6px; }
.story-preview-lines i { display: block; height: 6px; border-radius: 3px; background: #e3e9e4; position: relative; overflow: hidden; }
.story-preview-lines i:nth-child(2) { width: 85%; }
.story-preview-lines i:nth-child(3) { width: 55%; }
.story-preview-lines i::after { content: ''; position: absolute; inset: 0; background: linear-gradient(100deg, transparent 30%, rgba(54, 167, 131, .35) 50%, transparent 70%); animation: sweep 3.2s ease-in-out infinite; }
.story-preview-lines i:nth-child(2)::after { animation-delay: .25s; }
.story-preview-lines i:nth-child(3)::after { animation-delay: .5s; }
@keyframes sweep { from { transform: translateX(-100%); } to { transform: translateX(100%); } }
.story-preview-button { width: 82px; height: 24px; margin-top: 4px; border-radius: 8px; background: var(--primary); }
.story-trust { display: flex; align-items: center; gap: 9px; color: rgba(255, 255, 255, .78); font-size: 12.5px; font-weight: 550; }
.story-trust svg { color: #7fd6b6; flex-shrink: 0; }

/* Form card */
.auth-card { display: flex; flex-direction: column; justify-content: center; gap: 22px; padding: 40px; background: var(--surface); border: 1px solid var(--border); border-radius: 24px; box-shadow: 0 1px 2px rgba(24, 37, 31, .04), 0 24px 48px -32px rgba(23, 63, 53, .25); }
.auth-card-heading { display: flex; flex-direction: column; gap: 6px; }
.auth-icon { width: 44px; height: 44px; display: grid; place-items: center; margin-bottom: 8px; border-radius: 13px; background: var(--accent-tint); color: var(--primary); }
.auth-eyebrow { align-self: flex-start; padding: 3px 10px; border-radius: 20px; background: var(--neutral-tint); color: #52605a; font-size: 11.5px; font-weight: 700; }
.auth-card h2 { margin-top: 4px; font-size: 24px; font-weight: 800; letter-spacing: -.025em; }
.auth-card-heading p { color: var(--muted); font-size: 13.5px; }

.auth-form { display: flex; flex-direction: column; gap: 16px; }
.field { display: flex; flex-direction: column; gap: 7px; }
.field-label { color: #3f4d46; font-size: 12.5px; font-weight: 650; }
.field input {
  width: 100%; padding: 12px 14px; border: 1px solid var(--border); border-radius: 11px; background: #fff; color: var(--text); font-size: 14px;
  transition: border-color .2s, box-shadow .2s, background .2s;
}
.field input::placeholder { color: #a7b2ab; }
.field input:hover { border-color: #cdd7d0; }
.field input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(54, 167, 131, .18); }
.field input.invalid { border-color: #e2b4b4; background: #fffafa; }
.field input.invalid:focus { box-shadow: 0 0 0 3px rgba(196, 84, 84, .16); border-color: var(--error); }
.field-error { color: var(--error); font-size: 12px; font-weight: 550; }
.password-input { position: relative; }
.password-input input { padding-right: 46px; }
.toggle-password { position: absolute; top: 50%; right: 6px; transform: translateY(-50%); width: 34px; height: 34px; display: grid; place-items: center; border: 0; border-radius: 8px; background: transparent; color: var(--muted); cursor: pointer; transition: background .2s, color .2s; }
.toggle-password:hover { background: var(--neutral-tint); color: var(--primary); }

.form-error { display: flex; align-items: flex-start; gap: 9px; padding: 11px 13px; border: 1px solid #efd5d5; border-radius: 11px; background: var(--error-tint); color: var(--error); font-size: 13px; font-weight: 550; }
.form-error svg { flex-shrink: 0; margin-top: 2px; }

.auth-submit {
  display: inline-flex; align-items: center; justify-content: center; gap: 9px; margin-top: 4px; padding: 14px 18px; border: 0; border-radius: 12px;
  background: var(--primary); color: #fff; font-size: 14px; font-weight: 700; cursor: pointer;
  box-shadow: 0 1px 2px rgba(23, 63, 53, .3), inset 0 1px 0 rgba(255, 255, 255, .1);
  transition: background .2s, box-shadow .2s, transform .15s var(--ease);
}
.auth-submit:hover:not(:disabled) { background: var(--primary-hover); box-shadow: 0 12px 22px -10px rgba(23, 63, 53, .6); transform: translateY(-1px); }
.auth-submit:active:not(:disabled) { transform: scale(.98); }
.auth-submit:disabled { opacity: .65; cursor: wait; }
.auth-submit .arrow { transition: transform .25s var(--ease); }
.auth-submit:hover .arrow { transform: translateX(4px); }

.auth-switch { color: var(--muted); font-size: 13px; text-align: center; }
.auth-switch a { margin-left: 4px; color: var(--primary); font-weight: 700; text-decoration: none; background: linear-gradient(var(--accent), var(--accent)) 0 100% / 0 2px no-repeat; transition: background-size .3s var(--ease), color .2s; }
.auth-switch a:hover { color: var(--accent); background-size: 100% 2px; }
.auth-security { display: flex; align-items: center; justify-content: center; gap: 7px; padding-top: 16px; border-top: 1px solid var(--border); color: var(--muted); font-size: 12px; }
.auth-security svg { color: var(--accent); }

.auth-footer { max-width: 1120px; width: 100%; margin: 0 auto; color: var(--muted); font-size: 12px; text-align: center; }
.auth-footer span { margin: 0 6px; color: #c2cbc5; }

/* Responsive */
@media (max-width: 900px) {
  .auth-page { padding: 18px 16px; }
  .auth-layout { grid-template-columns: 1fr; }
  .auth-card { order: -1; padding: 28px 22px; }
  .auth-story { padding: 28px 22px; border-radius: 20px; }
  .story-preview { display: none; }
}

@media (prefers-reduced-motion: reduce) {
  .auth-page *, .auth-page *::before, .auth-page *::after {
    animation-duration: .001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: .001ms !important;
  }
}
</style>