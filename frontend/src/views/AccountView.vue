<script setup lang="ts">
/**
 * Trang Tài khoản. Markup theo trang hồ sơ gốc (VBdWPW_*): thẻ bưu thiếp Khuê Văn Các,
 * thanh chọn nhóm, mỗi nhóm một section (chỉ hiện nhóm đang chọn, giống bản gốc).
 * Bỏ các phần cần dịch vụ ngoài (Google, cộng đồng, gói Pro); avatar dùng chữ cái đầu thay linh vật.
 */
import TourButton from '@/components/tour/TourButton.vue'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import type { Stats } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { useAppearance, type FontSize, type ThemeMode } from '@/composables/useAppearance'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
type Section = 'goal' | 'achievements' | 'appearance' | 'account'
const route = useRoute()
// Menu bánh răng mở thẳng nhóm Giao diện qua /tai-khoan#giao-dien
const section = ref<Section>(route.hash === '#giao-dien' || auth.isAdmin ? 'appearance' : 'goal')
// Đang ở trang Tài khoản mà mở từ thanh lệnh thì chỉ hash đổi, component không tạo lại
watch(() => route.hash, (h) => h === '#giao-dien' && (section.value = 'appearance'))
const allSections: { k: Section; label: string; icon: string }[] = [
  { k: 'goal', label: 'Mục tiêu', icon: I.target },
  { k: 'achievements', label: 'Thành tích', icon: I.award },
  { k: 'appearance', label: 'Giao diện', icon: I.palette },
  { k: 'account', label: 'Tài khoản', icon: I.shield },
]
// Admin không học nên không có mục tiêu điểm và thành tích
const sections = auth.isAdmin ? allSections.filter((s) => s.k === 'appearance' || s.k === 'account') : allSections

/* ---------- Giao diện (bQA-9G_* của trang gốc) ---------- */
const { state: look, accents } = useAppearance()
const themes: { k: ThemeMode; label: string; icon?: string; sub: string }[] = [
  { k: 'light', label: 'Sáng', icon: I.sun, sub: 'Nền sáng rõ nét, mặc định cho học tập' },
  { k: 'dark', label: 'Tối', icon: I.moon, sub: 'Nền tối dịu mắt khi học buổi tối' },
  { k: 'system', label: 'Theo máy', sub: 'Tự đổi theo cài đặt của hệ điều hành' },
]
const sizes: { k: FontSize; label: string; sub: string }[] = [
  { k: 'sm', label: 'Nhỏ', sub: '94% · Hiện được nhiều nội dung hơn' },
  { k: 'md', label: 'Vừa', sub: '100% · Tiêu chuẩn khuyên dùng' },
  { k: 'lg', label: 'Lớn', sub: '106% · Dễ đọc hơn' },
  { k: 'xl', label: 'Rất lớn', sub: '113% · Chữ to nhất' },
]
const themeSub = computed(() => themes.find((t) => t.k === look.theme)?.sub)
const sizeSub = computed(() => sizes.find((t) => t.k === look.fontSize)?.sub)
const accentName = computed(() => accents.find((a) => a.key === look.accent)?.name)

const stats = ref<Stats | null>(null)
const mistakes = ref<number | null>(null)
onMounted(async () => {
  if (auth.isAdmin) return
  const [s, m] = await Promise.all([api.get('/me/stats'), api.get('/me/mistakes').catch(() => null)])
  stats.value = s.data
  mistakes.value = m ? (m.data.data ?? m.data).length : null
})

const goal = reactive({
  target_score: auth.user?.target_score ?? 650,
  daily_minutes: auth.user?.daily_minutes ?? 30,
  exam_date: auth.user?.exam_date ?? '',
})
const name = ref(auth.user?.name ?? '')
const saving = ref(false)
const saved = ref(false)
const err = ref<string | null>(null)

async function save(payload: Record<string, unknown>) {
  saving.value = true
  err.value = null
  try {
    await auth.updateProfile(payload)
    saved.value = true
    setTimeout(() => (saved.value = false), 2000)
  } catch (e) {
    err.value = errorMessage(e)
  } finally {
    saving.value = false
  }
}
const saveGoal = () => save({ ...goal, exam_date: goal.exam_date || null })
const saveLabel = computed(() => (saved.value ? 'Đã lưu' : saving.value ? 'Đang lưu…' : 'Lưu thay đổi'))

