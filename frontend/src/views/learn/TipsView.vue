<script setup lang="ts">
import TourButton from '@/components/tour/TourButton.vue'
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { api } from '@/api/client'
import type { Paginated, QuestionDetail } from '@/api/types'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { catLabel } from '@/lib/categories'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'
import LearnTabs from './LearnTabs.vue'

/**
 * Markup NxOAia_* (trang /tips gốc), khối kiểm tra nhanh _49Y9Jq_* và phần chi tiết waiCHq_*.
 * Mẹo thi: mỗi câu trong kho đề có "mẹo giải nhanh". Trang này gom các mẹo đó theo Part,
 * cho tìm kiếm, lưu mẹo (server khi đăng nhập, localStorage khi là khách) và mở lại câu gốc để thử.
 */
const part = ref<number | 'saved' | null>(null)
const search = ref('')
const tips = ref<QuestionDetail[]>([])
const today = ref<QuestionDetail[]>([])
const counts = ref<Record<number, number>>({})
const total = ref(0)
const page = ref(1)
const lastPage = ref(1)
const loading = ref(false)
const open = ref<number | null>(null)
const tried = ref<Record<number, string>>({})
const more = ref<number | null>(null)
/** Kết quả "Kiểm tra 10s" lưu trên máy: đúng -> vững, sai -> cần ôn */
/*
 * Mẹo đã lưu và kết quả kiểm tra: khách lưu ở localStorage; đã đăng nhập thì lưu ở server (/me/tips)
 * để đổi máy vẫn còn. Lần đầu đăng nhập, dữ liệu cũ trên máy được đẩy lên server rồi xoá.
 */
const auth = useAuthStore()
const results = ref<Record<number, 'verified' | 'needs_review'>>(JSON.parse(localStorage.getItem('tip_results') ?? '{}'))
const saved = ref<number[]>(JSON.parse(localStorage.getItem('saved_tips') ?? '[]'))
watch([results, saved], () => {
  if (auth.isLoggedIn) return
  localStorage.setItem('tip_results', JSON.stringify(results.value))
  localStorage.setItem('saved_tips', JSON.stringify(saved.value))
}, { deep: true })

async function syncTips() {
  if (!auth.isLoggedIn) return
  const local = { saved: [...saved.value], results: { ...results.value } }
  const ids = new Set([...local.saved, ...Object.keys(local.results).map(Number)])
  await Promise.all([...ids].map((id) => api.put(`/me/tips/${id}`, {
    ...(local.saved.includes(id) ? { saved: true } : {}),
    ...(local.results[id] ? { result: local.results[id] } : {}),
  }).catch(() => null)))
  localStorage.removeItem('tip_results')
  localStorage.removeItem('saved_tips')
  const { data } = await api.get('/me/tips')
  saved.value = data.saved
  results.value = data.results
}
const saveTip = (id: number, body: { saved?: boolean; result?: string }) => {
  if (auth.isLoggedIn) api.put(`/me/tips/${id}`, body).catch(() => null)
}

async function load(reset = true) {
  if (reset) page.value = 1
  loading.value = true
  if (part.value === 'saved') {
    // mẹo đã lưu: tải từng câu theo id
    const list = await Promise.all(saved.value.map((id) => api.get(`/questions/${id}`).then((r) => r.data.data).catch(() => null)))
    tips.value = list.filter(Boolean)
    lastPage.value = 1
  } else {
    const { data } = await api.get<Paginated<QuestionDetail>>('/questions', {
      params: { has_tip: 1, part: part.value || undefined, search: search.value || undefined, page: page.value, per_page: 12 },
    })
    tips.value = reset ? data.data : [...tips.value, ...data.data]
    lastPage.value = data.meta.last_page
    if (!part.value && !search.value) total.value = data.meta.total
  }
  loading.value = false
}

