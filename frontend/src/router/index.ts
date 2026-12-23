import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    auth?: boolean // cần đăng nhập
    guest?: boolean // chỉ dành cho người chưa đăng nhập
    admin?: boolean // cần quyền admin
    title?: string
    /** bare: trang tự dựng toàn bộ khung (trang chủ, đăng nhập, phòng thi) · mặc định: khung sidebar */
    layout?: 'bare'
  }
}

// Tải lười từng trang (mỗi trang một file JS riêng). import.meta.glob để Vite biết trước danh sách file.
const pages = import.meta.glob('../views/**/*.vue')
const v = (name: string) => pages[`../views/${name}.vue`]!

const router = createRouter({
  history: createWebHistory(),
  scrollBehavior: (to, from) => (to.path === from.path ? undefined : { top: 0 }),
  routes: [
    { path: '/', name: 'home', component: v('HomeView'), meta: { layout: 'bare' } },
    { path: '/login', name: 'login', component: v('LoginView'), meta: { guest: true, layout: 'bare', title: 'Đăng nhập' } },
    { path: '/register', name: 'register', component: v('RegisterView'), meta: { guest: true, layout: 'bare', title: 'Đăng ký' } },

    { path: '/hom-nay', name: 'today', component: v('TodayView'), meta: { title: 'Hôm nay' } },

    // --- Học ---
    { path: '/hoc', name: 'learn', component: v('learn/VocabTodayView'), meta: { title: 'Từ vựng hôm nay' } },
    { path: '/hoc/flashcard', name: 'flashcard', component: v('learn/FlashcardView'), meta: { title: 'Flashcard' } },
    { path: '/hoc/ban-tu', name: 'shooter', component: v('learn/WordShooterView'), meta: { title: 'Bắn từ vựng' } },
    { path: '/hoc/quiz', name: 'vocab-quiz', component: v('learn/VocabQuizView'), meta: { title: 'Quiz từ vựng' } },
    { path: '/hoc/tra-tu', name: 'library', component: v('learn/WordLibraryView'), meta: { title: 'Thư viện từ vựng' } },
    { path: '/hoc/bai-hoc', name: 'lessons', component: v('learn/LessonsView'), meta: { title: 'Bài học theo Part' } },
    { path: '/hoc/ngu-phap', name: 'grammar', component: v('learn/GrammarView'), meta: { title: 'Ngữ pháp' } },
    { path: '/hoc/meo-thi', name: 'tips', component: v('learn/TipsView'), meta: { title: 'Mẹo thi' } },
    { path: '/hoc/so-tay', name: 'notebook', component: v('learn/NotebookView'), meta: { title: 'Sổ tay' } },
    { path: '/tu-vung', name: 'topics', component: v('TopicsView'), meta: { title: 'Chủ đề từ vựng' } },
    // Trang gốc không có trang riêng cho chủ đề: mở Thư viện từ vựng đã lọc sẵn chủ đề
    { path: '/tu-vung/:slug', name: 'topic', redirect: (to) => ({ path: '/hoc/tra-tu', query: { topic: to.params.slug as string } }) },

    // --- Luyện tập ---
    { path: '/luyen-tap', name: 'practice', component: v('PracticeHubView'), meta: { title: 'Luyện tập' } },
    // Luyện viết: ?task=slug mở đề, không có thì hiện danh sách (giống /viet?task= của trang gốc)
    { path: '/luyen-tap/viet', name: 'writing', component: v('WritingView'), meta: { title: 'Luyện viết' } },
    { path: '/luyen-tap/part/:part(\\d)', name: 'part-practice', component: v('PartPracticeView'), meta: { title: 'Luyện theo Part' } },
    { path: '/try', name: 'try', component: v('PracticeView'), meta: { title: 'Làm thử 5 câu' } },
    { path: '/ngan-hang', name: 'bank', component: v('QuestionBankView'), meta: { title: 'Ngân hàng Part 5' } },

    // --- Đề thi ---
    { path: '/de-thi', name: 'tests', component: v('ExamHubView'), meta: { title: 'Đề thi' } },
    { path: '/de-thi/kho', name: 'test-library', component: v('TestsView'), meta: { title: 'Kho đề' } },
    { path: '/de-thi/:slug', name: 'test-detail', component: v('TestDetailView') },
    { path: '/thi/:slug', name: 'exam', component: v('ExamView'), meta: { auth: true, layout: 'bare', title: 'Phòng thi' } },
    { path: '/ket-qua/:id', name: 'result', component: v('ResultView'), meta: { auth: true, title: 'Kết quả' } },

    { path: '/lo-trinh', name: 'roadmap', component: v('RoadmapView'), meta: { auth: true, title: 'Lộ trình học' } },
    { path: '/tien-do', name: 'dashboard', component: v('DashboardView'), meta: { auth: true, title: 'Tiến độ' } },
    { path: '/tai-khoan', name: 'account', component: v('AccountView'), meta: { auth: true, title: 'Tài khoản' } },

    { path: '/admin', name: 'admin', component: v('admin/AdminOverviewView'), meta: { auth: true, admin: true, title: 'Tổng quan' } },
    { path: '/admin/nguoi-dung', name: 'admin-users', component: v('admin/AdminUsersView'), meta: { auth: true, admin: true, title: 'Người dùng' } },
    { path: '/admin/nguoi-dung/:id', name: 'admin-user', component: v('admin/AdminUserView'), meta: { auth: true, admin: true, title: 'Người dùng' } },
    { path: '/admin/tu-vung', name: 'admin-vocabulary', component: v('admin/AdminVocabularyView'), meta: { auth: true, admin: true, title: 'Quản trị từ vựng' } },
    { path: '/admin/chat-luong', name: 'admin-quality', component: v('admin/AdminQualityView'), meta: { auth: true, admin: true, title: 'Chất lượng nội dung' } },
    { path: '/admin/cau-hoi', name: 'admin-questions', component: v('admin/AdminQuestionsView'), meta: { auth: true, admin: true, title: 'Quản trị câu hỏi' } },
    { path: '/admin/cau-hoi/:id', name: 'admin-question', component: v('admin/AdminQuestionForm'), meta: { auth: true, admin: true, title: 'Sửa câu hỏi' } },
    { path: '/admin/nhom/:id', name: 'admin-group', component: v('admin/AdminGroupForm'), meta: { auth: true, admin: true, title: 'Sửa phần dùng chung' } },
    { path: '/admin/de-thi', name: 'admin-tests', component: v('admin/AdminTestsView'), meta: { auth: true, admin: true, title: 'Quản trị đề thi' } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: v('NotFoundView') },
  ],
})

// Chặn trang theo quyền trước khi chuyển trang
router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.ready) await auth.fetchMe()

  if (to.meta.auth && !auth.isLoggedIn) return { name: 'login', query: { redirect: to.fullPath } }
  if (to.meta.guest && auth.isLoggedIn) return { name: 'today' }
  if (to.meta.admin && !auth.isAdmin) return { name: 'today' }
  // Admin chỉ dùng khu quản trị và trang tài khoản; mọi trang học đều đưa về quản trị
  if (auth.isAdmin && !to.meta.admin && to.name !== 'account' && to.name !== 'not-found') return { name: 'admin' }
  // đã đăng nhập thì trang chủ là trang "Hôm nay"
  if (to.name === 'home' && auth.isLoggedIn) return { name: 'today' }
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} | TOEIC Practice` : 'TOEIC Practice – Luyện thi TOEIC'
})

export default router
