<script setup lang="ts">
import { onMounted } from 'vue'
import TmIcon from '@/components/tm/TmIcon.vue'
import { isBookmarked, loadBookmarks, toggleBookmark } from '@/lib/bookmarks'
import { I } from '@/lib/tmIcons'
import { useAuthStore } from '@/stores/auth'

/**
 * Nút "Đánh dấu để ôn lại sau" (haIWha_btn của bản gốc). Câu được đánh dấu vào Sổ tay để ôn theo hộp Leitner.
 * Khách chưa đăng nhập không thấy nút, vì Sổ tay lưu trên server theo tài khoản.
 */
const props = defineProps<{ questionId: number }>()
const auth = useAuthStore()
onMounted(() => auth.isLoggedIn && loadBookmarks())
</script>

<template>
  <button
    v-if="auth.isLoggedIn" type="button" class="haIWha_btn" :class="{ haIWha_active: isBookmarked(props.questionId) }"
    :title="isBookmarked(props.questionId) ? 'Đã đánh dấu, bấm để bỏ' : 'Đánh dấu để ôn lại sau'"
    :aria-label="isBookmarked(props.questionId) ? 'Bỏ đánh dấu câu này' : 'Đánh dấu để ôn lại sau'" :aria-pressed="isBookmarked(props.questionId)"
    @click="toggleBookmark(props.questionId)"
  >
    <TmIcon :d="I.bookmark" :size="18" />
  </button>
</template>