onMounted(async () => {
  await syncTips().catch(() => null)
  load()
  today.value = (await api.get('/questions', { params: { has_tip: 1, random: 1, per_page: 3 } })).data.data
  // đếm số mẹo từng Part cho các ô lọc
  const res = await Promise.all([1, 2, 3, 4, 5, 6, 7].map((p) => api.get('/questions', { params: { has_tip: 1, part: p, per_page: 1 } })))
  res.forEach((r, i) => (counts.value[i + 1] = r.data.meta.total))
})
watch(part, () => load())
let debounce: number | undefined
watch(search, () => { clearTimeout(debounce); debounce = window.setTimeout(() => load(), 350) })

function toggleSave(id: number) {
  const on = !saved.value.includes(id)
  saved.value = on ? [...saved.value, id] : saved.value.filter((x) => x !== id)
  saveTip(id, { saved: on })
}
/** Câu đầu tiên của mẹo làm tiêu đề, phần còn lại làm nội dung */
function split(tip: string | null) {
  const t = (tip ?? '').trim()
  const m = t.match(/^(.{20,110}?[.:!?])\s+(.*)$/s)
  return m ? { title: m[1]!.replace(/[.:]$/, ''), body: m[2]! } : { title: t, body: '' }
}

function check(t: QuestionDetail, label: string) {
  if (tried.value[t.id]) return
  tried.value[t.id] = label
  results.value[t.id] = label === t.answer ? 'verified' : 'needs_review'
  saveTip(t.id, { result: results.value[t.id] })
}
const STATUS = { new: 'Chưa học', verified: 'Vững thực chiến', needs_review: 'Cần ôn lại' } as const
const statusOf = (id: number) => results.value[id] ?? 'new'
const audioOf = (t: QuestionDetail) => t.audio_url || t.group?.audio_url || null
let player: HTMLAudioElement | null = null
const playing = ref<number | null>(null)
function play(t: QuestionDetail) {
  player?.pause()
  if (playing.value === t.id) return void (playing.value = null)
  player = new Audio(audioOf(t)!)
  player.onended = () => (playing.value = null)
  player.play().catch(() => {})
  playing.value = t.id
}
onBeforeUnmount(() => player?.pause())
</script>

