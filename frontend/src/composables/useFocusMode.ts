import { onBeforeUnmount, watch, type Ref } from 'vue'

/**
 * Chế độ tập trung giống bản gốc: đặt `html[data-focus-mode=on]` khi `active` là true.
 * CSS gốc (tm.css) dựa vào thuộc tính này để ẩn sidebar, thanh tab Học và banner khách,
 * nên trò chơi chiếm trọn màn hình. Tự gỡ khi rời trang.
 */
export function useFocusMode(active: Ref<boolean>) {
  const set = (on: boolean) => {
    if (on) document.documentElement.dataset.focusMode = 'on'
    else delete document.documentElement.dataset.focusMode
  }
  watch(active, set, { immediate: true })
  onBeforeUnmount(() => set(false))
}
