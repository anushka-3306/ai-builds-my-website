
import { createRouter, createWebHistory } from 'vue-router'

import DashboardView from '../views/DashboardView.vue'
import AuthView from '../views/AuthView.vue'
import OnboardingView from '../views/OnboardingView.vue'
import BusinessesView from '../views/BusinessesView.vue'
import BusinessDetailView from '../views/BusinessDetailView.vue'

const routes = [
  {
    path: '/login',
    component: AuthView,
    meta: { guest: true }
  },
  {
    path: '/register',
    component: AuthView,
    meta: { guest: true }
  },
  {
    path: '/',
    component: DashboardView,
    meta: { requiresAuth: true }
  },
  {
    path: '/businesses',
    component: BusinessesView,
    meta: { requiresAuth: true }
  },
  {
    path: '/businesses/:id',
    component: BusinessDetailView,
    meta: { requiresAuth: true }
  },
  {
    path: '/onboarding',
    component: OnboardingView,
    meta: { requiresAuth: true }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to) => {
  const authenticated = !!localStorage.getItem('auth_token')

  if (to.meta.requiresAuth && !authenticated) return '/login'
  if (to.meta.guest && authenticated) return '/'
})

export default router
