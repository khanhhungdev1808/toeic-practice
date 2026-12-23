import { ref } from 'vue'

/**
 * Trạng thái mở/đóng dùng chung của "thanh lệnh" (Tìm nhanh). Chỉ AppShell gắn hộp thoại;
 * các nút kính lúp ở trang khác chỉ bật cờ này, tránh nhiều hộp cùng nghe Ctrl+K và mở chồng lên nhau.
 */
export const quickSearchOpen = ref(false)
