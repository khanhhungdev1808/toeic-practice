<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { api } from '@/api/client'
import type { Test, Topic } from '@/api/types'
import TmIcon from '@/components/tm/TmIcon.vue'
import { quickSearchOpen as open } from '@/composables/useQuickSearch'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * "Thanh lệnh đa năng" (Ctrl/⌘ + K), markup và CSS theo module gốc _0KULLW_.
 * Danh sách mục chép theo trang gốc, chỉ giữ những chỗ app này có. Đề thi và chủ đề từ vựng
 * chỉ hiện khi đã gõ chữ (để lúc mới mở danh sách gọn như bản gốc), tải ở lần mở đầu tiên.
 */
interface Command { to: RouteLocationRaw; title: string; desc: string; tag: string; icon: string; group: string }

const router = useRouter()
const auth = useAuthStore()
const query = ref('')
const active = ref(0)
const input = ref<HTMLInputElement>()
const list = ref<HTMLElement>()
const tests = ref<Test[]>([])
const topics = ref<Topic[]>([])
let loaded = false

const GRAMMAR = 'Chuyên đề ngữ pháp'
const READING = 'Chuyên đề đọc hiểu'
const EXAM = 'Luyện thi & Đánh giá'
const TOOL = 'Công cụ học tập'
const NAVI = 'Điều hướng'

const cmd = (to: RouteLocationRaw, title: string, desc: string, tag: string, icon: string, group: string): Command => ({ to, title, desc, tag, icon, group })
/** Chuyên đề: mở thẳng màn luyện Part đã lọc theo dạng câu (giá trị phải khớp cột category) */
const topicCmd = (part: number, category: string, title: string, desc: string, tag: string) =>
  cmd({ path: `/luyen-tap/part/${part}`, query: { category } }, title, desc, tag, I.bookOpen, part === 5 ? GRAMMAR : READING)
const partCmd = (part: number, title: string, desc: string) =>
  cmd(`/luyen-tap/part/${part}`, `Part ${part}: ${title}`, desc, part <= 4 ? 'Nghe' : 'Đọc', part <= 4 ? I.headphones : I.bookOpen, EXAM)

