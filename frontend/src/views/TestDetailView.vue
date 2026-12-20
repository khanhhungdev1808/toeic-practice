<script setup lang="ts">
import { ArrowLeft, ArrowRight, Clock, Headphones, BookOpen, Info, ListChecks } from 'lucide-vue-next'
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api/client'
import type { Test } from '@/api/types'
import LoadingState from '@/components/LoadingState.vue'
import SceneHero from '@/components/ui/SceneHero.vue'
import { useAsync } from '@/composables/useAsync'
import { partInfo, SCENES } from '@/lib/places'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()
const test = ref<Test | null>(null)

const { loading, error, run } = useAsync(async () => {
  test.value = (await api.get(`/tests/${route.params.slug}`)).data.data
  document.title = `${test.value!.title} | TOEIC Practice`
})
onMounted(run)

const parts = computed(() => Object.entries(test.value?.parts ?? {}).map(([p, n]) => ({ ...partInfo(Number(p)), count: n })))
const listening = computed(() => parts.value.filter((p) => p.skill === 'listening').reduce((s, p) => s + p.count, 0))
const reading = computed(() => parts.value.filter((p) => p.skill === 'reading').reduce((s, p) => s + p.count, 0))
</script>

<template>
  <RouterLink to="/de-thi" class="mb-4 inline-flex items-center gap-1.5 font-semibold text-fg2 hover:text-fg"><ArrowLeft class="size-4" /> Tất cả đề</RouterLink>
  <LoadingState :loading="loading" :error="error">
    <template v-if="test">
      <SceneHero variant="postcard" :img="SCENES.khueVan.img" place="Phòng thi" min-h="280px">
        <p class="flex items-center gap-2 font-bold text-brand-700"><Clock class="size-4" /> {{ test.duration_minutes }} phút · {{ test.questions_count }} câu</p>
        <h1 class="mt-3 text-4xl font-extrabold tracking-tight md:text-5xl">{{ test.title }}</h1>
        <p v-if="test.description" class="mt-3 text-lg text-fg2">{{ test.description }}</p>
        <div class="mt-6">
          <RouterLink v-if="auth.isLoggedIn" :to="`/thi/${test.slug}`" class="btn-teal py-4 text-lg">Bắt đầu làm bài <ArrowRight class="size-5" /></RouterLink>
          <RouterLink v-else :to="{ name: 'login', query: { redirect: `/thi/${test.slug}` } }" class="btn-teal py-4 text-lg">Đăng nhập để làm bài <ArrowRight class="size-5" /></RouterLink>
        </div>
      </SceneHero>

      <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <section class="panel p-6 sm:p-7">
          <h2 class="mb-2 flex items-center gap-2 text-2xl font-bold"><ListChecks class="size-6 text-brand-600" /> Cấu trúc đề</h2>
          <div class="divide-y divide-border">
            <div v-for="p in parts" :key="p.part" class="flex items-center gap-4 py-3.5">
              <div class="stamp h-14 w-20 shrink-0"><img :src="p.img" alt="" class="size-full rounded-sm object-cover" /></div>
              <div class="flex-1">
                <p class="font-semibold" :class="p.skill === 'listening' ? 'text-brand-700' : 'text-accent-dark'">Part {{ p.part }} · {{ p.place }}</p>
                <p class="text-lg font-bold">{{ p.name }}</p>
              </div>
              <p class="text-lg font-bold">{{ p.count }} <span class="text-base font-normal text-fg2">câu</span></p>
            </div>
          </div>
        </section>
        <aside class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div class="panel p-5"><Headphones class="size-6 text-brand-600" /><p class="mt-2 text-3xl font-extrabold">{{ listening }}</p><p class="text-fg2">câu Nghe</p></div>
            <div class="panel p-5"><BookOpen class="size-6 text-accent-dark" /><p class="mt-2 text-3xl font-extrabold">{{ reading }}</p><p class="text-fg2">câu Đọc</p></div>
          </div>
          <div class="rounded-3xl border border-border bg-paper p-6">
            <p class="mb-3 flex items-center gap-2 font-bold"><Info class="size-5 text-brand-600" /> Lưu ý trước khi thi</p>
            <ul class="list-disc space-y-2 pl-5 text-fg2">
              <li>Đồng hồ chạy từ lúc vào phòng thi, hết giờ bài tự nộp.</li>
              <li>Đáp án lưu tạm trên trình duyệt, lỡ tải lại trang vẫn làm tiếp được.</li>
              <li>Phím tắt: A–D để chọn, ← → để chuyển câu.</li>
              <li>Điểm quy đổi là <b>ước tính</b> theo tỉ lệ câu đúng.</li>
            </ul>
          </div>
          <p v-if="test.best_score" class="panel p-5 text-center">Điểm cao nhất của bạn: <b class="text-2xl text-brand-700">{{ test.best_score }}</b></p>
        </aside>
      </div>
    </template>
  </LoadingState>
</template>
