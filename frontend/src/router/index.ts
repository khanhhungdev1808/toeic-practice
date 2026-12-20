import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    auth?: boolean // cần đăng nhập
    guest?: boolean // chỉ dành cho người chưa đăng nhập
    admin?: boolean // cần quyền admin
    title?: string
  }
}

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: () => ({ top: 0 }),
  routes: [
    { path: '/', name: 'home', component: () => import('@/views/HomeView.vue') },
    { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { guest: true, title: 'Đăng nhập' } },
    { path: '/register', name: 'register', component: () => import('@/views/RegisterView.vue'), meta: { guest: true, title: 'Đăng ký' } },
    { path: '/try', name: 'try', component: () => import('@/views/PracticeView.vue'), meta: { title: 'Làm thử 5 câu' } },
    { path: '/de-thi', name: 'tests', component: () => import('@/views/TestsView.vue'), meta: { title: 'Đề thi thử' } },
    { path: '/de-thi/:slug', name: 'test-detail', component: () => import('@/views/TestDetailView.vue') },
    { path: '/thi/:slug', name: 'exam', component: () => import('@/views/ExamView.vue'), meta: { auth: true, title: 'Phòng thi' } },
    { path: '/ket-qua/:id', name: 'result', component: () => import('@/views/ResultView.vue'), meta: { auth: true, title: 'Kết quả' } },
    { path: '/ngan-hang', name: 'bank', component: () => import('@/views/QuestionBankView.vue'), meta: { title: 'Ngân hàng Part 5' } },
    { path: '/tu-vung', name: 'topics', component: () => import('@/views/TopicsView.vue'), meta: { title: 'Từ vựng' } },
    { path: '/tu-vung/:slug', name: 'topic', component: () => import('@/views/TopicView.vue') },
    { path: '/tien-do', name: 'dashboard', component: () => import('@/views/DashboardView.vue'), meta: { auth: true, title: 'Tiến độ' } },
    { path: '/admin', name: 'admin', component: () => import('@/views/admin/AdminQuestionsView.vue'), meta: { auth: true, admin: true, title: 'Quản trị câu hỏi' } },
    { path: '/admin/cau-hoi/:id', name: 'admin-question', component: () => import('@/views/admin/AdminQuestionForm.vue'), meta: { auth: true, admin: true, title: 'Sửa câu hỏi' } },
    { path: '/admin/de-thi', name: 'admin-tests', component: () => import('@/views/admin/AdminTestsView.vue'), meta: { auth: true, admin: true, title: 'Quản trị đề thi' } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
  ],
})

// Chặn trang theo quyền trước khi chuyển trang
router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.ready) await auth.fetchMe()

  if (to.meta.auth && !auth.isLoggedIn) return { name: 'login', query: { redirect: to.fullPath } }
  if (to.meta.guest && auth.isLoggedIn) return { name: 'home' }
  if (to.meta.admin && !auth.isAdmin) return { name: 'home' }
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} | TOEIC Practice` : 'TOEIC Practice – Luyện thi TOEIC'
})

export default router