const COMMANDS: Command[] = [
  topicCmd(5, 'Từ loại', 'Luyện Part 5: Từ loại (Word Form)', 'Nhận diện danh từ, động từ, tính từ, trạng từ', 'Word Form'),
  topicCmd(5, 'Thì động từ', 'Luyện Part 5: Thì & Thể động từ (Verb Tense)', 'Chủ động, bị động, hòa hợp chủ vị', 'Verb Tense'),
  topicCmd(5, 'Giới từ & liên từ', 'Luyện Part 5: Giới từ & Liên từ', 'Phân biệt liên từ phụ thuộc và giới từ', 'Prep & Conj'),
  topicCmd(5, 'Mệnh đề quan hệ', 'Luyện Part 5: Mệnh đề quan hệ', 'Who, Whom, Which, That, Whose và rút gọn', 'Relative'),
  topicCmd(5, 'Từ vựng công sở', 'Luyện Part 5: Từ vựng công sở', 'Từ vựng thương mại và ngữ cảnh doanh nghiệp', 'Business'),
  topicCmd(7, 'Inference', 'Luyện Part 7: Suy luận (Inference & Suggestion)', 'Chiến thuật tìm ý ẩn trong đoạn văn', 'Part 7'),
  topicCmd(7, 'Main Idea', 'Luyện Part 7: Ý chính & Mục đích bài đọc', 'Main Idea & Purpose questions', 'Part 7'),
  cmd('/de-thi', 'Thi thử', 'Full test 200 câu trong 120 phút, hoặc riêng từng Part', 'Thi thử', I.fileText, EXAM),
  cmd('/de-thi/kho', 'Kho đề', 'Mọi bộ đề, luyện riêng từng Part của một đề', 'Kho đề', I.ticket, EXAM),
  cmd('/lo-trinh', 'Lộ trình học', 'Nhiệm vụ mỗi ngày tới ngày thi', 'Lộ trình', I.map, EXAM),
  cmd('/try', 'Làm thử 5 câu', '5 câu Part 5, chấm và giải thích ngay', '5 câu', I.zap, EXAM),
  cmd('/luyen-tap/viet', 'Luyện viết', 'Viết câu theo tranh, trả lời email, bài luận', 'Viết', I.pencil, EXAM),
  partCmd(1, 'Mô tả tranh', 'Luyện nghe tranh và chép chính tả Dictation'),
  partCmd(2, 'Hỏi - đáp', 'Luyện phản xạ câu hỏi ngắn chuẩn ETS'),
  partCmd(3, 'Hội thoại ngắn', 'Đối thoại 2-3 người kèm lời thoại tương tác'),
  partCmd(4, 'Bài nói ngắn', 'Độc thoại thông báo, quảng cáo, tin nhắn thoại'),
  partCmd(5, 'Hoàn thành câu', 'Ngân hàng câu hỏi ngữ pháp & từ vựng'),
  partCmd(6, 'Hoàn thành đoạn văn', 'Điền từ và câu vào thư từ, email thương mại'),
  partCmd(7, 'Đọc hiểu', 'Luyện đọc đoạn đơn, đoạn đôi, đoạn ba theo pacing'),
  cmd('/ngan-hang', 'Ngân hàng Part 5', 'Lọc theo dạng câu và tìm kiếm trong kho câu hỏi', 'Ngân hàng', I.search, TOOL),
  cmd('/hoc/so-tay', 'Sổ tay câu sai', 'Ôn tập câu hỏi sai theo hộp Leitner', 'Notebook', I.notebook, TOOL),
  cmd('/hoc/meo-thi', 'Mẹo thi', 'Chiến thuật phòng thi, bẫy thường gặp và quy tắc vàng', 'Tips & Traps', I.tip, TOOL),
  cmd('/hoc/bai-hoc', 'Bài học theo Part', 'Mẹo, bẫy và câu thử cho từng Part 1-7', 'Lessons', I.lesson, TOOL),
  cmd('/hoc/ngu-phap', 'Ngữ pháp', 'Từ mất gốc tới Part 5, 6: bài từng bước theo chủ điểm', 'Grammar', I.grammar, TOOL),
  cmd('/hoc', 'Từ vựng hôm nay', 'Học lặp lại ngắt quãng theo 5 hộp Leitner', 'Vocab', I.vocab, TOOL),
  cmd('/hoc/flashcard', 'Flashcard', 'Lật thẻ kiểm tra nghĩa, phát âm và ví dụ', 'Flashcards', I.cards, TOOL),
  cmd('/hoc/quiz', 'Quiz từ vựng', 'Trắc nghiệm phản xạ từ vựng nhanh', 'Quiz', I.checkCircle, TOOL),
  cmd('/hoc/ban-tu', 'Bắn từ vựng', 'Mini-game gõ đúng từ trước khi nó chạm đất', 'Game', I.target, TOOL),
  cmd('/hoc/tra-tu', 'Tra từ', 'Tìm nghĩa trong kho từ vựng theo chủ đề', 'Từ điển', I.book, TOOL),
  cmd('/tien-do', 'Tiến độ', 'Điểm dự đoán, điểm mạnh và điểm yếu theo từng Part', 'Stats', I.trophy, TOOL),
  cmd('/hom-nay', 'Hôm nay', 'Mục tiêu hôm nay, trạm đề thi và chuỗi học tập', 'Home', I.home, NAVI),
  cmd('/luyen-tap', 'Luyện tập', 'Luyện từng Part theo chuyên đề', 'Luyện tập', I.flag, NAVI),
  cmd('/tai-khoan', 'Tài khoản', 'Mục tiêu, ngày thi và cài đặt', 'Tài khoản', I.user, NAVI),
  cmd({ path: '/tai-khoan', hash: '#giao-dien' }, 'Cài đặt giao diện & chủ đề', 'Chế độ sáng/tối, màu chủ đạo, cỡ chữ', 'Giao diện', I.palette, 'Cài đặt cá nhân'),
]

const ADMIN_COMMANDS: Command[] = [
  cmd('/admin', 'Tổng quan', 'Người học, hoạt động và nội dung còn thiếu', 'Quản trị', I.home, NAVI),
  cmd('/admin/nguoi-dung', 'Người dùng', 'Tiến độ, khóa tài khoản, đặt lại mật khẩu', 'Quản trị', I.user, NAVI),
  cmd('/admin/cau-hoi', 'Câu hỏi', 'Thêm, sửa, xóa câu hỏi', 'Quản trị', I.help, NAVI),
  cmd('/admin/cau-hoi/new', 'Thêm câu hỏi', 'Tạo câu mới, kèm audio và ảnh', 'Quản trị', I.plus, NAVI),
  cmd('/admin/tu-vung', 'Từ vựng', 'Chủ đề, từ và nhập CSV', 'Quản trị', I.vocab, NAVI),
  cmd('/admin/chat-luong', 'Chất lượng', 'Báo lỗi và câu đáng ngờ', 'Quản trị', I.flag, NAVI),
  cmd('/admin/de-thi', 'Đề thi', 'Thêm, sửa, ẩn đề', 'Quản trị', I.fileText, NAVI),
  cmd('/tai-khoan', 'Tài khoản', 'Giao diện, tên hiển thị, đăng xuất', 'Tài khoản', I.user, NAVI),
]

