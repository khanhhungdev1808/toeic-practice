<script setup lang="ts">
import { ArrowRight, Check, LogOut, Target, User, Wrench } from 'lucide-vue-next'
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api, errorMessage } from '@/api/client'
import type { Stats } from '@/api/types'
import { SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const tab = ref<'goal' | 'account'>('goal')
const stats = ref<Stats | null>(null)
const goal = reactive({
  target_score: auth.user?.target_score ?? 650,
  daily_minutes: auth.user?.daily_minutes ?? 30,
  exam_date: auth.user?.exam_date ?? '',
})
const name = ref(auth.user?.name ?? '')
const saving = ref(false)
const saved = ref(false)
const err = ref<string | null>(null)

onMounted(async () => { stats.value = (await api.get('/me/stats')).data })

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

async function logout() {
  await auth.logout()
  router.push('/')
}
const today = new Date().toISOString().slice(0, 10)
</script>

<template>
  <!-- Thẻ hồ sơ -->
  <section class="relative overflow-hidden rounded-[2rem] border border-border bg-white">
    <img :src="SCENES.khueVan.img" alt="" class="absolute inset-y-0 right-0 hidden h-full w-[45%] object-cover [mask-image:linear-gradient(to_right,transparent,#000_35%)] md:block" />
    <span class="absolute top-5 right-6 hidden rounded-lg bg-white/95 px-3 py-1.5 text-sm font-extrabold tracking-widest text-fg shadow md:block">KHUÊ VĂN CÁC · HÀ NỘI</span>
    <div class="relative flex flex-wrap items-center gap-6 p-8">
      <span class="grid size-24 place-items-center rounded-full border-4 border-white bg-gold text-4xl font-extrabold text-teal-deep shadow-lg">{{ auth.user?.name.charAt(0).toUpperCase() }}</span>
      <div>
        <p class="eyebrow">{{ auth.isAdmin ? 'Quản trị viên' : 'Học viên' }}</p>
        <h1 class="text-4xl font-extrabold tracking-tight md:text-5xl">{{ auth.user?.name }}</h1>
        <p class="mt-1 text-fg2">{{ auth.user?.email }}</p>
      </div>
    </div>
    <div class="airmail relative h-1.5" />
    <div class="relative flex flex-wrap items-center justify-between gap-3 px-8 py-4 text-fg2">
      <p>Tiến độ được lưu trên máy chủ, đăng nhập máy khác vẫn còn.</p>
      <div class="flex gap-2">
        <RouterLink v-if="auth.isAdmin" to="/admin" class="btn-pill"><Wrench class="size-4" /> Quản trị</RouterLink>
        <button class="btn-pill !text-rose-700" @click="logout"><LogOut class="size-4" /> Đăng xuất</button>
      </div>
    </div>
  </section>

  <div class="mt-6 grid grid-cols-2 gap-1 rounded-3xl border border-border bg-white p-1.5">
    <button v-for="t in [{ k: 'goal', l: 'Mục tiêu', i: Target }, { k: 'account', l: 'Tài khoản', i: User }] as const" :key="t.k"
      class="flex items-center justify-center gap-2 rounded-2xl py-3 text-lg font-semibold transition"
      :class="tab === t.k ? 'bg-brand-50 text-brand-700 shadow-[inset_0_-3px_0_#0f766e]' : 'text-fg2 hover:text-fg'" @click="tab = t.k">
      <component :is="t.i" class="size-5" />{{ t.l }}
    </button>
  </div>

  <div v-if="tab === 'goal'" class="mt-6">
    <div class="mb-5 flex items-center gap-4">
      <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-700"><Target class="size-6" /></span>
      <div><p class="text-2xl font-bold">Mục tiêu của bạn</p><p class="text-fg2">Trang Hôm nay sẽ gợi ý bài theo mục tiêu này.</p></div>
    </div>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
      <form class="panel space-y-5 p-6 sm:p-7" @submit.prevent="saveGoal">
        <div class="grid gap-5 sm:grid-cols-2">
          <label><span class="mb-2 block font-bold">Mục tiêu điểm số</span>
            <select v-model.number="goal.target_score" class="field bg-sunken"><option v-for="s in [450, 550, 650, 750, 850, 990]" :key="s" :value="s">{{ s }}+</option></select>
          </label>
          <label><span class="mb-2 block font-bold">Phút mỗi ngày</span>
            <select v-model.number="goal.daily_minutes" class="field bg-sunken"><option v-for="m in [15, 30, 45, 60, 90]" :key="m" :value="m">{{ m }} phút</option></select>
          </label>
        </div>
        <label class="block"><span class="mb-2 block font-bold">Ngày thi dự kiến</span>
          <input v-model="goal.exam_date" type="date" :min="today" class="field bg-sunken" />
          <span class="mt-1.5 block text-sm text-fg2">Có thể bổ sung sau. Từ 60 phút/ngày, lộ trình sẽ gợi ý làm full test.</span>
        </label>
        <p v-if="err" class="rounded-xl bg-rose-50 px-4 py-2 text-rose-700">{{ err }}</p>
        <div class="flex items-center justify-between border-t border-border pt-5">
          <span class="text-fg2">Mục tiêu {{ goal.target_score }}+</span>
          <button class="btn-teal" :disabled="saving"><Check v-if="saved" class="size-5" />{{ saved ? 'Đã lưu' : saving ? 'Đang lưu…' : 'Lưu thay đổi' }}</button>
        </div>
      </form>
      <div class="rounded-[2rem] border border-border bg-gradient-to-br from-brand-50 to-white p-7">
        <p class="eyebrow">Điểm dự đoán hiện tại</p>
        <template v-if="stats?.latest_score">
          <p class="mt-3 text-6xl font-extrabold text-brand-700">{{ stats.latest_score }}</p>
          <p class="mt-2 text-fg2">Theo đề full gần nhất · {{ stats.latest_score >= goal.target_score ? 'đã đạt mục tiêu 🎉' : `còn ${goal.target_score - stats.latest_score} điểm tới mục tiêu` }}</p>
        </template>
        <template v-else>
          <p class="mt-3 text-3xl font-bold">Bạn đang ở mức nào?</p>
          <p class="mt-2 text-fg2">Làm một đề full 200 câu để biết còn cách mục tiêu {{ goal.target_score }}+ bao xa.</p>
        </template>
        <RouterLink to="/de-thi" class="btn-ghost mt-6">Làm đề thi thử <ArrowRight class="size-5" /></RouterLink>
      </div>
    </div>
  </div>

  <form v-else class="panel mt-6 max-w-2xl space-y-5 p-6 sm:p-7" @submit.prevent="save({ name })">
    <label class="block"><span class="mb-2 block font-bold">Tên hiển thị</span><input v-model="name" class="field bg-sunken" required maxlength="100" /></label>
    <label class="block"><span class="mb-2 block font-bold">Email</span><input :value="auth.user?.email" class="field bg-sunken text-fg2" disabled /></label>
    <p v-if="err" class="rounded-xl bg-rose-50 px-4 py-2 text-rose-700">{{ err }}</p>
    <div class="flex justify-end border-t border-border pt-5">
      <button class="btn-teal" :disabled="saving"><Check v-if="saved" class="size-5" />{{ saved ? 'Đã lưu' : 'Lưu thay đổi' }}</button>
    </div>
  </form>
</template>