/** Gợi ý dưới ô ngày thi: còn bao nhiêu ngày */
const examHint = computed(() => {
  if (!goal.exam_date) return 'Có thể bổ sung ngày thi sau.'
  const days = Math.ceil((+new Date(goal.exam_date) - Date.now()) / 86400000)
  return days >= 0 ? `Còn ${days} ngày tới ngày thi.` : 'Ngày thi đã qua, hãy chọn ngày mới.'
})

async function logout() {
  await auth.logout()
  router.push('/')
}
const today = new Date().toISOString().slice(0, 10)
</script>

<template>
  <div class="VBdWPW_container">
    <!-- Thẻ hồ sơ -->
    <header class="VBdWPW_hero">
      <div class="VBdWPW_landscape">
        <div class="VBdWPW_identity">
          <span aria-hidden="true" style="flex: none; display: grid; place-items: center; width: 76px; height: 76px; border-radius: 50%; border: 4px solid #fff; background: #f4c95d; color: #134e4a; font-size: 2rem; font-weight: 800; box-shadow: 0 6px 16px rgba(15, 118, 110, 0.18)">
            {{ auth.user?.name.charAt(0).toUpperCase() }}
          </span>
          <div>
            <span class="VBdWPW_level">{{ auth.isAdmin ? 'Quản trị viên' : 'Học viên' }}</span>
            <h1>{{ auth.user?.name }}</h1>
            <span class="VBdWPW_place" aria-hidden="true">Khuê Văn Các · Hà Nội</span>
            <div class="VBdWPW_actions">
              <TourButton v-if="!auth.isAdmin" tour="account" class="VBdWPW_edit" />
              <button type="button" class="VBdWPW_edit" @click="section = 'account'">Sửa hồ sơ <TmIcon :d="I.arrowRight" :size="16" /></button>
            </div>
          </div>
        </div>
      </div>
      <div class="VBdWPW_footer">
        <span v-if="!auth.isAdmin" class="VBdWPW_fieldHint">Tiến độ lưu trên máy chủ, đăng nhập máy khác vẫn còn.</span>
        <span class="VBdWPW_fieldHint">{{ auth.user?.email }}</span>
      </div>
    </header>

    <nav class="VBdWPW_sectionNav" aria-label="Nhóm trên trang">
      <div class="VBdWPW_sectionNavInner" :style="{ gridTemplateColumns: `repeat(${sections.length}, minmax(0, 1fr))` }">
        <a v-for="s in sections" :key="s.k" :href="`#profile-${s.k}`" class="VBdWPW_sectionNavChip" :aria-current="section === s.k" @click.prevent="section = s.k">
          <TmIcon :d="s.icon" :size="18" />{{ s.label }}
        </a>
      </div>
    </nav>

    <!-- Mục tiêu -->
    <section v-if="section === 'goal'" id="profile-goal" class="VBdWPW_section">
      <div class="VBdWPW_sectionHead">
        <span class="VBdWPW_sectionIcon" aria-hidden="true"><TmIcon :d="I.target" :size="22" /></span>
        <div>
          <h2 class="VBdWPW_sectionTitle">Mục tiêu của bạn</h2>
          <p class="VBdWPW_sectionSub">Trang Hôm nay sẽ gợi ý bài theo mục tiêu này.</p>
        </div>
      </div>
      <div class="VBdWPW_goalGrid">
        <form class="VBdWPW_card" @submit.prevent="saveGoal">
          <div class="VBdWPW_pair">
            <div class="VBdWPW_formGroup">
              <label for="profile-score" class="VBdWPW_formLabel">Mục tiêu điểm số</label>
              <select id="profile-score" v-model.number="goal.target_score" class="VBdWPW_dateInput">
                <option v-for="s in [450, 550, 650, 750, 850, 900]" :key="s" :value="s">{{ s }}+</option>
              </select>
            </div>
            <div class="VBdWPW_formGroup">
              <label for="profile-minutes" class="VBdWPW_formLabel">Phút mỗi ngày</label>
              <select id="profile-minutes" v-model.number="goal.daily_minutes" class="VBdWPW_dateInput">
                <option v-for="m in [15, 20, 30, 45, 60, 75, 90, 120]" :key="m" :value="m">{{ m }} phút</option>
              </select>
            </div>
          </div>
          <div class="VBdWPW_formGroup">
            <label class="VBdWPW_formLabel" for="profile-exam-date">Ngày thi dự kiến</label>
            <div class="VBdWPW_dateInputRow">
              <input id="profile-exam-date" v-model="goal.exam_date" type="date" :min="today" class="VBdWPW_dateInput" />
            </div>
            <p class="VBdWPW_fieldHint" role="status">{{ examHint }}</p>
          </div>
          <p v-if="err" class="VBdWPW_fieldHint" style="color: var(--danger-text)">{{ err }}</p>
          <div class="VBdWPW_saveBtnRow">
            <span class="VBdWPW_saveHint">Mục tiêu {{ goal.target_score }}+</span>
            <button type="submit" class="btn-primary btn-sm" :disabled="saving">{{ saveLabel }}</button>
          </div>
        </form>
        <div class="VBdWPW_card VBdWPW_scoreCard">
          <div class="VBdWPW_scoreTop">
            <span class="VBdWPW_scoreLabel">Điểm dự đoán hiện tại</span>
          </div>
          <div v-if="stats?.latest_score" class="VBdWPW_scoreEmpty">
            <p class="VBdWPW_scoreEmptyTitle" style="font-size: 2.6rem">{{ stats.latest_score }}</p>
            <p class="VBdWPW_scoreEmptyText">Theo đề full gần nhất · {{ stats.latest_score >= goal.target_score ? 'đã đạt mục tiêu' : `còn ${goal.target_score - stats.latest_score} điểm tới mục tiêu ${goal.target_score}+` }}.</p>
            <RouterLink class="btn-secondary btn-sm" to="/tien-do">Xem tiến độ <TmIcon :d="I.arrowRight" :size="16" /></RouterLink>
          </div>
          <div v-else class="VBdWPW_scoreEmpty">
            <p class="VBdWPW_scoreEmptyTitle">Bạn đang ở mức nào?</p>
            <p class="VBdWPW_scoreEmptyText">Làm một đề full 200 câu để biết bạn còn cách mục tiêu {{ goal.target_score }}+ bao nhiêu điểm.</p>
            <RouterLink class="btn-secondary btn-sm" to="/de-thi">Làm đề thi thử <TmIcon :d="I.arrowRight" :size="16" /></RouterLink>
          </div>
        </div>
      </div>
    </section>

    <!-- Thành tích -->
    <section v-else-if="section === 'achievements'" id="profile-achievements" class="VBdWPW_section">
      <div class="VBdWPW_sectionHead" data-tone="success">
        <span class="VBdWPW_sectionIcon" aria-hidden="true"><TmIcon :d="I.award" :size="22" /></span>
        <div>
          <h2 class="VBdWPW_sectionTitle">Thành tích</h2>
          <p class="VBdWPW_sectionSub">Tính từ lịch sử học trên tài khoản của bạn.</p>
        </div>
      </div>
      <div class="VBdWPW_statsMiniGrid">
        <RouterLink class="VBdWPW_statBox" to="/tien-do"><span class="VBdWPW_statBoxValue" data-tone="warning">{{ stats?.streak ?? 0 }}</span><span class="VBdWPW_statBoxLabel">Ngày liên tiếp</span></RouterLink>
        <RouterLink class="VBdWPW_statBox" to="/de-thi"><span class="VBdWPW_statBoxValue" data-tone="primary">{{ stats?.best_score ?? '—' }}</span><span class="VBdWPW_statBoxLabel">Điểm cao nhất</span></RouterLink>
        <RouterLink class="VBdWPW_statBox" to="/hoc"><span class="VBdWPW_statBoxValue" data-tone="success">{{ stats?.words_known ?? 0 }}</span><span class="VBdWPW_statBoxLabel">Từ đã thuộc</span></RouterLink>
        <RouterLink class="VBdWPW_statBox" to="/hoc/so-tay"><span class="VBdWPW_statBoxValue" data-tone="danger">{{ mistakes ?? '—' }}</span><span class="VBdWPW_statBoxLabel">Câu cần ôn</span></RouterLink>
      </div>
    </section>

    <!-- Giao diện -->
    <section v-else-if="section === 'appearance'" id="profile-appearance" class="VBdWPW_section">
      <div class="VBdWPW_sectionHead">
        <span class="VBdWPW_sectionIcon" aria-hidden="true"><TmIcon :d="I.palette" :size="22" /></span>
        <div>
          <h2 class="VBdWPW_sectionTitle">Giao diện</h2>
          <p class="VBdWPW_sectionSub">Thử màu và cỡ chữ ngay trên trang này. Lưu trên trình duyệt này.</p>
        </div>
      </div>
      <div class="bQA-9G_wrap">
        <div class="bQA-9G_card">
          <div class="bQA-9G_row">
            <div class="bQA-9G_rowInfo"><span class="bQA-9G_rowTitle">Chế độ hiển thị</span><span class="bQA-9G_rowSub">{{ themeSub }}</span></div>
            <div class="bQA-9G_pillGroup" role="radiogroup" aria-label="Chế độ hiển thị">
              <button v-for="t in themes" :key="t.k" type="button" role="radio" :aria-checked="look.theme === t.k" class="bQA-9G_pillBtn" :class="{ 'bQA-9G_pillBtnActive': look.theme === t.k }" @click="look.theme = t.k">
                <TmIcon v-if="t.icon" :d="t.icon" /><span>{{ t.label }}</span>
              </button>
            </div>
          </div>
          <details class="bQA-9G_picker" open>
            <summary><span class="bQA-9G_rowTitle">Màu chủ đạo</span><span class="bQA-9G_rowSub">{{ accentName }}</span></summary>
            <div class="bQA-9G_swatchRow" role="radiogroup" aria-label="Màu chủ đạo">
              <button v-for="a in accents" :key="a.key" type="button" role="radio" :aria-checked="look.accent === a.key" :aria-label="`Màu chủ đạo ${a.name}`" :title="a.name"
                class="bQA-9G_swatchBtn" :class="{ 'bQA-9G_swatchBtnActive': look.accent === a.key }" :style="{ backgroundColor: a.swatch }" @click="look.accent = a.key">
                <TmIcon v-if="look.accent === a.key" :d="I.check" :size="14" :sw="3" />
              </button>
            </div>
          </details>
          <div class="bQA-9G_row">
            <div class="bQA-9G_rowInfo"><span class="bQA-9G_rowTitle">Cỡ chữ</span><span class="bQA-9G_rowSub">{{ sizeSub }}</span></div>
            <div class="bQA-9G_pillGroup" role="radiogroup" aria-label="Cỡ chữ">
              <button v-for="t in sizes" :key="t.k" type="button" role="radio" :aria-checked="look.fontSize === t.k" class="bQA-9G_pillBtn" :class="{ 'bQA-9G_pillBtnActive': look.fontSize === t.k }" @click="look.fontSize = t.k">{{ t.label }}</button>
            </div>
          </div>
          <div class="bQA-9G_row bQA-9G_rowSwitch">
            <div class="bQA-9G_rowInfo"><span class="bQA-9G_rowTitle">Nền giấy ấm khi đọc</span><span class="bQA-9G_rowSub">Tông giấy kem dịu mắt khi làm bài đọc dài Part 6–7</span></div>
            <button type="button" role="switch" :aria-checked="look.warmPaper" aria-label="Bật hoặc tắt nền giấy ấm khi đọc" class="bQA-9G_switch" :class="{ 'bQA-9G_switchOn': look.warmPaper }" @click="look.warmPaper = !look.warmPaper">
              <span class="bQA-9G_switchKnob" />
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- Tài khoản -->
    <section v-else id="profile-account" class="VBdWPW_section">
      <div class="VBdWPW_sectionHead">
        <span class="VBdWPW_sectionIcon" aria-hidden="true"><TmIcon :d="I.shield" :size="22" /></span>
        <div>
          <h2 class="VBdWPW_sectionTitle">Quản trị tài khoản</h2>
          <p class="VBdWPW_sectionSub">Tên hiển thị và đăng xuất.</p>
        </div>
      </div>
      <form class="VBdWPW_card" @submit.prevent="save({ name })">
        <div class="VBdWPW_pair">
          <div class="VBdWPW_formGroup">
            <label for="profile-name" class="VBdWPW_formLabel">Tên hiển thị</label>
            <input id="profile-name" v-model="name" class="VBdWPW_dateInput" required maxlength="100" />
          </div>
          <div class="VBdWPW_formGroup">
            <label for="profile-email" class="VBdWPW_formLabel">Email</label>
            <input id="profile-email" :value="auth.user?.email" class="VBdWPW_dateInput" disabled />
          </div>
        </div>
        <p v-if="err" class="VBdWPW_fieldHint" style="color: var(--danger-text)">{{ err }}</p>
        <div class="VBdWPW_saveBtnRow">
          <button type="button" class="btn-secondary btn-sm" @click="logout"><TmIcon :d="I.logOut" :size="16" /> Đăng xuất</button>
          <button type="submit" class="btn-primary btn-sm" :disabled="saving">{{ saveLabel }}</button>
        </div>
      </form>
    </section>
  </div>
</template>