/** Bỏ dấu tiếng Việt để gõ "de thi" vẫn ra "Đề thi" */
const plain = (s: string) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase()

const results = computed(() => {
  const q = plain(query.value.trim())
  const match = (c: Command) => plain(`${c.title} ${c.desc} ${c.group} ${c.tag}`).includes(q)
  if (auth.isAdmin) return ADMIN_COMMANDS.filter(match)
  if (!q) return COMMANDS
  const extra = [
    ...tests.value.map((t) => cmd(`/de-thi/${t.slug}`, t.title, `${t.questions_count ?? 0} câu · ${t.duration_minutes} phút`, 'Đề thi', I.fileText, EXAM)),
    ...topics.value.map((t) => cmd({ path: '/hoc/tra-tu', query: { topic: t.slug } }, t.name, `${t.words_count} từ vựng`, 'Chủ đề', I.vocab, TOOL)),
  ]
  return [...COMMANDS, ...extra].filter(match)
})
watch(query, () => (active.value = 0))
watch(active, async () => {
  await nextTick()
  list.value?.querySelector(`[data-index="${active.value}"]`)?.scrollIntoView({ block: 'nearest' })
})

watch(open, async (v) => {
  if (!v) return
  query.value = ''
  active.value = 0
  await nextTick()
  input.value?.focus()
  if (!loaded && !auth.isAdmin) {
    loaded = true
    try {
      const [t, tp] = await Promise.all([api.get('/tests'), api.get('/topics')])
      tests.value = t.data.data
      topics.value = tp.data.data
    } catch {
      loaded = false // lỗi mạng: lần mở sau tải lại
    }
  }
})

function go(i = active.value) {
  const r = results.value[i]
  if (!r) return
  open.value = false
  router.push(r.to)
}
function move(step: number) {
  const n = results.value.length
  if (n) active.value = (active.value + step + n) % n
}
function onKey(e: KeyboardEvent) {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault()
    open.value = !open.value
  } else if (e.key === 'Escape') open.value = false
}
onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKey)
  open.value = false
})
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="_0KULLW_backdrop" @click.self="open = false">
      <div class="_0KULLW_modal" role="dialog" aria-modal="true" aria-label="Thanh lệnh">
        <div class="_0KULLW_searchHeader">
          <div class="_0KULLW_searchIcon"><TmIcon :d="I.search" :size="20" /></div>
          <input
            ref="input" v-model="query" type="text" class="_0KULLW_searchInput" placeholder="Tìm chuyên đề, bài thi, từ vựng hoặc công cụ..."
            @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()"
          />
          <span class="_0KULLW_escBadge">ESC</span>
        </div>
        <div ref="list" class="_0KULLW_resultsList">
          <div
            v-for="(r, i) in results" :key="r.title" :data-index="i" class="_0KULLW_item" :class="{ _0KULLW_itemActive: i === active }"
            @mousemove="active = i" @click="go(i)"
          >
            <div class="_0KULLW_itemLeft">
              <div class="_0KULLW_itemIcon"><TmIcon :d="r.icon" :size="18" /></div>
              <div class="_0KULLW_itemText"><span class="_0KULLW_itemTitle">{{ r.title }}</span><span class="_0KULLW_itemDesc">{{ r.desc }}</span></div>
            </div>
            <span class="_0KULLW_itemTag">{{ r.tag }}</span>
          </div>
          <div v-if="!results.length" class="_0KULLW_emptyState">Không tìm thấy lệnh hoặc chuyên đề phù hợp với "{{ query }}".</div>
        </div>
        <div class="_0KULLW_footer">
          <div class="_0KULLW_footerHints">
            <span class="_0KULLW_hintItem"><kbd class="_0KULLW_hintKey">↑</kbd><kbd class="_0KULLW_hintKey">↓</kbd> di chuyển</span>
            <span class="_0KULLW_hintItem"><kbd class="_0KULLW_hintKey">↵</kbd> chọn</span>
            <span class="_0KULLW_hintItem"><kbd class="_0KULLW_hintKey">ESC</kbd> đóng</span>
          </div>
          <span>Thanh lệnh đa năng</span>
        </div>
      </div>
    </div>
  </Teleport>
</template>