<template>
  <LearnTabs />
  <div class="NxOAia_container">
    <header class="NxOAia_head">
      <div class="NxOAia_headText">
        <span class="NxOAia_edition">Văn Miếu · Hà Nội</span>
        <h1 class="NxOAia_title">Mẹo thi</h1>
        <p class="NxOAia_subtitle">{{ total.toLocaleString('vi-VN') }} mẹo cho 7 Part · rút từ câu thật trong kho đề</p>
      </div>
      <div class="NxOAia_headActions">
        <TourButton tour="tips" class="s2VTia_launch" />
        <RouterLink class="NxOAia_drillBtn" to="/try"><TmIcon :d="I.bookOpen" /> Kiểm tra 5 câu</RouterLink>
        <button type="button" class="NxOAia_pdfBtn" @click="part = 'saved'"><TmIcon :d="I.bookmark" /> Mẹo đã lưu ({{ saved.length }})</button>
      </div>
    </header>

    <section class="NxOAia_toolbar" aria-label="Bộ lọc mẹo">
      <label class="NxOAia_search">
        <TmIcon :d="I.search" />
        <input v-model="search" type="search" placeholder="Tìm mẹo hoặc bẫy đề…" aria-label="Tìm mẹo" />
      </label>
      <div class="NxOAia_parts" role="group" aria-label="Chọn phần thi">
        <button v-for="p in [null, 1, 2, 3, 4, 5, 6, 7]" :key="String(p)" type="button" :aria-pressed="part === p" @click="part = p">
          {{ p ? `Part ${p}` : 'Tất cả' }} <small>{{ p ? counts[p] ?? '…' : total }}</small>
        </button>
        <button type="button" :aria-pressed="part === 'saved'" @click="part = 'saved'">Đã lưu <small>{{ saved.length }}</small></button>
      </div>
    </section>

    <section v-if="today.length && part !== 'saved'" class="NxOAia_priorityStrip" aria-label="Ưu tiên kiểm tra cho bạn">
      <LogoMark :size="36" />
      <details class="NxOAia_priorityDetails">
        <summary>Mẹo nên ôn hôm nay <TmIcon :d="I.chevronDown" /></summary>
        <div class="NxOAia_priorityGrid">
          <div v-for="t in today" :key="t.id" class="NxOAia_priorityCard">
            <div class="NxOAia_priorityMeta">
              <span class="NxOAia_priorityReason">{{ t.level ? `Band ${t.level}+` : catLabel(t.category) }}</span>
              <span class="NxOAia_priorityPart">Part {{ t.part }}</span>
            </div>
            <p class="NxOAia_priorityTitle">{{ split(t.tip).title }}</p>
            <a class="NxOAia_priorityBtn" :href="`#tip-card-${t.id}`" @click="tips.some((x) => x.id === t.id) || tips.unshift(t); open = t.id"><TmIcon :d="I.bookOpen" /><span>Kiểm tra 10s</span></a>
          </div>
        </div>
      </details>
    </section>

    <div class="NxOAia_tipsGrid" :style="{ opacity: loading ? 0.6 : 1 }">
      <article v-for="t in tips" :id="`tip-card-${t.id}`" :key="t.id" class="NxOAia_tipCard" :class="{ NxOAia_verifiedCard: statusOf(t.id) === 'verified' }" :data-status="statusOf(t.id)">
        <div class="NxOAia_badgeRow">
          <span class="NxOAia_partBadge">Part {{ t.part }}</span>
          <span v-if="t.category" class="NxOAia_typeBadge" data-type="trap">{{ catLabel(t.category) }}</span>
          <span v-if="t.level" class="NxOAia_bandBadge">{{ t.level }}+</span>
          <span class="NxOAia_badgeRight">
            <span class="NxOAia_statusTag" :data-status="statusOf(t.id)"><span>{{ STATUS[statusOf(t.id)] }}</span></span>
            <button type="button" class="NxOAia_iconActionBtn" :class="{ NxOAia_bookmarked: saved.includes(t.id) }" :aria-pressed="saved.includes(t.id)" title="Lưu mẹo để ôn lại" aria-label="Lưu mẹo để ôn lại" @click="toggleSave(t.id)"><TmIcon :d="I.bookmark" /></button>
          </span>
        </div>
        <h2 class="NxOAia_tipTitle">{{ split(t.tip).title }}</h2>
        <p v-if="split(t.tip).body" class="NxOAia_shortSummary">{{ split(t.tip).body }}</p>

        <!-- Kiểm tra nhanh: làm lại chính câu gốc của mẹo -->
        <div v-if="open === t.id" class="NxOAia_inlineCheckWrap">
          <section class="_49Y9Jq_box" :class="{ _49Y9Jq_boxSolved: tried[t.id] === t.answer }" aria-label="Kiểm tra nhanh 10 giây">
            <div class="_49Y9Jq_head">
              <span class="_49Y9Jq_badge"><TmIcon :d="I.bookOpen" /><span>Kiểm tra 10 giây</span></span>
              <button v-if="audioOf(t)" type="button" class="_49Y9Jq_audioBtn" :class="{ _49Y9Jq_audioBtnOn: playing === t.id }" @click="play(t)"><TmIcon :d="I.volume" /><span>{{ playing === t.id ? 'Đang phát...' : 'Nghe câu gốc' }}</span></button>
            </div>
            <p v-if="t.group?.passage" class="_49Y9Jq_passage" style="white-space: pre-line">{{ t.group.passage }}</p>
            <p class="_49Y9Jq_question">{{ t.stem || 'Chọn đáp án đúng.' }}</p>
            <div class="_49Y9Jq_optionList" role="group" aria-label="Chọn đáp án kiểm tra nhanh">
              <button v-for="c in t.choices" :key="c.label" type="button" class="_49Y9Jq_optBtn" :disabled="!!tried[t.id]"
                :class="{ _49Y9Jq_optRight: tried[t.id] && c.label === t.answer, _49Y9Jq_optWrong: tried[t.id] === c.label && c.label !== t.answer }" @click="check(t, c.label)">
                <span class="_49Y9Jq_optKey">{{ c.label }}</span>
                <span class="_49Y9Jq_optBody"><strong>{{ c.text || `Đáp án ${c.label}` }}</strong></span>
              </button>
            </div>
            <div v-if="tried[t.id]" :class="tried[t.id] === t.answer ? '_49Y9Jq_fbRight' : '_49Y9Jq_fbWrong'">
              <TmIcon :d="tried[t.id] === t.answer ? I.checkCircle : I.alertCircle" />
              <div :class="tried[t.id] === t.answer ? '_49Y9Jq_fbRightBody' : '_49Y9Jq_fbWrongBody'">
                <p><strong>{{ tried[t.id] === t.answer ? 'Chính xác, bạn đã áp dụng được mẹo.' : `Chưa đúng, đáp án là ${t.answer}.` }}</strong></p>
                <p v-if="t.explanation">{{ t.explanation }}</p>
              </div>
            </div>
          </section>
        </div>

        <!-- Chi tiết: lời giải, bản dịch -->
        <div v-if="more === t.id" class="NxOAia_details">
          <div class="waiCHq_body">
            <div class="waiCHq_formulaBox" role="note" aria-label="Mẹo">
              <div class="waiCHq_formulaLabel"><TmIcon :d="I.zap" /><span>Mẹo chốt</span></div>
              <p class="waiCHq_prose">{{ t.tip }}</p>
            </div>
            <p v-if="t.explanation" class="waiCHq_prose">{{ t.explanation }}</p>
            <div v-if="t.translation" class="waiCHq_examplesStack">
              <div class="waiCHq_exampleCard">
                <div class="waiCHq_exampleHead"><span class="waiCHq_exampleTitle">Bản dịch</span></div>
                <p class="waiCHq_exContext"><span>{{ t.translation }}</span></p>
              </div>
            </div>
          </div>
        </div>

        <div class="NxOAia_cardBottom">
          <button type="button" class="NxOAia_verifyBtn" :class="{ NxOAia_verifyBtnOpen: open === t.id }" :aria-expanded="open === t.id" @click="open = open === t.id ? null : t.id">
            <TmIcon :d="I.bookOpen" /><span>{{ open === t.id ? 'Ẩn kiểm tra' : 'Kiểm tra 10s' }}</span>
          </button>
          <button type="button" class="NxOAia_moreBtn" :aria-expanded="more === t.id" @click="more = more === t.id ? null : t.id">
            <span>{{ more === t.id ? 'Thu gọn' : 'Chi tiết' }}</span><TmIcon :d="I.chevronDown" />
          </button>
          <RouterLink class="NxOAia_practiceLink" :to="{ path: `/luyen-tap/part/${t.part}`, query: t.category ? { category: t.category } : {} }">Luyện dạng này <TmIcon :d="I.arrowRight" /></RouterLink>
        </div>
      </article>
    </div>
    <div v-if="!tips.length && !loading" class="NxOAia_emptyState">
      <p class="NxOAia_emptyTitle">{{ part === 'saved' ? 'Bạn chưa lưu mẹo nào' : 'Không tìm thấy mẹo nào' }}</p>
      <p>{{ part === 'saved' ? 'Bấm biểu tượng dấu trang trên thẻ mẹo để lưu.' : 'Thử từ khoá khác hoặc chọn Part khác.' }}</p>
    </div>
    <div v-if="page < lastPage" class="NxOAia_loadMoreRow"><button type="button" class="btn-secondary" :disabled="loading" @click="page++; load(false)">Xem thêm mẹo</button></div>
  </div>
</template>
