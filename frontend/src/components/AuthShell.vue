<script setup lang="ts">
import { useRouter } from 'vue-router'
import HaLongScene from '@/components/HaLongScene.vue'
import LogoMark from '@/components/LogoMark.vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { I } from '@/lib/tmIcons'

/**
 * Khung chung cho Đăng nhập / Đăng ký, dựng theo markup "vé khởi hành" của trang gốc
 * (`WjAWKq_*` cho tấm vé, `aydn6q_*` cho phần form). Trang gốc chỉ có nút Google,
 * ở đây thay bằng form email + mật khẩu (Sanctum) nên có thêm vài style nhỏ cho ô nhập.
 */
defineProps<{ eyebrow: string; title: string; subtitle: string }>()
const router = useRouter()

const benefits = ['Lưu tiến độ và ôn câu sai trong Sổ tay.', 'Luyện Part 1–7 và thi thử có chấm điểm.', 'Theo dõi tỉ lệ đúng theo từng Part.']

function back() {
  // Mở thẳng trang đăng nhập (không có lịch sử) thì quay về trang chủ
  if (window.history.state?.back) router.back()
  else router.push('/')
}
</script>

<template>
  <main>
    <div class="WjAWKq_page">
      <div class="WjAWKq_ticket">
        <div class="WjAWKq_cover">
          <HaLongScene poster>
            <div class="WjAWKq_caption" aria-hidden="true">
              <div><TmIcon :d="I.ticket" :size="19" /> Vé khởi hành</div>
              <strong>Học TOEIC.<br /><em>Đi khắp Việt Nam.</em></strong>
            </div>
            <svg viewBox="0 0 360 82" class="WjAWKq_flight" aria-hidden="true"><path class="WjAWKq_trail" d="M12 57 C78 15 177 79 217 47 C254 16 198 3 203 35 C210 77 293 45 334 23" pathLength="1" stroke-dasharray="1" stroke="currentColor" stroke-width="1.1" opacity=".45" fill="none" /><g class="WjAWKq_plane"><path d="M-14-12 19 0-14 12l5-12Z" fill="#fffcdf" stroke="#106457" stroke-linejoin="round" /><path d="M-9 0 19 0-14 12Z" fill="#e9b34c" stroke="#106457" stroke-linejoin="round" /><path d="M-9 0-9 7 19 0Z" fill="#f78342" stroke="#106457" stroke-linejoin="round" /></g></svg>
            <div class="WjAWKq_seal" aria-hidden="true">
              <span>Hạ Long</span>
              <svg width="58" height="38" viewBox="0 0 72 44" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"><path d="M36 38C23 26 29 11 36 3c7 8 13 23 0 35ZM36 38C16 39 6 28 2 19l12 1m22 18c20 1 30-10 34-19l-12 1" /><path d="M36 38C22 36 13 26 12 10c8 2 13 6 16 10m8 18c14-2 23-12 24-28-8 2-13 6-16 10M17 42h38" /></svg>
              <span>Việt Nam</span>
            </div>
          </HaLongScene>
        </div>

        <div class="WjAWKq_sheet">
          <div class="WjAWKq_letterhead">
            <RouterLink to="/" class="WjAWKq_brand"><LogoMark :size="34" /><span>TOEIC <small>Practice</small></span></RouterLink>
            <span class="WjAWKq_postmark" aria-hidden="true" />
          </div>
          <div class="aydn6q_panel">
            <div class="aydn6q_cardNav">
              <span>{{ eyebrow }}</span>
              <button type="button" class="aydn6q_backBtn" title="Quay lại" @click="back"><TmIcon :d="I.arrowLeft" /><span>Quay lại</span></button>
            </div>
            <div>
              <h1>{{ title }}</h1>
              <p class="aydn6q_subtitle">{{ subtitle }}</p>
            </div>

            <slot />

            <div class="aydn6q_why">
              <p class="aydn6q_whyTitle">Có tài khoản để làm gì?</p>
              <ul>
                <li v-for="b in benefits" :key="b"><TmIcon :d="I.check" :sw="2.5" />{{ b }}</li>
              </ul>
            </div>
            <div class="aydn6q_footer"><slot name="footer" /></div>
          </div>
        </div>
      </div>
    </div>
  </main>
</template>

<style>
/* Ô nhập cho form email/mật khẩu: trang gốc không có, dùng lại biến màu của tấm vé (--line, --jade...) */
.auth-field { display: grid; gap: 6px; margin-bottom: 14px; font-size: .85rem; font-weight: 700; color: var(--ink) }
.auth-field { min-width: 0 }
.auth-field input { width: 100%; min-width: 0; min-height: 50px; padding: 12px 18px; border: 1px solid var(--line); border-radius: 30px; background: transparent; color: var(--ink); font-size: .98rem; font-weight: 500 }
.auth-field input:focus { outline: none; border-color: var(--jade); box-shadow: 0 0 0 3px color-mix(in srgb, var(--jade) 18%, transparent) }
.auth-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px }
@media (max-width: 520px) { .auth-row { grid-template-columns: 1fr } }
.auth-submit { width: 100% }
.auth-demo { display: flex; gap: 10px; justify-content: center }
.auth-demo .aydn6q_inAppSecondary { cursor: pointer }
</style>
