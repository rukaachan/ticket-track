import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const appName = 'TicketTrack'
const defaultDescription =
  'TicketTrack membantu admin dan pengguna memantau tiket dukungan, status penanganan, dan notifikasi terbaru.'

function pageMeta(title: string, description = defaultDescription) {
  return { title, description }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', redirect: '/login' },
    {
      path: '/login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: { guestOnly: true, ...pageMeta('Masuk') },
    },
    {
      path: '/register',
      component: () => import('@/views/auth/RegisterView.vue'),
      meta: { guestOnly: true, ...pageMeta('Daftar Akun') },
    },
    {
      path: '/forgot-password',
      component: () => import('@/views/auth/ForgotPasswordView.vue'),
      meta: { guestOnly: true, ...pageMeta('Lupa Password') },
    },
    {
      path: '/reset-password',
      component: () => import('@/views/auth/ResetPasswordView.vue'),
      meta: { guestOnly: true, ...pageMeta('Reset Password') },
    },
    {
      path: '/user/tickets',
      component: () => import('@/views/user/UserTicketListView.vue'),
      meta: { requiresAuth: true, role: 'user', ...pageMeta('Tiket Saya') },
    },
    {
      path: '/user/tickets/new',
      component: () => import('@/views/user/UserCreateTicketView.vue'),
      meta: { requiresAuth: true, role: 'user', ...pageMeta('Buat Tiket Baru') },
    },
    {
      path: '/user/notifications',
      component: () => import('@/views/user/UserNotificationsView.vue'),
      meta: { requiresAuth: true, role: 'user', ...pageMeta('Notifikasi Saya') },
    },
    {
      path: '/user/profile',
      component: () => import('@/views/user/UserProfileView.vue'),
      meta: { requiresAuth: true, role: 'user', ...pageMeta('Profil Saya') },
    },
    {
      path: '/user/tickets/:code',
      component: () => import('@/views/user/UserTicketDetailView.vue'),
      meta: { requiresAuth: true, role: 'user', ...pageMeta('Detail Tiket') },
    },
    {
      path: '/admin/dashboard',
      component: () => import('@/views/admin/AdminDashboardView.vue'),
      meta: { requiresAuth: true, role: 'admin', ...pageMeta('Dashboard Admin') },
    },
    {
      path: '/admin/tickets',
      component: () => import('@/views/admin/AdminTicketListView.vue'),
      meta: { requiresAuth: true, role: 'admin', ...pageMeta('Manajemen Tiket') },
    },
    {
      path: '/admin/notifications',
      component: () => import('@/views/admin/AdminNotificationsView.vue'),
      meta: { requiresAuth: true, role: 'admin', ...pageMeta('Notifikasi Admin') },
    },
    {
      path: '/admin/tickets/:code',
      component: () => import('@/views/admin/AdminTicketDetailView.vue'),
      meta: { requiresAuth: true, role: 'admin', ...pageMeta('Detail Tiket Admin') },
    },
    {
      path: '/:pathMatch(.*)*',
      component: () => import('@/views/NotFoundView.vue'),
      meta: pageMeta('Halaman Tidak Ditemukan'),
    },
  ],
})

let bootstrapped = false

function homePathForRole(role: string | null | undefined) {
  if (role === 'admin') {
    return '/admin/dashboard'
  }

  if (role === 'user') {
    return '/user/tickets'
  }

  return null
}

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!bootstrapped) {
    bootstrapped = true

    if (auth.isAuthenticated && !auth.user) {
      await auth.bootstrap()
    }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    const homePath = homePathForRole(auth.user?.role)
    if (!homePath) {
      auth.clearSession()
      return '/login'
    }

    return to.path === homePath ? true : homePath
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return '/login'
  }

  if (to.meta.role && auth.user?.role !== to.meta.role) {
    const homePath = homePathForRole(auth.user?.role)
    if (!homePath) {
      auth.clearSession()
      return '/login'
    }

    return to.path === homePath ? true : homePath
  }

  return true
})

router.afterEach((to) => {
  const title = typeof to.meta.title === 'string' ? to.meta.title : appName
  const description =
    typeof to.meta.description === 'string' ? to.meta.description : defaultDescription

  document.title = `${title} | ${appName}`

  const descriptionTag = document.querySelector('meta[name="description"]')
  if (descriptionTag) {
    descriptionTag.setAttribute('content', description)
  }
})

export default router
