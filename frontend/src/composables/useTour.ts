import { shallowRef } from 'vue'
import { TOURS } from '@/lib/tours'

/** Hướng dẫn đang mở (null = không mở). Nút ở trang đặt giá trị, PageTour (gắn ở App) hiển thị */
export const activeTour = shallowRef<keyof typeof TOURS | null>(null)
export const startTour = (name: keyof typeof TOURS) => (activeTour.value = name)
