import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import { initAppearance } from './composables/useAppearance'
import router from './router'
import './style.css'
// CSS gốc của toeicmaster, nạp sau style.css để thứ tự @layer đã được khai báo
import './styles/tm.css'

// Áp dụng chế độ tối / màu chủ đề đã lưu trước khi mount để không bị nháy màu
initAppearance()

createApp(App).use(createPinia()).use(router).mount('#app')
